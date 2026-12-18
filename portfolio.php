<?php
require_once 'config/db.php';

$artistId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$userStmt = $pdo->prepare("SELECT id, name, bio, created_at FROM users WHERE id = ?");
$userStmt->execute([$artistId]);
$artist = $userStmt->fetch();

if (!$artist) {
    die("Photographer not found.");
}

$workStmt = $pdo->prepare("
    SELECT s.*, c.name as cat_name, e.title as ex_title
    FROM submissions s
    JOIN categories c ON s.category_id = c.id
    JOIN exhibitions e ON s.exhibition_id = e.id
    WHERE s.user_id = ? AND s.status = 'SHORTLISTED'
    ORDER BY s.avg_score DESC, s.id DESC
");
$workStmt->execute([$artistId]);
$works = $workStmt->fetchAll();

$initial = strtoupper(mb_substr(trim($artist['name']), 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($artist['name']) ?> — Artist Portfolio | ExhibitionFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: #0a0c0c;
            color: #f4f1ea;
            overflow-x: hidden;
        }
        .font-museum { font-family: 'Cormorant Garamond', serif; }

        /* ছবির মতো ইউনিফাইড ৩ডি অবসিডিয়ান ব্যাকগ্রাউন্ড ও ফ্লোর গ্রিড */
        #unified-3d-bg {
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            overflow: hidden;
            background: radial-gradient(ellipse 80% 50% at 50% 0%, #151918 0%, #0a0c0c 60%, #060707 100%);
        }
        .bg-floor-grid {
            position: absolute;
            left: -30%;
            right: -30%;
            bottom: -18%;
            height: 62%;
            background-image:
                linear-gradient(rgba(120, 180, 170, 0.08) 1px, transparent 1px),
                linear-gradient(90deg, rgba(120, 180, 170, 0.08) 1px, transparent 1px);
            background-size: 72px 72px;
            transform: perspective(650px) rotateX(68deg);
            transform-origin: bottom center;
            mask-image: linear-gradient(to top, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0.2) 55%, transparent 100%);
        }

        /* উপরের গোল্ড বিম স্ট্রিপ */
        .beam-strip {
            height: 2.5px;
            background: linear-gradient(90deg, transparent, #d4af73, #2c827d, #d4af73, transparent);
            position: relative;
            z-index: 40;
        }

        /* ছবির মতো কার্ড কালার ও বর্ডার */
        .card-obsidian {
            background: rgba(16, 19, 19, 0.90);
            border: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: 0 22px 45px -24px rgba(0, 0, 0, 0.9);
            transition: border-color 0.25s ease, transform 0.25s ease;
        }
        .card-obsidian:hover {
            border-color: rgba(212, 175, 115, 0.42);
        }

        /* ছবির মতো গোল্ড বাটন */
        .btn-gold {
            background: linear-gradient(135deg, #d4af73 0%, #b88e4f 100%);
            color: #0a0c0c;
            box-shadow: 0 12px 28px -10px rgba(212, 175, 115, 0.5);
            transition: filter 0.2s ease, transform 0.15s ease;
        }
        .btn-gold:hover { filter: brightness(1.08); transform: translateY(-1px); }
    </style>
</head>
<body class="min-h-screen flex flex-col relative">

    <!-- ইউনিফাইড ৩ডি অবসিডিয়ান ব্যাকগ্রাউন্ড -->
    <div id="unified-3d-bg" aria-hidden="true">
        <div class="bg-floor-grid"></div>
    </div>

    <!-- টপ বিম স্ট্রিপ -->
    <div class="beam-strip"></div>

    <!-- হেডার (ছবির মতো ক্লিন বার) -->
    <header class="sticky top-0 z-30 px-6 md:px-12 py-4 bg-[#0a0c0c]/85 backdrop-blur-md border-b border-white/10">
        <div class="max-w-7xl mx-auto flex items-center justify-between gap-4">
            <a href="index.php" class="flex items-center gap-3">
                <span class="w-2.5 h-2.5 rounded-full bg-[#d4af73]"></span>
                <span class="font-museum text-2xl font-semibold tracking-wider text-[#f4f1ea]">ExhibitionFlow</span>
                <span class="hidden sm:inline-block text-[9px] uppercase tracking-[0.28em] text-white/45 border-l border-white/15 pl-3">Artist Portfolio</span>
            </a>

            <div class="flex items-center gap-3 text-[11px] font-semibold uppercase tracking-wider">
                <a href="gallery/hall2.php" class="text-white/75 hover:text-[#d4af73] px-3 py-2 transition">
                    ← Active Halls
                </a>
                <a href="index.php" class="btn-gold px-5 py-2 rounded-full text-[10px]">Home</a>
            </div>
        </div>
    </header>

    <!-- মূল কন্টেন্ট -->
    <main class="relative z-10 flex-1 max-w-7xl w-full mx-auto px-6 md:px-12 py-10 space-y-10">

        <!-- প্রোফাইল ও স্ট্যাটস রো (ছবির মতো ৩-কলাম লেআউট) -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- বাম: আর্টিস্ট ওয়েলকাম কার্ড -->
            <div class="lg:col-span-6 card-obsidian rounded-2xl p-7 flex items-center gap-5">
                <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-[#d4af73] to-[#8a6830] p-[2px] shrink-0">
                    <div class="w-full h-full rounded-[14px] bg-[#0e1111] flex items-center justify-center">
                        <span class="font-museum text-3xl font-bold text-[#d4af73]"><?= htmlspecialchars($initial) ?></span>
                    </div>
                </div>
                <div class="space-y-1">
                    <p class="text-[9px] uppercase tracking-[0.26em] text-[#d4af73] font-semibold">Photographer Workspace</p>
                    <h1 class="font-museum text-3xl sm:text-4xl font-semibold text-[#f4f1ea] italic leading-tight">
                        <?= htmlspecialchars($artist['name']) ?>
                    </h1>
                    <p class="text-xs text-white/55 leading-relaxed">
                        <?= htmlspecialchars($artist['bio'] ?: 'Visual storyteller & exhibition photographer.') ?>
                    </p>
                </div>
            </div>

            <!-- মধ্য: মোট শর্টলিস্টেড কাজ -->
            <div class="lg:col-span-3 card-obsidian rounded-2xl p-7 flex flex-col justify-center">
                <p class="text-[9px] uppercase tracking-[0.24em] text-white/45 font-semibold">Exhibited Works</p>
                <p class="font-museum text-4xl text-[#f4f1ea] font-semibold mt-1"><?= count($works) ?></p>
                <p class="text-[11px] text-[#d4af73] mt-1">Shortlisted in Halls</p>
            </div>

            <!-- ডান: পোর্টফোলিও স্ট্যাটাস -->
            <div class="lg:col-span-3 card-obsidian rounded-2xl p-7 flex flex-col justify-center">
                <p class="text-[9px] uppercase tracking-[0.24em] text-white/45 font-semibold">Gallery Access</p>
                <p class="font-museum text-4xl text-[#d4af73] font-semibold mt-1">Live</p>
                <p class="text-[11px] text-white/45 mt-1">Public Artist Profile</p>
            </div>
        </section>

        <!-- আর্টওয়ার্ক গ্রিড -->
        <section class="space-y-5">
            <div class="flex items-end justify-between border-b border-white/10 pb-3">
                <h2 class="font-museum text-3xl text-[#f4f1ea]">Exhibited Submissions</h2>
                <span class="text-xs text-white/45"><?= count($works) ?> Total</span>
            </div>

            <?php if (empty($works)): ?>
                <div class="card-obsidian rounded-2xl p-12 text-center space-y-2">
                    <p class="font-museum text-2xl text-white/75">No shortlisted artworks yet.</p>
                    <p class="text-xs text-white/45">Once this artist's submissions are shortlisted by the jury, they will appear here.</p>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($works as $w): ?>
                        <article class="card-obsidian rounded-2xl overflow-hidden flex flex-col group">
                            <div class="relative h-56 overflow-hidden bg-[#060707]">
                                <img src="<?= htmlspecialchars($w['image_url']) ?>"
                                     alt="<?= htmlspecialchars($w['title']) ?>"
                                     class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                                <?php if (!empty($w['avg_score'])): ?>
                                    <span class="absolute top-3 right-3 bg-[#d4af73] text-[#0a0c0c] text-[10px] font-bold px-2.5 py-0.5 rounded-full">
                                        ★ <?= htmlspecialchars($w['avg_score']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="p-5 flex-1 flex flex-col justify-between space-y-3">
                                <div>
                                    <h3 class="font-museum text-2xl text-[#f4f1ea] leading-snug">
                                        <?= htmlspecialchars($w['title']) ?>
                                    </h3>
                                    <p class="text-[11px] text-[#d4af73] mt-0.5">
                                        <?= htmlspecialchars($w['cat_name']) ?>
                                    </p>
                                    <?php if (!empty($w['caption'])): ?>
                                        <p class="text-xs text-white/55 mt-2 leading-relaxed line-clamp-2">
                                            <?= htmlspecialchars($w['caption']) ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <div class="pt-3 border-t border-white/10 flex items-center justify-between text-[11px] text-white/40">
                                    <span><?= htmlspecialchars($w['ex_title']) ?></span>
                                    <span>Shortlisted</span>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    </main>

</body>
</html>