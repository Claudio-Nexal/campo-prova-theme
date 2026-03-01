@extends('layouts.app')

@section('content')

<style>
    .l-sign-wrap {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        margin: 0;
        padding: 0;
        overflow: hidden;
    }
    .l-sign-wrap canvas {
        display: block;
        width: 100%;
        height: 100%;
    }
</style>

<div class="l-sign-wrap" id="lSignContainer"></div>

<script type="importmap">
{
    "imports": {
        "three": "https://unpkg.com/three@0.160.0/build/three.module.js",
        "three/addons/": "https://unpkg.com/three@0.160.0/examples/jsm/"
    }
}
</script>
<script src="https://unpkg.com/gsap@3.12.5/dist/gsap.min.js"></script>
<script type="module">
    import * as THREE from 'three';
    import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
    import { EffectComposer } from 'three/addons/postprocessing/EffectComposer.js';
    import { RenderPass } from 'three/addons/postprocessing/RenderPass.js';
    import { UnrealBloomPass } from 'three/addons/postprocessing/UnrealBloomPass.js';

    const container = document.getElementById('lSignContainer');
    const width = container.clientWidth;
    const height = container.clientHeight;

    const scene = new THREE.Scene();
    scene.background = new THREE.Color(0x111111);

    const camera = new THREE.PerspectiveCamera(50, width / height, 0.1, 1000);
    // Camera framing similar to the reference photo (3/4 view)
    camera.position.set(4, 3, 6);
    camera.lookAt(1.5, 1.5, -1);

    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: false });
    renderer.setSize(width, height);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.15;
    container.appendChild(renderer.domElement);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.05;
    controls.minDistance = 3;
    controls.maxDistance = 15;
    // Enable camera interaction
    controls.enabled = true;
    controls.target.set(1.5, 1.5, -1);
    controls.update();

    // Consenti di vedere l'oggetto anche da sotto
    controls.maxPolarAngle = Math.PI * 0.92;
    controls.minPolarAngle = Math.PI * 0.05;
    controls.enablePan = true;
    controls.enableZoom = true;

    const ambient = new THREE.AmbientLight(0xffffff, 0.35);
    scene.add(ambient);

    const dirLight = new THREE.DirectionalLight(0xffffff, 0.55);
    dirLight.position.set(4, 4, 6);
    scene.add(dirLight);

    // Warm inner glow to mimic a backlit sign
    const glowLight = new THREE.PointLight(0xff6a00, 3, 12);
    glowLight.position.set(1.5, 1.5, -1);
    scene.add(glowLight);

    // --- Postprocessing (cinematic glow) ---
    const composer = new EffectComposer(renderer);
    composer.addPass(new RenderPass(scene, camera));

    const bloomPass = new UnrealBloomPass(
        new THREE.Vector2(width, height),
        0.9,   // strength
        0.35,  // radius
        0.2    // threshold
    );
    composer.addPass(bloomPass);

    // --- Orange suspended sign geometry (improved: rounded corner + top cap) ---
    const depth = 0.55;   // thickness
    const panelH = 1.15;  // panel height;

    const signGroup = new THREE.Group();
    scene.add(signGroup);

    const signMat = new THREE.MeshStandardMaterial({
        color: 0xff6a00,
        emissive: 0xff6a00,
        emissiveIntensity: 0.65,
        metalness: 0.08,
        roughness: 0.38,
    });

    // --- Single-piece body (one mesh) via ExtrudeGeometry along a rounded L-path ---
    // Make both legs the same length
    const legLen = 4.4;

    // Path radius for the OUTER corner rounding
    const outerR = 0.55;

    // Build a 3D path that goes along -Z, rounds the corner, then goes along +X
    // Corner sits around the origin.
    const pathPoints = [];

    // Segment 1: from far end of leg 2 to near the corner
    pathPoints.push(new THREE.Vector3(0, 0, -legLen));
    pathPoints.push(new THREE.Vector3(0, 0, -outerR));

    // Arc: quarter-circle from (0,0,-outerR) to (outerR,0,0)
    const arcSteps = 24;
    for (let i = 0; i <= arcSteps; i++) {
        const t = i / arcSteps;
        const a = -Math.PI / 2 + (Math.PI / 2) * t; // -90deg -> 0deg
        const x = outerR + Math.cos(a) * outerR;
        const z = -outerR + Math.sin(a) * outerR;
        pathPoints.push(new THREE.Vector3(x, 0, z));
    }

    // Segment 2: from after arc to far end of leg 1
    pathPoints.push(new THREE.Vector3(outerR, 0, 0));
    pathPoints.push(new THREE.Vector3(legLen, 0, 0));

    const lCurve = new THREE.CatmullRomCurve3(pathPoints);

    // Cross-section of the sign: rectangle (depth x height)
    // Shape coordinates are in the plane normal to the path.
    const bodyShape = new THREE.Shape();
    bodyShape.moveTo(-depth / 2, -panelH / 2);
    bodyShape.lineTo(depth / 2, -panelH / 2);
    bodyShape.lineTo(depth / 2, panelH / 2);
    bodyShape.lineTo(-depth / 2, panelH / 2);
    bodyShape.closePath();

    const bodyGeo = new THREE.ExtrudeGeometry(bodyShape, {
        steps: 220,
        bevelEnabled: false,
        extrudePath: lCurve,
    });
    bodyGeo.computeVertexNormals();

    const bodyMesh = new THREE.Mesh(bodyGeo, signMat);
    signGroup.add(bodyMesh);

    // Keep a radius value for later (cap + text corner band)
    const cornerRadius = outerR;

    // Use the same lengths elsewhere (text bands)
    const length1 = legLen;
    const length2 = legLen;

    // Dark top cap (continuous look)
    const capMat = new THREE.MeshStandardMaterial({
        color: 0x121212,
        metalness: 0.05,
        roughness: 0.85,
    });

    const capH = 0.09;

    // Cap uses same path, slightly thicker section
    const capShape = new THREE.Shape();
    capShape.moveTo(-(depth + 0.02) / 2, -capH / 2);
    capShape.lineTo((depth + 0.02) / 2, -capH / 2);
    capShape.lineTo((depth + 0.02) / 2, capH / 2);
    capShape.lineTo(-(depth + 0.02) / 2, capH / 2);
    capShape.closePath();

    const capGeo = new THREE.ExtrudeGeometry(capShape, {
        steps: 220,
        bevelEnabled: false,
        extrudePath: lCurve,
    });
    capGeo.computeVertexNormals();

    const capMesh = new THREE.Mesh(capGeo, capMat);
    capMesh.position.y = panelH / 2 + capH / 2;
    signGroup.add(capMesh);

    // Sollevato per poterlo vedere da sotto
    signGroup.position.set(-0.2, 1.5, 0);

    // --- Marquee text (shared texture, scroll via offset) ---
    const textCanvas = document.createElement('canvas');
    textCanvas.width = 2048;
    textCanvas.height = 256;
    const ctx = textCanvas.getContext('2d');

    // Build a clean repeated strip once
    const marqueeText = 'ROSETTA   Concept Store   '; // keep short, it repeats
    ctx.clearRect(0, 0, textCanvas.width, textCanvas.height);
    ctx.fillStyle = 'rgba(0,0,0,0)';
    ctx.fillRect(0, 0, textCanvas.width, textCanvas.height);

    // Text style similar to the reference
    ctx.fillStyle = '#141414';
    ctx.font = '700 140px Arial';
    ctx.textBaseline = 'middle';

    // Repeat across the strip
    let x = 0;
    const y = textCanvas.height / 2 + 8;
    while (x < textCanvas.width + 600) {
        ctx.fillText(marqueeText, x, y);
        x += ctx.measureText(marqueeText).width + 80;
    }

    const textTexture = new THREE.CanvasTexture(textCanvas);
    textTexture.wrapS = THREE.RepeatWrapping;
    textTexture.wrapT = THREE.ClampToEdgeWrapping;
    textTexture.minFilter = THREE.LinearFilter;
    textTexture.magFilter = THREE.LinearFilter;
    textTexture.anisotropy = renderer.capabilities.getMaxAnisotropy();

    const textMat = new THREE.MeshBasicMaterial({
        map: textTexture,
        transparent: true,
        opacity: 1,
    });

    // Band size/placement on faces
    const bandH = 0.46;
    const bandY = 0.02; // near center

    // Arm 1 band (front face: z = +depth/2)
    const band1 = new THREE.Mesh(
        new THREE.PlaneGeometry(legLen * 0.92, bandH),
        textMat
    );
    band1.position.set(legLen / 2, bandY, depth / 2 + 0.02);
    signGroup.add(band1);

    // Corner band (quarter cylinder surface) so text wraps the corner
    const cornerBandGeo = new THREE.CylinderGeometry(
        cornerRadius + 0.021,
        cornerRadius + 0.021,
        bandH,
        96,
        1,
        true,
        Math.PI / 2,
        Math.PI / 2
    );
    const cornerBand = new THREE.Mesh(cornerBandGeo, textMat);
    cornerBand.position.set(0, bandY, 0);
    signGroup.add(cornerBand);

    // Arm 2 band (outer face: x = -depth/2)
    const band2 = new THREE.Mesh(
        new THREE.PlaneGeometry(legLen * 0.92, bandH),
        textMat
    );
    band2.rotation.y = Math.PI / 2;
    band2.position.set(-depth / 2 - 0.02, bandY, -legLen / 2);
    signGroup.add(band2);

    // Texture repeats tuned for each piece (so letters aren't stretched)
    band1.material.map.repeat.set(2.0, 1);
    band2.material.map.repeat.set(2.0, 1);
    cornerBand.material.map.repeat.set(0.75, 1);

    function updateMarquee() {
        // scroll left (negative X)
        textTexture.offset.x -= 0.004;
    }

    // --- GSAP entrance animation ---
    const gsapRef = window.gsap;
    if (gsapRef) {
        // Start slightly off and ease into place
        signGroup.position.x -= 1.2;
        signGroup.position.y -= 0.35;
        signGroup.rotation.y = -0.45;
        signGroup.rotation.x = 0.08;

        gsapRef.to(signGroup.position, {
            x: signGroup.position.x + 1.2,
            y: signGroup.position.y + 0.35,
            duration: 1.35,
            ease: 'power3.out'
        });

        gsapRef.to(signGroup.rotation, {
            y: 0,
            x: 0,
            duration: 1.6,
            ease: 'power3.out'
        });
    }

    function onResize() {
        const w = container.clientWidth;
        const h = container.clientHeight;
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        controls.target.set(1.5, 1.5, -1);
        renderer.setSize(w, h);
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        composer.setSize(w, h);
        bloomPass.setSize(w, h);
    }
    window.addEventListener('resize', onResize);

    function animate() {
        requestAnimationFrame(animate);
        updateMarquee();
        controls.update();
        composer.render();
    }
    animate();
</script>

@endsection
