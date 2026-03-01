@extends('layouts.app')

@section('content')

<style>
    .mondo-3d-wrap {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        margin: 0;
        padding: 0;
        overflow: hidden;
    }
    .mondo-3d-wrap canvas {
        display: block;
    }
</style>

<div class="mondo-3d-wrap" id="mondo3d-container"></div>
{{--
  Needle Inspector: https://engine.needle.tools/docs/three/needle-devtools-for-threejs-chrome-extension.html

  Modelli con animazione (sostituisci CHARACTER_URL in JS):
  • Mixamo (mixamo.com) — personaggio + animazione "Walking" → Download → FBX. Usa direttamente l’URL al .fbx (es. nel tema).
  • Oppure glTF/GLB (Sketchfab, CesiumMan, Mixamo convertito con Blender).
--}}

<script type="importmap">
{
    "imports": {
        "three": "https://unpkg.com/three@0.160.0/build/three.module.js",
        "three/addons/": "https://unpkg.com/three@0.160.0/examples/jsm/",
        "three/addons/loaders/FBXLoader.js": "<?php echo get_template_directory_uri(); ?>/assets/js/FBXLoader.js"
    }
}
</script>
<script type="module">
    import * as THREE from 'three';
    import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
    import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
    import { FBXLoader } from 'three/addons/loaders/FBXLoader.js';

    // URL modelli (passati dal template PHP)
    const CHARACTER_MODEL_URL = @json($model_url ?? '');
    const CHARACTER_URL = @json($walk_url ?? '');
    if (CHARACTER_URL) console.log('Mondo3D: caricamento modello', CHARACTER_MODEL_URL || '(solo animazione)', 'e', CHARACTER_URL);

    const container = document.getElementById('mondo3d-container');
    const width = container.clientWidth;
    const height = container.clientHeight;

    const scene = new THREE.Scene();
    scene.name = 'Mondo3D';
    scene.background = new THREE.Color(0x87ceeb);
    scene.fog = new THREE.Fog(0x87ceeb, 20, 80);

    const camera = new THREE.PerspectiveCamera(60, width / height, 0.1, 1000);
    camera.name = 'MainCamera';
    camera.position.set(8, 6, 8);

    const renderer = new THREE.WebGLRenderer({ antialias: true });
    renderer.setSize(width, height);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    container.appendChild(renderer.domElement);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.05;
    controls.minDistance = 4;
    controls.maxDistance = 40;
    controls.enabled = false; // camera pilotata dalla direzione della sfera

    // Luce ambiente + sole (nomi per Needle Inspector)
    const ambient = new THREE.AmbientLight(0xffffff, 0.5);
    ambient.name = 'AmbientLight';
    scene.add(ambient);
    const sun = new THREE.DirectionalLight(0xffffff, 0.9);
    sun.name = 'Sun';
    sun.position.set(10, 15, 10);
    sun.castShadow = true;
    sun.shadow.mapSize.set(1024, 1024);
    sun.shadow.camera.near = 0.5;
    sun.shadow.camera.far = 50;
    sun.shadow.camera.left = -15;
    sun.shadow.camera.right = 15;
    sun.shadow.camera.top = 15;
    sun.shadow.camera.bottom = -15;
    scene.add(sun);

    // Pavimento (piano con ombre)
    const floorGeo = new THREE.PlaneGeometry(40, 40);
    const floorMat = new THREE.MeshStandardMaterial({ color: 0x2d5a27 });
    const floor = new THREE.Mesh(floorGeo, floorMat);
    floor.name = 'Floor';
    floor.rotation.x = -Math.PI / 2;
    floor.receiveShadow = true;
    scene.add(floor);

    // Griglia sottile per orientamento (opzionale)
    const gridHelper = new THREE.GridHelper(40, 40, 0x444444, 0x333333);
    gridHelper.name = 'GridHelper';
    gridHelper.position.y = 0.01;
    scene.add(gridHelper);

    // Alcuni cubi colorati (nomi per Needle Inspector)
    const cubeNames = ['CubeRed', 'CubeBlue', 'CubeGreen', 'CubeOrange'];
    const colors = [0xe74c3c, 0x3498db, 0x2ecc71, 0xf39c12];
    const cubeGeo = new THREE.BoxGeometry(1.2, 1.2, 1.2);
    colors.forEach((color, i) => {
        const mat = new THREE.MeshStandardMaterial({ color });
        const cube = new THREE.Mesh(cubeGeo, mat);
        cube.name = cubeNames[i];
        cube.castShadow = true;
        cube.receiveShadow = true;
        cube.position.set((i - 2) * 3, 0.6, (i % 2) * 2 - 1);
        scene.add(cube);
    });

    // Personaggio: gruppo che si muove (contiene modello 3D o sfera di fallback)
    const playerGroup = new THREE.Group();
    playerGroup.name = 'Player';
    playerGroup.position.set(-4, 0, 3);
    scene.add(playerGroup);

    // Fallback: sfera finché il modello non è caricato
    const playerRadius = 0.8;
    const playerGeo = new THREE.SphereGeometry(playerRadius, 32, 32);
    const playerMat = new THREE.MeshStandardMaterial({ color: 0x9b59b6 });
    const fallbackSphere = new THREE.Mesh(playerGeo, playerMat);
    fallbackSphere.name = 'PlayerBall';
    fallbackSphere.castShadow = true;
    fallbackSphere.position.y = playerRadius;
    playerGroup.add(fallbackSphere);

    let characterModel = null;   // il gruppo del modello caricato (o null)
    let mixer = null;
    let walkAction = null;
    const clock = new THREE.Clock();

    function setupCharacter(model, animations, isFbx) {
        model.name = 'CharacterModel';
        model.traverse((child) => {
            if (child.isMesh) {
                child.castShadow = true;
                child.receiveShadow = true;
            }
        });
        if (isFbx) {
            // Mixamo FBX: di solito in cm, scala a dimensioni ragionevoli (~1.7 unità)
            model.scale.setScalar(0.01);
            model.position.y = 0;
        } else {
            // glTF CesiumMan: Z-up → Y-up
            model.rotation.x = -Math.PI / 2;
            model.scale.setScalar(1.2);
            model.position.y = 0;
        }
        playerGroup.remove(fallbackSphere);
        playerGroup.add(model);
        characterModel = model;
        // Per FBX creiamo sempre il mixer (serve se l’animazione arriva da un secondo file)
        if (isFbx) mixer = new THREE.AnimationMixer(model);
        if (animations && animations.length > 0) {
            if (!mixer) mixer = new THREE.AnimationMixer(model);
            const clip = animations.find(c => /walk|Walking|walking/i.test(c.name)) || animations[0];
            walkAction = mixer.clipAction(clip);
            walkAction.setLoop(THREE.LoopRepeat);
        }
    }

    function applyAnimationClips(clips) {
        if (!mixer || !clips || clips.length === 0) return;
        const clip = clips.find(c => /walk|Walking|walking/i.test(c.name)) || clips[0];
        walkAction = mixer.clipAction(clip);
        walkAction.setLoop(THREE.LoopRepeat);
    }

    const isFbx = CHARACTER_URL && /\.fbx$/i.test(CHARACTER_URL);
    if (isFbx) {
        const fbxLoader = new FBXLoader();
        if (CHARACTER_MODEL_URL) {
            // Modello e animazione separati: carica X Bot (mesh) poi walking.fbx (solo animazione)
            fbxLoader.load(CHARACTER_MODEL_URL, (model) => {
                console.log('Mondo3D: modello X Bot caricato');
                setupCharacter(model, [], true);
                fbxLoader.load(CHARACTER_URL, (animFbx) => {
                    console.log('Mondo3D: animazione caricata', (animFbx.animations || []).length, 'clip');
                    applyAnimationClips(animFbx.animations || []);
                }, undefined, (err) => {
                    console.warn('Mondo3D: animazione walking.fbx non caricata', err);
                });
            }, undefined, (err) => {
                console.warn('Mondo3D: modello X Bot.fbx non caricato. Verifica URL e Network tab.', err);
            });
        } else {
            // Un solo FBX (modello + animazione insieme)
            fbxLoader.load(CHARACTER_URL, (object) => {
                setupCharacter(object, object.animations || [], true);
            }, undefined, (err) => {
                console.warn('Mondo3D: FBX non caricato', err);
            });
        }
    } else if (CHARACTER_URL) {
        const gltfLoader = new GLTFLoader();
        gltfLoader.load(CHARACTER_URL, (gltf) => {
            setupCharacter(gltf.scene, gltf.animations, false);
        }, undefined, (err) => {
            console.warn('Mondo3D: modello glTF non caricato', err);
        });
    }

    const moveSpeed = 0.15;
    const bounds = 18; // limite X e Z sul pavimento 40x40

    // "Dietro" = direzione opposta al movimento reale (velocità)
    const prevBallPos = new THREE.Vector3().copy(playerGroup.position);
    const moveDirection = new THREE.Vector2(0, -1); // direzione di spostamento (dove va la palla)
    const directionLerp = 0.06; // transizione lenta = più naturale
    const cameraDistance = 11;
    const cameraHeight = 5;
    const cameraLerp = 0.05; // camera che segue con ritardo, più cinematografico

    const keys = { w: false, a: false, s: false, d: false };
    function onKeyDown(e) {
        const k = e.key.toLowerCase();
        if (keys.hasOwnProperty(k)) {
            keys[k] = true;
            e.preventDefault();
        }
    }
    function onKeyUp(e) {
        const k = e.key.toLowerCase();
        if (keys.hasOwnProperty(k)) {
            keys[k] = false;
            e.preventDefault();
        }
    }
    window.addEventListener('keydown', onKeyDown);
    window.addEventListener('keyup', onKeyUp);

    function onResize() {
        const w = container.clientWidth;
        const h = container.clientHeight;
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        renderer.setSize(w, h);
    }
    window.addEventListener('resize', onResize);

    function animate() {
        requestAnimationFrame(animate);
        const delta = clock.getDelta();

        // Movimento WASD (playerGroup = personaggio)
        if (keys.w) playerGroup.position.z -= moveSpeed;
        if (keys.s) playerGroup.position.z += moveSpeed;
        if (keys.a) playerGroup.position.x -= moveSpeed;
        if (keys.d) playerGroup.position.x += moveSpeed;
        playerGroup.position.x = THREE.MathUtils.clamp(playerGroup.position.x, -bounds, bounds);
        playerGroup.position.z = THREE.MathUtils.clamp(playerGroup.position.z, -bounds, bounds);

        // Direzione = velocità reale; aggiorniamo solo quando si muove
        const velocity = new THREE.Vector2(
            playerGroup.position.x - prevBallPos.x,
            playerGroup.position.z - prevBallPos.z
        );
        const isMoving = velocity.length() > 0.0001;
        if (isMoving) {
            velocity.normalize();
            moveDirection.lerp(velocity, directionLerp).normalize();
        }
        prevBallPos.set(playerGroup.position.x, playerGroup.position.y, playerGroup.position.z);

        // Personaggio guarda nella direzione di movimento (rotazione su Y)
        if (moveDirection.length() > 0.01) {
            const angle = Math.atan2(moveDirection.x, moveDirection.y);
            playerGroup.rotation.y = angle;
        }

        // Animazione: walk quando si muove, stop quando fermo
        if (mixer) {
            mixer.update(delta);
            if (walkAction) {
                if (isMoving) {
                    if (!walkAction.isRunning()) walkAction.play();
                } else {
                    walkAction.stop();
                }
            }
        }

        // Camera sempre dietro il personaggio
        const backOffset = new THREE.Vector3(
            -moveDirection.x * cameraDistance,
            cameraHeight,
            -moveDirection.y * cameraDistance
        );
        const idealCamPos = new THREE.Vector3().copy(playerGroup.position).add(backOffset);
        camera.position.lerp(idealCamPos, cameraLerp);
        camera.lookAt(playerGroup.position);

        renderer.render(scene, camera);
    }
    animate();
</script>

@endsection
