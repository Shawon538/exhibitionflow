<?php
// index.php — Realistic 3D Museum & Exhibition Hall Landing Page
require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user = $_SESSION['user'] ?? null;
$role = strtoupper(trim($user['role'] ?? ''));

$dashUrl = 'index.php#exhibitions';
if (in_array($role, ['SUPER_ADMIN', 'ADMIN'])) {
    $dashUrl = 'admin/index.php';
} elseif ($role === 'ORGANIZER') {
    $dashUrl = 'organizer/index.php';
} elseif ($role === 'JUDGE') {
    $dashUrl = 'judge/index.php';
} elseif ($role === 'PHOTOGRAPHER') {
    $dashUrl = 'photographer/index.php';
}

$totalExhibitions = 0;
$totalSubmissions = 0;
$totalArtists     = 0;
$exhibitions      = [];

try {
    $totalExhibitions = (int)$pdo->query("SELECT COUNT(*) FROM exhibitions")->fetchColumn();
    $totalSubmissions = (int)$pdo->query("SELECT COUNT(*) FROM submissions")->fetchColumn();
    $totalArtists     = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'PHOTOGRAPHER'")->fetchColumn();

    $exhibitions = $pdo->query("
        SELECT e.id, e.title,
               (SELECT COUNT(*) FROM submissions s WHERE s.exhibition_id = e.id) AS entry_count
        FROM exhibitions e
        ORDER BY e.id DESC
        LIMIT 6
    ")->fetchAll();
} catch (Exception $e) {
    $exhibitions = [];
}
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ExhibitionFlow — 3D Virtual Photography Museum</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,600&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #101211;
            color: #f3efe6;
            overflow-x: hidden;
        }
        .font-museum { font-family: 'Cormorant Garamond', serif; }

        .museum-viewport {
            position: relative;
            min-height: 94vh;
            perspective: 950px;
            overflow: hidden;
            background: radial-gradient(ellipse 80% 60% at 50% 42%, #2a2c29 0%, #151715 58%, #0b0d0c 100%);
        }
        .museum-room {
            position: absolute;
            inset: 0;
            transform-style: preserve-3d;
            transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1);
            pointer-events: none;
        }

        .room-ceiling {
            position: absolute;
            left: -15%; right: -15%; top: -8%;
            height: 48%;
            background:
                repeating-linear-gradient(90deg, rgba(255,255,255,0.03) 0px, rgba(255,255,255,0.03) 14px, transparent 14px, transparent 110px),
                linear-gradient(to bottom, #161816 0%, #242623 70%, #101211 100%);
            transform-origin: top center;
            transform: rotateX(-74deg);
            box-shadow: inset 0 -40px 80px rgba(0,0,0,0.75);
        }
        .skylight {
            position: absolute;
            top: 22%; left: 50%;
            width: 36%; height: 42%;
            transform: translateX(-50%);
            background: linear-gradient(180deg, rgba(255,248,230,0.92) 0%, rgba(232,224,204,0.45) 100%);
            box-shadow: 0 0 90px 25px rgba(255, 244, 214, 0.22);
            border: 4px solid #2b2d2a;
        }

        .room-floor {
            position: absolute;
            left: -25%; right: -25%; bottom: -12%;
            height: 58%;
            background:
                linear-gradient(rgba(210, 195, 165, 0.08) 1px, transparent 1px),
                linear-gradient(90deg, rgba(210, 195, 165, 0.08) 1px, transparent 1px),
                radial-gradient(ellipse 65% 55% at 50% 10%, rgba(235, 224, 198, 0.22) 0%, rgba(26, 28, 26, 0.95) 65%, #0c0e0d 100%);
            background-size: 90px 90px, 90px 90px, 100% 100%;
            transform-origin: bottom center;
            transform: rotateX(74deg);
            box-shadow: inset 0 60px 100px rgba(0,0,0,0.7);
        }

        .room-wall-left,
        .room-wall-right {
            position: absolute;
            top: 4%; bottom: 10%;
            width: 42%;
            background: linear-gradient(to bottom, #262926 0%, #1d1f1d 60%, #141614 100%);
            box-shadow: inset 0 0 80px rgba(0,0,0,0.6);
        }
        .room-wall-left {
            left: -8%;
            transform-origin: left center;
            transform: rotateY(58deg);
            border-right: 1px solid rgba(184, 147, 82, 0.25);
        }
        .room-wall-right {
            right: -8%;
            transform-origin: right center;
            transform: rotateY(-58deg);
            border-left: 1px solid rgba(184, 147, 82, 0.25);
        }

        .wall-frame {
            position: absolute;
            top: 26%;
            width: 34%;
            aspect-ratio: 4/5;
            background: #141414;
            border: 8px solid #1f1b16;
            box-shadow:
                0 22px 45px rgba(0,0,0,0.75),
                inset 0 0 0 3px #b89352,
                0 -38px 55px -10px rgba(255, 242, 210, 0.25);
            overflow: hidden;
        }
        .wall-frame img {
            width: 100%; height: 100%;
            object-fit: cover;
            filter: brightness(0.92) contrast(1.06);
        }
        .wf-1 { left: 16%; }
        .wf-2 { left: 58%; width: 26%; top: 30%; opacity: 0.8; }
        .wf-3 { right: 16%; }
        .wf-4 { right: 58%; width: 26%; top: 30%; opacity: 0.8; }

        .hero-frame-center {
            background: #141614;
            border: 10px solid #1e1b17;
            box-shadow:
                0 40px 80px -20px rgba(0,0,0,0.9),
                0 0 0 1px rgba(184, 147, 82, 0.55),
                0 -45px 80px -15px rgba(255, 242, 210, 0.22);
        }

        .gallery-plinth {
            background: #f5f2eb;
            color: #161817;
        }
        .hall-card-3d {
            background: #ffffff;
            border: 1px solid #dfd8ca;
            box-shadow: 0 22px 44px -22px rgba(22, 24, 23, 0.22);
            transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.3s ease;
        }
        .hall-card-3d:hover {
            box-shadow: 0 32px 60px -24px rgba(22, 24, 23, 0.32);
        }

        .btn-bronze {
            background: #b89352;
            color: #111312;
            transition: background 0.2s ease, transform 0.15s ease;
        }
        .btn-bronze:hover { background: #cba663; transform: translateY(-1px); }
    </style>
</head>
<body class="min-h-screen">

    <header class="fixed top-0 left-0 right-0 z-50 px-6 md:px-12 py-4 bg-[#101211]/78 backdrop-blur-md border-b border-white/10">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-4">
            <a href="index.php" class="flex items-center gap-3">
                <span class="w-2.5 h-2.5 rounded-full bg-[#b89352]"></span>
                <span class="font-museum text-2xl font-semibold tracking-wider text-[#f3efe6]">ExhibitionFlow</span>
            </a>

            <nav class="hidden md:flex items-center gap-8 text-[11px] uppercase tracking-[0.22em] text-white/65">
                <a href="#wings" class="hover:text-[#d4b275] transition">Museum Wings</a>
                <a href="#exhibitions" class="hover:text-[#d4b275] transition">Now Showing</a>
                <a href="#curator" class="hover:text-[#d4b275] transition">Blind Jury</a>
            </nav>

            <div class="flex items-center gap-3 text-[11px] font-semibold uppercase tracking-wider">
                <?php if ($user): ?>
                    <a href="<?= $dashUrl ?>" class="btn-bronze px-5 py-2.5 rounded-sm">Dashboard →</a>
                    <a href="logout.php" class="border border-white/25 hover:border-[#b89352] px-4 py-2.5 rounded-sm text-white/85 transition">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="border border-white/25 hover:border-[#b89352] px-5 py-2.5 rounded-sm text-white/90 transition">Sign In</a>
                    <a href="register.php" class="btn-bronze px-5 py-2.5 rounded-sm">Join</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <section class="museum-viewport flex items-center justify-center pt-24 pb-16 px-6">
        <div id="museumRoom" class="museum-room" aria-hidden="true">
            <div class="room-ceiling">
                <div class="skylight"></div>
            </div>

            <div class="room-wall-left">
                <div class="wall-frame wf-1">
                    <img src="assets/halls/hall1.jpg"
                         onerror="this.src='https://images.unsplash.com/photo-1518998053901-5348d3961a04?auto=format&fit=crop&w=600&q=80';" alt="">
                </div>
                <div class="wall-frame wf-2">
                    <img src="assets/halls/hall3.jpg"
                         onerror="this.src='https://images.unsplash.com/photo-1577083552431-6e5fd01aa342?auto=format&fit=crop&w=600&q=80';" alt="">
                </div>
            </div>

            <div class="room-wall-right">
                <div class="wall-frame wf-3">
                    <img src="assets/halls/hall3.jpg"
                         onerror="this.src='https://images.unsplash.com/photo-1577083552431-6e5fd01aa342?auto=format&fit=crop&w=600&q=80';" alt="">
                </div>
                <div class="wall-frame wf-4">
                    <img src="assets/halls/hall1.jpg"
                         onerror="this.src='https://images.unsplash.com/photo-1518998053901-5348d3961a04?auto=format&fit=crop&w=600&q=80';" alt="">
                </div>
            </div>

            <div class="room-floor"></div>
        </div>

        <div class="relative z-20 max-w-3xl w-full text-center space-y-7">
            <div class="hero-frame-center rounded-sm p-3 sm:p-4 mx-auto max-w-xl">
                <div class="relative h-60 sm:h-72 overflow-hidden bg-[#0e100f]">
                    <img src="assets/halls/hall2.jpg"
                         onerror="this.src='https://images.unsplash.com/photo-1545989253-02cc26577f88?auto=format&fit=crop&w=1000&q=85';"
                         alt="Featured Exhibition Hall"
                         class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/15 to-transparent"></div>
                    <div class="absolute bottom-4 left-5 right-5 flex items-end justify-between text-left">
                        <div>
                            <p class="text-[9px] uppercase tracking-[0.28em] text-[#d4b275] font-semibold">Now Open • Main Wing</p>
                            <h2 class="font-museum text-2xl sm:text-3xl text-white">Noir Darkroom Hall</h2>
                        </div>
                        <span class="text-[10px] tracking-[0.22em] text-white/75 uppercase">Wing 02</span>
                    </div>
                </div>
            </div>

            <div class="space-y-3">
                <p class="text-[10px] uppercase tracking-[0.34em] text-[#d4b275] font-semibold">Virtual 3D Photography Museum</p>
                <h1 class="font-museum text-4xl sm:text-6xl font-medium text-[#f3efe6] leading-tight">
                    Step Inside the <span class="italic text-[#d4b275]">Grand Exhibition</span>
                </h1>
                <p class="text-sm text-white/65 max-w-lg mx-auto leading-relaxed">
                    Walk through architectural 3D gallery wings, showcase curated photography, and run completely unbiased blind jury evaluations.
                </p>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-4">
                <a href="gallery/hall2.php" class="btn-bronze font-semibold text-xs uppercase tracking-[0.22em] px-8 py-4 rounded-sm">
                    Walk the Halls →
                </a>
                <a href="login.php" class="border border-white/30 bg-black/35 backdrop-blur-sm hover:border-[#d4b275] text-white text-xs font-medium uppercase tracking-[0.22em] px-8 py-4 rounded-sm transition">
                    Enter as Artist / Judge
                </a>
            </div>
        </div>
    </section>

    <section class="bg-[#161917] border-y border-white/10 py-8 px-6">
        <div class="max-w-5xl mx-auto grid grid-cols-3 gap-6 text-center">
            <div>
                <p class="font-museum text-4xl text-[#d4b275] font-semibold"><?= $totalExhibitions ?></p>
                <p class="text-[10px] uppercase tracking-[0.24em] text-white/50 mt-1">Curated Exhibitions</p>
            </div>
            <div class="border-x border-white/10">
                <p class="font-museum text-4xl text-[#f3efe6] font-semibold"><?= $totalSubmissions ?></p>
                <p class="text-[10px] uppercase tracking-[0.24em] text-white/50 mt-1">Exhibited Artworks</p>
            </div>
            <div>
                <p class="font-museum text-4xl text-[#d4b275] font-semibold"><?= $totalArtists ?></p>
                <p class="text-[10px] uppercase tracking-[0.24em] text-white/50 mt-1">Featured Artists</p>
            </div>
        </div>
    </section>

    <section id="wings" class="gallery-plinth py-20 px-6 md:px-12">
        <div class="max-w-7xl mx-auto space-y-12">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-[#d9d1c2] pb-6">
                <div>
                    <p class="text-[10px] uppercase tracking-[0.3em] text-[#8d6b32] font-bold">Permanent Architecture</p>
                    <h2 class="font-museum text-4xl sm:text-5xl font-semibold text-[#161817] mt-1">
                        Exhibition <span class="italic">Wings</span>
                    </h2>
                </div>
                <p class="text-xs text-[#545855] max-w-sm leading-relaxed">
                    Every exhibition is hosted inside a bespoke 3D museum room tuned with realistic lighting and spatial framing.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-7">
                <article class="hall-card-3d tilt-card rounded-sm overflow-hidden flex flex-col">
                    <div class="h-60 overflow-hidden bg-[#1b1d1b] relative">
                        <img src="assets/halls/hall1.jpg"
                             onerror="this.src='https://images.unsplash.com/photo-1518998053901-5348d3961a04?auto=format&fit=crop&w=800&q=80';"
                             alt="Grand Classical Hall" class="w-full h-full object-cover">
                    </div>
                    <div class="p-6 flex-1 flex flex-col justify-between space-y-4">
                        <div>
                            <p class="text-[10px] uppercase tracking-[0.25em] text-[#8d6b32] font-bold">Wing 01 • Daylight</p>
                            <h3 class="font-museum text-3xl font-semibold text-[#161817] mt-1">Grand Classical Hall</h3>
                            <p class="text-xs text-[#5a5e5b] mt-2 leading-relaxed">
                                High vaulted skylight ceilings and warm stone walls crafted for portraits, heritage, and fine art series.
                            </p>
                        </div>
                        <a href="gallery/hall1.php" class="text-[11px] font-bold uppercase tracking-[0.2em] text-[#161817] hover:text-[#8d6b32] transition pt-3 border-t border-[#ece7dc]">
                            Enter Wing 01 →
                        </a>
                    </div>
                </article>

                <article class="hall-card-3d tilt-card rounded-sm overflow-hidden flex flex-col ring-2 ring-[#b89352]">
                    <div class="h-60 overflow-hidden bg-[#111312] relative">
                        <img src="assets/halls/hall2.jpg"
                             onerror="this.src='https://images.unsplash.com/photo-1545989253-02cc26577f88?auto=format&fit=crop&w=800&q=80';"
                             alt="Noir Darkroom Hall" class="w-full h-full object-cover">
                        <span class="absolute top-3 left-3 bg-[#111312]/90 text-[#d4b275] text-[9px] uppercase tracking-[0.22em] font-bold px-3 py-1">
                            Featured Wing
                        </span>
                    </div>
                    <div class="p-6 flex-1 flex flex-col justify-between space-y-4">
                        <div>
                            <p class="text-[10px] uppercase tracking-[0.25em] text-[#8d6b32] font-bold">Wing 02 • Spotlight</p>
                            <h3 class="font-museum text-3xl font-semibold text-[#161817] mt-1">Noir Darkroom Hall</h3>
                            <p class="text-xs text-[#5a5e5b] mt-2 leading-relaxed">
                                Matte obsidian walls with tight directional museum beams made for monochrome, street, and dramatic photography.
                            </p>
                        </div>
                        <a href="gallery/hall2.php" class="text-[11px] font-bold uppercase tracking-[0.2em] text-[#8d6b32] hover:text-[#161817] transition pt-3 border-t border-[#ece7dc]">
                            Enter Wing 02 →
                        </a>
                    </div>
                </article>

                <article class="hall-card-3d tilt-card rounded-sm overflow-hidden flex flex-col">
                    <div class="h-60 overflow-hidden bg-[#1b1d1b] relative">
                        <img src="assets/halls/hall3.jpg"
                             onerror="this.src='https://images.unsplash.com/photo-1577083552431-6e5fd01aa342?auto=format&fit=crop&w=800&q=80';"
                             alt="Celestial Pavilion" class="w-full h-full object-cover">
                    </div>
                    <div class="p-6 flex-1 flex flex-col justify-between space-y-4">
                        <div>
                            <p class="text-[10px] uppercase tracking-[0.25em] text-[#8d6b32] font-bold">Wing 03 • Open Atrium</p>
                            <h3 class="font-museum text-3xl font-semibold text-[#161817] mt-1">Celestial Pavilion</h3>
                            <p class="text-xs text-[#5a5e5b] mt-2 leading-relaxed">
                                Expansive contemporary pavilion designed for landscape, minimalism, and architectural exhibitions.
                            </p>
                        </div>
                        <a href="gallery/hall3.php" class="text-[11px] font-bold uppercase tracking-[0.2em] text-[#161817] hover:text-[#8d6b32] transition pt-3 border-t border-[#ece7dc]">
                            Enter Wing 03 →
                        </a>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <?php if (!empty($exhibitions)): ?>
    <section id="exhibitions" class="bg-[#121413] py-20 px-6 md:px-12 border-t border-white/10">
        <div class="max-w-7xl mx-auto space-y-8">
            <div class="flex items-end justify-between border-b border-white/10 pb-4">
                <div>
                    <p class="text-[10px] uppercase tracking-[0.3em] text-[#d4b275] font-semibold">Now Showing</p>
                    <h2 class="font-museum text-4xl text-[#f3efe6] mt-1">Active Exhibitions</h2>
                </div>
                <span class="text-xs text-white/45"><?= count($exhibitions) ?> Live</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php foreach ($exhibitions as $ex): ?>
                    <div class="bg-[#191c1a] border border-white/10 hover:border-[#b89352]/60 p-6 flex flex-col justify-between gap-4 transition">
                        <div>
                            <p class="text-[10px] uppercase tracking-[0.24em] text-[#d4b275]">Official Selection</p>
                            <h3 class="font-museum text-2xl text-[#f3efe6] mt-1"><?= htmlspecialchars($ex['title']) ?></h3>
                        </div>
                        <div class="flex items-center justify-between pt-3 border-t border-white/10 text-xs">
                            <span class="text-white/50"><?= (int)$ex['entry_count'] ?> Artworks</span>
                            <a href="gallery/hall2.php?exhibition_id=<?= (int)$ex['id'] ?>" class="text-[#d4b275] font-medium hover:underline">View Exhibition →</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section id="curator" class="bg-[#171a18] py-16 px-6 md:px-12 border-t border-white/10">
        <div class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="space-y-2 border-l-2 border-[#b89352] pl-5">
                <p class="font-museum text-2xl text-[#f3efe6]">Blind Jury Protocol</p>
                <p class="text-xs text-white/55 leading-relaxed">
                    Artist identities remain hidden during evaluation so every frame is judged purely on craft, light, and storytelling.
                </p>
            </div>
            <div class="space-y-2 border-l-2 border-[#b89352] pl-5">
                <p class="font-museum text-2xl text-[#f3efe6]">Live Score Averaging</p>
                <p class="text-xs text-white/55 leading-relaxed">
                    Multiple judges score each shortlisted artwork in real time, automatically computing official exhibition rankings.
                </p>
            </div>
            <div class="space-y-2 border-l-2 border-[#b89352] pl-5">
                <p class="font-museum text-2xl text-[#f3efe6]">Curated Role Spaces</p>
                <p class="text-xs text-white/55 leading-relaxed">
                    Tailored desks for Club Organizers, Judges, Administrators, and Photographers under one seamless museum roof.
                </p>
            </div>
        </div>
    </section>

    <!-- ফুটার ও ডেভেলপার ক্রেডিট -->
    <footer class="bg-[#0e100f] border-t border-white/10 py-10 px-6 text-center">
        <div class="max-w-4xl mx-auto space-y-5">
            <p class="text-xs sm:text-sm text-white/60 tracking-wide">
                © 2026 <span class="text-[#f3efe6] font-medium">ExhibitionFlow</span>. Designed &amp; Developed by
                <a href="https://shawon-portfolio.page.gd/" target="_blank" rel="noopener noreferrer" class="text-[#d4b275] font-semibold hover:underline">Shawon</a>.
                All rights reserved.
            </p>

            <div class="flex items-center justify-center gap-3.5">
                <a href="https://github.com/Shawon538" target="_blank" rel="noopener noreferrer" aria-label="GitHub"
                   class="w-10 h-10 rounded-full border border-white/15 bg-white/[0.03] flex items-center justify-center text-white/65 hover:text-[#111312] hover:bg-[#d4b275] hover:border-[#d4b275] transition duration-200">
                    <i class="fa-brands fa-github text-base"></i>
                </a>
                <a href="https://www.linkedin.com/in/shawon01751005132/" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn"
                   class="w-10 h-10 rounded-full border border-white/15 bg-white/[0.03] flex items-center justify-center text-white/65 hover:text-[#111312] hover:bg-[#d4b275] hover:border-[#d4b275] transition duration-200">
                    <i class="fa-brands fa-linkedin-in text-base"></i>
                </a>
                <a href="https://www.facebook.com/Shawon01751005132" target="_blank" rel="noopener noreferrer" aria-label="Facebook"
                   class="w-10 h-10 rounded-full border border-white/15 bg-white/[0.03] flex items-center justify-center text-white/65 hover:text-[#111312] hover:bg-[#d4b275] hover:border-[#d4b275] transition duration-200">
                    <i class="fa-brands fa-facebook-f text-base"></i>
                </a>
                <a href="https://shawon-portfolio.page.gd/" target="_blank" rel="noopener noreferrer" aria-label="Portfolio"
                   class="w-10 h-10 rounded-full border border-white/15 bg-white/[0.03] flex items-center justify-center text-white/65 hover:text-[#111312] hover:bg-[#d4b275] hover:border-[#d4b275] transition duration-200">
                    <i class="fa-solid fa-globe text-base"></i>
                </a>
            </div>
        </div>
    </footer>

    <script>
        const room = document.getElementById('museumRoom');
        document.addEventListener('mousemove', (e) => {
            if (room) {
                const nx = e.clientX / window.innerWidth - 0.5;
                const ny = e.clientY / window.innerHeight - 0.5;
                room.style.transform = `rotateY(${nx * -4.5}deg) rotateX(${ny * 3}deg) translateZ(12px)`;
            }
        });

        document.querySelectorAll('.tilt-card').forEach((card) => {
            card.addEventListener('mousemove', (e) => {
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                const rx = ((y - rect.height / 2) / (rect.height / 2)) * -2.8;
                const ry = ((x - rect.width / 2) / (rect.width / 2)) * 3.2;
                card.style.transform = `perspective(950px) rotateX(${rx}deg) rotateY(${ry}deg)`;
            });
            card.addEventListener('mouseleave', () => {
                card.style.transform = 'perspective(950px) rotateX(0deg) rotateY(0deg)';
            });
        });
    </script>
</body>
</html>