<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Celestial Pavilion (100 Works) — ExhibitionFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,500&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body { margin: 0; overflow: hidden; font-family: 'Inter', sans-serif; background: #eef1ed; color: #1c241d; }
        .serif { font-family: 'Cormorant Garamond', serif; }
        canvas { display: block; outline: none; }
        .glass-pavilion {
            background: rgba(255, 255, 255, 0.82);
            backdrop-filter: blur(18px);
            border: 1px solid rgba(46, 64, 52, 0.12);
            box-shadow: 0 10px 35px rgba(25, 38, 30, 0.08);
            color: #1c241d;
        }
    </style>
    <script type="importmap">
        {
            "imports": {
                "three": "https://unpkg.com/three@0.160.0/build/three.module.js",
                "three/addons/": "https://unpkg.com/three@0.160.0/examples/jsm/"
            }
        }
    </script>
</head>
<body>

    <!-- টপ HUD (মিনিমাল লাইট বোটানিক্যাল থিম) -->
    <div class="fixed top-4 left-4 right-4 flex justify-between items-center z-20 pointer-events-none gap-2">
        <a href="../index.php" class="pointer-events-auto glass-pavilion px-4 py-2 rounded-full text-xs uppercase tracking-widest font-semibold hover:bg-[#2d4034] hover:text-white transition">← All Halls</a>
        <div class="glass-pavilion px-5 py-2 rounded-full hidden md:flex items-center gap-3">
            <span id="hallTitle" class="serif text-lg font-bold tracking-wide text-[#24352a]">Celestial Botanical Pavilion</span>
            <span id="artCount" class="text-[10px] uppercase tracking-widest bg-[#e4ebe5] px-2.5 py-0.5 rounded-full text-[#2d4034] font-medium">0 / 100 Exhibited</span>
        </div>
        <div class="flex items-center gap-2 pointer-events-auto">
            <div class="glass-pavilion px-3 py-1.5 rounded-full flex items-center gap-2">
                <button id="audioBtn" class="text-xs font-medium hover:text-[#2d4034] transition whitespace-nowrap">🔇 Sound</button>
                <input id="volSlider" type="range" min="0" max="100" value="40" title="Adjust Volume" class="w-16 h-1 accent-[#2d4034] cursor-pointer">
            </div>
            <button id="autoBtn" class="glass-pavilion px-3.5 py-2 rounded-full text-xs font-medium hover:bg-[#2d4034] hover:text-white transition">▶ Auto Tour</button>
            <button id="tourBtn" class="bg-[#2d4034] text-white hover:bg-[#3f5949] px-5 py-2 rounded-full text-xs uppercase tracking-widest font-medium shadow-md transition">Next →</button>
        </div>
    </div>

    <!-- কুইক জোন নেভিগেশন -->
    <div class="fixed left-4 bottom-5 z-20 hidden sm:flex flex-col gap-1.5">
        <span class="text-[9px] uppercase tracking-widest text-[#2d4034]/70 font-semibold px-2">Quick Jump</span>
        <div class="glass-pavilion rounded-xl p-1.5 flex gap-1">
            <button onclick="jumpZone(0, 0, 26)" class="px-2.5 py-1.5 rounded-lg text-[10px] font-medium hover:bg-[#2d4034] hover:text-white transition">Center</button>
            <button onclick="jumpZone(0, -34, 0)" class="px-2.5 py-1.5 rounded-lg text-[10px] font-medium hover:bg-[#2d4034] hover:text-white transition">North</button>
            <button onclick="jumpZone(34, 0, Math.PI/2)" class="px-2.5 py-1.5 rounded-lg text-[10px] font-medium hover:bg-[#2d4034] hover:text-white transition">East</button>
            <button onclick="jumpZone(-34, 0, -Math.PI/2)" class="px-2.5 py-1.5 rounded-lg text-[10px] font-medium hover:bg-[#2d4034] hover:text-white transition">West</button>
        </div>
    </div>

    <!-- How to Navigate কার্ড -->
    <div id="navCard" class="fixed bottom-5 left-1/2 -translate-x-1/2 z-20 glass-pavilion rounded-xl px-6 py-4 text-center w-[310px]">
        <button onclick="document.getElementById('navCard').style.display='none'" class="absolute top-2 right-2.5 text-stone-400 hover:text-[#2d4034] text-sm">✕</button>
        <p class="text-xs font-semibold text-[#24352a] mb-3">Grand Pavilion Navigation</p>
        <div class="flex justify-around items-start text-[11px] text-stone-600">
            <div>
                <p class="mb-1.5 font-medium text-stone-700">Walk</p>
                <div class="inline-grid grid-cols-3 gap-1">
                    <span></span><span class="bg-white border border-stone-300 rounded px-1.5 py-0.5 font-bold">W</span><span></span>
                    <span class="bg-white border border-stone-300 rounded px-1.5 py-0.5 font-bold">A</span>
                    <span class="bg-white border border-stone-300 rounded px-1.5 py-0.5 font-bold">S</span>
                    <span class="bg-white border border-stone-300 rounded px-1.5 py-0.5 font-bold">D</span>
                </div>
            </div>
            <div>
                <p class="mb-1.5 font-medium text-stone-700">Look & Glide</p>
                <p class="bg-white border border-stone-300 rounded px-2.5 py-1.5 text-[10px]">Drag Mouse to Look<br>Scroll Wheel to Move</p>
            </div>
        </div>
    </div>

    <!-- আর্টওয়ার্ক ডিটেইলস মোডাল -->
    <div id="infoModal" class="fixed inset-0 z-30 hidden items-center justify-center bg-black/70 p-4">
        <div class="bg-[#fafbf9] text-[#1c241d] max-w-4xl w-full overflow-hidden grid md:grid-cols-2 shadow-2xl relative rounded-sm border border-[#2d4034]/15">
            <button id="closeModal" class="absolute top-3 right-3 bg-stone-900/10 hover:bg-[#2d4034] hover:text-white w-8 h-8 rounded-full text-sm transition z-10">✕</button>
            <div class="bg-stone-950 flex items-center justify-center p-4">
                <img id="modalImg" src="" class="max-h-[75vh] w-full object-contain">
            </div>
            <div class="p-8 flex flex-col justify-between space-y-5">
                <div>
                    <span id="modalCat" class="text-[11px] uppercase tracking-[0.2em] text-[#4c6b57] font-semibold"></span>
                    <h2 id="modalTitle" class="serif text-3xl font-bold mt-2"></h2>
                    <p class="text-sm text-stone-600 mt-1">by <a id="modalArtist" href="#" class="underline hover:text-[#2d4034] font-medium"></a></p>
                    <p id="modalCaption" class="text-stone-700 text-sm mt-4 leading-relaxed"></p>
                </div>
                <div class="border-t border-stone-300 pt-4 text-xs text-stone-600 space-y-1">
                    <p><strong>Camera:</strong> <span id="modalCamera"></span></p>
                    <p><strong>Exposure:</strong> <span id="modalSettings"></span></p>
                    <p><strong>Score:</strong> <span id="modalScore" class="font-semibold text-[#2d4034]"></span></p>
                    <a id="modalPortfolioBtn" href="#" class="inline-block mt-3 border border-[#2d4034] text-[#2d4034] hover:bg-[#2d4034] hover:text-white px-4 py-2 text-[11px] uppercase tracking-widest transition">View Artist Portfolio →</a>
                </div>
            </div>
        </div>
    </div>

    <div id="loader" class="fixed inset-0 z-40 bg-[#eef1ed] flex flex-col items-center justify-center">
        <p class="serif italic text-3xl text-[#24352a] mb-3">Opening Celestial Pavilion...</p>
        <div class="w-44 h-[1px] bg-[#2d4034]/20 overflow-hidden"><div class="w-1/2 h-full bg-[#2d4034] animate-pulse"></div></div>
    </div>

    <!-- অডিও ফাইল (assets/audio/hall3.mp3) -->
    <audio id="bgMusic" src="../assets/audio/hall3.mp3" loop preload="auto"></audio>

    <script type="module">
        import * as THREE from 'three';
        import { Reflector } from 'three/addons/objects/Reflector.js';

        const params = new URLSearchParams(window.location.search);
        const exId = params.get('exhibition_id') || '';

        const scene = new THREE.Scene();
        scene.background = new THREE.Color(0xeef1ed);
        scene.fog = new THREE.Fog(0xeef1ed, 65, 165);

        const camera = new THREE.PerspectiveCamera(62, window.innerWidth / window.innerHeight, 0.1, 220);
        camera.position.set(0, 2.2, 34);

        const renderer = new THREE.WebGLRenderer({ antialias: true });
        renderer.setSize(window.innerWidth, window.innerHeight);
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        renderer.shadowMap.enabled = true;
        renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1.06;
        renderer.domElement.style.cursor = 'grab';
        document.body.appendChild(renderer.domElement);

        scene.add(new THREE.HemisphereLight(0xffffff, 0xbec7be, 0.85));
        scene.add(new THREE.AmbientLight(0xf6f9f5, 0.42));

        const sunLight = new THREE.DirectionalLight(0xfffdf5, 1.15);
        sunLight.position.set(24, 42, 20);
        sunLight.castShadow = true;
        sunLight.shadow.mapSize.set(2048, 2048);
        sunLight.shadow.camera.near = 5;
        sunLight.shadow.camera.far = 130;
        sunLight.shadow.camera.left = -52;
        sunLight.shadow.camera.right = 52;
        sunLight.shadow.camera.top = 52;
        sunLight.shadow.camera.bottom = -52;
        sunLight.shadow.bias = -0.0005;
        scene.add(sunLight);

        const texLoader = new THREE.TextureLoader();
        texLoader.setCrossOrigin('anonymous');

        function makeMarbleTextures() {
            const cCan = document.createElement('canvas');
            const bCan = document.createElement('canvas');
            cCan.width = bCan.width = 512;
            cCan.height = bCan.height = 512;
            const c = cCan.getContext('2d'), b = bCan.getContext('2d');
            c.fillStyle = '#f2f3f0'; c.fillRect(0, 0, 512, 512);
            b.fillStyle = '#efefef'; b.fillRect(0, 0, 512, 512);
            for (let i = 0; i < 16; i++) {
                c.strokeStyle = i % 3 === 0 ? 'rgba(186,162,110,0.12)' : 'rgba(120,132,124,0.13)';
                c.lineWidth = 1 + Math.random() * 2.5;
                c.beginPath();
                c.moveTo(Math.random() * 512, 0);
                c.bezierCurveTo(Math.random() * 512, 160, Math.random() * 512, 340, Math.random() * 512, 512);
                c.stroke();
            }
            c.strokeStyle = 'rgba(100,115,105,0.18)'; c.lineWidth = 3;
            b.strokeStyle = '#606060'; b.lineWidth = 4;
            for (let p of [0, 256, 512]) {
                c.beginPath(); c.moveTo(p, 0); c.lineTo(p, 512); c.stroke();
                c.beginPath(); c.moveTo(0, p); c.lineTo(512, p); c.stroke();
                b.beginPath(); b.moveTo(p, 0); b.lineTo(p, 512); b.stroke();
                b.beginPath(); b.moveTo(0, p); b.lineTo(512, p); b.stroke();
            }
            const map = new THREE.CanvasTexture(cCan);
            const bumpMap = new THREE.CanvasTexture(bCan);
            map.wrapS = map.wrapT = bumpMap.wrapS = bumpMap.wrapT = THREE.RepeatWrapping;
            map.repeat.set(22, 22); bumpMap.repeat.set(22, 22);
            return { map, bumpMap };
        }

        function makeGoldPlacard(title, artist) {
            const c = document.createElement('canvas'); c.width = 512; c.height = 128;
            const ctx = c.getContext('2d');
            const grad = ctx.createLinearGradient(0, 0, 512, 128);
            grad.addColorStop(0, '#d8c394');
            grad.addColorStop(0.5, '#f5e8c7');
            grad.addColorStop(1, '#c9af76');
            ctx.fillStyle = grad; ctx.fillRect(0, 0, 512, 128);
            ctx.strokeStyle = '#736034'; ctx.lineWidth = 4; ctx.strokeRect(8, 8, 496, 112);
            ctx.fillStyle = '#212b24'; ctx.font = 'bold 26px Georgia, serif'; ctx.textAlign = 'center';
            ctx.fillText(title.length > 26 ? title.slice(0, 26) + '…' : title, 256, 54);
            ctx.fillStyle = '#3f4f44'; ctx.font = 'italic 20px Georgia, serif';
            ctx.fillText(artist, 256, 90);
            return new THREE.CanvasTexture(c);
        }

        function makePlaceholderTexture(slotNum) {
            const c = document.createElement('canvas'); c.width = 512; c.height = 350;
            const ctx = c.getContext('2d');
            ctx.fillStyle = '#f4f6f3'; ctx.fillRect(0, 0, 512, 350);
            ctx.strokeStyle = '#b9c4bb'; ctx.lineWidth = 4;
            ctx.setLineDash([12, 8]); ctx.strokeRect(24, 24, 464, 302); ctx.setLineDash([]);
            ctx.fillStyle = '#556b5c'; ctx.font = 'italic 28px Georgia, serif'; ctx.textAlign = 'center';
            ctx.fillText('Curated Space', 256, 155);
            ctx.fillStyle = '#85968a'; ctx.font = '18px sans-serif';
            ctx.fillText(`Pavilion Slot #${slotNum} • Available`, 256, 200);
            return new THREE.CanvasTexture(c);
        }

        const wallMat  = new THREE.MeshStandardMaterial({ color: 0xf4f3ef, roughness: 0.9 });
        const sageMat  = new THREE.MeshStandardMaterial({ color: 0xd3ddd4, roughness: 0.85 });
        const oakMat   = new THREE.MeshStandardMaterial({ color: 0xa68966, roughness: 0.55 });
        const goldMat  = new THREE.MeshStandardMaterial({ color: 0xcab072, roughness: 0.25, metalness: 0.82 });
        const trimMat  = new THREE.MeshStandardMaterial({ color: 0xe3e5e0, roughness: 0.65 });

        const W = 88, D = 88, H = 9.5;

        const groundMirror = new Reflector(new THREE.PlaneGeometry(W, D), {
            clipBias: 0.003,
            textureWidth: window.innerWidth * Math.min(window.devicePixelRatio, 1.5),
            textureHeight: window.innerHeight * Math.min(window.devicePixelRatio, 1.5),
            color: 0xd3d8d2
        });
        groundMirror.rotation.x = -Math.PI / 2;
        groundMirror.position.y = -0.01;
        scene.add(groundMirror);

        const marble = makeMarbleTextures();
        const floor = new THREE.Mesh(
            new THREE.PlaneGeometry(W, D),
            new THREE.MeshPhysicalMaterial({
                map: marble.map,
                bumpMap: marble.bumpMap,
                bumpScale: 0.01,
                transparent: true,
                opacity: 0.90,
                roughness: 0.28,
                clearcoat: 0.5,
                clearcoatRoughness: 0.22
            })
        );
        floor.rotation.x = -Math.PI / 2;
        floor.receiveShadow = true;
        scene.add(floor);

        const ceiling = new THREE.Mesh(new THREE.PlaneGeometry(W, D), new THREE.MeshStandardMaterial({ color: 0xf7f8f5, roughness: 0.95 }));
        ceiling.rotation.x = Math.PI / 2; ceiling.position.y = H; scene.add(ceiling);

        for (let x = -38; x <= 38; x += 4.5) {
            const beam = new THREE.Mesh(new THREE.BoxGeometry(0.28, 0.45, 82), oakMat);
            beam.position.set(x, H - 0.22, 0); scene.add(beam);
        }
        for (let z of [-24, 0, 24]) {
            for (let x of [-24, 0, 24]) {
                const sky = new THREE.Mesh(new THREE.PlaneGeometry(14, 14), new THREE.MeshBasicMaterial({ color: 0xffffff }));
                sky.rotation.x = Math.PI / 2; sky.position.set(x, H - 0.08, z); scene.add(sky);
                const pt = new THREE.PointLight(0xffffff, 26, 42, 1.4);
                pt.position.set(x, H - 1.2, z); scene.add(pt);
            }
        }

        const addWall = (w, h, d, x, z, mat = wallMat) => {
            const m = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), mat);
            m.position.set(x, h / 2, z); m.castShadow = true; m.receiveShadow = true; scene.add(m);
            const base = new THREE.Mesh(new THREE.BoxGeometry(w + 0.08, 0.26, d + 0.08), trimMat);
            base.position.set(x, 0.13, z); base.receiveShadow = true; scene.add(base);
            const goldTrim = new THREE.Mesh(new THREE.BoxGeometry(w + 0.1, 0.04, d + 0.1), goldMat);
            goldTrim.position.set(x, 0.28, z); scene.add(goldTrim);
        };

        addWall(W, H, 0.7, 0, -D / 2);
        addWall(W, H, 0.7, 0, D / 2);
        addWall(0.7, H, D, -W / 2, 0);
        addWall(0.7, H, D, W / 2, 0);

        const poolBorder = new THREE.Mesh(new THREE.CylinderGeometry(5.6, 5.9, 0.36, 64), trimMat);
        poolBorder.position.set(0, 0.18, 0); poolBorder.receiveShadow = true; scene.add(poolBorder);
        const poolRim = new THREE.Mesh(new THREE.TorusGeometry(5.6, 0.045, 16, 80), goldMat);
        poolRim.rotation.x = Math.PI / 2; poolRim.position.set(0, 0.37, 0); scene.add(poolRim);
        const water = new THREE.Mesh(
            new THREE.CircleGeometry(5.2, 64),
            new THREE.MeshPhysicalMaterial({ color: 0xa6cbc2, roughness: 0.04, metalness: 0.18, clearcoat: 1 })
        );
        water.rotation.x = -Math.PI / 2; water.position.set(0, 0.38, 0); scene.add(water);

        const centerpiece = new THREE.Group();
        centerpiece.position.set(0, 3.0, 0);
        const coreOrb = new THREE.Mesh(
            new THREE.IcosahedronGeometry(0.68, 2),
            new THREE.MeshPhysicalMaterial({ color: 0xe6f4ef, emissive: 0xa8d5c5, emissiveIntensity: 0.35, roughness: 0.08, metalness: 0.1, clearcoat: 1, transparent: true, opacity: 0.92 })
        );
        centerpiece.add(coreOrb);
        const ring1 = new THREE.Mesh(new THREE.TorusGeometry(1.55, 0.032, 16, 96), goldMat);
        const ring2 = new THREE.Mesh(new THREE.TorusGeometry(2.05, 0.028, 16, 96), goldMat);
        const ring3 = new THREE.Mesh(new THREE.TorusGeometry(2.55, 0.022, 16, 96), new THREE.MeshStandardMaterial({ color: 0x3f5949, roughness: 0.25, metalness: 0.85 }));
        ring1.castShadow = ring2.castShadow = ring3.castShadow = true;
        centerpiece.add(ring1, ring2, ring3);
        const orbLight = new THREE.PointLight(0xd9f5ea, 14, 14, 1.6);
        centerpiece.add(orbLight);
        scene.add(centerpiece);

        const pH = 5.2;
        addWall(18, pH, 0.55, 0, -18, sageMat);
        addWall(18, pH, 0.55, 0, 18, sageMat);
        addWall(0.55, pH, 18, -18, 0, sageMat);
        addWall(0.55, pH, 18, 18, 0, sageMat);
        addWall(16, pH, 0.55, -26, -24);
        addWall(16, pH, 0.55, 26, -24);
        addWall(16, pH, 0.55, -26, 24);
        addWall(16, pH, 0.55, 26, 24);

        const addTree = (x, z) => {
            const g = new THREE.Group(); g.position.set(x, 0, z);
            const pot = new THREE.Mesh(new THREE.CylinderGeometry(0.46, 0.38, 0.62, 32), new THREE.MeshStandardMaterial({ color: 0xf0f1ee, roughness: 0.35 }));
            pot.position.y = 0.31; pot.castShadow = true; pot.receiveShadow = true; g.add(pot);
            const potRim = new THREE.Mesh(new THREE.TorusGeometry(0.46, 0.018, 12, 32), goldMat);
            potRim.rotation.x = Math.PI / 2; potRim.position.y = 0.62; g.add(potRim);
            const soil = new THREE.Mesh(new THREE.CircleGeometry(0.43, 24), new THREE.MeshStandardMaterial({ color: 0x2c2b28, roughness: 0.95 }));
            soil.rotation.x = -Math.PI / 2; soil.position.y = 0.6; g.add(soil);
            const branchMat = new THREE.MeshStandardMaterial({ color: 0x5c4b3c, roughness: 0.85 });
            const leafMat1 = new THREE.MeshStandardMaterial({ color: 0x3b5941, roughness: 0.65 });
            const leafMat2 = new THREE.MeshStandardMaterial({ color: 0x4f7556, roughness: 0.6 });
            [{ rotZ: 0.14, rotX: 0.08, h: 1.35 }, { rotZ: -0.18, rotX: -0.1, h: 1.15 }, { rotZ: 0.06, rotX: -0.16, h: 1.5 }].forEach((s, idx) => {
                const stem = new THREE.Mesh(new THREE.CylinderGeometry(0.022, 0.04, s.h, 8), branchMat);
                stem.position.y = 0.6 + s.h / 2; stem.rotation.set(s.rotX, idx * 2.1, s.rotZ); stem.castShadow = true; g.add(stem);
                for (let j = 0; j < 7; j++) {
                    const ang = (j / 7) * Math.PI * 2;
                    const leaf = new THREE.Mesh(new THREE.SphereGeometry(0.18, 10, 6), j % 2 === 0 ? leafMat1 : leafMat2);
                    leaf.scale.set(1.3, 0.35, 0.85);
                    leaf.position.set(Math.sin(s.rotZ) * s.h * 0.45 + Math.cos(ang) * 0.18, 0.6 + s.h * 0.92 + (Math.random() - 0.5) * 0.18, Math.sin(s.rotX) * s.h * 0.45 + Math.sin(ang) * 0.18);
                    leaf.rotation.set((Math.random() - 0.5) * 0.4, ang, (Math.random() - 0.5) * 0.4);
                    leaf.castShadow = true; g.add(leaf);
                }
            });
            scene.add(g);
        };
        [[-8, -8], [8, -8], [-8, 8], [8, 8], [-39, -39], [39, -39], [-39, 39], [39, 39], [-26, -34], [26, -34], [-26, 34], [26, 34], [-36, -24], [36, -24], [-36, 24], [36, 24], [-14, -14], [14, -14], [-14, 14], [14, 14]].forEach(([x, z]) => addTree(x, z));

        const addBench = (x, z, rotY = 0) => {
            const g = new THREE.Group(); g.position.set(x, 0, z); g.rotation.y = rotY;
            const seat = new THREE.Mesh(new THREE.BoxGeometry(4.4, 0.18, 1.2), oakMat);
            seat.position.y = 0.54; seat.castShadow = true; seat.receiveShadow = true; g.add(seat);
            const leg = new THREE.Mesh(new THREE.BoxGeometry(3.2, 0.44, 0.8), trimMat);
            leg.position.y = 0.22; leg.castShadow = true; g.add(leg);
            scene.add(g);
        };
        addBench(0, -10.5, 0); addBench(0, 10.5, 0); addBench(-10.5, 0, Math.PI / 2); addBench(10.5, 0, Math.PI / 2);
        addBench(-31, -10, Math.PI / 2); addBench(-31, 10, Math.PI / 2); addBench(31, -10, Math.PI / 2); addBench(31, 10, Math.PI / 2);
        addBench(-10, -31, 0); addBench(10, -31, 0); addBench(-10, 31, 0); addBench(10, 31, 0);

        const addPedestal = (x, z, type = 0) => {
            const g = new THREE.Group(); g.position.set(x, 0, z);
            const base = new THREE.Mesh(new THREE.BoxGeometry(1.1, 1.15, 1.1), trimMat);
            base.position.y = 0.575; base.castShadow = true; base.receiveShadow = true; g.add(base);
            const rim = new THREE.Mesh(new THREE.BoxGeometry(1.16, 0.04, 1.16), goldMat);
            rim.position.y = 1.16; g.add(rim);
            let artObj;
            if (type === 0) artObj = new THREE.Mesh(new THREE.OctahedronGeometry(0.42, 0), goldMat);
            else if (type === 1) artObj = new THREE.Mesh(new THREE.TorusGeometry(0.32, 0.08, 16, 48), new THREE.MeshStandardMaterial({ color: 0x3f5949, roughness: 0.25, metalness: 0.8 }));
            else artObj = new THREE.Mesh(new THREE.IcosahedronGeometry(0.36, 1), new THREE.MeshPhysicalMaterial({ color: 0xe6f4ef, roughness: 0.08, clearcoat: 1 }));
            artObj.position.y = 1.65; artObj.castShadow = true; g.add(artObj);
            scene.add(g);
        };
        addPedestal(-31, 0, 0); addPedestal(31, 0, 1); addPedestal(0, -31, 2); addPedestal(0, 31, 0);
        addPedestal(-28, -14, 1); addPedestal(28, -14, 2); addPedestal(-28, 14, 2); addPedestal(28, 14, 1);

        const cordMat = new THREE.MeshStandardMaterial({ color: 0x3b3d3a, roughness: 0.7 });
        const glassGlowMat = new THREE.MeshBasicMaterial({ color: 0xfff8e7 });

        const addClusterGlobes = (x, z, dropY = 5.1) => {
            const g = new THREE.Group(); g.position.set(x, 0, z);
            const canopy = new THREE.Mesh(new THREE.CylinderGeometry(0.42, 0.42, 0.08, 24), goldMat);
            canopy.position.y = H - 0.04; g.add(canopy);
            [{ ox: -0.35, oz: 0.15, dy: 0.5, r: 0.22 }, { ox: 0.35, oz: 0.2, dy: 0.0, r: 0.28 }, { ox: 0.0, oz: -0.32, dy: 0.9, r: 0.18 }].forEach(o => {
                const gy = dropY + o.dy, cordLen = H - gy;
                const cord = new THREE.Mesh(new THREE.CylinderGeometry(0.01, 0.01, cordLen, 6), cordMat);
                cord.position.set(o.ox, gy + cordLen / 2, o.oz); g.add(cord);
                const cap = new THREE.Mesh(new THREE.CylinderGeometry(0.07, 0.09, 0.09, 16), goldMat);
                cap.position.set(o.ox, gy + o.r * 0.95, o.oz); g.add(cap);
                const globe = new THREE.Mesh(new THREE.SphereGeometry(o.r, 20, 20), glassGlowMat);
                globe.position.set(o.ox, gy, o.oz); g.add(globe);
            });
            const lt = new THREE.PointLight(0xfff0cc, 12, 16, 1.5); lt.position.set(0, dropY - 0.2, 0); g.add(lt);
            scene.add(g);
        };
        const addHaloRingLight = (x, z, dropY = 5.4) => {
            const g = new THREE.Group(); g.position.set(x, dropY, z);
            const ring = new THREE.Mesh(new THREE.TorusGeometry(1.15, 0.05, 16, 64), goldMat); ring.rotation.x = Math.PI / 2; g.add(ring);
            const ledRing = new THREE.Mesh(new THREE.TorusGeometry(1.12, 0.032, 12, 64), glassGlowMat); ledRing.rotation.x = Math.PI / 2; g.add(ledRing);
            for (let i = 0; i < 3; i++) {
                const a = (i / 3) * Math.PI * 2;
                const cab = new THREE.Mesh(new THREE.CylinderGeometry(0.008, 0.008, H - dropY, 6), cordMat);
                cab.position.set(Math.cos(a) * 1.15, (H - dropY) / 2, Math.sin(a) * 1.15); g.add(cab);
            }
            const lt = new THREE.PointLight(0xfff4d6, 13, 16, 1.5); lt.position.y = -0.35; g.add(lt);
            scene.add(g);
        };
        const addLinearBarLight = (x, z, dropY = 5.2, rotY = 0) => {
            const g = new THREE.Group(); g.position.set(x, dropY, z); g.rotation.y = rotY;
            const bar = new THREE.Mesh(new THREE.CylinderGeometry(0.04, 0.04, 2.8, 16), goldMat); bar.rotation.z = Math.PI / 2; g.add(bar);
            for (let sx of [-1.1, 1.1]) {
                const cab = new THREE.Mesh(new THREE.CylinderGeometry(0.01, 0.01, H - dropY, 6), cordMat);
                cab.position.set(sx, (H - dropY) / 2, 0); g.add(cab);
            }
            [-1.3, 0, 1.3].forEach(bx => {
                const orb = new THREE.Mesh(new THREE.SphereGeometry(0.18, 16, 16), glassGlowMat);
                orb.position.set(bx, -0.05, 0); g.add(orb);
            });
            const lt = new THREE.PointLight(0xffefc7, 12, 16, 1.5); lt.position.y = -0.3; g.add(lt);
            scene.add(g);
        };
        const addTieredLantern = (x, z, dropY = 5.1) => {
            const g = new THREE.Group(); g.position.set(x, 0, z);
            const cordLen = H - (dropY + 0.4);
            const cord = new THREE.Mesh(new THREE.CylinderGeometry(0.014, 0.014, cordLen, 8), cordMat);
            cord.position.y = dropY + 0.4 + cordLen / 2; g.add(cord);
            const topDisc = new THREE.Mesh(new THREE.CylinderGeometry(0.2, 0.65, 0.14, 32), goldMat);
            topDisc.position.y = dropY + 0.28; g.add(topDisc);
            const midDisc = new THREE.Mesh(new THREE.CylinderGeometry(0.32, 0.92, 0.16, 32), new THREE.MeshStandardMaterial({ color: 0x3f5949, roughness: 0.4, metalness: 0.5 }));
            midDisc.position.y = dropY; g.add(midDisc);
            const bulb = new THREE.Mesh(new THREE.SphereGeometry(0.16, 16, 16), glassGlowMat);
            bulb.position.y = dropY - 0.14; g.add(bulb);
            const lt = new THREE.PointLight(0xfff0cc, 12, 15, 1.5); lt.position.y = dropY - 0.45; g.add(lt);
            scene.add(g);
        };

        addClusterGlobes(-10, -31, 5.0); addClusterGlobes(10, -31, 5.0);
        addHaloRingLight(-10, 31, 5.4); addHaloRingLight(10, 31, 5.4);
        addLinearBarLight(31, -10, 5.2, Math.PI / 2); addLinearBarLight(31, 10, 5.2, Math.PI / 2);
        addTieredLantern(-31, -10, 5.1); addTieredLantern(-31, 10, 5.1);

        const SLOTS = [];
        const pushRow = (xs, y, z, rot) => xs.forEach(x => SLOTS.push({ pos: [x, y, z], rot }));
        const pushCol = (zs, y, x, rot) => zs.forEach(z => SLOTS.push({ pos: [x, y, z], rot }));

        pushRow([-6, -2, 2, 6], 2.55, -17.68, 0); pushRow([-6, -2, 2, 6], 2.55, -18.32, Math.PI);
        pushRow([-6, -2, 2, 6], 2.55, 17.68, Math.PI); pushRow([-6, -2, 2, 6], 2.55, 18.32, 0);
        pushCol([-6, -2, 2, 6], 2.55, -17.68, Math.PI / 2); pushCol([-6, -2, 2, 6], 2.55, -18.32, -Math.PI / 2);
        pushCol([-6, -2, 2, 6], 2.55, 17.68, -Math.PI / 2); pushCol([-6, -2, 2, 6], 2.55, 18.32, Math.PI / 2);
        pushRow([-31.5, -27.8, -24.2, -20.5], 2.55, -23.68, 0); pushRow([-31.5, -27.8, -24.2, -20.5], 2.55, -24.32, Math.PI);
        pushRow([20.5, 24.2, 27.8, 31.5], 2.55, -23.68, 0); pushRow([20.5, 24.2, 27.8, 31.5], 2.55, -24.32, Math.PI);
        pushRow([-31.5, -27.8, -24.2, -20.5], 2.55, 24.32, 0); pushRow([-31.5, -27.8, -24.2, -20.5], 2.55, 23.68, Math.PI);
        pushRow([20.5, 24.2, 27.8, 31.5], 2.55, 24.32, 0); pushRow([20.5, 24.2, 27.8, 31.5], 2.55, 23.68, Math.PI);
        const perimCoords = [-32, -24, -16, -8, 0, 8, 16, 24, 32];
        pushRow(perimCoords, 2.55, -D / 2 + 0.42, 0);
        pushRow(perimCoords, 2.55, D / 2 - 0.42, Math.PI);
        pushCol(perimCoords, 2.55, -W / 2 + 0.42, Math.PI / 2);
        pushCol(perimCoords, 2.55, W / 2 - 0.42, -Math.PI / 2);

        const artworkMeshes = [], tourPositions = [];
        let currentTour = -1, targetTour = null, autoTour = null;

        async function loadArtworks() {
            let artworks = [];
            try {
                const res = await fetch(`../api/gallery.php?exhibition_id=${exId}`);
                const json = await res.json();
                if (json.status === 'success') {
                    artworks = json.data;
                    document.getElementById('hallTitle').textContent = json.exhibition.title;
                }
            } catch (e) { console.error(e); }

            document.getElementById('artCount').textContent = `${artworks.length} / ${SLOTS.length} Exhibited`;

            SLOTS.forEach((slot, i) => {
                const art = artworks[i] || null;
                const group = new THREE.Group();
                group.position.set(...slot.pos);
                group.rotation.y = slot.rot;

                const frameMat = i % 2 === 0 ? goldMat : oakMat;
                const frame = new THREE.Mesh(new THREE.BoxGeometry(2.96, 2.16, 0.11), frameMat);
                frame.castShadow = true; frame.receiveShadow = true; group.add(frame);

                const matBoard = new THREE.Mesh(new THREE.PlaneGeometry(2.74, 1.94), new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.9 }));
                matBoard.position.z = 0.058; group.add(matBoard);

                if (art && art.image_url) {
                    const imgUrl = art.image_url.startsWith('http') ? art.image_url : '../' + art.image_url;
                    const photo = new THREE.Mesh(
                        new THREE.PlaneGeometry(2.48, 1.68),
                        new THREE.MeshBasicMaterial({ map: texLoader.load(imgUrl) })
                    );
                    photo.position.z = 0.064; photo.userData = art; group.add(photo);
                    artworkMeshes.push(photo);

                    const placard = new THREE.Mesh(
                        new THREE.PlaneGeometry(1.3, 0.32),
                        new THREE.MeshStandardMaterial({ map: makeGoldPlacard(art.title, 'by ' + art.artist_name), roughness: 0.3, metalness: 0.55 })
                    );
                    placard.position.set(0, -1.36, 0.05); group.add(placard);

                    const dir = new THREE.Vector3(0, 0, 1).applyAxisAngle(new THREE.Vector3(0, 1, 0), slot.rot);
                    tourPositions.push({
                        pos: new THREE.Vector3(...slot.pos).addScaledVector(dir, 4.3).setY(2.2),
                        lookAt: new THREE.Vector3(...slot.pos)
                    });
                } else {
                    const placeholder = new THREE.Mesh(
                        new THREE.PlaneGeometry(2.48, 1.68),
                        new THREE.MeshBasicMaterial({ map: makePlaceholderTexture(i + 1) })
                    );
                    placeholder.position.z = 0.064; group.add(placeholder);

                    const placard = new THREE.Mesh(
                        new THREE.PlaneGeometry(1.3, 0.32),
                        new THREE.MeshStandardMaterial({ map: makeGoldPlacard('Available Space', `Slot #${i + 1}`), roughness: 0.35, metalness: 0.45 })
                    );
                    placard.position.set(0, -1.36, 0.05); group.add(placard);
                }

                const lightBar = new THREE.Mesh(new THREE.BoxGeometry(1.0, 0.05, 0.08), goldMat);
                lightBar.position.set(0, 1.24, 0.22); group.add(lightBar);

                scene.add(group);
            });

            document.getElementById('loader').style.display = 'none';
        }
        loadArtworks();

        // MP3 ব্যাকগ্রাউন্ড অডিও + ভলিউম স্লাইডার
        const bgMusic = document.getElementById('bgMusic');
        const audioBtn = document.getElementById('audioBtn');
        const volSlider = document.getElementById('volSlider');
        let soundOn = false;

        bgMusic.volume = parseFloat(volSlider.value) / 100;

        audioBtn.addEventListener('click', () => {
            if (!soundOn) {
                bgMusic.play().then(() => {
                    soundOn = true;
                    audioBtn.textContent = bgMusic.volume === 0 ? '🔇 Muted' : '🔊 Sound On';
                }).catch(err => console.error('Audio play error:', err));
            } else {
                bgMusic.pause();
                soundOn = false;
                audioBtn.textContent = '🔇 Sound';
            }
        });

        volSlider.addEventListener('input', () => {
            bgMusic.volume = parseFloat(volSlider.value) / 100;
            if (soundOn) {
                audioBtn.textContent = bgMusic.volume === 0 ? '🔇 Muted' : '🔊 Sound On';
            }
        });

        const nextStop = () => {
            if (!tourPositions.length) return;
            currentTour = (currentTour + 1) % tourPositions.length;
            targetTour = tourPositions[currentTour];
        };
        document.getElementById('tourBtn').addEventListener('click', nextStop);
        document.getElementById('autoBtn').addEventListener('click', () => {
            if (autoTour) {
                clearInterval(autoTour); autoTour = null;
                document.getElementById('autoBtn').textContent = '▶ Auto Tour';
            } else {
                nextStop();
                autoTour = setInterval(nextStop, 5500);
                document.getElementById('autoBtn').textContent = '⏸ Stop Tour';
            }
        });

        const keys = {};
        let targetYaw = 0, targetPitch = 0, yaw = 0, pitch = 0;
        const targetPos = camera.position.clone();
        let isDragging = false, prevX = 0, prevY = 0, downX = 0, downY = 0;

        window.jumpZone = (x, z, rotY) => {
            targetTour = null;
            targetPos.set(x, 2.2, z);
            targetYaw = rotY;
            targetPitch = 0;
        };

        window.addEventListener('keydown', e => {
            const k = e.key.toLowerCase(); keys[k] = true;
            if (['arrowup', 'arrowdown', 'arrowleft', 'arrowright'].includes(k)) { e.preventDefault(); targetTour = null; }
        });
        window.addEventListener('keyup', e => keys[e.key.toLowerCase()] = false);
        renderer.domElement.addEventListener('mousedown', e => {
            isDragging = true; prevX = downX = e.clientX; prevY = downY = e.clientY;
            targetTour = null; renderer.domElement.style.cursor = 'grabbing';
        });
        window.addEventListener('mouseup', () => { isDragging = false; renderer.domElement.style.cursor = 'grab'; });
        window.addEventListener('mousemove', e => {
            if (!isDragging) return;
            targetYaw -= (e.clientX - prevX) * 0.0045;
            targetPitch -= (e.clientY - prevY) * 0.0032;
            targetPitch = Math.max(-Math.PI / 3, Math.min(Math.PI / 3, targetPitch));
            prevX = e.clientX; prevY = e.clientY;
        });
        window.addEventListener('wheel', e => {
            if (e.target.tagName !== 'CANVAS') return;
            e.preventDefault(); targetTour = null;
            const fwd = new THREE.Vector3(-Math.sin(targetYaw), 0, -Math.cos(targetYaw));
            targetPos.addScaledVector(fwd, -e.deltaY * 0.022);
        }, { passive: false });

        const raycaster = new THREE.Raycaster(), mouse = new THREE.Vector2();
        window.addEventListener('click', e => {
            if (e.target.tagName !== 'CANVAS' || Math.hypot(e.clientX - downX, e.clientY - downY) > 6) return;
            mouse.x = (e.clientX / window.innerWidth) * 2 - 1;
            mouse.y = -(e.clientY / window.innerHeight) * 2 + 1;
            raycaster.setFromCamera(mouse, camera);
            const hits = raycaster.intersectObjects(artworkMeshes);
            if (hits.length > 0) {
                const a = hits[0].object.userData;
                document.getElementById('modalImg').src = a.image_url ? (a.image_url.startsWith('http') ? a.image_url : '../' + a.image_url) : '';
                document.getElementById('modalCat').textContent = a.category_name;
                document.getElementById('modalTitle').textContent = a.title;
                document.getElementById('modalArtist').textContent = a.artist_name;
                document.getElementById('modalArtist').href = '../portfolio.php?id=' + a.artist_id;
                document.getElementById('modalPortfolioBtn').href = '../portfolio.php?id=' + a.artist_id;
                document.getElementById('modalCaption').textContent = a.caption || 'No artist statement provided.';
                document.getElementById('modalCamera').textContent = a.exif_camera || 'Unknown';
                document.getElementById('modalSettings').textContent = a.exif_settings || 'N/A';
                document.getElementById('modalScore').textContent = (a.avg_score || '—') + (a.avg_score > 0 ? ' / 10' : '');
                document.getElementById('infoModal').classList.replace('hidden', 'flex');
            }
        });
        document.getElementById('closeModal').addEventListener('click', () => document.getElementById('infoModal').classList.replace('flex', 'hidden'));

        function animate() {
            requestAnimationFrame(animate);
            ring1.rotation.x += 0.007; ring1.rotation.y += 0.005;
            ring2.rotation.y -= 0.006; ring2.rotation.z += 0.004;
            ring3.rotation.x -= 0.004; ring3.rotation.z -= 0.005;
            coreOrb.rotation.y += 0.008;
            centerpiece.position.y = 2.9 + Math.sin(Date.now() * 0.0012) * 0.12;

            const speed = 0.28;
            const fwd = new THREE.Vector3(-Math.sin(targetYaw), 0, -Math.cos(targetYaw));
            const right = new THREE.Vector3(Math.cos(targetYaw), 0, -Math.sin(targetYaw));

            if (keys['w'] || keys['arrowup']) { targetPos.addScaledVector(fwd, speed); targetTour = null; }
            if (keys['s'] || keys['arrowdown']) { targetPos.addScaledVector(fwd, -speed); targetTour = null; }
            if (keys['a']) { targetPos.addScaledVector(right, -speed); targetTour = null; }
            if (keys['d']) { targetPos.addScaledVector(right, speed); targetTour = null; }
            if (keys['arrowleft']) { targetYaw += 0.032; targetTour = null; }
            if (keys['arrowright']) { targetYaw -= 0.032; targetTour = null; }

            targetPos.x = Math.max(-41.5, Math.min(41.5, targetPos.x));
            targetPos.z = Math.max(-41.5, Math.min(41.5, targetPos.z));

            if (targetTour) {
                camera.position.lerp(targetTour.pos, 0.045);
                camera.lookAt(targetTour.lookAt);
                targetPos.copy(camera.position);
                targetYaw = yaw = camera.rotation.y;
                targetPitch = pitch = camera.rotation.x;
            } else {
                camera.position.lerp(targetPos, 0.065);
                yaw += (targetYaw - yaw) * 0.075;
                pitch += (targetPitch - pitch) * 0.075;
                camera.rotation.order = 'YXZ';
                camera.rotation.y = yaw;
                camera.rotation.x = pitch;
            }
            renderer.render(scene, camera);
        }
        animate();

        window.addEventListener('resize', () => {
            camera.aspect = window.innerWidth / window.innerHeight;
            camera.updateProjectionMatrix();
            renderer.setSize(window.innerWidth, window.innerHeight);
        });
    </script>
</body>
</html>