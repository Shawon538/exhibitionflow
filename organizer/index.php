<?php
require_once '../config/db.php';

// সেশন ও রোল চেক (অর্গানাইজার বা ক্লাব ইউজারের জন্য)
if (!isset($_SESSION['user'])) {
    header("Location: ../login.php");
    exit;
}

$user = $_SESSION['user'];
$organizerId = (int)$user['id'];

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];

$flash = '';
$flashType = 'success';

// ১. নতুন ৩ডি হল বুকিং রিকোয়েস্ট সাবমিট করা (অ্যাডমিনের অ্যাপ্রুভালের জন্য PENDING হিসেবে যাবে)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_hall'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }
    $exTitle = trim($_POST['title'] ?? '');
    $exDesc  = trim($_POST['description'] ?? '');
    $allowedHalls = ['hall1', 'hall2', 'hall3'];
    $exHall = in_array($_POST['hall_type'] ?? 'hall1', $allowedHalls) ? $_POST['hall_type'] : 'hall1';

    if ($exTitle !== '') {
        $stmt = $pdo->prepare("INSERT INTO exhibitions (organizer_id, title, description, hall_type, approval_status) VALUES (?, ?, ?, ?, 'PENDING')");
        $stmt->execute([$organizerId, $exTitle, $exDesc, $exHall]);
        header("Location: index.php?requested=1");
        exit;
    } else {
        $flash = 'Please enter an exhibition title.';
        $flashType = 'error';
    }
}

// ২. আর্টওয়ার্ক সাবমিশন Shortlist বা Reject করা (শুধু নিজের এক্সিবিশনের)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_submission'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }
    $subId = (int)$_POST['submission_id'];
    $newStatus = $_POST['status'] ?? '';

    if (in_array($newStatus, ['SHORTLISTED', 'REJECTED', 'PENDING'])) {
        $stmt = $pdo->prepare("
            UPDATE submissions s
            INNER JOIN exhibitions e ON s.exhibition_id = e.id
            SET s.status = ?
            WHERE s.id = ? AND e.organizer_id = ?
        ");
        $stmt->execute([$newStatus, $subId, $organizerId]);
        $flash = "Artwork status updated to {$newStatus}.";
    }
}

// ৩. অর্গানাইজার কর্তৃক নতুন জাজ (Judge) তৈরি করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_judge'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }
    $jName  = trim($_POST['judge_name'] ?? '');
    $jEmail = trim($_POST['judge_email'] ?? '');
    $jPass  = $_POST['judge_password'] ?? '';

    if ($jName !== '' && filter_var($jEmail, FILTER_VALIDATE_EMAIL) && strlen($jPass) >= 6) {
        // ইমেইল আগে থেকে আছে কি না চেক
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $chk->execute([$jEmail]);
        if ($chk->fetch()) {
            $flash = "This email ({$jEmail}) is already registered.";
            $flashType = 'error';
        } else {
            $hashed = password_hash($jPass, PASSWORD_DEFAULT);
            $ins = $pdo->prepare("INSERT INTO users (name, email, password, role, organization_name) VALUES (?, ?, ?, 'JUDGE', ?)");
            $ins->execute([$jName, $jEmail, $hashed, $user['organization_name'] ?: $user['name']]);
            $flash = "Judge account created! Login: {$jEmail} | Password: {$jPass}";
            $flashType = 'success';
        }
    } else {
        $flash = "Please enter a valid name, email, and password (min 6 chars).";
        $flashType = 'error';
    }
}

// ৪. নির্দিষ্ট এক্সিবিশনে জাজ অ্যাসাইন করা (একটা এক্সিবিশনে একাধিক জাজ থাকতে পারে)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_judge'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }
    $exId    = (int)$_POST['exhibition_id'];
    $judgeId = (int)$_POST['judge_id'];

    if ($exId > 0 && $judgeId > 0) {
        // নিশ্চিত করা যে এক্সিবিশনটি এই অর্গানাইজারেরই
        $own = $pdo->prepare("SELECT id FROM exhibitions WHERE id = ? AND organizer_id = ?");
        $own->execute([$exId, $organizerId]);
        if ($own->fetch()) {
            $ins = $pdo->prepare("INSERT IGNORE INTO exhibition_judges (exhibition_id, judge_id) VALUES (?, ?)");
            $ins->execute([$exId, $judgeId]);
            $flash = "Judge assigned to the exhibition successfully!";
            $flashType = 'success';
        }
    }
}

// অ্যাসাইন করা জাজ রিমুভ করা
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_judge'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }
    $ejId = (int)$_POST['ej_id'];
    $del = $pdo->prepare("
        DELETE ej FROM exhibition_judges ej
        INNER JOIN exhibitions e ON ej.exhibition_id = e.id
        WHERE ej.id = ? AND e.organizer_id = ?
    ");
    $del->execute([$ejId, $organizerId]);
    $flash = "Judge removed from exhibition.";
    $flashType = 'success';
}

// প্রতিটি এক্সিবিশনে কোন কোন জাজ অ্যাসাইন আছেন তা লোড করা
$assignedStmt = $pdo->prepare("
    SELECT ej.id AS ej_id, ej.exhibition_id, u.name AS judge_name, u.email AS judge_email, e.title AS exhibition_title
    FROM exhibition_judges ej
    INNER JOIN exhibitions e ON ej.exhibition_id = e.id
    INNER JOIN users u ON ej.judge_id = u.id
    WHERE e.organizer_id = ?
    ORDER BY e.id DESC, ej.id ASC
");
$assignedStmt->execute([$organizerId]);
$assignedJudges = $assignedStmt->fetchAll();

// জাজদের লিস্ট লোড করা
$jStmt = $pdo->prepare("SELECT id, name, email, created_at FROM users WHERE role = 'JUDGE' AND organization_name = ? ORDER BY id DESC");
$jStmt->execute([$user['organization_name'] ?: $user['name']]);
$judges = $jStmt->fetchAll();

// শুধু এই অর্গানাইজারের এক্সিবিশনগুলো লোড করা
$exStmt = $pdo->prepare("
    SELECT e.*,
           (SELECT COUNT(*) FROM submissions s WHERE s.exhibition_id = e.id AND s.status = 'SHORTLISTED') AS shortlisted_count,
           (SELECT COUNT(*) FROM submissions s WHERE s.exhibition_id = e.id) AS total_subs,
           (SELECT s.image_url FROM submissions s WHERE s.exhibition_id = e.id AND s.status = 'SHORTLISTED' ORDER BY s.id DESC LIMIT 1) AS cover_image
    FROM exhibitions e
    WHERE e.organizer_id = ?
    ORDER BY FIELD(e.approval_status, 'PENDING', 'APPROVED', 'REJECTED'), e.id DESC
");
$exStmt->execute([$organizerId]);
$exhibitions = $exStmt->fetchAll();

// এই অর্গানাইজারের এক্সিবিশনগুলোর আর্টওয়ার্ক সাবমিশন লোড করা (সাম্প্রতিক ২০টি)
$subStmt = $pdo->prepare("
    SELECT s.*, e.title AS exhibition_title, e.hall_type
    FROM submissions s
    INNER JOIN exhibitions e ON s.exhibition_id = e.id
    WHERE e.organizer_id = ?
    ORDER BY FIELD(s.status, 'PENDING', 'SHORTLISTED', 'REJECTED'), s.id DESC
    LIMIT 20
");
$subStmt->execute([$organizerId]);
$submissions = $subStmt->fetchAll();

// KPI পরিসংখ্যান
$totalExhibitions = count($exhibitions);
$pendingHalls     = count(array_filter($exhibitions, fn($e) => ($e['approval_status'] ?? 'PENDING') === 'PENDING'));
$approvedHalls    = count(array_filter($exhibitions, fn($e) => ($e['approval_status'] ?? 'PENDING') === 'APPROVED'));
$totalArtworks    = array_sum(array_map(fn($e) => (int)($e['shortlisted_count'] ?? 0), $exhibitions));

// ৩টি হলের আসল ছবি + ফলব্যাক
$hallMeta = [
    'hall1' => [
        'code' => 'HALL 01',
        'label' => 'Grand Hall',
        'subtitle' => 'Warm Classical Museum',
        'slots' => 52,
        'file' => 'hall1.php',
        'image' => '../assets/halls/hall1.jpg',
        'fallback' => 'https://images.unsplash.com/photo-1518998053901-5348d3961a04?auto=format&fit=crop&w=900&q=80',
        'badge' => 'bg-[#f8f3eb]/95 text-[#8c6b3a] border-[#d6c09a]',
        'bar' => 'bg-gradient-to-r from-[#b8935d] to-[#d4b483]',
        'dot' => 'bg-[#b8935d]'
    ],
    'hall2' => [
        'code' => 'HALL 02',
        'label' => 'Noir Hall',
        'subtitle' => 'Contemporary Dark',
        'slots' => 30,
        'file' => 'hall2.php',
        'image' => '../assets/halls/hall2.jpg',
        'fallback' => 'https://images.unsplash.com/photo-1545989253-02cc26577f88?auto=format&fit=crop&w=900&q=80',
        'badge' => 'bg-[#1f2928]/90 text-white border-[#3f4f4d]',
        'bar' => 'bg-gradient-to-r from-[#3f4f4d] to-[#1f2928]',
        'dot' => 'bg-[#2c3837]'
    ],
    'hall3' => [
        'code' => 'HALL 03',
        'label' => 'Celestial Pavilion',
        'subtitle' => 'Botanical Glass Atrium',
        'slots' => 100,
        'file' => 'hall3.php',
        'image' => '../assets/halls/hall3.jpg',
        'fallback' => 'https://images.unsplash.com/photo-1577083552431-6e5fd01aa342?auto=format&fit=crop&w=900&q=80',
        'badge' => 'bg-[#e8f1f0]/95 text-[#2c5c59] border-[#a8c5c2]',
        'bar' => 'bg-gradient-to-r from-[#4e8a87] to-[#2f5e42]',
        'dot' => 'bg-[#4e8a87]'
    ],
];

$clubName = $user['organization_name'] ?: ($user['name'] ?? 'Club Organizer');
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organizer Studio — ExhibitionFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #8ca39d;
            color: #1a2423;
            background-image:
                radial-gradient(ellipse 65% 45% at 50% 0%, rgba(205, 219, 215, 0.42) 0%, rgba(102, 125, 119, 0.4) 60%, transparent 100%),
                radial-gradient(circle at 12% 35%, rgba(44, 100, 97, 0.32), transparent 38%),
                radial-gradient(circle at 88% 30%, rgba(158, 118, 62, 0.24), transparent 38%),
                repeating-linear-gradient(
                    to right,
                    transparent,
                    transparent 118px,
                    rgba(26, 36, 35, 0.08) 118px,
                    rgba(26, 36, 35, 0.08) 120px
                );
            background-attachment: fixed;
        }
        .font-pavilion { font-family: 'Cormorant Garamond', serif; }

        .beam-strip {
            height: 4px;
            background: linear-gradient(90deg, #9e763e, #d4b483, #2c6461, #d4b483, #9e763e);
        }
        .pavilion-card {
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(12px);
            border: 1px solid #c3d1cd;
            box-shadow: 0 14px 32px -16px rgba(26, 36, 35, 0.28);
        }
        .pill-glass {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            border: 1px solid #c3d1cd;
            box-shadow: 0 8px 20px -10px rgba(26, 36, 35, 0.22);
        }
        .hall-thumb-card img { transition: transform 0.6s cubic-bezier(0.22, 1, 0.36, 1); }
        .hall-thumb-card:hover img { transform: scale(1.06); }

        /* 3D Side Wings */
        .scene-3d { perspective: 1100px; }
        .orbital-3d {
            width: 170px;
            height: 170px;
            position: relative;
            transform-style: preserve-3d;
            animation: orbitSpin 18s linear infinite;
        }
        .orbital-ring {
            position: absolute;
            inset: 0;
            border-radius: 9999px;
            border: 2.5px solid rgba(158, 118, 62, 0.85);
            box-shadow: 0 0 24px rgba(44, 100, 97, 0.25);
        }
        .orbital-ring.r1 { transform: rotateX(70deg) rotateY(15deg); }
        .orbital-ring.r2 { transform: rotateY(70deg) rotateX(15deg); border-color: rgba(44, 100, 97, 0.85); }
        .orbital-ring.r3 { transform: rotateX(35deg) rotateY(-45deg); border-style: dashed; border-color: rgba(138, 98, 45, 0.78); }
        .orbital-core {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 52px;
            height: 52px;
            margin: -26px 0 0 -26px;
            border-radius: 9999px;
            background: radial-gradient(circle at 30% 30%, #ffffff, #9ec0bd 45%, #2c6461 100%);
            box-shadow: 0 14px 32px rgba(31, 41, 40, 0.35), inset -5px -5px 12px rgba(20, 30, 29, 0.25);
        }

        .monolith-3d {
            width: 88px;
            height: 88px;
            position: relative;
            transform-style: preserve-3d;
            animation: cubeFloat 16s ease-in-out infinite;
        }
        .monolith-face {
            position: absolute;
            width: 88px;
            height: 88px;
            border: 2px solid rgba(158, 118, 62, 0.78);
            background: linear-gradient(135deg, rgba(255,255,255,0.58), rgba(78,138,135,0.32));
            box-shadow: inset 0 0 16px rgba(44, 100, 97, 0.18);
            backdrop-filter: blur(4px);
        }
        .f-front  { transform: translateZ(44px); }
        .f-back   { transform: rotateY(180deg) translateZ(44px); }
        .f-right  { transform: rotateY(90deg) translateZ(44px); }
        .f-left   { transform: rotateY(-90deg) translateZ(44px); }
        .f-top    { transform: rotateX(90deg) translateZ(44px); }
        .f-bottom { transform: rotateX(-90deg) translateZ(44px); }

        /* হিরো কার্ডের ডান পাশের ঘূর্ণায়মান 3D গোল রিং */
        .hero-orbit-wrap { perspective: 900px; }
        .hero-orbit-3d {
            width: 280px;
            height: 280px;
            position: relative;
            transform-style: preserve-3d;
            animation: heroOrbitSpin 22s linear infinite;
        }
        .hero-ring {
            position: absolute;
            inset: 0;
            border-radius: 9999px;
            border: 1.5px solid rgba(158, 118, 62, 0.55);
        }
        .hero-ring.hr1 { transform: rotateX(62deg) rotateY(18deg); }
        .hero-ring.hr2 { inset: 28px; transform: rotateY(64deg) rotateX(20deg); border-color: rgba(44, 100, 97, 0.5); }
        .hero-ring.hr3 { inset: 56px; transform: rotateX(35deg) rotateY(-40deg); border-style: dashed; border-color: rgba(138, 98, 45, 0.45); }
        .hero-core {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 84px;
            height: 84px;
            margin: -42px 0 0 -42px;
            border-radius: 9999px;
            background: radial-gradient(circle at 30% 30%, #ffffff, #d9e5e2 55%, #8fb1ad 100%);
            border: 1px solid rgba(158, 118, 62, 0.45);
            box-shadow: 0 12px 26px rgba(44, 100, 97, 0.2);
        }

        @keyframes orbitSpin {
            0%   { transform: rotateX(12deg) rotateY(0deg); }
            100% { transform: rotateX(12deg) rotateY(360deg); }
        }
        @keyframes heroOrbitSpin {
            0%   { transform: rotateX(14deg) rotateY(0deg) rotateZ(0deg); }
            100% { transform: rotateX(14deg) rotateY(360deg) rotateZ(360deg); }
        }
        @keyframes cubeFloat {
            0%, 100% { transform: rotateX(-20deg) rotateY(25deg) translateY(0px); }
            50%      { transform: rotateX(22deg) rotateY(205deg) translateY(-20px); }
        }
        .vertical-label {
            writing-mode: vertical-rl;
            transform: rotate(180deg);
        }

        /* === World-Class 3D Interactive Card + Rotating Border Light === */
        @property --border-angle {
            syntax: '<angle>';
            inherits: false;
            initial-value: 0deg;
        }

        .card-3d-interactive {
            position: relative;
            transform-style: preserve-3d;
            transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s ease;
            will-change: transform;
        }

        .card-3d-interactive::before {
            content: '';
            position: absolute;
            inset: -2px;
            border-radius: inherit;
            padding: 2px;
            background: conic-gradient(
                from var(--border-angle),
                transparent 0%,
                transparent 55%,
                rgba(44, 100, 97, 0.85) 72%,
                rgba(212, 180, 131, 1) 86%,
                rgba(255, 255, 255, 0.95) 95%,
                transparent 100%
            );
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            opacity: 0;
            pointer-events: none;
            z-index: 30;
            transition: opacity 0.35s ease;
        }

        .card-3d-interactive:hover::before {
            opacity: 1;
            animation: rotateBorderLight 2.4s linear infinite;
        }

        .card-3d-interactive::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            background: radial-gradient(
                360px circle at var(--mouse-x, 50%) var(--mouse-y, 50%),
                rgba(255, 255, 255, 0.38),
                rgba(212, 180, 131, 0.12) 40%,
                transparent 70%
            );
            opacity: 0;
            pointer-events: none;
            z-index: 25;
            transition: opacity 0.3s ease;
        }

        .card-3d-interactive:hover::after {
            opacity: 1;
        }

        .card-3d-interactive:hover {
            box-shadow:
                0 28px 50px -20px rgba(26, 36, 35, 0.42),
                0 8px 20px -6px rgba(44, 100, 97, 0.22);
            z-index: 20;
        }

        @keyframes rotateBorderLight {
            to { --border-angle: 360deg; }
        }

        @keyframes fadeUpReveal {
            from { opacity: 0; transform: translateY(18px) scale(0.985); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }
        .reveal-item {
            animation: fadeUpReveal 0.65s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        a, button {
            transition: transform 0.15s ease, background-color 0.2s ease, color 0.2s ease, box-shadow 0.2s ease;
        }
        a:active, button:active {
            transform: scale(0.96);
        }
    </style>
</head>
<body class="min-h-screen pb-24 overflow-x-hidden">

    <!-- ওপরের গোল্ড ও টিল স্কাইলাইট বিম -->
    <div class="beam-strip w-full"></div>

    <!-- বাম পাশের 3D Orbital Sculpture Wing -->
    <aside aria-hidden="true" class="hidden xl:flex fixed left-0 top-20 bottom-0 w-48 flex-col items-center justify-between py-12 pointer-events-none z-10 scene-3d">
        <div class="w-[1px] h-16 bg-gradient-to-b from-transparent via-[#9e763e]/70 to-[#2c6461]/60"></div>
        <div class="flex flex-col items-center gap-8">
            <div class="orbital-3d">
                <div class="orbital-ring r1"></div>
                <div class="orbital-ring r2"></div>
                <div class="orbital-ring r3"></div>
                <div class="orbital-core"></div>
            </div>
            <p class="vertical-label text-[9px] uppercase tracking-[0.35em] text-[#1f2f2d] font-bold">
                Club Studio • 3D
            </p>
        </div>
        <div class="w-[1px] h-16 bg-gradient-to-t from-transparent via-[#9e763e]/70 to-[#2c6461]/60"></div>
    </aside>

    <!-- ডান পাশের 3D Floating Glass Monolith Wing -->
    <aside aria-hidden="true" class="hidden xl:flex fixed right-0 top-20 bottom-0 w-48 flex-col items-center justify-between py-12 pointer-events-none z-10 scene-3d">
        <div class="w-[1px] h-16 bg-gradient-to-b from-transparent via-[#2c6461]/60 to-[#9e763e]/70"></div>
        <div class="flex flex-col items-center gap-10">
            <p class="vertical-label text-[9px] uppercase tracking-[0.35em] text-[#5e411a] font-bold">
                Organizer Desk • 2026
            </p>
            <div class="monolith-3d">
                <div class="monolith-face f-front"></div>
                <div class="monolith-face f-back"></div>
                <div class="monolith-face f-right"></div>
                <div class="monolith-face f-left"></div>
                <div class="monolith-face f-top"></div>
                <div class="monolith-face f-bottom"></div>
            </div>
        </div>
        <div class="w-[1px] h-16 bg-gradient-to-t from-transparent via-[#2c6461]/60 to-[#9e763e]/70"></div>
    </aside>

    <!-- ক্লিন ফ্লোটিং পিল হেডার -->
    <header class="sticky top-0 z-40 px-6 md:px-10 py-3.5 bg-[#8ca39d]/88 backdrop-blur-md border-b border-[#6f8680]">
        <div class="w-full flex items-center justify-between gap-4">
            <div class="pill-glass px-4 py-1.5 rounded-full flex items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full bg-[#2c6461] ring-2 ring-[#9e763e]/50"></span>
                <span class="font-pavilion text-xl font-bold tracking-wide text-[#1a2423]">ExhibitionFlow</span>
                <span class="text-[9px] uppercase tracking-[0.22em] text-[#8a622d] font-bold border-l border-[#c3d1cd] pl-2.5 hidden sm:inline">Organizer</span>
            </div>

            <div class="hidden md:flex pill-glass px-5 py-1.5 rounded-full items-center gap-3 text-xs">
                <span class="font-semibold text-[#1a2423] truncate max-w-[200px]"><?= htmlspecialchars($clubName) ?></span>
                <span class="text-[#2c5c59] bg-[#e0ecea] px-2.5 py-0.5 rounded-full font-semibold text-[11px]">
                    <?= $approvedHalls ?> / <?= $totalExhibitions ?> Approved
                </span>
            </div>

            <div class="flex items-center gap-2.5 text-xs font-semibold">
                <a href="../index.php" class="pill-glass hover:bg-[#e8f1f0] text-[#2c5c59] px-4 py-2 rounded-full transition">
                    All Halls ↗
                </a>
                <a href="../logout.php" class="bg-[#1a2423] hover:bg-[#2c6461] text-white px-4 py-2 rounded-full transition shadow-sm">
                    Logout
                </a>
            </div>
        </div>
    </header>

    <!-- মেইন কন্টেন্ট -->
    <main id="overview" class="max-w-7xl mx-auto px-6 md:px-10 pt-10 space-y-10 relative z-20">

        <!-- হিরো সেকশন (ঘূর্ণায়মান 3D গোল রিংসহ) -->
        <section class="pavilion-card rounded-3xl p-7 md:p-9 relative overflow-hidden flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="hero-orbit-wrap pointer-events-none absolute -right-10 -top-14">
                <div class="hero-orbit-3d">
                    <div class="hero-ring hr1"></div>
                    <div class="hero-ring hr2"></div>
                    <div class="hero-ring hr3"></div>
                    <div class="hero-core"></div>
                </div>
            </div>

            <div class="relative z-10">
                <p class="text-[10px] uppercase tracking-[0.28em] text-[#2c6461] font-bold mb-2">Club & Organizer Studio</p>
                <h1 class="font-pavilion text-4xl md:text-5xl font-bold text-[#1a2423] leading-tight">
                    Welcome, <span class="italic text-[#8a622d]"><?= htmlspecialchars($clubName) ?></span>
                </h1>
                <p class="text-sm text-[#4f6360] mt-2 max-w-xl">
                    Book 3D museum wings for your club exhibitions, shortlist artist submissions, and share live gallery links with your audience.
                </p>
            </div>

            <div class="relative z-10 flex items-center gap-3">
                <a href="#submissions" class="bg-[#e8f1f0] hover:bg-[#d5e5e3] border border-[#b0c4c0] text-[#24524f] text-xs font-bold uppercase tracking-wider px-5 py-3 rounded-full transition">
                    Artworks (<?= count($submissions) ?>)
                </a>
                <a href="#request-hall" class="bg-[#2c6461] hover:bg-[#1f4c4a] text-white text-xs font-bold uppercase tracking-wider px-6 py-3 rounded-full shadow-md transition">
                    + Book 3D Hall
                </a>
            </div>
        </section>

        <?php if ($flash || isset($_GET['requested'])): ?>
            <div class="<?= $flashType === 'error' ? 'bg-rose-50 border-rose-200 text-rose-700' : 'bg-[#e8f1f0] border-[#2c6461]/40 text-[#1f4c4a]' ?> border px-5 py-3 rounded-2xl text-sm font-medium flex items-center gap-2.5 shadow-sm">
                <span class="w-2.5 h-2.5 rounded-full <?= $flashType === 'error' ? 'bg-rose-500' : 'bg-[#2f5e42]' ?>"></span>
                <?= $flash ? htmlspecialchars($flash) : 'Your 3D hall booking request has been sent! Waiting for Super Admin approval.' ?>
            </div>
        <?php endif; ?>

        <!-- ৪টি KPI কার্ড -->
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="pavilion-card rounded-2xl p-5 border-t-4 border-t-[#9e763e]">
                <p class="text-[10px] uppercase tracking-[0.2em] text-[#556966] font-semibold">Pending Requests</p>
                <div class="flex items-end justify-between mt-3">
                    <p class="font-pavilion text-4xl font-bold text-[#8a622d]"><?= $pendingHalls ?></p>
                    <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-[#f8f3eb] text-[#8a622d] border border-[#e3d2b6]">Review</span>
                </div>
            </div>

            <div class="pavilion-card rounded-2xl p-5 border-t-4 border-t-[#2c6461]">
                <p class="text-[10px] uppercase tracking-[0.2em] text-[#556966] font-semibold">Live Exhibitions</p>
                <div class="flex items-end justify-between mt-3">
                    <p class="font-pavilion text-4xl font-bold text-[#2c6461]"><?= $approvedHalls ?></p>
                    <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-[#e8f1f0] text-[#24524f] border border-[#b7d1ce]">Approved</span>
                </div>
            </div>

            <div class="pavilion-card rounded-2xl p-5 border-t-4 border-t-[#2f5e42]">
                <p class="text-[10px] uppercase tracking-[0.2em] text-[#556966] font-semibold">Total Bookings</p>
                <div class="flex items-end justify-between mt-3">
                    <p class="font-pavilion text-4xl font-bold text-[#1a2423]"><?= $totalExhibitions ?></p>
                    <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-[#eaf2ec] text-[#2f5e42] border border-[#b9d4c2]">My Club</span>
                </div>
            </div>

            <div class="pavilion-card rounded-2xl p-5 border-t-4 border-t-[#475569]">
                <p class="text-[10px] uppercase tracking-[0.2em] text-[#556966] font-semibold">Shortlisted Art</p>
                <div class="flex items-end justify-between mt-3">
                    <p class="font-pavilion text-4xl font-bold text-[#334155]"><?= $totalArtworks ?></p>
                    <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200">On Wall</span>
                </div>
            </div>
        </section>

        <!-- আমার এক্সিবিশন কার্ড গ্রিড -->
        <section id="exhibitions">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 mb-6">
                <div>
                    <h2 class="font-pavilion text-3xl font-bold text-[#1a2423]">My Club Exhibitions</h2>
                    <p class="text-xs text-[#243330] mt-1">Track approval status, wall occupancy, and launch your 3D spaces.</p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <input type="text" id="searchInput" oninput="applyFilters()" placeholder="Search my exhibitions..."
                           class="bg-white border border-[#b5c4c0] rounded-full px-4 py-1.5 text-xs text-[#1a2423] placeholder-[#798c89] focus:outline-none focus:border-[#2c6461] w-48 sm:w-56 shadow-sm">

                    <div class="inline-flex bg-white p-1 rounded-full border border-[#c3d1cd] text-xs font-semibold shadow-sm">
                        <button onclick="setStatus('ALL', this)" class="f-btn px-3.5 py-1.5 rounded-full bg-[#2c6461] text-white transition">All</button>
                        <button onclick="setStatus('PENDING', this)" class="f-btn px-3.5 py-1.5 rounded-full text-[#4f6360] hover:text-[#1a2423] transition">Pending</button>
                        <button onclick="setStatus('APPROVED', this)" class="f-btn px-3.5 py-1.5 rounded-full text-[#4f6360] hover:text-[#1a2423] transition">Approved</button>
                        <button onclick="setStatus('REJECTED', this)" class="f-btn px-3.5 py-1.5 rounded-full text-[#4f6360] hover:text-[#1a2423] transition">Rejected</button>
                    </div>
                </div>
            </div>

            <?php if (empty($exhibitions)): ?>
                <div class="pavilion-card rounded-3xl p-10 text-center">
                    <p class="font-pavilion text-2xl font-bold text-[#1a2423]">No Exhibitions Yet</p>
                    <p class="text-xs text-[#556966] mt-1">Request your first 3D gallery hall below to start collecting artworks.</p>
                    <a href="#request-hall" class="inline-block mt-4 bg-[#2c6461] text-white text-xs font-bold px-5 py-2.5 rounded-full">+ Book First Hall</a>
                </div>
            <?php else: ?>
                <div class="grid sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5" id="cardsGrid">
                    <?php foreach ($exhibitions as $ex):
                        $hType = $ex['hall_type'] ?? 'hall1';
                        $meta = $hallMeta[$hType] ?? $hallMeta['hall1'];
                        $status = $ex['approval_status'] ?? 'PENDING';
                        $filled = (int)($ex['shortlisted_count'] ?? 0);
                        $pct = min(100, round(($filled / $meta['slots']) * 100));
                        $bannerImg = !empty($ex['cover_image']) ? '../' . htmlspecialchars($ex['cover_image']) : $meta['image'];
                        $exCode = 'EX-' . str_pad((string)$ex['id'], 4, '0', STR_PAD_LEFT);
                        $searchText = strtolower($ex['title'] ?? '');
                        $publicUrl = '../gallery/' . $meta['file'] . '?exhibition_id=' . $ex['id'];
                    ?>
                        <article data-status="<?= $status ?>" data-search="<?= htmlspecialchars($searchText) ?>" class="pavilion-card hall-thumb-card group rounded-2xl overflow-hidden flex flex-col justify-between transition duration-300 <?= $status === 'PENDING' ? 'border-[#9e763e] ring-1 ring-[#9e763e]/40' : 'hover:border-[#9e763e]' ?>">
                            
                            <div class="h-32 relative overflow-hidden border-b border-[#c3d1cd] bg-[#c3d1cd]">
                                <img src="<?= $bannerImg ?>" onerror="this.onerror=null;this.src='<?= $meta['fallback'] ?>';" alt="<?= htmlspecialchars($meta['label']) ?>" class="w-full h-full object-cover">
                                <div class="absolute inset-0 bg-gradient-to-t from-[#16201f]/80 via-[#16201f]/20 to-transparent"></div>

                                <div class="absolute top-2.5 left-2.5 right-2.5 flex items-center justify-between gap-1.5">
                                    <span class="text-[9px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full border backdrop-blur-sm <?= $meta['badge'] ?>">
                                        <?= $meta['label'] ?>
                                    </span>
                                    <span class="text-[9px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full 
                                        <?= $status === 'PENDING' ? 'bg-[#d4b483] text-[#1a2423]' : ($status === 'APPROVED' ? 'bg-[#2c6461] text-white' : 'bg-rose-600 text-white') ?>">
                                        <?= $status ?>
                                    </span>
                                </div>

                                <div class="absolute bottom-2 left-3 right-3 flex items-center justify-between text-[10px] text-white/95">
                                    <span><?= (int)($ex['total_subs'] ?? 0) ?> Submitted</span>
                                    <span class="font-mono text-[9px] bg-[#1a2423]/55 backdrop-blur px-1.5 py-0.5 rounded"><?= $exCode ?></span>
                                </div>
                            </div>

                            <div class="p-4 flex-1 flex flex-col justify-between gap-4">
                                <div>
                                    <h3 class="font-pavilion text-xl font-bold text-[#1a2423] group-hover:text-[#2c6461] transition truncate" title="<?= htmlspecialchars($ex['title']) ?>"><?= htmlspecialchars($ex['title']) ?></h3>
                                    <p class="text-[11px] text-[#556966] mt-1 line-clamp-2 leading-relaxed">
                                        <?= htmlspecialchars($ex['description'] ?: 'No curatorial statement added yet.') ?>
                                    </p>

                                    <div class="mt-4">
                                        <div class="flex justify-between text-[10px] mb-1">
                                            <span class="text-[#556966]">Wall Occupancy</span>
                                            <span class="text-[#1a2423] font-bold"><?= $filled ?> / <?= $meta['slots'] ?></span>
                                        </div>
                                        <div class="w-full h-1.5 bg-[#dce5e3] rounded-full overflow-hidden">
                                            <div class="h-full <?= $meta['bar'] ?> rounded-full transition-all duration-500" style="width: <?= $pct ?>%"></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-[#e1eae8] space-y-2">
                                    <a href="<?= $publicUrl ?>" target="_blank"
                                       class="flex items-center justify-center gap-2 bg-[#1a2423] hover:bg-[#2c6461] text-white text-xs font-semibold py-2 rounded-xl transition">
                                        <span>Enter 3D Hall</span>
                                        <span>→</span>
                                    </a>
                                    <button type="button" onclick="copyShareLink('<?= htmlspecialchars($publicUrl) ?>', this)"
                                            class="w-full bg-[#e8f1f0] hover:bg-[#d5e5e3] text-[#24524f] border border-[#b0c9c6] text-xs font-semibold py-1.5 rounded-xl transition">
                                        Copy Gallery Link
                                    </button>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- আর্টওয়ার্ক সাবমিশন কিউরেশন (Shortlist / Reject) -->
        <section id="submissions" class="pavilion-card rounded-3xl p-6 md:p-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-5">
                <div>
                    <p class="text-[10px] uppercase tracking-[0.25em] text-[#2c6461] font-bold">Artwork Curation</p>
                    <h2 class="font-pavilion text-3xl font-bold text-[#1a2423] mt-1">Submitted Artworks Queue</h2>
                </div>
                <span class="text-xs text-[#556966]">Shortlisted items appear automatically inside your 3D hall</span>
            </div>

            <?php if (empty($submissions)): ?>
                <div class="bg-[#f3f6f5] border border-dashed border-[#b5c4c0] rounded-2xl p-8 text-center text-sm text-[#556966]">
                    No artworks have been submitted to your exhibitions yet.
                </div>
            <?php else: ?>
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <?php foreach ($submissions as $sub):
                        $sStatus = $sub['status'] ?? 'PENDING';
                    ?>
                        <div class="bg-white border border-[#c3d1cd] rounded-2xl overflow-hidden flex flex-col justify-between shadow-sm">
                            <div class="h-32 bg-[#dce5e3] relative overflow-hidden">
                                <?php if (!empty($sub['image_url'])): ?>
                                    <img src="../<?= htmlspecialchars($sub['image_url']) ?>" alt="" class="w-full h-full object-cover">
                                <?php endif; ?>
                                <span class="absolute top-2 right-2 text-[9px] font-bold uppercase px-2 py-0.5 rounded-full 
                                    <?= $sStatus === 'SHORTLISTED' ? 'bg-[#2c6461] text-white' : ($sStatus === 'PENDING' ? 'bg-[#d4b483] text-[#1a2423]' : 'bg-rose-600 text-white') ?>">
                                    <?= $sStatus ?>
                                </span>
                            </div>
                            <div class="p-3.5 space-y-2">
                                <div>
                                    <h4 class="font-semibold text-sm text-[#1a2423] truncate"><?= htmlspecialchars($sub['title'] ?? 'Untitled') ?></h4>
                                    <p class="text-[11px] text-[#556966] truncate"><?= htmlspecialchars($sub['exhibition_title']) ?></p>
                                </div>
                                <div class="flex gap-1.5 pt-2 border-t border-[#e8f1f0]">
                                    <?php if ($sStatus !== 'SHORTLISTED'): ?>
                                        <form method="POST" class="flex-1">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                            <input type="hidden" name="submission_id" value="<?= $sub['id'] ?>">
                                            <input type="hidden" name="status" value="SHORTLISTED">
                                            <button name="update_submission" class="w-full bg-[#e8f1f0] hover:bg-[#2c6461] text-[#24524f] hover:text-white border border-[#b0c9c6] text-[11px] font-semibold py-1.5 rounded-lg transition">
                                                ✓ Shortlist
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($sStatus !== 'REJECTED'): ?>
                                        <form method="POST" class="flex-1">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                            <input type="hidden" name="submission_id" value="<?= $sub['id'] ?>">
                                            <input type="hidden" name="status" value="REJECTED">
                                            <button name="update_submission" class="w-full bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-[11px] font-semibold py-1.5 rounded-lg transition">
                                                ✕ Reject
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- জাজ ম্যানেজমেন্ট (অর্গানাইজার জাজ তৈরি করবেন ও এক্সিবিশনে অ্যাসাইন করবেন) -->
        <section id="judges" class="pavilion-card rounded-3xl p-6 md:p-8 space-y-6">
            <div>
                <p class="text-[10px] uppercase tracking-[0.25em] text-[#2c6461] font-bold">Jury Panel</p>
                <h2 class="font-pavilion text-3xl font-bold text-[#1a2423] mt-1">Assign & Create Judges</h2>
                <p class="text-xs text-[#556966] mt-1">Create a Judge account with email & password, then assign one or multiple judges to each exhibition.</p>
            </div>

            <!-- ১. নতুন জাজ তৈরি করার ফর্ম -->
            <form method="POST" class="grid md:grid-cols-4 gap-3">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="text" name="judge_name" required placeholder="Judge Full Name"
                       class="bg-[#f3f6f5] border border-[#b5c4c0] rounded-xl px-4 py-2.5 text-sm text-[#1a2423] focus:outline-none focus:border-[#2c6461]">
                <input type="email" name="judge_email" required placeholder="Judge Email (e.g. judge@club.com)"
                       class="bg-[#f3f6f5] border border-[#b5c4c0] rounded-xl px-4 py-2.5 text-sm text-[#1a2423] focus:outline-none focus:border-[#2c6461]">
                <input type="text" name="judge_password" required minlength="6" placeholder="Password (min 6 chars)"
                       class="bg-[#f3f6f5] border border-[#b5c4c0] rounded-xl px-4 py-2.5 text-sm text-[#1a2423] focus:outline-none focus:border-[#2c6461]">
                <button type="submit" name="create_judge"
                        class="bg-[#2c6461] hover:bg-[#1f4c4a] text-white font-bold rounded-xl px-5 py-2.5 text-sm transition shadow-sm">
                    + Create Judge ID
                </button>
            </form>

            <!-- তৈরি করা সব জাজের তালিকা -->
            <?php if (!empty($judges)): ?>
                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3 pt-2 border-t border-[#e1eae8]">
                    <?php foreach ($judges as $j): ?>
                        <div class="bg-[#f6f9f8] border border-[#c3d1cd] rounded-2xl p-3.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-semibold text-sm text-[#1a2423] truncate"><?= htmlspecialchars($j['name']) ?></p>
                                <p class="text-[11px] text-[#556966] truncate"><?= htmlspecialchars($j['email']) ?></p>
                            </div>
                            <span class="text-[9px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-[#e8f1f0] text-[#2c6461] border border-[#b0c9c6]">
                                Judge
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- ২. নির্দিষ্ট এক্সিবিশনে জাজ অ্যাসাইন করার ফর্ম -->
            <div class="pt-5 border-t border-[#e1eae8] space-y-4">
                <h3 class="font-pavilion text-2xl font-bold text-[#1a2423]">Assign Judge to an Exhibition</h3>
                <form method="POST" class="grid md:grid-cols-3 gap-3">
                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                    <select name="exhibition_id" required
                            class="bg-[#f3f6f5] border border-[#b5c4c0] rounded-xl px-4 py-2.5 text-sm text-[#1a2423] focus:outline-none focus:border-[#2c6461]">
                        <option value="">Select Exhibition...</option>
                        <?php foreach ($exhibitions as $ex): ?>
                            <option value="<?= $ex['id'] ?>"><?= htmlspecialchars($ex['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="judge_id" required
                            class="bg-[#f3f6f5] border border-[#b5c4c0] rounded-xl px-4 py-2.5 text-sm text-[#1a2423] focus:outline-none focus:border-[#2c6461]">
                        <option value="">Select Judge...</option>
                        <?php foreach ($judges as $j): ?>
                            <option value="<?= $j['id'] ?>"><?= htmlspecialchars($j['name']) ?> (<?= htmlspecialchars($j['email']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" name="assign_judge"
                            class="bg-[#1a2423] hover:bg-[#2c6461] text-white font-bold rounded-xl px-5 py-2.5 text-sm transition shadow-sm">
                        + Assign to Exhibition
                    </button>
                </form>

                <!-- কোন এক্সিবিশনে কোন জাজ অ্যাসাইন আছেন -->
                <?php if (!empty($assignedJudges)): ?>
                    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3 pt-2">
                        <?php foreach ($assignedJudges as $aj): ?>
                            <div class="bg-white border border-[#c3d1cd] rounded-2xl p-3.5 flex items-center justify-between gap-2 shadow-sm">
                                <div class="min-w-0">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-[#2c6461] truncate"><?= htmlspecialchars($aj['exhibition_title']) ?></p>
                                    <p class="font-semibold text-sm text-[#1a2423] truncate"><?= htmlspecialchars($aj['judge_name']) ?></p>
                                </div>
                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                    <input type="hidden" name="ej_id" value="<?= $aj['ej_id'] ?>">
                                    <button type="submit" name="remove_judge"
                                            class="text-[11px] font-bold text-rose-600 hover:bg-rose-50 px-2.5 py-1 rounded-lg transition">
                                        Remove
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- নতুন ৩ডি হল বুকিং রিকোয়েস্ট ফর্ম -->
        <section id="request-hall" class="pavilion-card rounded-3xl p-6 md:p-8">
            <div class="mb-5">
                <p class="text-[10px] uppercase tracking-[0.25em] text-[#2c6461] font-bold">Reserve A Wing</p>
                <h2 class="font-pavilion text-3xl font-bold text-[#1a2423] mt-1">Request a New 3D Exhibition Hall</h2>
            </div>
            <form method="POST" class="grid md:grid-cols-3 gap-4">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="text" name="title" required placeholder="Exhibition Title (e.g. Dhaka Monochrome 2026)"
                       class="bg-[#f3f6f5] border border-[#b5c4c0] rounded-xl px-4 py-3 text-sm text-[#1a2423] placeholder-[#798c89] focus:outline-none focus:border-[#2c6461]">
                <select name="hall_type"
                        class="bg-[#f3f6f5] border border-[#b5c4c0] rounded-xl px-4 py-3 text-sm text-[#1a2423] focus:outline-none focus:border-[#2c6461]">
                    <option value="hall1">Hall 1 — Grand Hall (52 Slots)</option>
                    <option value="hall2">Hall 2 — Noir Contemporary (30 Slots)</option>
                    <option value="hall3">Hall 3 — Celestial Botanical Pavilion (100 Slots)</option>
                </select>
                <button type="submit" name="request_hall"
                        class="bg-[#2c6461] hover:bg-[#1f4c4a] text-white font-bold rounded-xl px-6 py-3 text-sm transition shadow-sm">
                    + Submit Booking Request
                </button>
                <textarea name="description" rows="2" placeholder="Describe your exhibition theme, dates, or curatorial note..."
                          class="md:col-span-3 bg-[#f3f6f5] border border-[#b5c4c0] rounded-xl px-4 py-3 text-sm text-[#1a2423] placeholder-[#798c89] focus:outline-none focus:border-[#2c6461]"></textarea>
            </form>
        </section>

    </main>

    <!-- ভাসমান Quick Jump ডক -->
    <div class="fixed bottom-5 left-1/2 -translate-x-1/2 z-40">
        <div class="pill-glass flex items-center gap-1 px-2 py-1.5 rounded-full text-xs font-semibold">
            <span class="hidden sm:inline text-[9px] uppercase tracking-[0.2em] text-[#556966] px-2.5">Quick Jump</span>
            <a href="#overview" class="px-3.5 py-1.5 rounded-full hover:bg-[#e8f1f0] text-[#1a2423] transition">Studio</a>
            <a href="#exhibitions" class="px-3.5 py-1.5 rounded-full hover:bg-[#e8f1f0] text-[#1a2423] transition">Exhibitions</a>
            <a href="#submissions" class="px-3.5 py-1.5 rounded-full hover:bg-[#e8f1f0] text-[#1a2423] transition">Artworks</a>
            <a href="#judges" class="px-3.5 py-1.5 rounded-full hover:bg-[#e8f1f0] text-[#1a2423] transition">Judges</a>
            <a href="#request-hall" class="px-4 py-1.5 rounded-full bg-[#2c6461] hover:bg-[#1f4c4a] text-white transition ml-1">+ Book Hall</a>
        </div>
    </div>

    <script>
        let currentStatus = 'ALL';

        function setStatus(status, btn) {
            currentStatus = status;
            document.querySelectorAll('.f-btn').forEach(b => {
                b.classList.remove('bg-[#2c6461]', 'text-white');
                b.classList.add('text-[#4f6360]');
            });
            btn.classList.add('bg-[#2c6461]', 'text-white');
            btn.classList.remove('text-[#4f6360]');
            applyFilters();
        }

        function applyFilters() {
            const q = (document.getElementById('searchInput').value || '').toLowerCase().trim();
            document.querySelectorAll('#cardsGrid article').forEach(card => {
                const matchStatus = (currentStatus === 'ALL' || card.dataset.status === currentStatus);
                const matchText = !q || (card.dataset.search || '').includes(q);
                card.style.display = (matchStatus && matchText) ? 'flex' : 'none';
            });
        }

        function copyShareLink(relativePath, btn) {
            const fullUrl = new URL(relativePath, window.location.href).href;
            navigator.clipboard.writeText(fullUrl).then(() => {
                const orig = btn.innerText;
                btn.innerText = '✓ Link Copied!';
                setTimeout(() => btn.innerText = orig, 1800);
            });
        }

        /* === Real-Time 3D Tilt + Specular Light Tracking === */
        (function init3DCards() {
            const selector = '.pavilion-card, .hall-thumb-card';
            const cards = document.querySelectorAll(selector);

            cards.forEach((card, idx) => {
                if (!card.closest('#request-hall') && !card.closest('#judges') && !card.closest('#submissions')) {
                    card.classList.add('card-3d-interactive');
                }
                card.classList.add('reveal-item');
                card.style.animationDelay = Math.min(idx * 55, 450) + 'ms';

                if (card.classList.contains('card-3d-interactive')) {
                    const maxTilt = card.tagName === 'ARTICLE' ? 7 : 4.5;

                    card.addEventListener('mousemove', (e) => {
                        const rect = card.getBoundingClientRect();
                        const x = e.clientX - rect.left;
                        const y = e.clientY - rect.top;
                        const centerX = rect.width / 2;
                        const centerY = rect.height / 2;

                        const rotateX = ((y - centerY) / centerY) * -maxTilt;
                        const rotateY = ((x - centerX) / centerX) * maxTilt;

                        card.style.setProperty('--mouse-x', `${x}px`);
                        card.style.setProperty('--mouse-y', `${y}px`);
                        card.style.transform = `perspective(950px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) scale3d(1.018, 1.018, 1.018)`;
                    });

                    card.addEventListener('mouseleave', () => {
                        card.style.transform = 'perspective(950px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)';
                    });
                }
            });
        })();
    </script>
</body>
</html>