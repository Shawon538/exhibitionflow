<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Noir Contemporary Gallery — ExhibitionFlow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,500&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body { margin: 0; overflow: hidden; font-family: 'Inter', sans-serif; background: #141517; color: #f5f5f4; }
        .serif { font-family: 'Cormorant Garamond', serif; }
        canvas { display: block; outline: none; }
        .glass-dark { background: rgba(24, 24, 27, 0.82); backdrop-filter: blur(14px); border: 1px solid rgba(255, 255, 255, 0.12); box-shadow: 0 8px 32px rgba(0,0,0,0.45); color: #f5f5f4; }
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

    <!-- টপ HUD (ডার্ক থিম) -->
    <div class="fixed top-4 left-4 right-4 flex justify-between items-center z-20 pointer-events-none gap-2">
        <a href="../index.php" class="pointer-events-auto glass-dark px-4 py-2 rounded-full text-xs uppercase tracking-widest font-semibold hover:bg-amber-500 hover:text-black transition">← All Halls</a>
        <div class="glass-dark px-5 py-2 rounded-full hidden md:flex items-center gap-3">
            <span id="hallTitle" class="serif text-lg font-bold tracking-wide text-amber-300">Noir Contemporary Hall</span>
            <span id="artCount" class="text-[10px] uppercase tracking-widest bg-white/10 px-2.5 py-0.5 rounded-full text-stone-200">0 / 30 Exhibited</span>
        </div>
        <div class="flex items-center gap-2 pointer-events-auto">
            <div class="glass-dark px-3 py-1.5 rounded-full flex items-center gap-2">
                <button id="audioBtn" class="text-xs font-medium hover:text-amber-300 transition whitespace-nowrap">🔇 Sound</button>
                <input id="volSlider" type="range" min="0" max="100" value="40" title="Adjust Volume" class="w-16 h-1 accent-amber-400 cursor-pointer">
            </div>
            <button id="autoBtn" class="glass-dark px-3.5 py-2 rounded-full text-xs font-medium hover:bg-amber-500 hover:text-black transition">▶ Auto Tour</button>
            <button id="tourBtn" class="bg-amber-500 text-black hover:bg-amber-400 px-5 py-2 rounded-full text-xs uppercase tracking-widest font-semibold shadow-md transition">Next →</button>
        </div>
    </div>

    <!-- How to Navigate কার্ড -->
    <div id="navCard" class="fixed bottom-5 left-1/2 -translate-x-1/2 z-20 glass-dark rounded-xl px-6 py-4 text-center w-[310px]">
        <button onclick="document.getElementById('navCard').style.display='none'" class="absolute top-2 right-2.5 text-stone-400 hover:text-white text-sm">✕</button>
        <p class="text-xs font-semibold text-amber-300 mb-3">How to Navigate</p>
        <div class="flex justify-around items-start text-[11px] text-stone-300">
            <div>
                <p class="mb-1.5 font-medium text-stone-200">Walk</p>
                <div class="inline-grid grid-cols-3 gap-1">
                    <span></span><span class="bg-white/10 border border-white/20 rounded px-1.5 py-0.5 font-bold">W</span><span></span>
                    <span class="bg-white/10 border border-white/20 rounded px-1.5 py-0.5 font-bold">A</span>
                    <span class="bg-white/10 border border-white/20 rounded px-1.5 py-0.5 font-bold">S</span>
                    <span class="bg-white/10 border border-white/20 rounded px-1.5 py-0.5 font-bold">D</span>
                </div>
            </div>
            <div>
                <p class="mb-1.5 font-medium text-stone-200">Look & Glide</p>
                <p class="bg-white/10 border border-white/20 rounded px-2.5 py-1.5 text-[10px]">Drag Mouse to Look<br>Scroll Wheel to Move</p>
            </div>
        </div>
    </div>

    <!-- আর্টওয়ার্ক ডিটেইলস মোডাল -->
    <div id="infoModal" class="fixed inset-0 z-30 hidden items-center justify-center bg-black/85 p-4">
        <div class="bg-[#18181b] text-stone-100 border border-white/10 max-w-4xl w-full overflow-hidden grid md:grid-cols-2 shadow-2xl relative rounded-sm">
            <button id="closeModal" class="absolute top-3 right-3 bg-white/10 hover:bg-amber-500 hover:text-black w-8 h-8 rounded-full text-sm transition z-10">✕</button>
            <div class="bg-black flex items-center justify-center p-4">
                <img id="modalImg" src="" class="max-h-[75vh] w-full object-contain">
            </div>
            <div class="p-8 flex flex-col justify-between space-y-5">
                <div>
                    <span id="modalCat" class="text-[11px] uppercase tracking-[0.2em] text-amber-400"></span>
                    <h2 id="modalTitle" class="serif text-3xl font-bold mt-2 text-white"></h2>
                    <p class="text-sm text-stone-400 mt-1">by <a id="modalArtist" href="#" class="underline hover:text-amber-300 font-medium text-stone-200"></a></p>
                    <p id="modalCaption" class="text-stone-300 text-sm mt-4 leading-relaxed"></p>
                </div>
                <div class="border-t border-white/10 pt-4 text-xs text-stone-400 space-y-1">
                    <p><strong class="text-stone-200">Camera:</strong> <span id="modalCamera"></span></p>
                    <p><strong class="text-stone-200">Exposure:</strong> <span id="modalSettings"></span></p>
                    <p><strong class="text-stone-200">Score:</strong> <span id="modalScore" class="font-semibold text-amber-300"></span></p>
                    <a id="modalPortfolioBtn" href="#" class="inline-block mt-3 border border-amber-400 text-amber-300 hover:bg-amber-500 hover:text-black px-4 py-2 text-[11px] uppercase tracking-widest transition">View Artist Portfolio →</a>
                </div>
            </div>
        </div>
    </div>

    <div id="loader" class="fixed inset-0 z-40 bg-[#141517] flex flex-col items-center justify-center">
        <p class="serif italic text-3xl text-amber-300 mb-3">Entering Noir Gallery...</p>
        <div class="w-40 h-[1px] bg-white/20 overflow-hidden"><div class="w-1/2 h-full bg-amber-400 animate-pulse"></div></div>
    </div>

    <!-- অডিও ফাইল (assets/audio/hall2.mp3) -->
    <audio id="bgMusic" src="../assets/audio/hall2.mp3" loop preload="auto"></audio>

    <script type="module">
        import * as THREE from 'three';
        import { Reflector } from 'three/addons/objects/Reflector.js';

        const params = new URLSearchParams(window.location.search);
        const exId = params.get('exhibition_id') || '';

        const scene = new THREE.Scene();
        scene.background = new THREE.Color(0x141517);
        scene.fog = new THREE.Fog(0x141517, 36, 90);

        const camera = new THREE.PerspectiveCamera(62, window.innerWidth / window.innerHeight, 0.1, 150);
        camera.position.set(0, 2.0, 15.5);

        const renderer = new THREE.WebGLRenderer({ antialias: true });
        renderer.setSize(window.innerWidth, window.innerHeight);
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        renderer.shadowMap.enabled = true;
        renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        renderer.toneMapping = THREE.ACESFilmicToneMapping;
        renderer.toneMappingExposure = 1.15;
        renderer.domElement.style.cursor = 'grab';
        document.body.appendChild(renderer.domElement);

        scene.add(new THREE.HemisphereLight(0xffe9c2, 0x1a1a1d, 0.45));
        scene.add(new THREE.AmbientLight(0x2d2a26, 0.55));

        const keyLight = new THREE.DirectionalLight(0xfff0d4, 1.0);
        keyLight.position.set(10, 20, 12);
        keyLight.castShadow = true;
        keyLight.shadow.mapSize.set(2048, 2048);
        keyLight.shadow.camera.near = 2;
        keyLight.shadow.camera.far = 65;
        keyLight.shadow.camera.left = -26;
        keyLight.shadow.camera.right = 26;
        keyLight.shadow.camera.top = 26;
        keyLight.shadow.camera.bottom = -26;
        scene.add(keyLight);

        const texLoader = new THREE.TextureLoader();
        texLoader.setCrossOrigin('anonymous');

        function makeDarkTileTextures() {
            const cCan = document.createElement('canvas');
            const bCan = document.createElement('canvas');
            cCan.width = bCan.width = 512;
            cCan.height = bCan.height = 512;
            const c = cCan.getContext('2d'), b = bCan.getContext('2d');
            c.fillStyle = '#202124'; c.fillRect(0, 0, 512, 512);
            b.fillStyle = '#e0e0e0'; b.fillRect(0, 0, 512, 512);
            for (let i = 0; i < 12; i++) {
                c.strokeStyle = i % 2 === 0 ? 'rgba(255,255,255,0.05)' : 'rgba(212,175,55,0.04)';
                c.lineWidth = 1 + Math.random() * 2;
                c.beginPath();
                c.moveTo(Math.random() * 512, 0);
                c.bezierCurveTo(Math.random() * 512, 180, Math.random() * 512, 340, Math.random() * 512, 512);
                c.stroke();
            }
            c.strokeStyle = 'rgba(0,0,0,0.45)'; c.lineWidth = 4;
            b.strokeStyle = '#333333'; b.lineWidth = 5;
            for (let p of [0, 256, 512]) {
                c.beginPath(); c.moveTo(p, 0); c.lineTo(p, 512); c.stroke();
                c.beginPath(); c.moveTo(0, p); c.lineTo(512, p); c.stroke();
                b.beginPath(); b.moveTo(p, 0); b.lineTo(p, 512); b.stroke();
                b.beginPath(); b.moveTo(0, p); b.lineTo(512, p); b.stroke();
            }
            const map = new THREE.CanvasTexture(cCan);
            const bumpMap = new THREE.CanvasTexture(bCan);
            map.wrapS = map.wrapT = bumpMap.wrapS = bumpMap.wrapT = THREE.RepeatWrapping;
            map.repeat.set(10, 10); bumpMap.repeat.set(10, 10);
            return { map, bumpMap };
        }

        function makeGoldPlacard(title, artist) {
            const c = document.createElement('canvas'); c.width = 512; c.height = 128;
            const ctx = c.getContext('2d');
            const grad = ctx.createLinearGradient(0, 0, 512, 128);
            grad.addColorStop(0, '#c8a962');
            grad.addColorStop(0.5, '#f0dc9d');
            grad.addColorStop(1, '#b89448');
            ctx.fillStyle = grad; ctx.fillRect(0, 0, 512, 128);
            ctx.strokeStyle = '#5c4619'; ctx.lineWidth = 4; ctx.strokeRect(8, 8, 496, 112);
            ctx.fillStyle = '#1c1506'; ctx.font = 'bold 26px Georgia, serif'; ctx.textAlign = 'center';
            ctx.fillText(title.length > 26 ? title.slice(0, 26) + '…' : title, 256, 54);
            ctx.fillStyle = '#36290e'; ctx.font = 'italic 20px Georgia, serif';
            ctx.fillText(artist, 256, 90);
            return new THREE.CanvasTexture(c);
        }

        function makePlaceholderTexture(slotNum) {
            const c = document.createElement('canvas'); c.width = 512; c.height = 350;
            const ctx = c.getContext('2d');
            ctx.fillStyle = '#1a1b1e'; ctx.fillRect(0, 0, 512, 350);
            ctx.strokeStyle = '#524938'; ctx.lineWidth = 4;
            ctx.setLineDash([12, 8]); ctx.strokeRect(24, 24, 464, 302); ctx.setLineDash([]);
            ctx.fillStyle = '#d4b872'; ctx.font = 'italic 28px Georgia, serif'; ctx.textAlign = 'center';
            ctx.fillText('Awaiting Artwork', 256, 155);
            ctx.fillStyle = '#78716c'; ctx.font = '18px sans-serif';
            ctx.fillText(`Noir Slot #${slotNum} • Available`, 256, 200);
            return new THREE.CanvasTexture(c);
        }

        const wallMat = new THREE.MeshStandardMaterial({ color: 0x26272b, roughness: 0.9 });
        const trimMat = new THREE.MeshStandardMaterial({ color: 0x16171a, roughness: 0.6, metalness: 0.25 });
        const goldMat = new THREE.MeshStandardMaterial({ color: 0xd4af37, roughness: 0.28, metalness: 0.85 });
        const woodMat = new THREE.MeshStandardMaterial({ color: 0x4a3728, roughness: 0.45 });
        const leatherMat = new THREE.MeshStandardMaterial({ color: 0x705136, roughness: 0.38 });

        const W = 38, D = 38, H = 6.8;

        const groundMirror = new Reflector(new THREE.PlaneGeometry(W, D), {
            clipBias: 0.003,
            textureWidth: window.innerWidth * Math.min(window.devicePixelRatio, 1.5),
            textureHeight: window.innerHeight * Math.min(window.devicePixelRatio, 1.5),
            color: 0x6e6a64
        });
        groundMirror.rotation.x = -Math.PI / 2;
        groundMirror.position.y = -0.01;
        scene.add(groundMirror);

        const tiles = makeDarkTileTextures();
        const floor = new THREE.Mesh(
            new THREE.PlaneGeometry(W, D),
            new THREE.MeshPhysicalMaterial({
                map: tiles.map,
                bumpMap: tiles.bumpMap,
                bumpScale: 0.014,
                transparent: true,
                opacity: 0.86,
                roughness: 0.28,
                clearcoat: 0.55,
                clearcoatRoughness: 0.25
            })
        );
        floor.rotation.x = -Math.PI / 2;
        floor.receiveShadow = true;
        scene.add(floor);

        const ceiling = new THREE.Mesh(new THREE.PlaneGeometry(W, D), new THREE.MeshStandardMaterial({ color: 0x151618, roughness: 0.95 }));
        ceiling.rotation.x = Math.PI / 2; ceiling.position.y = H; scene.add(ceiling);

        for (let x of [-10, 0, 10]) {
            const track = new THREE.Mesh(new THREE.BoxGeometry(0.18, 0.14, 30), trimMat);
            track.position.set(x, H - 0.12, 0); scene.add(track);
            const led = new THREE.Mesh(new THREE.PlaneGeometry(0.12, 29), new THREE.MeshBasicMaterial({ color: 0xfff3d6 }));
            led.rotation.x = Math.PI / 2; led.position.set(x, H - 0.2, 0); scene.add(led);
            for (let z of [-10, 0, 10]) {
                const pt = new THREE.PointLight(0xffecc9, 14, 18, 1.7);
                pt.position.set(x, H - 0.6, z); scene.add(pt);
            }
        }

        const addWall = (w, h, d, x, z) => {
            const m = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), wallMat);
            m.position.set(x, h / 2, z); m.castShadow = true; m.receiveShadow = true; scene.add(m);
            const base = new THREE.Mesh(new THREE.BoxGeometry(w + 0.08, 0.2, d + 0.08), trimMat);
            base.position.set(x, 0.1, z); base.receiveShadow = true; scene.add(base);
            const strip = new THREE.Mesh(new THREE.BoxGeometry(w + 0.1, 0.03, d + 0.1), goldMat);
            strip.position.set(x, 0.22, z); scene.add(strip);
        };

        addWall(W, H, 0.6, 0, -D / 2);
        addWall(W, H, 0.6, 0, D / 2);
        addWall(0.6, H, D, -W / 2, 0);
        addWall(0.6, H, D, W / 2, 0);

        const pH = 4.6;
        addWall(5.2, pH, 5.2, 0, 0);
        addWall(9.5, pH, 0.45, -10.5, -7);
        addWall(9.5, pH, 0.45, 10.5, -7);
        addWall(9.5, pH, 0.45, -10.5, 7);
        addWall(9.5, pH, 0.45, 10.5, 7);

        const winW = 16, winH = 3.6, winY = 3.0;
        const nightTex = texLoader.load('https://images.unsplash.com/photo-1519501025264-65ba15a82390?w=1600&q=80');
        nightTex.colorSpace = THREE.SRGBColorSpace;
        const nightWin = new THREE.Mesh(new THREE.PlaneGeometry(winW, winH), new THREE.MeshBasicMaterial({ map: nightTex }));
        nightWin.rotation.y = -Math.PI / 2; nightWin.position.set(W / 2 - 0.34, winY, 0); scene.add(nightWin);
        const sill = new THREE.Mesh(new THREE.BoxGeometry(1.0, 0.16, winW + 0.4), woodMat);
        sill.position.set(W / 2 - 0.55, winY - winH / 2 - 0.05, 0); scene.add(sill);

        const addBench = (x, z) => {
            const top = new THREE.Mesh(new THREE.CylinderGeometry(1.15, 1.15, 0.18, 32), leatherMat);
            top.position.set(x, 0.52, z); top.castShadow = true; top.receiveShadow = true; scene.add(top);
            const ring = new THREE.Mesh(new THREE.CylinderGeometry(0.76, 0.76, 0.05, 24), goldMat);
            ring.position.set(x, 0.42, z); scene.add(ring);
            const base = new THREE.Mesh(new THREE.CylinderGeometry(0.68, 0.82, 0.4, 24), trimMat);
            base.position.set(x, 0.2, z); base.castShadow = true; base.receiveShadow = true; scene.add(base);
        };
        const addPendant = (x, z, dropY = 3.5) => {
            const cordLen = H - dropY;
            const cord = new THREE.Mesh(new THREE.CylinderGeometry(0.012, 0.012, cordLen, 8), trimMat);
            cord.position.set(x, dropY + cordLen / 2, z); scene.add(cord);
            const shade = new THREE.Mesh(new THREE.CylinderGeometry(0.12, 0.28, 0.28, 24, 1, true), goldMat);
            shade.position.set(x, dropY, z); scene.add(shade);
            const bulb = new THREE.Mesh(new THREE.SphereGeometry(0.06, 12, 12), new THREE.MeshBasicMaterial({ color: 0xfff5d6 }));
            bulb.position.set(x, dropY - 0.05, z); scene.add(bulb);
            const lt = new THREE.PointLight(0xffdfa0, 9, 8, 1.8);
            lt.position.set(x, dropY - 0.25, z); scene.add(lt);
        };

        addBench(0, -10.5); addPendant(0, -10.5, 3.6);
        addBench(0, 10.5);  addPendant(0, 10.5, 3.6);
        addBench(W / 2 - 4, 0); addPendant(W / 2 - 4, 0, 3.6);
        addBench(-W / 2 + 4, 0); addPendant(-W / 2 + 4, 0, 3.6);

        const addPlant = (x, z) => {
            const pot = new THREE.Mesh(new THREE.CylinderGeometry(0.36, 0.26, 0.72, 16), trimMat);
            pot.position.set(x, 0.36, z); pot.castShadow = true; scene.add(pot);
            const leafMat = new THREE.MeshStandardMaterial({ color: 0x2f4f32, roughness: 0.7 });
            for (let i = 0; i < 6; i++) {
                const leaf = new THREE.Mesh(new THREE.ConeGeometry(0.26, 0.85, 6), leafMat);
                const ang = (i / 6) * Math.PI * 2;
                leaf.position.set(x + Math.cos(ang) * 0.16, 0.95 + Math.random() * 0.2, z + Math.sin(ang) * 0.16);
                leaf.rotation.z = (Math.random() - 0.5) * 0.6;
                leaf.rotation.x = (Math.random() - 0.5) * 0.6;
                scene.add(leaf);
            }
        };
        [[-16.5, -16.5], [16.5, -16.5], [-16.5, 16.5], [16.5, 16.5]].forEach(([x, z]) => addPlant(x, z));

        const SLOTS = [
            { pos: [0, 2.35, 2.66], rot: 0 }, { pos: [0, 2.35, -2.66], rot: Math.PI },
            { pos: [2.66, 2.35, 0], rot: Math.PI / 2 }, { pos: [-2.66, 2.35, 0], rot: -Math.PI / 2 },
            { pos: [-12.5, 2.35, -6.72], rot: 0 }, { pos: [-8.5, 2.35, -6.72], rot: 0 },
            { pos: [-12.5, 2.35, -7.28], rot: Math.PI }, { pos: [-8.5, 2.35, -7.28], rot: Math.PI },
            { pos: [8.5, 2.35, -6.72], rot: 0 }, { pos: [12.5, 2.35, -6.72], rot: 0 },
            { pos: [8.5, 2.35, -7.28], rot: Math.PI }, { pos: [12.5, 2.35, -7.28], rot: Math.PI },
            { pos: [-12.5, 2.35, 7.28], rot: 0 }, { pos: [-8.5, 2.35, 7.28], rot: 0 },
            { pos: [-12.5, 2.35, 6.72], rot: Math.PI }, { pos: [-8.5, 2.35, 6.72], rot: Math.PI },
            { pos: [8.5, 2.35, 7.28], rot: 0 }, { pos: [12.5, 2.35, 7.28], rot: 0 },
            { pos: [8.5, 2.35, 6.72], rot: Math.PI }, { pos: [12.5, 2.35, 6.72], rot: Math.PI },
            { pos: [-10, 2.35, -D / 2 + 0.35], rot: 0 }, { pos: [0, 2.35, -D / 2 + 0.35], rot: 0 }, { pos: [10, 2.35, -D / 2 + 0.35], rot: 0 },
            { pos: [-10, 2.35, D / 2 - 0.35], rot: Math.PI }, { pos: [10, 2.35, D / 2 - 0.35], rot: Math.PI },
            { pos: [-W / 2 + 0.35, 2.35, -10], rot: Math.PI / 2 }, { pos: [-W / 2 + 0.35, 2.35, 0], rot: Math.PI / 2 }, { pos: [-W / 2 + 0.35, 2.35, 10], rot: Math.PI / 2 },
            { pos: [W / 2 - 0.35, 2.35, -12], rot: -Math.PI / 2 }, { pos: [W / 2 - 0.35, 2.35, 12], rot: -Math.PI / 2 }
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

                const frame = new THREE.Mesh(new THREE.BoxGeometry(2.86, 2.08, 0.12), goldMat);
                frame.castShadow = true; frame.receiveShadow = true; group.add(frame);

                const matBoard = new THREE.Mesh(new THREE.PlaneGeometry(2.68, 1.9), new THREE.MeshStandardMaterial({ color: 0x111111, roughness: 0.9 }));
                matBoard.position.z = 0.062; group.add(matBoard);

                if (art && art.image_url) {
                    const imgUrl = art.image_url.startsWith('http') ? art.image_url : '../' + art.image_url;
                    const photo = new THREE.Mesh(
                        new THREE.PlaneGeometry(2.44, 1.66),
                        new THREE.MeshBasicMaterial({ map: texLoader.load(imgUrl) })
                    );
                    photo.position.z = 0.068; photo.userData = art; group.add(photo);
                    artworkMeshes.push(photo);

                    const placard = new THREE.Mesh(
                        new THREE.PlaneGeometry(1.28, 0.3),
                        new THREE.MeshStandardMaterial({ map: makeGoldPlacard(art.title, 'by ' + art.artist_name), roughness: 0.3, metalness: 0.6 })
                    );
                    placard.position.set(0, -1.32, 0.05); group.add(placard);

                    const dir = new THREE.Vector3(0, 0, 1).applyAxisAngle(new THREE.Vector3(0, 1, 0), slot.rot);
                    tourPositions.push({
                        pos: new THREE.Vector3(...slot.pos).addScaledVector(dir, 4.0).setY(2.1),
                        lookAt: new THREE.Vector3(...slot.pos)
                    });
                } else {
                    const placeholder = new THREE.Mesh(
                        new THREE.PlaneGeometry(2.44, 1.66),
                        new THREE.MeshBasicMaterial({ map: makePlaceholderTexture(i + 1) })
                    );
                    placeholder.position.z = 0.068; group.add(placeholder);

                    const placard = new THREE.Mesh(
                        new THREE.PlaneGeometry(1.28, 0.3),
                        new THREE.MeshStandardMaterial({ map: makeGoldPlacard('Available Space', `Slot #${i + 1}`), roughness: 0.35, metalness: 0.5 })
                    );
                    placard.position.set(0, -1.32, 0.05); group.add(placard);
                }

                const lightBar = new THREE.Mesh(new THREE.BoxGeometry(0.95, 0.05, 0.08), goldMat);
                lightBar.position.set(0, 1.2, 0.22); group.add(lightBar);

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
            const speed = 0.2;
            const fwd = new THREE.Vector3(-Math.sin(targetYaw), 0, -Math.cos(targetYaw));
            const right = new THREE.Vector3(Math.cos(targetYaw), 0, -Math.sin(targetYaw));

            if (keys['w'] || keys['arrowup']) { targetPos.addScaledVector(fwd, speed); targetTour = null; }
            if (keys['s'] || keys['arrowdown']) { targetPos.addScaledVector(fwd, -speed); targetTour = null; }
            if (keys['a']) { targetPos.addScaledVector(right, -speed); targetTour = null; }
            if (keys['d']) { targetPos.addScaledVector(right, speed); targetTour = null; }
            if (keys['arrowleft']) { targetYaw += 0.032; targetTour = null; }
            if (keys['arrowright']) { targetYaw -= 0.032; targetTour = null; }

            targetPos.x = Math.max(-17.5, Math.min(17.5, targetPos.x));
            targetPos.z = Math.max(-17.5, Math.min(17.5, targetPos.z));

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