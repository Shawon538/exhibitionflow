<?php
require_once '../config/db.php';

// সেশন ও রোল চেক
if (!isset($_SESSION['user']) || !in_array(strtoupper(trim($_SESSION['user']['role'] ?? '')), ['JUDGE', 'ADMIN', 'SUPER_ADMIN'])) {
    header("Location: ../login.php");
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

$judge   = $_SESSION['user'];
$judgeId = (int)$judge['id'];
$role    = strtoupper(trim($judge['role'] ?? ''));
$msg     = '';

// ১. স্কোর সেভ ও গড় (Average) আপডেট করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['score_submit'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }

    $subId        = (int)($_POST['submission_id'] ?? 0);
    $composition  = max(1, min(10, (float)($_POST['composition'] ?? 7)));
    $storytelling = max(1, min(10, (float)($_POST['storytelling'] ?? 7)));
    $technical    = max(1, min(10, (float)($_POST['technical'] ?? 7)));
    $myAvg        = round(($composition + $storytelling + $technical) / 3, 2);

    if ($subId > 0) {
        // এই জাজের গড় স্কোর judge_scores টেবিলে ইনসার্ট বা আপডেট করা
        $upsert = $pdo->prepare("
            INSERT INTO judge_scores (submission_id, judge_id, score)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE score = VALUES(score)
        ");
        $upsert->execute([$subId, $judgeId, $myAvg]);

        // যতজন জাজ এই ছবিতে স্কোর দিয়েছেন সবার গড় বের করে submissions.avg_score আপডেট করা
        $avgStmt = $pdo->prepare("
            UPDATE submissions s
            SET s.avg_score = (
                SELECT ROUND(AVG(js.score), 2)
                FROM judge_scores js
                WHERE js.submission_id = s.id
            )
            WHERE s.id = ?
        ");
        $avgStmt->execute([$subId]);

        $msg = "Your score ({$myAvg}/10) saved! Overall average score updated.";
    }
}

// ২. জাজ হলে শুধু তাঁকে অ্যাসাইন করা এক্সিবিশনের SHORTLISTED ছবিগুলো দেখাবে (ব্লাইন্ড জাজিং)
if (in_array($role, ['SUPER_ADMIN', 'ADMIN'])) {
    $stmt = $pdo->prepare("
        SELECT s.id, s.title, s.caption, s.image_url, s.exif_camera, s.exif_settings, s.avg_score,
               c.name AS cat_name, e.title AS ex_title, e.blind_judging,
               js.score AS my_score,
               (SELECT COUNT(*) FROM judge_scores js2 WHERE js2.submission_id = s.id) AS judge_count
        FROM submissions s
        JOIN exhibitions e ON s.exhibition_id = e.id
        LEFT JOIN categories c ON s.category_id = c.id
        LEFT JOIN judge_scores js ON js.submission_id = s.id AND js.judge_id = ?
        WHERE s.status = 'SHORTLISTED'
        ORDER BY (js.score IS NULL) DESC, s.id DESC
    ");
    $stmt->execute([$judgeId]);
} else {
    $stmt = $pdo->prepare("
        SELECT s.id, s.title, s.caption, s.image_url, s.exif_camera, s.exif_settings, s.avg_score,
               c.name AS cat_name, e.title AS ex_title, e.blind_judging,
               js.score AS my_score,
               (SELECT COUNT(*) FROM judge_scores js2 WHERE js2.submission_id = s.id) AS judge_count
        FROM submissions s
        JOIN exhibitions e ON s.exhibition_id = e.id
        INNER JOIN exhibition_judges ej ON ej.exhibition_id = e.id AND ej.judge_id = ?
        LEFT JOIN categories c ON s.category_id = c.id
        LEFT JOIN judge_scores js ON js.submission_id = s.id AND js.judge_id = ?
        WHERE s.status = 'SHORTLISTED'
        ORDER BY (js.score IS NULL) DESC, s.id DESC
    ");
    $stmt->execute([$judgeId, $judgeId]);
}
$photos = $stmt->fetchAll();

// KPI পরিসংখ্যান
$totalPhotos  = count($photos);
$scoredCount  = count(array_filter($photos, fn($p) => $p['my_score'] !== null));
$pendingCount = $totalPhotos - $scoredCount;
$progressPct  = $totalPhotos > 0 ? round(($scoredCount / $totalPhotos) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jury Desk — ExhibitionFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #161f1e;
            color: #1a2423;
            overflow-x: hidden;
        }
        .font-pavilion { font-family: 'Cormorant Garamond', serif; }

        /* === Full-Screen Live 3D Background Stage === */
        #bg-3d-stage {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            pointer-events: none;
            perspective: 1200px;
            background:
                radial-gradient(ellipse 75% 55% at 50% 10%, rgba(78, 138, 135, 0.28) 0%, transparent 65%),
                radial-gradient(circle at 18% 75%, rgba(212, 180, 131, 0.16) 0%, transparent 45%),
                radial-gradient(circle at 82% 25%, rgba(44, 100, 97, 0.22) 0%, transparent 45%),
                linear-gradient(160deg, #121a19 0%, #1c2927 50%, #101716 100%);
        }

        /* 3D Perspective Floor Grid */
        .bg-grid-3d {
            position: absolute;
            left: -25%;
            right: -25%;
            bottom: -15%;
            height: 62vh;
            background-image:
                linear-gradient(rgba(212, 180, 131, 0.14) 1px, transparent 1px),
                linear-gradient(90deg, rgba(212, 180, 131, 0.14) 1px, transparent 1px);
            background-size: 64px 64px;
            transform: rotateX(72deg);
            transform-origin: center top;
            -webkit-mask-image: linear-gradient(to bottom, transparent 0%, rgba(0,0,0,0.9) 35%, rgba(0,0,0,0.2) 100%);
            mask-image: linear-gradient(to bottom, transparent 0%, rgba(0,0,0,0.9) 35%, rgba(0,0,0,0.2) 100%);
            animation: gridMove3D 14s linear infinite;
        }
        @keyframes gridMove3D {
            0%   { background-position: 0 0; }
            100% { background-position: 0 64px; }
        }

        /* বিশাল ঘূর্ণায়মান 3D গোল্ডেন জাইরোস্কোপ (Centrepiece) */
        .bg-gyro-wrap {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 680px;
            height: 680px;
            margin: -340px 0 0 -340px;
            transform-style: preserve-3d;
            animation: gyroSpinSlow 38s linear infinite;
            opacity: 0.42;
        }
        .gyro-ring {
            position: absolute;
            inset: 0;
            border-radius: 9999px;
            border: 1.5px solid rgba(212, 180, 131, 0.55);
            box-shadow: 0 0 36px rgba(212, 180, 131, 0.12), inset 0 0 24px rgba(78, 138, 135, 0.12);
        }
        .gyro-ring.g1 { transform: rotateX(68deg) rotateY(18deg); }
        .gyro-ring.g2 { inset: 55px; transform: rotateY(70deg) rotateX(16deg); border-color: rgba(110, 181, 176, 0.55); }
        .gyro-ring.g3 { inset: 115px; transform: rotateX(38deg) rotateY(-42deg); border-style: dashed; border-color: rgba(212, 180, 131, 0.65); }
        .gyro-ring.g4 { inset: 185px; transform: rotateY(-58deg) rotateX(48deg); border-width: 2px; border-color: rgba(255, 255, 255, 0.25); }
        @keyframes gyroSpinSlow {
            0%   { transform: rotateX(18deg) rotateY(0deg) rotateZ(0deg); }
            100% { transform: rotateX(18deg) rotateY(360deg) rotateZ(360deg); }
        }

        /* ভাসমান 3D গ্লাস ডায়মন্ড / মনোলিথ */
        .bg-prism {
            position: absolute;
            width: 90px;
            height: 90px;
            transform-style: preserve-3d;
            opacity: 0.38;
        }
        .bg-prism-1 { top: 18%; left: 8%; animation: prismFloatA 16s ease-in-out infinite; }
        .bg-prism-2 { bottom: 20%; right: 10%; animation: prismFloatB 20s ease-in-out infinite; }
        .prism-face {
            position: absolute;
            width: 90px; height: 90px;
            border: 1px solid rgba(212, 180, 131, 0.55);
            background: linear-gradient(135deg, rgba(212,180,131,0.12), rgba(78,138,135,0.18));
            backdrop-filter: blur(2px);
        }
        .pf1 { transform: translateZ(45px); }
        .pf2 { transform: rotateY(180deg) translateZ(45px); }
        .pf3 { transform: rotateY(90deg) translateZ(45px); }
        .pf4 { transform: rotateY(-90deg) translateZ(45px); }
        .pf5 { transform: rotateX(90deg) translateZ(45px); }
        .pf6 { transform: rotateX(-90deg) translateZ(45px); }
        @keyframes prismFloatA {
            0%, 100% { transform: rotateX(-22deg) rotateY(20deg) translateY(0); }
            50%      { transform: rotateX(28deg) rotateY(200deg) translateY(-28px); }
        }
        @keyframes prismFloatB {
            0%, 100% { transform: rotateX(18deg) rotateY(-30deg) translateY(0); }
            50%      { transform: rotateX(-30deg) rotateY(-210deg) translateY(-34px); }
        }

        .beam-strip {
            height: 4px;
            background: linear-gradient(90deg, #9e763e, #d4b483, #2c6461, #d4b483, #9e763e);
            position: relative;
            z-index: 40;
        }
        .pavilion-card {
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(14px);
            border: 1px solid #c3d1cd;
            box-shadow: 0 18px 36px -16px rgba(0, 0, 0, 0.5);
        }
        .pill-glass {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            border: 1px solid #c3d1cd;
            box-shadow: 0 8px 20px -10px rgba(0, 0, 0, 0.4);
        }

        /* হিরো কার্ডের ডান পাশের ঘূর্ণায়মান 3D গোল রিং */
        .hero-orbit-wrap { perspective: 900px; }
        .hero-orbit-3d {
            width: 240px; height: 240px;
            position: relative;
            transform-style: preserve-3d;
            animation: heroOrbitSpin 22s linear infinite;
        }
        .hero-ring {
            position: absolute; inset: 0;
            border-radius: 9999px;
            border: 1.5px solid rgba(158, 118, 62, 0.55);
        }
        .hero-ring.hr1 { transform: rotateX(62deg) rotateY(18deg); }
        .hero-ring.hr2 { inset: 24px; transform: rotateY(64deg) rotateX(20deg); border-color: rgba(44, 100, 97, 0.5); }
        .hero-ring.hr3 { inset: 48px; transform: rotateX(35deg) rotateY(-40deg); border-style: dashed; border-color: rgba(138, 98, 45, 0.45); }
        .hero-core {
            position: absolute; top: 50%; left: 50%;
            width: 72px; height: 72px; margin: -36px 0 0 -36px;
            border-radius: 9999px;
            background: radial-gradient(circle at 30% 30%, #ffffff, #d9e5e2 55%, #8fb1ad 100%);
            border: 1px solid rgba(158, 118, 62, 0.45);
            box-shadow: 0 12px 26px rgba(44, 100, 97, 0.2);
        }
        @keyframes heroOrbitSpin {
            0%   { transform: rotateX(14deg) rotateY(0deg) rotateZ(0deg); }
            100% { transform: rotateX(14deg) rotateY(360deg) rotateZ(360deg); }
        }

        /* === 3D Interactive Card + Rotating Border Light === */
        @property --border-angle { syntax: '<angle>'; inherits: false; initial-value: 0deg; }
        .card-3d-interactive {
            position: relative;
            transform-style: preserve-3d;
            transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s ease;
            will-change: transform;
        }
        .card-3d-interactive::before {
            content: ''; position: absolute; inset: -2px; border-radius: inherit; padding: 2px;
            background: conic-gradient(from var(--border-angle), transparent 0%, transparent 55%, rgba(44, 100, 97, 0.85) 72%, rgba(212, 180, 131, 1) 86%, rgba(255, 255, 255, 0.95) 95%, transparent 100%);
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor; mask-composite: exclude;
            opacity: 0; pointer-events: none; z-index: 30; transition: opacity 0.35s ease;
        }
        .card-3d-interactive:hover::before { opacity: 1; animation: rotateBorderLight 2.4s linear infinite; }
        .card-3d-interactive::after {
            content: ''; position: absolute; inset: 0; border-radius: inherit;
            background: radial-gradient(360px circle at var(--mouse-x, 50%) var(--mouse-y, 50%), rgba(255, 255, 255, 0.35), rgba(212, 180, 131, 0.12) 40%, transparent 70%);
            opacity: 0; pointer-events: none; z-index: 25; transition: opacity 0.3s ease;
        }
        .card-3d-interactive:hover::after { opacity: 1; }
        .card-3d-interactive:hover { box-shadow: 0 28px 50px -20px rgba(0, 0, 0, 0.55), 0 8px 20px -6px rgba(44, 100, 97, 0.28); z-index: 20; }
        @keyframes rotateBorderLight { to { --border-angle: 360deg; } }

        @keyframes fadeUpReveal { from { opacity: 0; transform: translateY(18px) scale(0.985); } to { opacity: 1; transform: translateY(0) scale(1); } }
        .reveal-item { animation: fadeUpReveal 0.65s cubic-bezier(0.22, 1, 0.36, 1) both; }
        a, button { transition: transform 0.15s ease, background-color 0.2s ease, color 0.2s ease, box-shadow 0.2s ease; }
        a:active, button:active { transform: scale(0.96); }
    </style>
</head>
<body class="min-h-screen pb-24 overflow-x-hidden">

    <!-- Full-Screen Live 3D Background Stage -->
    <div id="bg-3d-stage" aria-hidden="true">
        <div class="bg-grid-3d"></div>
        <div class="bg-gyro-wrap">
            <div class="gyro-ring g1"></div>
            <div class="gyro-ring g2"></div>
            <div class="gyro-ring g3"></div>
            <div class="gyro-ring g4"></div>
        </div>
        <div class="bg-prism bg-prism-1">
            <div class="prism-face pf1"></div>
            <div class="prism-face pf2"></div>
            <div class="prism-face pf3"></div>
            <div class="prism-face pf4"></div>
            <div class="prism-face pf5"></div>
            <div class="prism-face pf6"></div>
        </div>
        <div class="bg-prism bg-prism-2">
            <div class="prism-face pf1"></div>
            <div class="prism-face pf2"></div>
            <div class="prism-face pf3"></div>
            <div class="prism-face pf4"></div>
            <div class="prism-face pf5"></div>
            <div class="prism-face pf6"></div>
        </div>
    </div>

    <!-- ওপরের গোল্ড ও টিল স্কাইলাইট বিম -->
    <div class="beam-strip w-full"></div>

    <!-- ক্লিন ফ্লোটিং পিল হেডার -->
    <header class="sticky top-0 z-40 px-6 md:px-10 py-3.5 bg-[#121a19]/75 backdrop-blur-md border-b border-white/10">
        <div class="w-full flex items-center justify-between gap-4">
            <div class="pill-glass px-4 py-1.5 rounded-full flex items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full bg-[#2c6461] ring-2 ring-[#9e763e]/50"></span>
                <span class="font-pavilion text-xl font-bold tracking-wide text-[#1a2423]">ExhibitionFlow</span>
                <span class="text-[9px] uppercase tracking-[0.22em] text-[#8a622d] font-bold border-l border-[#c3d1cd] pl-2.5 hidden sm:inline">Judge Desk</span>
            </div>

            <div class="hidden md:flex pill-glass px-5 py-1.5 rounded-full items-center gap-3 text-xs">
                <span class="font-semibold text-[#1a2423] truncate max-w-[180px]"><?= htmlspecialchars($judge['name'] ?? 'Judge') ?></span>
                <span class="text-[#2c5c59] bg-[#e0ecea] px-2.5 py-0.5 rounded-full font-semibold text-[11px]">
                    Blind Mode Active
                </span>
            </div>

            <div class="flex items-center gap-2.5 text-xs font-semibold">
                <a href="../index.php" class="pill-glass hover:bg-[#e8f1f0] text-[#2c5c59] px-4 py-2 rounded-full transition">
                    All Halls ↗
                </a>
                <a href="../logout.php" class="bg-[#d4b483] hover:bg-[#c29b61] text-[#1a2423] font-bold px-4 py-2 rounded-full transition shadow-sm">
                    Logout
                </a>
            </div>
        </div>
    </header>

    <!-- মেইন কন্টেন্ট -->
    <main class="max-w-7xl mx-auto px-6 md:px-10 pt-10 space-y-8 relative z-20">

        <!-- হিরো সেকশন -->
        <section class="pavilion-card rounded-3xl p-7 md:p-9 relative overflow-hidden flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="hero-orbit-wrap pointer-events-none absolute -right-10 -top-14 opacity-75">
                <div class="hero-orbit-3d">
                    <div class="hero-ring hr1"></div>
                    <div class="hero-ring hr2"></div>
                    <div class="hero-ring hr3"></div>
                    <div class="hero-core"></div>
                </div>
            </div>

            <div class="relative z-10">
                <p class="text-[10px] uppercase tracking-[0.28em] text-[#2c6461] font-bold mb-2">Official Jury Evaluation</p>
                <h1 class="font-pavilion text-4xl md:text-5xl font-bold text-[#1a2423] leading-tight">
                    Blind Judging <span class="italic text-[#8a622d]">Pavilion</span>
                </h1>
                <p class="text-sm text-[#4f6360] mt-2 max-w-xl">
                    Artist identities remain hidden to ensure unbiased scoring. Evaluate shortlisted artworks on Composition, Storytelling, and Technical excellence.
                </p>
            </div>

            <div class="relative z-10 flex items-center gap-3">
                <div class="bg-[#f6f9f8]/95 border border-[#c3d1cd] rounded-2xl px-5 py-3 text-center shadow-sm">
                    <p class="text-[10px] uppercase tracking-wider text-[#556966] font-semibold">Progress</p>
                    <p class="font-pavilion text-2xl font-bold text-[#2c6461]"><?= $progressPct ?>%</p>
                </div>
            </div>
        </section>

        <?php if ($msg): ?>
            <div class="bg-[#e8f1f0] border border-[#2c6461]/40 text-[#1f4c4a] px-5 py-3 rounded-2xl text-sm font-medium flex items-center gap-2.5 shadow-sm">
                <span class="w-2.5 h-2.5 rounded-full bg-[#2f5e42]"></span>
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <!-- ৩টি KPI কার্ড -->
        <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="pavilion-card rounded-2xl p-5 border-t-4 border-t-[#2c6461]">
                <p class="text-[10px] uppercase tracking-[0.2em] text-[#556966] font-semibold">Assigned Entries</p>
                <div class="flex items-end justify-between mt-3">
                    <p class="font-pavilion text-4xl font-bold text-[#1a2423]"><?= $totalPhotos ?></p>
                    <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-[#e8f1f0] text-[#24524f] border border-[#b7d1ce]">Shortlisted</span>
                </div>
            </div>

            <div class="pavilion-card rounded-2xl p-5 border-t-4 border-t-[#9e763e]">
                <p class="text-[10px] uppercase tracking-[0.2em] text-[#556966] font-semibold">Pending Review</p>
                <div class="flex items-end justify-between mt-3">
                    <p class="font-pavilion text-4xl font-bold text-[#8a622d]"><?= $pendingCount ?></p>
                    <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-[#f8f3eb] text-[#8a622d] border border-[#e3d2b6]">Queue</span>
                </div>
            </div>

            <div class="pavilion-card rounded-2xl p-5 border-t-4 border-t-[#2f5e42]">
                <p class="text-[10px] uppercase tracking-[0.2em] text-[#556966] font-semibold">Completed</p>
                <div class="flex items-end justify-between mt-3">
                    <p class="font-pavilion text-4xl font-bold text-[#2f5e42]"><?= $scoredCount ?></p>
                    <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-[#eaf2ec] text-[#2f5e42] border border-[#b9d4c2]">Scored</span>
                </div>
            </div>
        </section>

        <!-- আর্টওয়ার্ক স্কোরিং গ্রিড -->
        <section>
            <div class="flex items-center justify-between mb-5">
                <h2 class="font-pavilion text-3xl font-bold text-white drop-shadow">Entries for Evaluation</h2>
                <span class="text-xs font-semibold text-[#1a2423] bg-white/90 px-3 py-1 rounded-full shadow-sm"><?= $totalPhotos ?> Artworks</span>
            </div>

            <?php if (empty($photos)): ?>
                <!-- প্রিমিয়াম Empty State -->
                <div class="pavilion-card rounded-3xl p-12 md:p-16 text-center max-w-2xl mx-auto space-y-4">
                    <div class="w-16 h-16 mx-auto rounded-2xl bg-[#e8f1f0] border border-[#b7d1ce] flex items-center justify-center text-[#2c6461] text-2xl">
                        ✦
                    </div>
                    <h3 class="font-pavilion text-3xl font-bold text-[#1a2423]">No Artworks Ready Yet</h3>
                    <p class="text-sm text-[#556966] max-w-md mx-auto leading-relaxed">
                        আপনাকে অ্যাসাইন করা এক্সিবিশনে এখনো কোনো ছবি <strong>SHORTLISTED</strong> করা হয়নি। অর্গানাইজার ছবি শর্টলিস্ট করলেই সেগুলো এখানে স্বয়ংক্রিয়ভাবে চলে আসবে।
                    </p>
                    <div class="pt-2">
                        <a href="../index.php" class="inline-flex items-center gap-2 bg-[#2c6461] hover:bg-[#1f4c4a] text-white text-xs font-bold uppercase tracking-wider px-6 py-3 rounded-full shadow-sm transition">
                            Explore 3D Halls ↗
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="grid md:grid-cols-2 gap-6">
                    <?php foreach ($photos as $p): ?>
                        <article class="pavilion-card rounded-3xl overflow-hidden flex flex-col">
                            <div class="h-64 relative overflow-hidden bg-[#dce5e3] border-b border-[#c3d1cd]">
                                <img src="../<?= htmlspecialchars($p['image_url']) ?>" alt="<?= htmlspecialchars($p['title']) ?>" class="w-full h-full object-cover">
                                <div class="absolute top-3 left-3 flex items-center gap-2">
                                    <span class="bg-white/95 backdrop-blur px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider text-[#2c6461] border border-[#c3d1cd]">
                                        <?= htmlspecialchars($p['cat_name'] ?: $p['ex_title']) ?>
                                    </span>
                                </div>
                                <div class="absolute top-3 right-3">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider <?= $p['my_score'] !== null ? 'bg-[#2c6461] text-white' : 'bg-[#d4b483] text-[#1a2423]' ?>">
                                        <?= $p['my_score'] !== null ? 'Scored: ' . $p['my_score'] . '/10' : 'Pending' ?>
                                    </span>
                                </div>
                            </div>

                            <div class="p-6 flex-1 flex flex-col justify-between space-y-5">
                                <div>
                                    <h3 class="font-pavilion text-2xl font-bold text-[#1a2423]"><?= htmlspecialchars($p['title']) ?></h3>
                                    <p class="text-xs text-[#556966] mt-1">
                                        Exhibition: <span class="text-[#1a2423] font-semibold"><?= htmlspecialchars($p['ex_title']) ?></span> •
                                        Artist: <span class="italic text-[#8a622d] font-medium">Hidden (Blind Mode)</span>
                                        <?php if (!empty($p['exif_camera'])): ?>
                                            • <?= htmlspecialchars($p['exif_camera']) ?>
                                        <?php endif; ?>
                                    </p>
                                    <?php if (!empty($p['caption'])): ?>
                                        <p class="text-xs text-[#4f6360] mt-2 leading-relaxed"><?= htmlspecialchars($p['caption']) ?></p>
                                    <?php endif; ?>
                                </div>

                                <form method="POST" class="bg-[#f3f6f5] border border-[#c3d1cd] p-4 rounded-2xl space-y-3">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                    <input type="hidden" name="submission_id" value="<?= $p['id'] ?>">

                                    <div class="grid grid-cols-3 gap-2.5 text-xs">
                                        <div>
                                            <label class="block text-[#556966] font-semibold mb-1">Composition</label>
                                            <input type="number" name="composition" min="1" max="10" step="0.5" required value="<?= $p['my_score'] ? $p['my_score'] : 7 ?>"
                                                   class="w-full bg-white border border-[#b5c4c0] rounded-xl px-3 py-2 text-[#1a2423] font-semibold focus:outline-none focus:border-[#2c6461]">
                                        </div>
                                        <div>
                                            <label class="block text-[#556966] font-semibold mb-1">Storytelling</label>
                                            <input type="number" name="storytelling" min="1" max="10" step="0.5" required value="<?= $p['my_score'] ? $p['my_score'] : 7 ?>"
                                                   class="w-full bg-white border border-[#b5c4c0] rounded-xl px-3 py-2 text-[#1a2423] font-semibold focus:outline-none focus:border-[#2c6461]">
                                        </div>
                                        <div>
                                            <label class="block text-[#556966] font-semibold mb-1">Technical</label>
                                            <input type="number" name="technical" min="1" max="10" step="0.5" required value="<?= $p['my_score'] ? $p['my_score'] : 7 ?>"
                                                   class="w-full bg-white border border-[#b5c4c0] rounded-xl px-3 py-2 text-[#1a2423] font-semibold focus:outline-none focus:border-[#2c6461]">
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap justify-between items-center gap-2 pt-2 border-t border-[#dce5e3]">
                                        <div class="text-xs text-[#556966]">
                                            <?php if ((int)$p['judge_count'] > 0): ?>
                                                Avg Score: <strong class="text-[#2c6461]"><?= $p['avg_score'] ?>/10</strong>
                                                <span class="text-[11px]">(<?= (int)$p['judge_count'] ?> <?= (int)$p['judge_count'] > 1 ? 'judges' : 'judge' ?>)</span>
                                            <?php else: ?>
                                                Not scored yet
                                            <?php endif; ?>
                                        </div>
                                        <button type="submit" name="score_submit"
                                                class="bg-[#2c6461] hover:bg-[#1f4c4a] text-white font-bold px-5 py-2 rounded-xl text-xs shadow-sm transition">
                                            <?= $p['my_score'] !== null ? 'Update Score' : 'Submit Score' ?>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    </main>

    <script>
        /* === Real-Time 3D Tilt + Specular Light Tracking === */
        (function init3DCards() {
            document.querySelectorAll('.pavilion-card').forEach((card, idx) => {
                card.classList.add('card-3d-interactive', 'reveal-item');
                card.style.animationDelay = Math.min(idx * 60, 450) + 'ms';

                const maxTilt = card.tagName === 'ARTICLE' ? 5 : 3.5;
                card.addEventListener('mousemove', (e) => {
                    const rect = card.getBoundingClientRect();
                    const x = e.clientX - rect.left;
                    const y = e.clientY - rect.top;
                    const rotateX = ((y - rect.height / 2) / (rect.height / 2)) * -maxTilt;
                    const rotateY = ((x - rect.width / 2) / (rect.width / 2)) * maxTilt;
                    card.style.setProperty('--mouse-x', `${x}px`);
                    card.style.setProperty('--mouse-y', `${y}px`);
                    card.style.transform = `perspective(950px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.012, 1.012, 1.012)`;
                });
                card.addEventListener('mouseleave', () => {
                    card.style.transform = 'perspective(950px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)';
                });
            });
        })();
    </script>
</body>
</html>