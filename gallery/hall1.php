<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grand Virtual Exhibition Hall — ExhibitionFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,500&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body { margin: 0; overflow: hidden; font-family: 'Inter', sans-serif; background: #dfd8cc; }
        .serif { font-family: 'Cormorant Garamond', serif; }
        canvas { display: block; outline: none; }
        .glass-hud { background: rgba(255, 253, 249, 0.88); backdrop-filter: blur(14px); border: 1px solid rgba(28, 25, 23, 0.09); box-shadow: 0 8px 32px rgba(0,0,0,0.08); color: #1c1917; }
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

    <!-- টপ HUD -->
    <div class="fixed top-4 left-4 right-4 flex justify-between items-center z-20 pointer-events-none gap-2">
        <a href="../index.php" class="pointer-events-auto glass-hud px-4 py-2 rounded-full text-xs uppercase tracking-widest font-semibold hover:bg-stone-900 hover:text-white transition">← All Halls</a>
        <div class="glass-hud px-5 py-2 rounded-full hidden md:flex items-center gap-3">
            <span id="hallTitle" class="serif text-lg font-bold tracking-wide">Grand Exhibition Hall</span>
            <span id="artCount" class="text-[10px] uppercase tracking-widest bg-stone-200 px-2.5 py-0.5 rounded-full text-stone-700">0 Works</span>
        </div>
        <div class="flex items-center gap-2 pointer-events-auto">
            <div class="glass-hud px-3 py-1.5 rounded-full flex items-center gap-2">
                <button id="audioBtn" class="text-xs font-medium hover:text-stone-950 transition whitespace-nowrap">🔇 Sound</button>
                <input id="volSlider" type="range" min="0" max="100" value="40" title="Adjust Volume" class="w-16 h-1 accent-stone-800 cursor-pointer">
            </div>
            <button id="autoBtn" class="glass-hud px-3.5 py-2 rounded-full text-xs font-medium hover:bg-stone-900 hover:text-white transition">▶ Auto Tour</button>
            <button id="tourBtn" class="bg-stone-900 text-white hover:bg-stone-700 px-5 py-2 rounded-full text-xs uppercase tracking-widest font-medium shadow-md transition">Next →</button>
        </div>
    </div>

    <!-- How to Navigate কার্ড -->
    <div id="navCard" class="fixed bottom-5 left-1/2 -translate-x-1/2 z-20 glass-hud rounded-xl px-6 py-4 text-center w-[310px]">
        <button onclick="document.getElementById('navCard').style.display='none'" class="absolute top-2 right-2.5 text-stone-400 hover:text-stone-900 text-sm">✕</button>
        <p class="text-xs font-semibold text-stone-800 mb-3">How to Navigate</p>
        <div class="flex justify-around items-start text-[11px] text-stone-600">
            <div>
                <p class="mb-1.5 font-medium text-stone-700">Walk</p>
                <div class="inline-grid grid-cols-3 gap-1">
                    <span></span><span class="bg-stone-100 border border-stone-300 rounded px-1.5 py-0.5 font-bold">W</span><span></span>
                    <span class="bg-stone-100 border border-stone-300 rounded px-1.5 py-0.5 font-bold">A</span>
                    <span class="bg-stone-100 border border-stone-300 rounded px-1.5 py-0.5 font-bold">S</span>
                    <span class="bg-stone-100 border border-stone-300 rounded px-1.5 py-0.5 font-bold">D</span>
                </div>
            </div>
            <div>
                <p class="mb-1.5 font-medium text-stone-700">Look & Glide</p>
                <p class="bg-stone-100 border border-stone-300 rounded px-2.5 py-1.5 text-[10px]">Drag Mouse to Look<br>Scroll Wheel to Move</p>
            </div>
        </div>
    </div>

    <!-- আর্টওয়ার্ক ডিটেইলস মোডাল -->
    <div id="infoModal" class="fixed inset-0 z-30 hidden items-center justify-center bg-black/75 p-4">
        <div class="bg-[#faf8f5] text-stone-900 max-w-4xl w-full overflow-hidden grid md:grid-cols-2 shadow-2xl relative rounded-sm">
            <button id="closeModal" class="absolute top-3 right-3 bg-stone-900/10 hover:bg-stone-900 hover:text-white w-8 h-8 rounded-full text-sm transition z-10">✕</button>
            <div class="bg-stone-950 flex items-center justify-center p-4">
                <img id="modalImg" src="" class="max-h-[75vh] w-full object-contain">
            </div>
            <div class="p-8 flex flex-col justify-between space-y-5">
                <div>
                    <span id="modalCat" class="text-[11px] uppercase tracking-[0.2em] text-stone-500"></span>
                    <h2 id="modalTitle" class="serif text-3xl font-bold mt-2"></h2>
                    <p class="text-sm text-stone-600 mt-1">by <a id="modalArtist" href="#" class="underline hover:text-stone-950 font-medium"></a></p>
                    <p id="modalCaption" class="text-stone-700 text-sm mt-4 leading-relaxed"></p>
                </div>
                <div class="border-t border-stone-300 pt-4 text-xs text-stone-600 space-y-1">
                    <p><strong>Camera:</strong> <span id="modalCamera"></span></p>
                    <p><strong>Exposure:</strong> <span id="modalSettings"></span></p>
                    <p><strong>Score:</strong> <span id="modalScore" class="font-semibold text-stone-900"></span></p>
                    <a id="modalPortfolioBtn" href="#" class="inline-block mt-3 border border-stone-900 text-stone-900 hover:bg-stone-900 hover:text-white px-4 py-2 text-[11px] uppercase tracking-widest transition">View Artist Portfolio →</a>
                </div>
            </div>
        </div>
    </div>

    <div id="loader" class="fixed inset-0 z-40 bg-[#e6dfd3] flex flex-col items-center justify-center">
        <p class="serif italic text-3xl text-stone-800 mb-3">Entering Grand Gallery...</p>
        <div class="w-40 h-[1px] bg-stone-400/50 overflow-hidden"><div class="w-1/2 h-full bg-stone-900 animate-pulse"></div></div>
    </div>

    <!-- অডিও ফাইল (assets/audio/hall1.mp3) -->
    <audio id="bgMusic" src="../assets/audio/hall1.mp3" loop preload="auto"></audio>

    <script type="module">
        import * as THREE from 'three';
        import { Reflector } from 'three/addons/objects/Reflector.js';

        const params = new URLSearchParams(window.location.search);
        const exId = params.get('exhibition_id') || '';

        const scene = new THREE.Scene();
        scene.background = new THREE.Color(0xdfd8cc);
        scene.fog = new THREE.Fog(0xdfd8cc, 48, 125);

        const camera = new THREE.PerspectiveCamera(62, window.innerWidth / window.innerHeight, 0.1, 180);
        camera.position.set(0, 2.05, 22);

        const renderer = new THREE.WebGLRenderer({ antialias: true });
        renderer.setSize(window.innerWidth, window.innerHeight);
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        renderer.shadowMap.enabled = true;
        renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1.08;
        renderer.domElement.style.cursor = 'grab';
        document.body.appendChild(renderer.domElement);

        scene.add(new THREE.HemisphereLight(0xfffaf0, 0x9c9284, 0.7));
        scene.add(new THREE.AmbientLight(0xfff5e4, 0.36));

        const sunLight = new THREE.DirectionalLight(0xfff5e0, 1.18);
        sunLight.position.set(16, 26, 18);
        sunLight.castShadow = true;
        sunLight.shadow.mapSize.set(2048, 2048);
        sunLight.shadow.camera.near = 2;
        sunLight.shadow.camera.far = 85;
        sunLight.shadow.camera.left = -36;
        sunLight.shadow.camera.right = 36;
        sunLight.shadow.camera.top = 36;
        sunLight.shadow.camera.bottom = -36;
        sunLight.shadow.bias = -0.0005;
        scene.add(sunLight);

        const texLoader = new THREE.TextureLoader();
        texLoader.setCrossOrigin('anonymous');

        function makeTileTextures() {
            const cCan = document.createElement('canvas');
            const bCan = document.createElement('canvas');
            cCan.width = bCan.width = 512;
            cCan.height = bCan.height = 512;
            const c = cCan.getContext('2d'), b = bCan.getContext('2d');
            c.fillStyle = '#d4d0c9'; c.fillRect(0, 0, 512, 512);
            b.fillStyle = '#e5e5e5'; b.fillRect(0, 0, 512, 512);
            for (let i = 0; i < 1800; i++) {
                const x = Math.random() * 512, y = Math.random() * 512, s = 1 + Math.random() * 2.8;
                c.fillStyle = Math.random() > 0.5 ? 'rgba(110,104,96,0.22)' : 'rgba(255,255,255,0.45)';
                c.fillRect(x, y, s, s);
            }
            c.strokeStyle = 'rgba(85,80,72,0.26)'; c.lineWidth = 4;
            b.strokeStyle = '#3a3a3a'; b.lineWidth = 5;
            for (let p of [0, 256, 512]) {
                c.beginPath(); c.moveTo(p, 0); c.lineTo(p, 512); c.stroke();
                c.beginPath(); c.moveTo(0, p); c.lineTo(512, p); c.stroke();
                b.beginPath(); b.moveTo(p, 0); b.lineTo(p, 512); b.stroke();
                b.beginPath(); b.moveTo(0, p); b.lineTo(512, p); b.stroke();
            }
            const map = new THREE.CanvasTexture(cCan);
            const bumpMap = new THREE.CanvasTexture(bCan);
            map.wrapS = map.wrapT = bumpMap.wrapS = bumpMap.wrapT = THREE.RepeatWrapping;
            map.repeat.set(14, 14); bumpMap.repeat.set(14, 14);
            return { map, bumpMap };
        }

        function makeGoldPlacard(title, artist) {
            const c = document.createElement('canvas'); c.width = 512; c.height = 128;
            const ctx = c.getContext('2d');
            const grad = ctx.createLinearGradient(0, 0, 512, 128);
            grad.addColorStop(0, '#c8a962');
            grad.addColorStop(0.5, '#f0dc9d');
            grad.addColorStop(1, '#b89448');
            ctx.fillStyle = grad;
            ctx.fillRect(0, 0, 512, 128);
            ctx.strokeStyle = '#6e5520';
            ctx.lineWidth = 4;
            ctx.strokeRect(8, 8, 496, 112);
            ctx.fillStyle = '#261d09';
            ctx.font = 'bold 26px Georgia, serif';
            ctx.textAlign = 'center';
            ctx.fillText(title.length > 26 ? title.slice(0, 26) + '…' : title, 256, 54);
            ctx.fillStyle = '#3d2f11';
            ctx.font = 'italic 20px Georgia, serif';
            ctx.fillText(artist, 256, 90);
            return new THREE.CanvasTexture(c);
        }

        function makePlaceholderTexture(slotNum) {
            const c = document.createElement('canvas'); c.width = 512; c.height = 350;
            const ctx = c.getContext('2d');
            ctx.fillStyle = '#eae5dc';
            ctx.fillRect(0, 0, 512, 350);
            ctx.strokeStyle = '#c5bcae';
            ctx.lineWidth = 4;
            ctx.setLineDash([12, 8]);
            ctx.strokeRect(24, 24, 464, 302);
            ctx.setLineDash([]);
            ctx.fillStyle = '#8a8275';
            ctx.font = 'italic 28px Georgia, serif';
            ctx.textAlign = 'center';
            ctx.fillText('Curating Artwork', 256, 155);
            ctx.fillStyle = '#a89f91';
            ctx.font = '18px sans-serif';
            ctx.fillText(`Gallery Slot #${slotNum} • Available`, 256, 200);
            return new THREE.CanvasTexture(c);
        }

        const wallMat = new THREE.MeshStandardMaterial({ color: 0xd8d1c5, roughness: 0.92 });
        const trimMat = new THREE.MeshStandardMaterial({ color: 0xc2b9a9, roughness: 0.72 });
        const woodMat = new THREE.MeshStandardMaterial({ color: 0x7d6045, roughness: 0.44, metalness: 0.05 });
        const leatherMat = new THREE.MeshStandardMaterial({ color: 0x3b2f26, roughness: 0.42 });
        const brassMat = new THREE.MeshStandardMaterial({ color: 0xc5a869, roughness: 0.25, metalness: 0.8 });

        const W = 56, D = 56, H = 7.6;

        const mirrorGeo = new THREE.PlaneGeometry(W, D);
        const groundMirror = new Reflector(mirrorGeo, {
            clipBias: 0.003,
            textureWidth: window.innerWidth * Math.min(window.devicePixelRatio, 1.5),
            textureHeight: window.innerHeight * Math.min(window.devicePixelRatio, 1.5),
            color: 0xbcb6ac
        });
        groundMirror.rotation.x = -Math.PI / 2;
        groundMirror.position.y = -0.01;
        scene.add(groundMirror);

        const tiles = makeTileTextures();
        const floor = new THREE.Mesh(
            new THREE.PlaneGeometry(W, D),
            new THREE.MeshPhysicalMaterial({
                map: tiles.map,
                bumpMap: tiles.bumpMap,
                bumpScale: 0.012,
                transparent: true,
                opacity: 0.92,
                roughness: 0.35,
                clearcoat: 0.4,
                clearcoatRoughness: 0.35
            })
        );
        floor.rotation.x = -Math.PI / 2;
        floor.receiveShadow = true;
        scene.add(floor);

        const ceiling = new THREE.Mesh(new THREE.PlaneGeometry(W, D), new THREE.MeshStandardMaterial({ color: 0xe6dfd3, roughness: 0.95 }));
        ceiling.rotation.x = Math.PI / 2; ceiling.position.y = H; scene.add(ceiling);

        for (let z of [-16, 0, 16]) {
            for (let x of [-16, 0, 16]) {
                const frame = new THREE.Mesh(new THREE.BoxGeometry(9.6, 0.28, 6.6), trimMat);
                frame.position.set(x, H - 0.12, z); scene.add(frame);
                const sky = new THREE.Mesh(
                    new THREE.PlaneGeometry(8.8, 5.8),
                    new THREE.MeshStandardMaterial({ color: 0xffffff, emissive: 0xfff8e6, emissiveIntensity: 1.35, roughness: 0.1 })
                );
                sky.rotation.x = Math.PI / 2; sky.position.set(x, H - 0.27, z); scene.add(sky);
                const glow = new THREE.PointLight(0xfff5dc, 22, 28, 1.5);
                glow.position.set(x, H - 0.9, z); scene.add(glow);
            }
        }

        const addWall = (w, h, d, x, z) => {
            const m = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), wallMat);
            m.position.set(x, h / 2, z); m.castShadow = true; m.receiveShadow = true; scene.add(m);
            const base = new THREE.Mesh(new THREE.BoxGeometry(w + 0.08, 0.24, d + 0.08), trimMat);
            base.position.set(x, 0.12, z); base.receiveShadow = true; scene.add(base);
        };

        addWall(W, H, 0.6, 0, -D / 2);
        addWall(W, H, 0.6, 0, D / 2);
        addWall(0.6, H, D, -W / 2, 0);
        addWall(0.6, H, D, W / 2, 0);

        const winW = 24, winH = 4.0, winY = 3.2;
        const forestTex = texLoader.load('https://images.unsplash.com/photo-1448375240586-882707db888b?w=1600&q=80');
        forestTex.colorSpace = THREE.SRGBColorSpace;
        const forest = new THREE.Mesh(new THREE.PlaneGeometry(winW, winH), new THREE.MeshBasicMaterial({ map: forestTex }));
        forest.rotation.y = -Math.PI / 2;
        forest.position.set(W / 2 - 0.34, winY, 0);
        scene.add(forest);

        const winTop = new THREE.Mesh(new THREE.BoxGeometry(0.95, 0.28, winW + 0.4), trimMat);
        winTop.position.set(W / 2 - 0.52, winY + winH / 2 + 0.12, 0); winTop.castShadow = true; scene.add(winTop);
        const winLeft = new THREE.Mesh(new THREE.BoxGeometry(0.95, winH + 0.4, 0.28), trimMat);
        winLeft.position.set(W / 2 - 0.52, winY, -winW / 2 - 0.12); scene.add(winLeft);
        const winRight = new THREE.Mesh(new THREE.BoxGeometry(0.95, winH + 0.4, 0.28), trimMat);
        winRight.position.set(W / 2 - 0.52, winY, winW / 2 + 0.12); scene.add(winRight);
        const sill = new THREE.Mesh(new THREE.BoxGeometry(1.15, 0.18, winW + 0.5), woodMat);
        sill.position.set(W / 2 - 0.6, winY - winH / 2 - 0.06, 0); sill.castShadow = true; sill.receiveShadow = true; scene.add(sill);

        const glass = new THREE.Mesh(
            new THREE.PlaneGeometry(winW, winH),
            new THREE.MeshPhysicalMaterial({ color: 0xffffff, transparent: true, opacity: 0.12, roughness: 0.05, metalness: 0.1 })
        );
        glass.rotation.y = -Math.PI / 2; glass.position.set(W / 2 - 0.42, winY, 0); scene.add(glass);

        const pH = 4.8;
        addWall(11, pH, 0.5, 0, -11);
        addWall(11, pH, 0.5, 0, 11);
        addWall(0.5, pH, 11, -13, -6);
        addWall(0.5, pH, 11, -13, 10);
        addWall(0.5, pH, 11, 13, -6);
        addWall(0.5, pH, 11, 13, 10);
        addWall(9, pH, 0.5, -20, -16);
        addWall(9, pH, 0.5, 20, -16);

        const addRoundBench = (x, z) => {
            const top = new THREE.Mesh(new THREE.CylinderGeometry(1.25, 1.25, 0.18, 32), leatherMat);
            top.position.set(x, 0.55, z); top.castShadow = true; top.receiveShadow = true; scene.add(top);
            const base = new THREE.Mesh(new THREE.CylinderGeometry(0.75, 0.9, 0.46, 24), woodMat);
            base.position.set(x, 0.23, z); base.castShadow = true; base.receiveShadow = true; scene.add(base);
        };
        const addLongBench = (x, z, rotY = 0) => {
            const g = new THREE.Group(); g.position.set(x, 0, z); g.rotation.y = rotY;
            const seat = new THREE.Mesh(new THREE.BoxGeometry(3.8, 0.18, 1.05), leatherMat);
            seat.position.y = 0.52; seat.castShadow = true; seat.receiveShadow = true; g.add(seat);
            const legL = new THREE.Mesh(new THREE.BoxGeometry(0.28, 0.44, 0.85), woodMat);
            legL.position.set(-1.35, 0.22, 0); legL.castShadow = true; g.add(legL);
            const legR = new THREE.Mesh(new THREE.BoxGeometry(0.28, 0.44, 0.85), woodMat);
            legR.position.set(1.35, 0.22, 0); legR.castShadow = true; g.add(legR);
            scene.add(g);
        };

        addRoundBench(W / 2 - 4.2, -5); addRoundBench(W / 2 - 4.2, 5);
        addRoundBench(-W / 2 + 4.2, -6); addRoundBench(-W / 2 + 4.2, 10);
        addLongBench(-6.5, 0, Math.PI / 2); addLongBench(6.5, 0, Math.PI / 2);
        addLongBench(0, -18, 0); addLongBench(0, 18, 0);

        const addPendantLight = (x, z, dropY = 3.6) => {
            const g = new THREE.Group();
            const cordLen = H - dropY;
            const cord = new THREE.Mesh(new THREE.CylinderGeometry(0.014, 0.014, cordLen, 8), new THREE.MeshStandardMaterial({ color: 0x3b352e, roughness: 0.8 }));
            cord.position.set(x, dropY + cordLen / 2, z); g.add(cord);
            const shade = new THREE.Mesh(new THREE.CylinderGeometry(0.14, 0.34, 0.32, 24, 1, true), new THREE.MeshStandardMaterial({ color: 0xb59c80, roughness: 0.65, side: THREE.DoubleSide }));
            shade.position.set(x, dropY, z); shade.castShadow = true; g.add(shade);
            const bulb = new THREE.Mesh(new THREE.SphereGeometry(0.08, 12, 12), new THREE.MeshBasicMaterial({ color: 0xfff6dc }));
            bulb.position.set(x, dropY - 0.06, z); g.add(bulb);
            const light = new THREE.PointLight(0xffe9c2, 10, 8, 1.8);
            light.position.set(x, dropY - 0.25, z); g.add(light);
            scene.add(g);
        };

        addPendantLight(W / 2 - 4.2, -5.8, 3.85); addPendantLight(W / 2 - 4.2, -4.2, 4.15);
        addPendantLight(W / 2 - 4.2, 4.2, 3.85); addPendantLight(W / 2 - 4.2, 5.8, 4.15);

        const addPlant = (x, z) => {
            const pot = new THREE.Mesh(new THREE.CylinderGeometry(0.4, 0.3, 0.78, 16), new THREE.MeshStandardMaterial({ color: 0xf4f0e8, roughness: 0.4 }));
            pot.position.set(x, 0.39, z); pot.castShadow = true; pot.receiveShadow = true; scene.add(pot);
            const leafMat = new THREE.MeshStandardMaterial({ color: 0x4b6e44, roughness: 0.7 });
            for (let i = 0; i < 6; i++) {
                const leaf = new THREE.Mesh(new THREE.ConeGeometry(0.3, 0.95, 6), leafMat);
                const ang = (i / 6) * Math.PI * 2;
                leaf.position.set(x + Math.cos(ang) * 0.2, 1.05 + Math.random() * 0.22, z + Math.sin(ang) * 0.2);
                leaf.rotation.z = (Math.random() - 0.5) * 0.6;
                leaf.rotation.x = (Math.random() - 0.5) * 0.6;
                leaf.castShadow = true; scene.add(leaf);
            }
        };
        [[-25, -25], [25, -25], [-25, 25], [25, 25], [-13, 0], [13, 0], [-6, -11], [6, -11]].forEach(([x, z]) => addPlant(x, z));

        const ped = new THREE.Mesh(new THREE.BoxGeometry(1.3, 1.2, 1.3), new THREE.MeshStandardMaterial({ color: 0xf0ece4, roughness: 0.35 }));
        ped.position.set(0, 0.6, 0); ped.castShadow = true; ped.receiveShadow = true; scene.add(ped);
        const sculpture = new THREE.Mesh(new THREE.TorusKnotGeometry(0.42, 0.11, 96, 16), brassMat);
        sculpture.position.set(0, 1.85, 0); sculpture.castShadow = true; scene.add(sculpture);

        const dustGeo = new THREE.BufferGeometry();
        const dustPos = new Float32Array(320 * 3);
        for (let i = 0; i < 320; i++) {
            dustPos[i * 3] = (Math.random() - 0.5) * 52;
            dustPos[i * 3 + 1] = 0.6 + Math.random() * 6.2;
            dustPos[i * 3 + 2] = (Math.random() - 0.5) * 52;
        }
        dustGeo.setAttribute('position', new THREE.BufferAttribute(dustPos, 3));
        const dust = new THREE.Points(dustGeo, new THREE.PointsMaterial({ color: 0xfff3d1, size: 0.06, transparent: true, opacity: 0.5 }));
        scene.add(dust);

        const SLOTS = [
            { pos: [-3.5, 2.4, -10.72], rot: 0 }, { pos: [0, 2.4, -10.72], rot: 0 }, { pos: [3.5, 2.4, -10.72], rot: 0 },
            { pos: [-3.5, 2.4, -11.28], rot: Math.PI }, { pos: [0, 2.4, -11.28], rot: Math.PI }, { pos: [3.5, 2.4, -11.28], rot: Math.PI },
            { pos: [-3.5, 2.4, 10.72], rot: Math.PI }, { pos: [0, 2.4, 10.72], rot: Math.PI }, { pos: [3.5, 2.4, 10.72], rot: Math.PI },
            { pos: [-3.5, 2.4, 11.28], rot: 0 }, { pos: [0, 2.4, 11.28], rot: 0 }, { pos: [3.5, 2.4, 11.28], rot: 0 },
            { pos: [-12.72, 2.4, -9], rot: Math.PI / 2 }, { pos: [-12.72, 2.4, -3], rot: Math.PI / 2 },
            { pos: [-13.28, 2.4, -9], rot: -Math.PI / 2 }, { pos: [-13.28, 2.4, -3], rot: -Math.PI / 2 },
            { pos: [-12.72, 2.4, 7], rot: Math.PI / 2 }, { pos: [-12.72, 2.4, 13], rot: Math.PI / 2 },
            { pos: [-13.28, 2.4, 7], rot: -Math.PI / 2 }, { pos: [-13.28, 2.4, 13], rot: -Math.PI / 2 },
            { pos: [12.72, 2.4, -9], rot: -Math.PI / 2 }, { pos: [12.72, 2.4, -3], rot: -Math.PI / 2 },
            { pos: [13.28, 2.4, -9], rot: Math.PI / 2 }, { pos: [13.28, 2.4, -3], rot: Math.PI / 2 },
            { pos: [12.72, 2.4, 7], rot: -Math.PI / 2 }, { pos: [12.72, 2.4, 13], rot: -Math.PI / 2 },
            { pos: [13.28, 2.4, 7], rot: Math.PI / 2 }, { pos: [13.28, 2.4, 13], rot: Math.PI / 2 },
            { pos: [-22, 2.4, -15.72], rot: 0 }, { pos: [-18, 2.4, -15.72], rot: 0 },
            { pos: [-22, 2.4, -16.28], rot: Math.PI }, { pos: [-18, 2.4, -16.28], rot: Math.PI },
            { pos: [18, 2.4, -15.72], rot: 0 }, { pos: [22, 2.4, -15.72], rot: 0 },
            { pos: [18, 2.4, -16.28], rot: Math.PI }, { pos: [22, 2.4, -16.28], rot: Math.PI },
            { pos: [-18, 2.4, -D / 2 + 0.35], rot: 0 }, { pos: [-9, 2.4, -D / 2 + 0.35], rot: 0 },
            { pos: [0, 2.4, -D / 2 + 0.35], rot: 0 }, { pos: [9, 2.4, -D / 2 + 0.35], rot: 0 }, { pos: [18, 2.4, -D / 2 + 0.35], rot: 0 },
            { pos: [-15, 2.4, D / 2 - 0.35], rot: Math.PI }, { pos: [-5, 2.4, D / 2 - 0.35], rot: Math.PI },
            { pos: [5, 2.4, D / 2 - 0.35], rot: Math.PI }, { pos: [15, 2.4, D / 2 - 0.35], rot: Math.PI },
            { pos: [-W / 2 + 0.35, 2.4, -20], rot: Math.PI / 2 }, { pos: [-W / 2 + 0.35, 2.4, -12], rot: Math.PI / 2 },
            { pos: [-W / 2 + 0.35, 2.4, 0], rot: Math.PI / 2 }, { pos: [-W / 2 + 0.35, 2.4, 12], rot: Math.PI / 2 },
            { pos: [-W / 2 + 0.35, 2.4, 20], rot: Math.PI / 2 },
            { pos: [W / 2 - 0.35, 2.4, -20], rot: -Math.PI / 2 }, { pos: [W / 2 - 0.35, 2.4, 20], rot: -Math.PI / 2 }
        ];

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

                const frameColor = i % 2 === 0 ? 0xc5a869 : 0x9ea3a8;
                const frame = new THREE.Mesh(
                    new THREE.BoxGeometry(2.94, 2.14, 0.11),
                    new THREE.MeshStandardMaterial({ color: frameColor, roughness: 0.28, metalness: 0.72 })
                );
                frame.castShadow = true; frame.receiveShadow = true; group.add(frame);

                const matBoard = new THREE.Mesh(
                    new THREE.PlaneGeometry(2.74, 1.94),
                    new THREE.MeshStandardMaterial({ color: 0xfaf8f5, roughness: 0.88 })
                );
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
                        new THREE.MeshStandardMaterial({ map: makeGoldPlacard(art.title, 'by ' + art.artist_name), roughness: 0.32, metalness: 0.55 })
                    );
                    placard.position.set(0, -1.36, 0.05); group.add(placard);

                    const dir = new THREE.Vector3(0, 0, 1).applyAxisAngle(new THREE.Vector3(0, 1, 0), slot.rot);
                    tourPositions.push({
                        pos: new THREE.Vector3(...slot.pos).addScaledVector(dir, 4.2).setY(2.15),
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
                        new THREE.MeshStandardMaterial({ map: makeGoldPlacard('Available Space', `Slot #${i + 1}`), roughness: 0.35, metalness: 0.5 })
                    );
                    placard.position.set(0, -1.36, 0.05); group.add(placard);
                }

                const lightBar = new THREE.Mesh(new THREE.BoxGeometry(1.0, 0.05, 0.08), brassMat);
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
            targetPos.addScaledVector(fwd, -e.deltaY * 0.018);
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
            sculpture.rotation.y += 0.008;
            sculpture.rotation.x += 0.003;
            dust.rotation.y += 0.0003;

            const speed = 0.22;
            const fwd = new THREE.Vector3(-Math.sin(targetYaw), 0, -Math.cos(targetYaw));
            const right = new THREE.Vector3(Math.cos(targetYaw), 0, -Math.sin(targetYaw));

            if (keys['w'] || keys['arrowup']) { targetPos.addScaledVector(fwd, speed); targetTour = null; }
            if (keys['s'] || keys['arrowdown']) { targetPos.addScaledVector(fwd, -speed); targetTour = null; }
            if (keys['a']) { targetPos.addScaledVector(right, -speed); targetTour = null; }
            if (keys['d']) { targetPos.addScaledVector(right, speed); targetTour = null; }
            if (keys['arrowleft']) { targetYaw += 0.032; targetTour = null; }
            if (keys['arrowright']) { targetYaw -= 0.032; targetTour = null; }

            targetPos.x = Math.max(-26, Math.min(26, targetPos.x));
            targetPos.z = Math.max(-26, Math.min(26, targetPos.z));

            if (targetTour) {
                camera.position.lerp(targetTour.pos, 0.045);
                camera.lookAt(targetTour.lookAt);
                targetPos.copy(camera.position);
                targetYaw = yaw = camera.rotation.y;
                targetPitch = pitch = camera.rotation.x;
            } else {
                camera.position.lerp(targetPos, 0.06);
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