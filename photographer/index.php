<?php
// photographer/index.php
require_once '../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$userRole = strtoupper(trim($_SESSION['user']['role'] ?? ''));

if (!isset($_SESSION['user'])) {
    header("Location: ../login.php");
    exit;
}

if ($userRole !== 'PHOTOGRAPHER') {
    // সাধারণ USER বা অন্য কেউ হলে শুধু Active Exhibitions পেজে পাঠিয়ে দেবে
    header("Location: ../index.php#exhibitions");
    exit;
}

$userId = (int)$_SESSION['user']['id'];
$userName = $_SESSION['user']['name'] ?? 'Artist';
$msg = '';
$error = '';

// চলমান এক্সিবিশন ও ক্যাটাগরি লোড
$exhibitions = $pdo->query("SELECT * FROM exhibitions ORDER BY id DESC")->fetchAll();
$categories  = $pdo->query("
    SELECT c.*, e.title AS ex_title
    FROM categories c
    JOIN exhibitions e ON c.exhibition_id = e.id
    ORDER BY c.id DESC
")->fetchAll();

// ছবি সাবমিশন হ্যান্ডলিং
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['photo'])) {
    $title        = trim($_POST['title'] ?? '');
    $caption      = trim($_POST['caption'] ?? '');
    $exhibitionId = (int)($_POST['exhibition_id'] ?? 0);
    $categoryId   = (int)($_POST['category_id'] ?? 0);
    $file         = $_FILES['photo'];

    if ($title === '' || $exhibitionId <= 0 || $categoryId <= 0) {
        $error = "দয়া করে সব প্রয়োজনীয় ঘর পূরণ করুন।";
    } elseif ($file['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            $error = "শুধু JPG, PNG, অথবা WEBP ছবি আপলোড করা যাবে।";
        } else {
            // SHA-256 ডুপ্লিকেট চেক
            $fileHash = hash_file('sha256', $file['tmp_name']);
            $dup = $pdo->prepare("SELECT id FROM submissions WHERE file_hash = ? AND exhibition_id = ?");
            $dup->execute([$fileHash, $exhibitionId]);

            if ($dup->fetch()) {
                $error = "এই ছবিটি ইতিমধ্যে এই এক্সিবিশনে জমা দেওয়া হয়েছে (Duplicate Detected)!";
            } else {
                // EXIF ডেটা রিডিং (JPG/JPEG হলে)
                $camera   = 'Unknown';
                $settings = 'N/A';
                if (in_array($ext, ['jpg', 'jpeg']) && function_exists('exif_read_data')) {
                    $exif = @exif_read_data($file['tmp_name']);
                    if ($exif) {
                        $make     = $exif['Make'] ?? '';
                        $model    = $exif['Model'] ?? '';
                        $camera   = trim("$make $model") ?: 'Unknown';
                        $iso      = isset($exif['ISOSpeedRatings'])
                            ? 'ISO ' . (is_array($exif['ISOSpeedRatings']) ? $exif['ISOSpeedRatings'][0] : $exif['ISOSpeedRatings'])
                            : '';
                        $shutter  = $exif['ExposureTime'] ?? '';
                        $aperture = $exif['COMPUTED']['ApertureFNumber'] ?? '';
                        $settings = trim("$aperture $shutter $iso") ?: 'N/A';
                    }
                }

                // ফাইল সেভ
                $uploadDir = '../uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $newFileName = uniqid('img_') . '.' . $ext;
                $targetPath  = $uploadDir . $newFileName;
                $dbImageUrl  = 'uploads/' . $newFileName;

                if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                    $stmt = $pdo->prepare("
                        INSERT INTO submissions
                            (user_id, exhibition_id, category_id, title, caption, image_url, file_hash, exif_camera, exif_settings, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'PENDING')
                    ");
                    $stmt->execute([$userId, $exhibitionId, $categoryId, $title, $caption, $dbImageUrl, $fileHash, $camera, $settings]);
                    $msg = "অভিনন্দন! আপনার ছবি সফলভাবে জমা হয়েছে (স্ট্যাটাস: PENDING)।";
                } else {
                    $error = "ফাইল আপলোড করতে সমস্যা হয়েছে।";
                }
            }
        }
    } else {
        $error = "একটি সঠিক ছবি সিলেক্ট করুন।";
    }
}

// ইউজারের নিজের সাবমিশনগুলো
$mySubs = $pdo->prepare("
    SELECT s.*, c.name AS cat_name, e.title AS ex_title
    FROM submissions s
    JOIN categories c ON s.category_id = c.id
    JOIN exhibitions e ON s.exhibition_id = e.id
    WHERE s.user_id = ?
    ORDER BY s.id DESC
");
$mySubs->execute([$userId]);
$submissions = $mySubs->fetchAll();

// স্ট্যাটাস কাউন্ট
$pendingCount     = 0;
$shortlistedCount = 0;
$rejectedCount    = 0;
foreach ($submissions as $item) {
    $st = strtoupper($item['status'] ?? '');
    if ($st === 'SHORTLISTED') {
        $shortlistedCount++;
    } elseif ($st === 'REJECTED') {
        $rejectedCount++;
    } else {
        $pendingCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artist Studio — ExhibitionFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,400;1,600&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Space Grotesk', sans-serif;
            background: #080b0b;
            color: #f4f1ea;
            overflow-x: hidden;
        }
        .font-serif-lux { font-family: 'Cormorant Garamond', serif; }

        /* === পুরো স্ক্রিনজুড়ে ইউনিফাইড 3D অবসিডিয়ান ব্যাকগ্রাউন্ড === */
        #unified-3d-bg {
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            perspective: 1200px;
            overflow: hidden;
            background:
                radial-gradient(ellipse 60% 50% at 22% 20%, rgba(212, 175, 115, 0.14) 0%, transparent 60%),
                radial-gradient(ellipse 55% 55% at 80% 70%, rgba(44, 130, 125, 0.18) 0%, transparent 60%),
                linear-gradient(155deg, #0b0f0f 0%, #070a0a 50%, #0a1010 100%);
        }

        .global-grid-3d {
            position: absolute;
            left: -25%;
            right: -25%;
            bottom: -12%;
            height: 55vh;
            background-image:
                linear-gradient(rgba(212, 175, 115, 0.085) 1px, transparent 1px),
                linear-gradient(90deg, rgba(212, 175, 115, 0.085) 1px, transparent 1px);
            background-size: 56px 56px;
            transform: rotateX(72deg);
            transform-origin: center top;
            -webkit-mask-image: linear-gradient(to bottom, transparent 0%, rgba(0,0,0,0.85) 45%, transparent 100%);
            mask-image: linear-gradient(to bottom, transparent 0%, rgba(0,0,0,0.85) 45%, transparent 100%);
            animation: globalGridMove 14s linear infinite;
        }
        @keyframes globalGridMove {
            0%   { background-position: 0 0; }
            100% { background-position: 0 56px; }
        }

        .global-orbit {
            position: absolute;
            top: 46%; left: 50%;
            width: 820px; height: 820px;
            margin: -410px 0 0 -410px;
            transform-style: preserve-3d;
            animation: globalOrbitSpin 42s linear infinite;
            opacity: 0.25;
        }
        .g-ring {
            position: absolute;
            inset: 0;
            border-radius: 9999px;
            border: 1px solid rgba(212, 175, 115, 0.5);
        }
        .g-ring.r1 { transform: rotateX(68deg) rotateY(15deg); }
        .g-ring.r2 { inset: 80px; transform: rotateY(70deg) rotateX(18deg); border-color: rgba(78, 168, 162, 0.48); border-style: dashed; }
        .g-ring.r3 { inset: 170px; transform: rotateX(36deg) rotateY(-40deg); border-color: rgba(255, 255, 255, 0.2); }
        @keyframes globalOrbitSpin {
            0%   { transform: rotateX(16deg) rotateY(0deg); }
            100% { transform: rotateX(16deg) rotateY(360deg); }
        }

        /* === Glass Panel & Artwork Cards (কোনো মাউস গ্লো নেই) === */
        .glass-panel {
            background: rgba(14, 19, 19, 0.78);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(212, 175, 115, 0.22);
            box-shadow: 0 28px 55px -20px rgba(0, 0, 0, 0.85);
            transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.25s ease;
        }
        .glass-panel:hover {
            border-color: rgba(212, 175, 115, 0.45);
        }

        .input-lux {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(244, 241, 234, 0.16);
            color: #f4f1ea;
            border-radius: 12px;
            padding: 10px 14px;
            transition: border-color 0.25s ease, background 0.25s ease;
        }
        .input-lux:focus {
            outline: none;
            border-color: #d4af73;
            background: rgba(212, 175, 115, 0.06);
        }
        .input-lux option { background: #0e1313; color: #f4f1ea; }

        .btn-gold {
            background: linear-gradient(135deg, #d4af73 0%, #b88e4f 100%);
            color: #0a0c0c;
            box-shadow: 0 12px 28px -10px rgba(212, 175, 115, 0.5);
            transition: filter 0.2s ease, transform 0.15s ease;
        }
        .btn-gold:hover { filter: brightness(1.08); transform: translateY(-1px); }
        .btn-gold:active { transform: scale(0.98); }

        .beam-strip {
            height: 3px;
            background: linear-gradient(90deg, transparent, #d4af73, #2c827d, #d4af73, transparent);
            position: relative;
            z-index: 40;
        }
    </style>
    
</head>
<body class="min-h-screen pb-16 relative">

    <!-- ইউনিফাইড ফুল-স্ক্রিন 3D অবসিডিয়ান ব্যাকগ্রাউন্ড -->
    <div id="unified-3d-bg" aria-hidden="true">
        <div class="global-grid-3d"></div>
        <div class="global-orbit">
            <div class="g-ring r1"></div>
            <div class="g-ring r2"></div>
            <div class="g-ring r3"></div>
        </div>
    </div>

    <div class="beam-strip w-full"></div>

    <!-- টপ নেভিগেশন -->
    <header class="sticky top-0 z-40 px-6 md:px-10 py-4 bg-[#080b0b]/78 backdrop-blur-md border-b border-white/10">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-4">
            <a href="../index.php" class="flex items-center gap-3">
                <span class="w-2.5 h-2.5 rounded-full bg-[#d4af73] shadow-[0_0_12px_#d4af73]"></span>
                <span class="font-serif-lux text-2xl font-semibold tracking-wider text-[#f4f1ea]">ExhibitionFlow</span>
                <span class="hidden sm:inline text-[10px] uppercase tracking-[0.24em] text-[#d4af73] border-l border-white/15 pl-3">Artist Studio</span>
            </a>

            <div class="flex items-center gap-3 text-xs">
                <a href="../index.php#exhibitions" class="hidden sm:inline-block border border-white/15 hover:border-[#d4af73] text-white/80 hover:text-[#d4af73] px-4 py-2 rounded-full transition">
                    Active Halls
                </a>
                <span class="hidden md:inline text-white/55">Hi, <strong class="text-[#f4f1ea]"><?= htmlspecialchars($userName) ?></strong></span>
                <a href="../logout.php" class="btn-gold font-bold px-4 py-2 rounded-full text-[11px] uppercase tracking-wider">
                    Logout
                </a>
            </div>
        </div>
    </header>

    <!-- মেইন কন্টেন্ট -->
    <main class="max-w-7xl mx-auto px-6 md:px-10 pt-9 space-y-8 relative z-20">

        <!-- ওয়েলকাম ও স্ট্যাটাস KPI বার -->
        <section class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div class="glass-panel rounded-2xl p-5 sm:col-span-2 flex flex-col justify-center">
                <p class="text-[10px] uppercase tracking-[0.28em] text-[#d4af73] font-semibold">Photographer Workspace</p>
                <h1 class="font-serif-lux text-3xl sm:text-4xl font-semibold text-[#f4f1ea] mt-1">
                    Welcome, <span class="italic font-normal text-[#d4af73]"><?= htmlspecialchars($userName) ?></span>
                </h1>
                <p class="text-xs text-white/50 mt-1">Submit your finest frames with automatic EXIF & duplicate protection.</p>
            </div>

            <div class="glass-panel rounded-2xl p-5">
                <p class="text-[10px] uppercase tracking-[0.22em] text-white/50">Total Entries</p>
                <p class="font-serif-lux text-4xl font-bold text-[#f4f1ea] mt-1"><?= count($submissions) ?></p>
                <p class="text-[11px] text-amber-300/80 mt-0.5"><?= $pendingCount ?> Pending Review</p>
            </div>

            <div class="glass-panel rounded-2xl p-5">
                <p class="text-[10px] uppercase tracking-[0.22em] text-white/50">Shortlisted</p>
                <p class="font-serif-lux text-4xl font-bold text-[#8fd1cc] mt-1"><?= $shortlistedCount ?></p>
                <p class="text-[11px] text-white/45 mt-0.5"><?= $rejectedCount ?> Rejected</p>
            </div>
        </section>

        <!-- ফর্ম + সাবমিশন গ্যালারি -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-7 items-start">

            <!-- বাম পাশ: সাবমিশন ফর্ম -->
            <div class="glass-panel rounded-3xl p-6 space-y-5 lg:sticky lg:top-24">
                <div>
                    <p class="text-[10px] uppercase tracking-[0.26em] text-[#d4af73] font-semibold">New Entry</p>
                    <h2 class="font-serif-lux text-3xl font-semibold text-[#f4f1ea] mt-0.5">Submit Artwork</h2>
                </div>

                <?php if ($msg): ?>
                    <div class="border border-emerald-500/40 bg-emerald-500/10 text-emerald-200 px-4 py-3 rounded-xl text-xs">
                        ✓ <?= htmlspecialchars($msg) ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="border border-rose-500/40 bg-rose-500/10 text-rose-200 px-4 py-3 rounded-xl text-xs">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" class="space-y-4 text-sm">
                    <div>
                        <label class="block text-[10px] uppercase tracking-[0.22em] text-white/55 mb-1.5">Exhibition</label>
                        <select name="exhibition_id" required class="input-lux w-full text-xs">
                            <?php foreach ($exhibitions as $ex): ?>
                                <option value="<?= (int)$ex['id'] ?>"><?= htmlspecialchars($ex['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] uppercase tracking-[0.22em] text-white/55 mb-1.5">Category</label>
                        <select name="category_id" required class="input-lux w-full text-xs">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>">
                                    <?= htmlspecialchars($cat['name']) ?> (<?= htmlspecialchars($cat['ex_title']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] uppercase tracking-[0.22em] text-white/55 mb-1.5">Photo Title</label>
                        <input type="text" name="title" placeholder="e.g. Dusk over Buriganga" required class="input-lux w-full text-xs">
                    </div>

                    <div>
                        <label class="block text-[10px] uppercase tracking-[0.22em] text-white/55 mb-1.5">Caption / Story</label>
                        <textarea name="caption" rows="3" placeholder="Tell judges the story behind this frame..." class="input-lux w-full text-xs"></textarea>
                    </div>

                    <div>
                        <label class="block text-[10px] uppercase tracking-[0.22em] text-white/55 mb-1.5">Upload Photo (JPG / PNG / WEBP)</label>
                        <input type="file" name="photo" accept="image/*" required
                               class="w-full text-xs text-white/70 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#d4af73]/20 file:text-[#d4af73] hover:file:bg-[#d4af73]/30 cursor-pointer">
                    </div>

                    <button type="submit" class="btn-gold w-full font-bold text-xs uppercase tracking-[0.22em] py-3.5 rounded-xl mt-1">
                        Submit Artwork →
                    </button>
                </form>
            </div>

            <!-- ডান পাশ: আমার সাবমিশন লিস্ট -->
            <div class="lg:col-span-2 space-y-4">
                <div class="flex items-center justify-between border-b border-white/10 pb-3">
                    <h2 class="font-serif-lux text-3xl font-semibold text-[#f4f1ea]">My Submissions</h2>
                    <span class="text-xs text-white/50"><?= count($submissions) ?> Total</span>
                </div>

                <?php if (empty($submissions)): ?>
                    <div class="glass-panel rounded-3xl p-12 text-center space-y-2">
                        <p class="font-serif-lux text-2xl text-[#d4af73]">No Artworks Yet</p>
                        <p class="text-xs text-white/50">আপনি এখনো কোনো ছবি জমা দেননি। বাম পাশের ফর্ম থেকে আপনার প্রথম ছবিটি আপলোড করুন।</p>
                    </div>
                <?php else: ?>
                    <div class="grid sm:grid-cols-2 gap-5">
                        <?php foreach ($submissions as $s): ?>
                            <?php $st = strtoupper($s['status'] ?? 'PENDING'); ?>
                            <article class="glass-panel tilt-card rounded-2xl overflow-hidden flex flex-col">
                                <div class="h-52 overflow-hidden bg-[#141818] relative">
                                    <img src="../<?= htmlspecialchars($s['image_url']) ?>"
                                         alt="<?= htmlspecialchars($s['title']) ?>"
                                         class="w-full h-full object-cover">
                                    <span class="absolute top-3 right-3 text-[10px] px-2.5 py-1 rounded-full font-bold uppercase tracking-wider backdrop-blur-md
                                        <?= $st === 'SHORTLISTED'
                                            ? 'bg-emerald-500/25 border border-emerald-400/50 text-emerald-200'
                                            : ($st === 'REJECTED'
                                                ? 'bg-rose-500/25 border border-rose-400/50 text-rose-200'
                                                : 'bg-amber-500/25 border border-amber-400/50 text-amber-200') ?>">
                                        <?= htmlspecialchars($st) ?>
                                    </span>
                                </div>

                                <div class="p-5 flex-1 flex flex-col justify-between gap-3">
                                    <div>
                                        <h3 class="font-serif-lux text-2xl font-semibold text-[#f4f1ea] leading-snug">
                                            <?= htmlspecialchars($s['title']) ?>
                                        </h3>
                                        <p class="text-[11px] text-[#d4af73] mt-0.5">
                                            <?= htmlspecialchars($s['cat_name']) ?> • <?= htmlspecialchars($s['ex_title']) ?>
                                        </p>
                                        <?php if (!empty($s['caption'])): ?>
                                            <p class="text-xs text-white/55 mt-2 line-clamp-2 leading-relaxed">
                                                <?= htmlspecialchars($s['caption']) ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>

                                    <div class="pt-3 border-t border-white/10 flex items-center justify-between text-[10px] text-white/45 font-mono">
                                        <span><?= htmlspecialchars($s['exif_camera'] ?: 'Unknown Camera') ?></span>
                                        <span><?= htmlspecialchars($s['exif_settings'] ?: 'N/A') ?></span>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        // কোনো মাউস গ্লো নেই — শুধুমাত্র আর্টওয়ার্ক কার্ডে স্মুথ 3D টিল্ট
        document.querySelectorAll('.tilt-card').forEach((card) => {
            card.addEventListener('mousemove', (e) => {
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                const rx = ((y - rect.height / 2) / (rect.height / 2)) * -3;
                const ry = ((x - rect.width / 2) / (rect.width / 2)) * 3.5;
                card.style.transform = `perspective(950px) rotateX(${rx}deg) rotateY(${ry}deg)`;
            });
            card.addEventListener('mouseleave', () => {
                card.style.transform = 'perspective(950px) rotateX(0deg) rotateY(0deg)';
            });
        });
    </script>
</body>
</html>