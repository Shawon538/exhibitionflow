<?php
// login.php
require_once 'config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $role = strtoupper(trim($user['role'] ?? ''));

        $_SESSION['user'] = [
            'id'                => $user['id'],
            'name'              => $user['name'],
            'email'             => $user['email'],
            'role'              => $role,
            'organization_name' => $user['organization_name'] ?? null
        ];

        if (in_array($role, ['SUPER_ADMIN', 'ADMIN'])) {
            header("Location: admin/index.php");
        } elseif ($role === 'ORGANIZER') {
            header("Location: organizer/index.php");
        } elseif ($role === 'JUDGE') {
            header("Location: judge/index.php");
        } else {
            header("Location: photographer/index.php");
        }
        exit;
    } else {
        $error = "ভুল ইমেইল অথবা পাসওয়ার্ড।";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enter Pavilion — ExhibitionFlow</title>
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

        /* === পুরো স্ক্রিনজুড়ে একটাই ইউনিফাইড 3D ব্যাকগ্রাউন্ড === */
        #unified-3d-bg {
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            perspective: 1200px;
            overflow: hidden;
            background:
                radial-gradient(ellipse 60% 55% at 28% 45%, rgba(212, 175, 115, 0.14) 0%, transparent 60%),
                radial-gradient(ellipse 55% 55% at 75% 55%, rgba(44, 130, 125, 0.18) 0%, transparent 60%),
                linear-gradient(150deg, #0b0f0f 0%, #070a0a 50%, #0a1010 100%);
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
            top: 50%; left: 52%;
            width: 760px; height: 760px;
            margin: -380px 0 0 -380px;
            transform-style: preserve-3d;
            animation: globalOrbitSpin 38s linear infinite;
            opacity: 0.28;
        }
        .g-ring {
            position: absolute;
            inset: 0;
            border-radius: 9999px;
            border: 1px solid rgba(212, 175, 115, 0.5);
        }
        .g-ring.r1 { transform: rotateX(68deg) rotateY(15deg); }
        .g-ring.r2 { inset: 70px; transform: rotateY(70deg) rotateX(18deg); border-color: rgba(78, 168, 162, 0.48); border-style: dashed; }
        .g-ring.r3 { inset: 150px; transform: rotateX(36deg) rotateY(-40deg); border-color: rgba(255, 255, 255, 0.22); }
        @keyframes globalOrbitSpin {
            0%   { transform: rotateX(16deg) rotateY(0deg); }
            100% { transform: rotateX(16deg) rotateY(360deg); }
        }

        /* === বাম পাশের 3D Museum Frames === */
        .stage-3d { perspective: 1100px; }
        .frame-stack {
            transform-style: preserve-3d;
            transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .art-frame {
            position: absolute;
            border-radius: 14px;
            border: 1px solid rgba(212, 175, 115, 0.35);
            box-shadow: 0 30px 60px -15px rgba(0, 0, 0, 0.85), inset 0 0 0 6px rgba(15, 18, 18, 0.9);
            overflow: hidden;
            background: #141818;
        }
        .art-frame img {
            width: 100%; height: 100%;
            object-fit: cover;
            filter: saturate(0.88) contrast(1.06);
        }
        .art-frame::after {
            content: ''; position: absolute; inset: 0;
            background: linear-gradient(180deg, transparent 50%, rgba(0,0,0,0.65) 100%);
        }
        .frame-main {
            width: 280px; height: 350px;
            top: 50%; left: 50%;
            margin: -175px 0 0 -140px;
            transform: translateZ(70px);
            z-index: 3;
        }
        .frame-left {
            width: 200px; height: 250px;
            top: 50%; left: 50%;
            margin: -190px 0 0 -290px;
            transform: translateZ(0px) rotateY(22deg) rotateZ(-4deg);
            opacity: 0.72;
            z-index: 2;
        }
        .frame-right {
            width: 190px; height: 240px;
            top: 50%; left: 50%;
            margin: -40px 0 0 110px;
            transform: translateZ(-20px) rotateY(-20deg) rotateZ(4deg);
            opacity: 0.68;
            z-index: 1;
        }

        /* === 3D Floating Glass Sign In Card (কোনো মাউস গ্লো নেই) === */
        @property --angle { syntax: '<angle>'; inherits: false; initial-value: 0deg; }

        .auth-perspective { perspective: 1100px; }
        .auth-card-3d {
            position: relative;
            background: rgba(14, 19, 19, 0.76);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(212, 175, 115, 0.22);
            border-radius: 24px;
            box-shadow: 0 35px 70px -20px rgba(0, 0, 0, 0.9), inset 0 1px 0 rgba(255, 255, 255, 0.08);
            transform-style: preserve-3d;
            transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s ease;
        }
        .auth-card-3d::before {
            content: ''; position: absolute; inset: -1.5px; border-radius: inherit; padding: 1.5px;
            background: conic-gradient(
                from var(--angle),
                transparent 0%,
                transparent 58%,
                rgba(44, 130, 125, 0.85) 76%,
                rgba(212, 175, 115, 1) 90%,
                rgba(255, 255, 255, 0.88) 97%,
                transparent 100%
            );
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            animation: spinBorder 4.5s linear infinite;
            pointer-events: none;
        }
        @keyframes spinBorder { to { --angle: 360deg; } }

        .depth-1 { transform: translateZ(18px); }
        .depth-2 { transform: translateZ(32px); }

        .input-lux {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(244, 241, 234, 0.15);
            color: #f4f1ea;
            border-radius: 12px;
            padding: 13px 16px;
            transition: border-color 0.3s ease, background 0.3s ease, box-shadow 0.3s ease;
        }
        .input-lux:focus {
            outline: none;
            border-color: #d4af73;
            background: rgba(212, 175, 115, 0.06);
            box-shadow: 0 0 0 3px rgba(212, 175, 115, 0.12);
        }
        .input-lux::placeholder { color: rgba(244, 241, 234, 0.34); }

        .btn-gold {
            background: linear-gradient(135deg, #d4af73 0%, #b88e4f 100%);
            color: #0a0c0c;
            border-radius: 12px;
            box-shadow: 0 12px 30px -8px rgba(212, 175, 115, 0.55);
            transition: transform 0.2s ease, box-shadow 0.25s ease, filter 0.2s ease;
        }
        .btn-gold:hover {
            filter: brightness(1.08);
            box-shadow: 0 18px 38px -8px rgba(212, 175, 115, 0.72);
            transform: translateZ(36px) translateY(-2px);
        }
        .btn-gold:active { transform: translateZ(20px) scale(0.98); }

        .grain-overlay {
            position: fixed; inset: 0; pointer-events: none; opacity: 0.03;
            background-image: radial-gradient(#ffffff 0.6px, transparent 0.6px);
            background-size: 24px 24px; z-index: 50;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-between relative">
    <!-- ইউনিফাইড ফুল-স্ক্রিন 3D ব্যাকগ্রাউন্ড -->
    <div id="unified-3d-bg" aria-hidden="true">
        <div class="global-grid-3d"></div>
        <div class="global-orbit">
            <div class="g-ring r1"></div>
            <div class="g-ring r2"></div>
            <div class="g-ring r3"></div>
        </div>
    </div>
    <div class="grain-overlay"></div>

    <!-- টপ নেভিগেশন -->
    <header class="w-full px-8 lg:px-14 py-7 flex items-center justify-between relative z-20">
        <a href="index.php" class="flex items-center gap-3">
            <span class="w-2.5 h-2.5 rounded-full bg-[#d4af73] shadow-[0_0_12px_#d4af73]"></span>
            <span class="font-serif-lux text-2xl font-semibold tracking-wider text-[#f4f1ea]">ExhibitionFlow</span>
        </a>
        <a href="index.php" class="text-[11px] uppercase tracking-[0.22em] text-white/60 hover:text-[#d4af73] transition">
            ← Explore 3D Halls
        </a>
    </header>

    <!-- মেইন কন্টেন্ট -->
    <main class="flex-1 w-full max-w-7xl mx-auto px-6 lg:px-12 py-6 flex flex-col lg:flex-row items-center justify-between gap-12 relative z-20">

        <!-- বাম পাশ: 3D Museum Gallery Frame Stack (hall2 মাঝখানে) -->
        <div id="stage" class="stage-3d hidden lg:flex flex-1 items-center justify-center">
            <div id="frameStack" class="frame-stack relative w-[620px] h-[420px]">
                <div class="art-frame frame-left">
                    <img src="assets/halls/hall1.jpg"
                         onerror="this.src='https://images.unsplash.com/photo-1518998053901-5348d3961a04?auto=format&fit=crop&w=700&q=80';"
                         alt="Grand Hall">
                    <div class="absolute bottom-3 left-3 z-10 text-[10px] uppercase tracking-[0.22em] text-[#d4af73] font-semibold">Hall 01 • Grand</div>
                </div>

                <div class="art-frame frame-main">
                    <img src="assets/halls/hall2.jpg"
                         onerror="this.src='https://images.unsplash.com/photo-1545989253-02cc26577f88?auto=format&fit=crop&w=800&q=80';"
                         alt="Noir Hall">
                    <div class="absolute bottom-4 left-4 right-4 z-10 flex items-end justify-between">
                        <div>
                            <p class="text-[9px] uppercase tracking-[0.25em] text-[#d4af73] font-bold">Featured Wing</p>
                            <p class="font-serif-lux text-xl text-white leading-none mt-0.5">Noir Darkroom Hall</p>
                        </div>
                        <span class="text-[10px] text-white/70 font-mono">3D</span>
                    </div>
                </div>

                <div class="art-frame frame-right">
                    <img src="assets/halls/hall3.jpg"
                         onerror="this.src='https://images.unsplash.com/photo-1577083552431-6e5fd01aa342?auto=format&fit=crop&w=700&q=80';"
                         alt="Celestial Pavilion">
                    <div class="absolute bottom-3 left-3 z-10 text-[10px] uppercase tracking-[0.22em] text-[#8fd1cc] font-semibold">Hall 03 • Pavilion</div>
                </div>
            </div>
        </div>

        <!-- ডান পাশ: 3D Floating Glass Sign In Card -->
        <div class="auth-perspective w-full max-w-[400px] shrink-0">
            <div id="authCard" class="auth-card-3d p-8 sm:p-10 space-y-6">
                <div class="depth-1 space-y-2">
                    <p class="text-[10px] uppercase tracking-[0.32em] text-[#d4af73] font-semibold">Private 3D Access</p>
                    <h1 class="font-serif-lux text-5xl font-semibold text-[#f4f1ea] leading-none">
                        Sign <span class="italic font-normal text-[#d4af73]">In</span>
                    </h1>
                    <p class="text-xs text-white/50 pt-1">
                        Enter your credentials for Admin, Organizer, Judge, or Artist studio.
                    </p>
                </div>

                <?php if (isset($_GET['registered'])): ?>
                    <div class="depth-1 border border-emerald-500/40 bg-emerald-500/10 text-emerald-200 px-4 py-3 text-xs rounded-xl">
                        ✓ অ্যাকাউন্ট তৈরি হয়েছে! এখন লগইন করুন।
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="depth-1 border border-rose-500/40 bg-rose-500/10 text-rose-200 px-4 py-3 text-xs rounded-xl">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-5 depth-2">
                    <div>
                        <label class="block text-[10px] uppercase tracking-[0.24em] text-white/55 mb-1.5">Email Address</label>
                        <input type="email" name="email" placeholder="curator@exhibitionflow.com" required
                               class="input-lux w-full text-sm">
                    </div>

                    <div>
                        <label class="block text-[10px] uppercase tracking-[0.24em] text-white/55 mb-1.5">Password</label>
                        <input type="password" name="password" placeholder="Enter your password" required
                               class="input-lux w-full text-sm">
                    </div>

                    <button type="submit"
                            class="btn-gold w-full font-bold text-xs uppercase tracking-[0.22em] py-4 mt-2">
                        Enter the Pavilion →
                    </button>
                </form>

                <p class="depth-1 text-xs text-white/45 pt-2 text-center border-t border-white/10">
                    New artist or club?
                    <a href="register.php" class="text-[#d4af73] hover:underline ml-1 font-medium">Create an account</a>
                </p>
            </div>
        </div>
    </main>

    <!-- বটম ফুটার -->
    <footer class="w-full px-8 lg:px-14 py-6 flex flex-col sm:flex-row items-center justify-between gap-2 relative z-20">
        <div>
            <p class="font-serif-lux text-lg italic text-[#f4f1ea]/85">“Where photography steps into three dimensions.”</p>
        </div>
        <div class="flex items-center gap-6 text-[10px] uppercase tracking-[0.22em] text-white/35">
            <span>Role-Based Routing</span>
            <span>Secure Session</span>
            <span class="hidden sm:inline font-mono">EST. 2026</span>
        </div>
    </footer>

    <script>
        const stack = document.getElementById('frameStack');
        const authCard = document.getElementById('authCard');

        document.addEventListener('mousemove', (e) => {
            if (stack) {
                const nx = e.clientX / window.innerWidth - 0.5;
                const ny = e.clientY / window.innerHeight - 0.5;
                stack.style.transform = `rotateY(${nx * 14}deg) rotateX(${-ny * 10}deg)`;
            }

            if (authCard) {
                const rect = authCard.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                const cx = rect.width / 2;
                const cy = rect.height / 2;
                const rx = Math.max(-7, Math.min(7, ((y - cy) / cy) * -5.5));
                const ry = Math.max(-8, Math.min(8, ((x - cx) / cx) * 6.5));

                authCard.style.transform = `rotateX(${rx}deg) rotateY(${ry}deg)`;
            }
        });

        document.addEventListener('mouseleave', () => {
            if (stack) stack.style.transform = 'rotateY(0deg) rotateX(0deg)';
            if (authCard) authCard.style.transform = 'rotateX(0deg) rotateY(0deg)';
        });
    </script>
</body>
</html>