/**
 * BOSFEST / STM CUP — Interactive 3D Futsal Arena & Ball Stage
 * Real-time Three.js WebGL stage with procedural stitched futsal ball,
 * architectural court markings, twin 3D goals, tactical passing trajectories,
 * drag-to-orbit physics, camera presets, and click-to-kick impulse.
 */

import * as THREE from 'three';

const BALL_RADIUS = 0.17;
const SLAB_HEIGHT = 0.2;
const SURFACE_Y = SLAB_HEIGHT / 2;
const BASE_BALL_Y = SURFACE_Y + BALL_RADIUS + 0.019;
const COURT_W = 8.4;
const COURT_D = 4.6;

const CAMERA_PRESETS = {
    broadcast: {
        pos: new THREE.Vector3(5.65, 4.05, 7.25),
        target: new THREE.Vector3(0.0, 0.26, 0),
        fov: 37,
    },
    tactical: {
        pos: new THREE.Vector3(0.0, 9.6, 3.6),
        target: new THREE.Vector3(0, 0, 0),
        fov: 39,
    },
    ball: {
        pos: new THREE.Vector3(0.62, 0.48, 0.96),
        target: new THREE.Vector3(0, BASE_BALL_Y, 0),
        fov: 34,
    },
};

function resolveAccentHex(el) {
    const raw = getComputedStyle(el || document.documentElement).getPropertyValue('--blue').trim();
    if (/^#[0-9a-fA-F]{6}$/.test(raw) || /^#[0-9a-fA-F]{3}$/.test(raw)) {
        return raw;
    }
    return '#315de8';
}

/**
 * Generates a mathematically distortion-free 32-panel futsal ball texture
 * (12 pentagons + 20 hexagons via 3D icosahedral spherical Voronoi) so poles
 * never pinch and stitched panel seams catch crisp studio highlights.
 */
function createFutsalBallTextures(accentHex) {
    const width = 512;
    const height = 256;

    const colorCanvas = document.createElement('canvas');
    colorCanvas.width = width;
    colorCanvas.height = height;
    const ctx = colorCanvas.getContext('2d');
    const colorImg = ctx.createImageData(width, height);

    const bumpCanvas = document.createElement('canvas');
    bumpCanvas.width = width;
    bumpCanvas.height = height;
    const bctx = bumpCanvas.getContext('2d');
    const bumpImg = bctx.createImageData(width, height);

    // Parse accent color
    const accent = new THREE.Color(accentHex);
    const accR = Math.round(accent.r * 255);
    const accG = Math.round(accent.g * 255);
    const accB = Math.round(accent.b * 255);

    // 12 normalized vertices of a regular icosahedron (pentagon centers)
    const phi = (1 + Math.sqrt(5)) / 2;
    const rawVerts = [
        [-1, phi, 0], [1, phi, 0], [-1, -phi, 0], [1, -phi, 0],
        [0, -1, phi], [0, 1, phi], [0, -1, -phi], [0, 1, -phi],
        [phi, 0, -1], [phi, 0, 1], [-phi, 0, -1], [-phi, 0, 1],
    ];
    const pentCenters = rawVerts.map(([x, y, z]) => {
        const len = Math.hypot(x, y, z);
        return [x / len, y / len, z / len];
    });

    // 20 face centers of the icosahedron (hexagon centers)
    const faces = [
        [0, 11, 5], [0, 5, 1], [0, 1, 7], [0, 7, 10], [0, 10, 11],
        [1, 5, 9], [5, 11, 4], [11, 10, 2], [10, 7, 6], [7, 1, 8],
        [3, 9, 4], [3, 4, 2], [3, 2, 6], [3, 6, 8], [3, 8, 9],
        [4, 9, 5], [2, 4, 11], [6, 2, 10], [8, 6, 7], [9, 8, 1],
    ];
    const hexCenters = faces.map(([a, b, c]) => {
        const x = pentCenters[a][0] + pentCenters[b][0] + pentCenters[c][0];
        const y = pentCenters[a][1] + pentCenters[b][1] + pentCenters[c][1];
        const z = pentCenters[a][2] + pentCenters[b][2] + pentCenters[c][2];
        const len = Math.hypot(x, y, z);
        return [x / len, y / len, z / len];
    });

    // Evaluate true 3D unit sphere point for every equirectangular pixel
    const cData = colorImg.data;
    const bData = bumpImg.data;
    const pentWeight = 1.032; // Balances pentagon/hexagon sizes cleanly

    for (let py = 0; py < height; py++) {
        const v = (py + 0.5) / height;
        const theta = v * Math.PI;
        const sinT = Math.sin(theta);
        const cosT = Math.cos(theta);

        for (let px = 0; px < width; px++) {
            const u = (px + 0.5) / width;
            const lon = u * Math.PI * 2;
            const sx = sinT * Math.cos(lon);
            const sy = cosT;
            const sz = sinT * Math.sin(lon);

            let bestScore = -2;
            let secondScore = -2;
            let bestIsPent = false;
            let bestIdx = 0;

            for (let i = 0; i < 12; i++) {
                const c = pentCenters[i];
                const d = (sx * c[0] + sy * c[1] + sz * c[2]) * pentWeight;
                if (d > bestScore) {
                    secondScore = bestScore;
                    bestScore = d;
                    bestIsPent = true;
                    bestIdx = i;
                } else if (d > secondScore) {
                    secondScore = d;
                }
            }

            for (let i = 0; i < 20; i++) {
                const c = hexCenters[i];
                const d = sx * c[0] + sy * c[1] + sz * c[2];
                if (d > bestScore) {
                    secondScore = bestScore;
                    bestScore = d;
                    bestIsPent = false;
                    bestIdx = i;
                } else if (d > secondScore) {
                    secondScore = d;
                }
            }

            const edgeDist = bestScore - secondScore;
            const idx4 = (py * width + px) * 4;

            let r;
            let g;
            let b;
            let bump = 220;

            if (edgeDist < 0.011) {
                // Recessed stitched seam
                r = 165;
                g = 178;
                b = 200;
                bump = 70;
            } else if (bestIsPent) {
                if (edgeDist < 0.025) {
                    // Crisp royal blue/volt accent piping inside pentagons
                    r = accR;
                    g = accG;
                    b = accB;
                    bump = 205;
                } else if (bestIdx % 2 === 0) {
                    // Deep BOSFEST obsidian navy pentagon
                    r = 13;
                    g = 24;
                    b = 52;
                    bump = 225;
                } else {
                    // Royal blue pentagon
                    r = accR;
                    g = accG;
                    b = accB;
                    bump = 225;
                }
            } else {
                // Clean chalk-white leather hexagon
                r = 243;
                g = 246;
                b = 252;
                bump = 232;
            }

            cData[idx4] = r;
            cData[idx4 + 1] = g;
            cData[idx4 + 2] = b;
            cData[idx4 + 3] = 255;

            bData[idx4] = bump;
            bData[idx4 + 1] = bump;
            bData[idx4 + 2] = bump;
            bData[idx4 + 3] = 255;
        }
    }

    ctx.putImageData(colorImg, 0, 0);
    bctx.putImageData(bumpImg, 0, 0);

    const colorTexture = new THREE.CanvasTexture(colorCanvas);
    colorTexture.colorSpace = THREE.SRGBColorSpace;
    colorTexture.anisotropy = 8;

    const bumpTexture = new THREE.CanvasTexture(bumpCanvas);
    bumpTexture.anisotropy = 4;

    return { colorTexture, bumpTexture };
}

/**
 * Generates a soft radial shadow texture for the ball contact shadow on the pitch.
 */
function createContactShadowTexture() {
    const size = 128;
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const ctx = canvas.getContext('2d');
    const grad = ctx.createRadialGradient(size / 2, size / 2, 4, size / 2, size / 2, size / 2);
    grad.addColorStop(0, 'rgba(2, 6, 16, 0.75)');
    grad.addColorStop(0.55, 'rgba(2, 6, 16, 0.28)');
    grad.addColorStop(1, 'rgba(2, 6, 16, 0)');
    ctx.fillStyle = grad;
    ctx.fillRect(0, 0, size, size);
    return new THREE.CanvasTexture(canvas);
}

/**
 * Builds crisp architectural futsal court linework slightly elevated above the pitch.
 */
function createCourtMarkings(courtW, courtD, yOffset) {
    const group = new THREE.Group();
    const lineMat = new THREE.LineBasicMaterial({
        color: 0xeaf1ff,
        transparent: true,
        opacity: 0.85,
    });

    const hw = courtW / 2;
    const hd = courtD / 2;

    const addLine = (points) => {
        const geo = new THREE.BufferGeometry().setFromPoints(
            points.map(([x, z]) => new THREE.Vector3(x, yOffset, z)),
        );
        group.add(new THREE.Line(geo, lineMat));
    };

    const addArc = (cx, cz, radius, startAngle, endAngle, segments = 48) => {
        const pts = [];
        for (let i = 0; i <= segments; i++) {
            const t = startAngle + (i / segments) * (endAngle - startAngle);
            pts.push([cx + Math.cos(t) * radius, cz + Math.sin(t) * radius]);
        }
        addLine(pts);
    };

    // Outer court perimeter
    addLine([
        [-hw, -hd],
        [hw, -hd],
        [hw, hd],
        [-hw, hd],
        [-hw, -hd],
    ]);

    // Halfway line
    addLine([
        [0, -hd],
        [0, hd],
    ]);

    // Center circle & spot
    addArc(0, 0, 0.92, 0, Math.PI * 2, 64);
    const spotGeo = new THREE.CircleGeometry(0.08, 24);
    const spotMat = new THREE.MeshBasicMaterial({ color: 0xeaf1ff });
    const centerSpot = new THREE.Mesh(spotGeo, spotMat);
    centerSpot.rotation.x = -Math.PI / 2;
    centerSpot.position.y = yOffset + 0.002;
    group.add(centerSpot);

    // Penalty D-arcs (left & right 6m areas)
    const goalHalf = 0.62;
    const penRadius = 1.28;

    // Left penalty area
    addArc(-hw, -goalHalf, penRadius, -Math.PI / 2, 0, 24);
    addArc(-hw, goalHalf, penRadius, 0, Math.PI / 2, 24);
    addLine([
        [-hw + penRadius, -goalHalf],
        [-hw + penRadius, goalHalf],
    ]);

    // Right penalty area
    addArc(hw, -goalHalf, penRadius, Math.PI, Math.PI * 1.5, 24);
    addArc(hw, goalHalf, penRadius, Math.PI * 0.5, Math.PI, 24);
    addLine([
        [hw - penRadius, -goalHalf],
        [hw - penRadius, goalHalf],
    ]);

    // Penalty spots (6m & 10m)
    [-hw + 1.35, -hw + 2.05, hw - 1.35, hw - 2.05].forEach((px) => {
        const dot = new THREE.Mesh(new THREE.CircleGeometry(0.055, 16), spotMat);
        dot.rotation.x = -Math.PI / 2;
        dot.position.set(px, yOffset + 0.002, 0);
        group.add(dot);
    });

    // Corner quarter-arcs
    const cr = 0.28;
    addArc(-hw, -hd, cr, 0, Math.PI / 2, 12);
    addArc(-hw, hd, cr, -Math.PI / 2, 0, 12);
    addArc(hw, -hd, cr, Math.PI / 2, Math.PI, 12);
    addArc(hw, hd, cr, Math.PI, Math.PI * 1.5, 12);

    return group;
}

/**
 * Builds a sleek 3D futsal goal frame with angled back supports and fine net wireframe.
 */
function createFutsalGoal(side, courtW, yBase) {
    const group = new THREE.Group();
    const goalWidth = 1.44;
    const goalHeight = 0.92;
    const goalDepth = 0.56;
    const dir = side === 'left' ? -1 : 1;
    const xLine = (courtW / 2) * dir;

    const postMat = new THREE.MeshStandardMaterial({
        color: 0xf4f7fc,
        roughness: 0.25,
        metalness: 0.55,
    });

    const postRadius = 0.032;
    const vPostGeo = new THREE.CylinderGeometry(postRadius, postRadius, goalHeight, 12);
    const barGeo = new THREE.CylinderGeometry(postRadius, postRadius, goalWidth + postRadius * 2, 12);

    const postFrontA = new THREE.Mesh(vPostGeo, postMat);
    postFrontA.position.set(xLine, yBase + goalHeight / 2, -goalWidth / 2);

    const postFrontB = new THREE.Mesh(vPostGeo, postMat);
    postFrontB.position.set(xLine, yBase + goalHeight / 2, goalWidth / 2);

    const crossbar = new THREE.Mesh(barGeo, postMat);
    crossbar.rotation.x = Math.PI / 2;
    crossbar.position.set(xLine, yBase + goalHeight, 0);

    group.add(postFrontA, postFrontB, crossbar);

    // Fine architectural net wireframe
    const netLines = [];
    const backX = xLine + dir * goalDepth;
    const topBackX = xLine + dir * (goalDepth * 0.65);

    const pushSeg = (a, b) => {
        netLines.push(a[0], a[1], a[2], b[0], b[1], b[2]);
    };

    // Frame supports
    [-goalWidth / 2, goalWidth / 2].forEach((z) => {
        pushSeg([xLine, yBase + goalHeight, z], [topBackX, yBase + goalHeight, z]);
        pushSeg([topBackX, yBase + goalHeight, z], [backX, yBase, z]);
        pushSeg([xLine, yBase, z], [backX, yBase, z]);
    });
    pushSeg([topBackX, yBase + goalHeight, -goalWidth / 2], [topBackX, yBase + goalHeight, goalWidth / 2]);
    pushSeg([backX, yBase, -goalWidth / 2], [backX, yBase, goalWidth / 2]);

    // Vertical & horizontal net mesh lines on back plane
    const netCols = 9;
    const netRows = 5;
    for (let i = 1; i < netCols; i++) {
        const z = -goalWidth / 2 + (i / netCols) * goalWidth;
        pushSeg([xLine, yBase + goalHeight, z], [topBackX, yBase + goalHeight, z]);
        pushSeg([topBackX, yBase + goalHeight, z], [backX, yBase, z]);
    }
    for (let j = 1; j < netRows; j++) {
        const t = j / netRows;
        const y = yBase + goalHeight * (1 - t);
        const x = topBackX + (backX - topBackX) * t;
        pushSeg([x, y, -goalWidth / 2], [x, y, goalWidth / 2]);
    }

    const netGeo = new THREE.BufferGeometry();
    netGeo.setAttribute('position', new THREE.Float32BufferAttribute(netLines, 3));
    const netMat = new THREE.LineBasicMaterial({
        color: 0xaec3eb,
        transparent: true,
        opacity: 0.34,
    });
    const netMesh = new THREE.LineSegments(netGeo, netMat);
    group.add(netMesh);

    return { group, netMesh, netMat };
}

/**
 * Builds sleek tactical passing arcs with gliding light pulses.
 */
function createPassingTrajectories(accentColor, yBase) {
    const trajectories = [];

    const specs = [
        {
            points: [
                new THREE.Vector3(-3.0, yBase + 0.06, 1.55),
                new THREE.Vector3(-0.9, yBase + 0.65, 0.72),
                new THREE.Vector3(1.15, yBase + 0.22, -0.55),
                new THREE.Vector3(4.1, yBase + 0.55, -0.18),
            ],
            color: accentColor,
            speed: 0.26,
            offset: 0.0,
        },
        {
            points: [
                new THREE.Vector3(2.8, yBase + 0.06, -1.65),
                new THREE.Vector3(0.7, yBase + 0.72, -0.55),
                new THREE.Vector3(-1.4, yBase + 0.24, 0.35),
                new THREE.Vector3(-4.1, yBase + 0.45, 0.14),
            ],
            color: new THREE.Color('#d4f653'),
            speed: 0.2,
            offset: 0.52,
        },
    ];

    const group = new THREE.Group();

    specs.forEach((spec) => {
        const curve = new THREE.CatmullRomCurve3(spec.points);
        const tubeGeo = new THREE.TubeGeometry(curve, 64, 0.014, 8, false);
        const tubeMat = new THREE.MeshBasicMaterial({
            color: spec.color,
            transparent: true,
            opacity: 0.32,
        });
        const tube = new THREE.Mesh(tubeGeo, tubeMat);
        group.add(tube);

        const pulseGeo = new THREE.SphereGeometry(0.058, 12, 12);
        const pulseMat = new THREE.MeshBasicMaterial({ color: spec.color });
        const pulse = new THREE.Mesh(pulseGeo, pulseMat);
        group.add(pulse);

        trajectories.push({ curve, pulse, speed: spec.speed, offset: spec.offset });
    });

    return { group, trajectories };
}

export function initArena3D() {
    const container = document.querySelector('[data-arena-3d]');
    if (!container || container.dataset.arenaMounted === '1') {
        return null;
    }

    const reducedMotion =
        window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({
            antialias: true,
            alpha: true,
            powerPreference: 'high-performance',
        });
    } catch {
        // WebGL unavailable — graceful CSS/SVG fallback stays visible
        return null;
    }

    container.dataset.arenaMounted = '1';
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.12;
    renderer.outputColorSpace = THREE.SRGBColorSpace;

    const canvas = renderer.domElement;
    canvas.style.width = '100%';
    canvas.style.height = '100%';
    canvas.style.display = 'block';
    canvas.setAttribute('aria-hidden', 'true');
    container.appendChild(canvas);

    // Hide static SVG fallback once WebGL is mounted
    const fallbackSvg = container.querySelector('[data-arena-fallback]');
    if (fallbackSvg) {
        fallbackSvg.style.display = 'none';
    }

    const accentHex = resolveAccentHex(container);
    const accentColor = new THREE.Color(accentHex);

    const scene = new THREE.Scene();

    const width = container.clientWidth || 640;
    const height = container.clientHeight || 480;
    const camera = new THREE.PerspectiveCamera(CAMERA_PRESETS.broadcast.fov, width / height, 0.1, 60);
    camera.position.copy(CAMERA_PRESETS.broadcast.pos);

    // --- Studio & Stadium Lighting ---
    const hemiLight = new THREE.HemisphereLight(0xdce8ff, 0x0a1328, 1.15);
    scene.add(hemiLight);

    const keyLight = new THREE.DirectionalLight(0xffffff, 2.15);
    keyLight.position.set(5.5, 9.5, 6.0);
    scene.add(keyLight);

    const rimAccentLight = new THREE.DirectionalLight(accentColor, 2.0);
    rimAccentLight.position.set(-6.5, 4.2, -5.0);
    scene.add(rimAccentLight);

    const backFill = new THREE.DirectionalLight(0x9ec5ff, 0.85);
    backFill.position.set(0.5, 2.4, -7.5);
    scene.add(backFill);

    // --- Arena Stage Root ---
    const arenaGroup = new THREE.Group();
    scene.add(arenaGroup);

    const courtW = COURT_W;
    const courtD = COURT_D;
    const slabH = SLAB_HEIGHT;
    const surfaceY = SURFACE_Y;

    // Court slab plinth
    const slabGeo = new THREE.BoxGeometry(courtW + 0.55, slabH, courtD + 0.55);
    const slabMat = new THREE.MeshStandardMaterial({
        color: 0x0b1630,
        roughness: 0.45,
        metalness: 0.32,
    });
    const slab = new THREE.Mesh(slabGeo, slabMat);
    arenaGroup.add(slab);

    // Playing surface plane (crisp royal-slate futsal acrylic court)
    const courtGeo = new THREE.PlaneGeometry(courtW, courtD);
    const courtMat = new THREE.MeshStandardMaterial({
        color: 0x13264d,
        roughness: 0.36,
        metalness: 0.2,
    });
    const courtSurface = new THREE.Mesh(courtGeo, courtMat);
    courtSurface.rotation.x = -Math.PI / 2;
    courtSurface.position.y = surfaceY + 0.004;
    arenaGroup.add(courtSurface);

    // Subtle glowing accent perimeter trim along plinth
    const trimGeo = new THREE.EdgesGeometry(new THREE.BoxGeometry(courtW + 0.58, slabH + 0.01, courtD + 0.58));
    const trimMat = new THREE.LineBasicMaterial({
        color: accentColor,
        transparent: true,
        opacity: 0.55,
    });
    arenaGroup.add(new THREE.LineSegments(trimGeo, trimMat));

    // Architectural under-deck grid
    const deckGrid = new THREE.GridHelper(16, 16, 0x263f73, 0x132345);
    deckGrid.position.y = -slabH / 2 - 0.02;
    if (Array.isArray(deckGrid.material)) {
        deckGrid.material.forEach((m) => {
            m.transparent = true;
            m.opacity = 0.25;
        });
    } else {
        deckGrid.material.transparent = true;
        deckGrid.material.opacity = 0.25;
    }
    arenaGroup.add(deckGrid);

    // Court linework & twin 3D goals
    arenaGroup.add(createCourtMarkings(courtW, courtD, surfaceY + 0.012));
    const leftGoal = createFutsalGoal('left', courtW, surfaceY);
    const rightGoal = createFutsalGoal('right', courtW, surfaceY);
    arenaGroup.add(leftGoal.group, rightGoal.group);

    // Center-court painted tournament emblem (inside 0.92 center circle)
    let centerLogoTex = null;
    const logoUrl = (container.dataset.arenaLogo || '').trim();
    if (logoUrl) {
        const logoLoader = new THREE.TextureLoader();
        logoLoader.setCrossOrigin('anonymous');
        logoLoader.load(
            logoUrl,
            (tex) => {
                if (disposed) {
                    tex.dispose();
                    return;
                }
                centerLogoTex = tex;
                tex.colorSpace = THREE.SRGBColorSpace;
                tex.anisotropy = Math.min(8, renderer.capabilities.getMaxAnisotropy());
                tex.minFilter = THREE.LinearMipmapLinearFilter;
                tex.magFilter = THREE.LinearFilter;

                // Subtle center-circle acrylic fill so the halfway line frames the emblem cleanly
                const backingGeo = new THREE.CircleGeometry(0.905, 64);
                const backingMat = new THREE.MeshStandardMaterial({
                    color: 0x112246,
                    roughness: 0.38,
                    metalness: 0.18,
                    transparent: true,
                    opacity: 0.92,
                    depthWrite: false,
                });
                const backingMesh = new THREE.Mesh(backingGeo, backingMat);
                backingMesh.rotation.x = -Math.PI / 2;
                backingMesh.position.set(0, surfaceY + 0.0142, 0);
                arenaGroup.add(backingMesh);

                const imgW = tex.image?.naturalWidth || tex.image?.width || 1;
                const imgH = tex.image?.naturalHeight || tex.image?.height || 1;
                const aspect = imgW / Math.max(1, imgH);
                const maxDiameter = 1.56;
                const logoW = aspect >= 1 ? maxDiameter : maxDiameter * aspect;
                const logoH = aspect >= 1 ? maxDiameter / aspect : maxDiameter;

                const logoGeo = new THREE.PlaneGeometry(logoW, logoH);
                const logoMat = new THREE.MeshStandardMaterial({
                    map: tex,
                    transparent: true,
                    alphaTest: 0.02,
                    opacity: 0.95,
                    roughness: 0.34,
                    metalness: 0.12,
                    depthWrite: false,
                    polygonOffset: true,
                    polygonOffsetFactor: -1,
                });
                const logoMesh = new THREE.Mesh(logoGeo, logoMat);
                logoMesh.rotation.x = -Math.PI / 2;
                logoMesh.position.set(0, surfaceY + 0.0148, 0);
                arenaGroup.add(logoMesh);
                renderer.render(scene, camera);
            },
            undefined,
            () => {
                // Keep clean court markings if logo fails to load
            },
        );
    }

    // Tactical passing trajectories
    const { group: trajGroup, trajectories } = createPassingTrajectories(accentColor, surfaceY);
    arenaGroup.add(trajGroup);

    // --- Hero Procedural 3D Futsal Ball (Proportional Scale) ---
    const ballRadius = BALL_RADIUS;
    const { colorTexture, bumpTexture } = createFutsalBallTextures(accentHex);
    const ballGeo = new THREE.SphereGeometry(ballRadius, 48, 48);
    const ballMat = new THREE.MeshStandardMaterial({
        map: colorTexture,
        bumpMap: bumpTexture,
        bumpScale: 0.015,
        roughness: 0.34,
        metalness: 0.08,
    });
    const ballMesh = new THREE.Mesh(ballGeo, ballMat);
    const baseBallY = BASE_BALL_Y;
    ballMesh.position.set(0, baseBallY, 0);
    arenaGroup.add(ballMesh);

    // Soft contact shadow directly under the ball
    const shadowTex = createContactShadowTexture();
    const shadowMat = new THREE.MeshBasicMaterial({
        map: shadowTex,
        transparent: true,
        depthWrite: false,
        opacity: 0.72,
    });
    const shadowMesh = new THREE.Mesh(new THREE.PlaneGeometry(0.46, 0.46), shadowMat);
    shadowMesh.rotation.x = -Math.PI / 2;
    shadowMesh.position.set(0, surfaceY + 0.016, 0);
    arenaGroup.add(shadowMesh);

    // Impact ripple ring on the court surface (expands when kicked / scored)
    const rippleGeo = new THREE.RingGeometry(0.08, 0.11, 48);
    const rippleMat = new THREE.MeshBasicMaterial({
        color: 0xd4f653,
        transparent: true,
        opacity: 0,
        side: THREE.DoubleSide,
    });
    const rippleMesh = new THREE.Mesh(rippleGeo, rippleMat);
    rippleMesh.rotation.x = -Math.PI / 2;
    rippleMesh.position.set(0, surfaceY + 0.018, 0);
    arenaGroup.add(rippleMesh);

    // --- Interactive Camera & Physics State ---
    let activePreset = 'broadcast';
    const desiredCamPos = CAMERA_PRESETS.broadcast.pos.clone();
    const desiredTarget = CAMERA_PRESETS.broadcast.target.clone();
    const currentTarget = CAMERA_PRESETS.broadcast.target.clone();
    let desiredFov = CAMERA_PRESETS.broadcast.fov;

    // Orbit drag offsets (radians)
    let yawOffset = 0;
    let pitchOffset = 0;
    let targetYawOffset = 0;
    let targetPitchOffset = 0;

    // Subtle pointer parallax
    let pointerX = 0;
    let pointerY = 0;

    // Drag gesture tracking
    let isDragging = false;
    let dragStartX = 0;
    let dragStartY = 0;
    let dragMoved = false;

    // Goal shot physics state
    let shotActive = false;
    let shotTime = 0;
    const SHOT_FLIGHT_DUR = 0.68;
    const SHOT_NET_HOLD_DUR = 0.72;
    const SHOT_RESET_DUR = 0.55;
    let kickDirection = 1;
    let spinBoost = 0;
    let rippleProgress = 1;
    let netFlashProgress = 1;
    let scoredSide = 'right';
    let goalScoredForCurrentShot = false;
    let goalCount = 0;

    // Shot curve control points (updated per kick)
    const shotStart = new THREE.Vector3(0, baseBallY, 0);
    const shotApex = new THREE.Vector3(2.2, surfaceY + 0.95, 0.55);
    const shotEnd = new THREE.Vector3(courtW / 2 + 0.34, surfaceY + 0.42, 0.25);
    const shotSettled = new THREE.Vector3(courtW / 2 + 0.26, surfaceY + ballRadius, 0.25);
    const shotCurve = new THREE.QuadraticBezierCurve3(shotStart, shotApex, shotEnd);
    const tmpPos = new THREE.Vector3();

    const goalBadgeEl = document.querySelector('[data-arena-goal-badge]');
    const goalCountEl = document.querySelector('[data-arena-goal-count]');
    let badgeTimer = 0;

    const showGoalBadge = () => {
        goalCount += 1;
        if (goalCountEl) {
            goalCountEl.textContent = String(goalCount);
        }
        if (goalBadgeEl) {
            goalBadgeEl.classList.remove('opacity-0', 'scale-90');
            goalBadgeEl.classList.add('opacity-100', 'scale-100');
            window.clearTimeout(badgeTimer);
            badgeTimer = window.setTimeout(() => {
                goalBadgeEl.classList.remove('opacity-100', 'scale-100');
                goalBadgeEl.classList.add('opacity-0', 'scale-90');
            }, 1350);
        }
    };

    const triggerKick = () => {
        kickDirection *= -1;
        scoredSide = kickDirection > 0 ? 'right' : 'left';
        shotActive = true;
        shotTime = 0;
        goalScoredForCurrentShot = false;
        spinBoost = 11.0;

        // Aim cleanly inside the 1.44 wide x 0.92 tall goal mouth
        const cornerZ = (Math.random() > 0.5 ? 1 : -1) * (0.16 + Math.random() * 0.28);
        const targetY = surfaceY + ballRadius + 0.14 + Math.random() * 0.34;
        const curveBendZ = cornerZ + (cornerZ >= 0 ? 0.52 : -0.52);

        shotStart.set(0, baseBallY, 0);
        shotApex.set(kickDirection * (courtW * 0.28), surfaceY + 0.72 + Math.random() * 0.28, curveBendZ);
        shotEnd.set(kickDirection * (courtW / 2 + 0.33), targetY, cornerZ);
        shotSettled.set(kickDirection * (courtW / 2 + 0.24), surfaceY + ballRadius, cornerZ * 0.92);

        // Kickoff impulse ripple at center spot
        rippleProgress = 0;
        rippleMesh.position.set(0, surfaceY + 0.018, 0);
    };

    const setPreset = (name) => {
        const preset = CAMERA_PRESETS[name];
        if (!preset) return;
        activePreset = name;
        desiredCamPos.copy(preset.pos);
        desiredTarget.copy(preset.target);
        desiredFov = preset.fov;
        targetYawOffset = 0;
        targetPitchOffset = 0;

        document.querySelectorAll('[data-arena-view]').forEach((btn) => {
            const isSelected = btn.dataset.arenaView === name;
            btn.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
            btn.classList.toggle('is-active', isSelected);
        });
    };

    // Bind interactive HUD buttons
    const viewButtons = Array.from(document.querySelectorAll('[data-arena-view]'));
    const onViewClick = (e) => {
        const view = e.currentTarget.dataset.arenaView;
        if (view) setPreset(view);
    };
    viewButtons.forEach((btn) => btn.addEventListener('click', onViewClick));

    const kickButtons = Array.from(document.querySelectorAll('[data-arena-kick]'));
    kickButtons.forEach((btn) => btn.addEventListener('click', triggerKick));

    // Drag-to-orbit & tap-to-kick on the 3D stage
    const onPointerDown = (e) => {
        isDragging = true;
        dragMoved = false;
        dragStartX = e.clientX;
        dragStartY = e.clientY;
        container.classList.add('is-dragging');
        if (container.setPointerCapture && e.pointerId !== undefined) {
            try {
                container.setPointerCapture(e.pointerId);
            } catch {
                // ignore
            }
        }
    };

    const onPointerMove = (e) => {
        const rect = container.getBoundingClientRect();
        if (rect.width > 0 && rect.height > 0) {
            pointerX = ((e.clientX - rect.left) / rect.width - 0.5) * 2;
            pointerY = ((e.clientY - rect.top) / rect.height - 0.5) * 2;
        }

        if (!isDragging) return;
        const dx = e.clientX - dragStartX;
        const dy = e.clientY - dragStartY;
        if (Math.abs(dx) > 4 || Math.abs(dy) > 4) {
            dragMoved = true;
        }
        dragStartX = e.clientX;
        dragStartY = e.clientY;

        targetYawOffset -= dx * 0.0085;
        targetPitchOffset = THREE.MathUtils.clamp(targetPitchOffset - dy * 0.0055, -0.35, 0.52);
    };

    const onPointerUp = () => {
        if (isDragging && !dragMoved) {
            triggerKick();
        }
        isDragging = false;
        container.classList.remove('is-dragging');
    };

    const onPointerLeave = () => {
        if (!isDragging) {
            pointerX = 0;
            pointerY = 0;
        }
    };

    container.addEventListener('pointerdown', onPointerDown);
    window.addEventListener('pointermove', onPointerMove, { passive: true });
    window.addEventListener('pointerup', onPointerUp, { passive: true });
    container.addEventListener('pointerleave', onPointerLeave, { passive: true });

    // Responsive sizing via ResizeObserver
    const resize = () => {
        const w = container.clientWidth;
        const h = container.clientHeight;
        if (!w || !h) return;
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        renderer.setSize(w, h, false);
    };

    const resizeObserver = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(resize) : null;
    if (resizeObserver) resizeObserver.observe(container);
    resize();

    // Pause animation loop when offscreen or hidden
    let isVisible = true;
    const visibilityObserver =
        typeof IntersectionObserver !== 'undefined'
            ? new IntersectionObserver(
                  (entries) => {
                      isVisible = entries.some((entry) => entry.isIntersecting);
                  },
                  { threshold: 0.02 },
              )
            : null;
    if (visibilityObserver) visibilityObserver.observe(container);

    // --- Animation Loop ---
    const timer = new THREE.Timer();
    timer.connect(document);
    const orbitSpherical = new THREE.Spherical();
    const offsetVec = new THREE.Vector3();
    let rafId = 0;
    let elapsed = 0;
    let disposed = false;

    const renderFrame = (timestamp) => {
        if (disposed) return;
        rafId = window.requestAnimationFrame(renderFrame);

        timer.update(timestamp);

        if (!isVisible || document.hidden) {
            return;
        }

        const dt = Math.max(0, Math.min(timer.getDelta(), 0.05));
        elapsed += dt;

        // Smooth camera preset interpolation + drag orbit + subtle pointer parallax
        const lerpAlpha = 1 - Math.exp(-5.5 * dt);
        yawOffset += (targetYawOffset - yawOffset) * lerpAlpha;
        pitchOffset += (targetPitchOffset - pitchOffset) * lerpAlpha;

        const baseOffset = offsetVec.copy(desiredCamPos).sub(desiredTarget);
        orbitSpherical.setFromVector3(baseOffset);

        const idleDrift = reducedMotion || isDragging ? 0 : Math.sin(elapsed * 0.35) * 0.08;
        const hoverYaw = isDragging ? 0 : -pointerX * 0.14;
        const hoverPitch = isDragging ? 0 : pointerY * 0.07;

        orbitSpherical.theta += yawOffset + hoverYaw + idleDrift;
        orbitSpherical.phi = THREE.MathUtils.clamp(
            orbitSpherical.phi + pitchOffset + hoverPitch,
            0.22,
            Math.PI * 0.45,
        );

        const nextCamPos = new THREE.Vector3().setFromSpherical(orbitSpherical).add(desiredTarget);
        camera.position.lerp(nextCamPos, lerpAlpha);
        currentTarget.lerp(desiredTarget, lerpAlpha);
        camera.lookAt(currentTarget);

        if (Math.abs(camera.fov - desiredFov) > 0.05) {
            camera.fov += (desiredFov - camera.fov) * lerpAlpha;
            camera.updateProjectionMatrix();
        }

        // Ball resting & goal-scoring shot physics
        let ballX = 0;
        let ballZ = 0;
        let ballY = baseBallY;

        if (shotActive) {
            shotTime += dt;
            const totalHoldEnd = SHOT_FLIGHT_DUR + SHOT_NET_HOLD_DUR;
            const totalShotEnd = totalHoldEnd + SHOT_RESET_DUR;

            if (shotTime <= SHOT_FLIGHT_DUR) {
                // Phase 1: Curving shot from center spot straight into the goal net
                const rawT = shotTime / SHOT_FLIGHT_DUR;
                const easedT = 1 - Math.pow(1 - rawT, 1.45);
                shotCurve.getPoint(easedT, tmpPos);
                ballX = tmpPos.x;
                ballY = tmpPos.y;
                ballZ = tmpPos.z;
            } else if (shotTime <= totalHoldEnd) {
                // Phase 2: Hit back net, drop & settle inside goal mouth
                if (!goalScoredForCurrentShot) {
                    goalScoredForCurrentShot = true;
                    netFlashProgress = 0;
                    rippleProgress = 0;
                    rippleMesh.position.set(kickDirection * (courtW / 2), surfaceY + 0.018, shotEnd.z);
                    showGoalBadge();
                }
                const holdT = (shotTime - SHOT_FLIGHT_DUR) / SHOT_NET_HOLD_DUR;
                const dropT = Math.min(1, holdT * 2.4);
                const bounce = Math.abs(Math.sin(dropT * Math.PI)) * (1 - dropT) * 0.14;
                ballX = THREE.MathUtils.lerp(shotEnd.x, shotSettled.x, dropT);
                ballY = THREE.MathUtils.lerp(shotEnd.y, shotSettled.y, dropT * dropT) + bounce;
                ballZ = THREE.MathUtils.lerp(shotEnd.z, shotSettled.z, dropT);
            } else if (shotTime <= totalShotEnd) {
                // Phase 3: Smooth roll back to center kickoff spot
                const resetT = (shotTime - totalHoldEnd) / SHOT_RESET_DUR;
                const smooth = resetT * resetT * (3 - 2 * resetT);
                ballX = THREE.MathUtils.lerp(shotSettled.x, 0, smooth);
                ballY = THREE.MathUtils.lerp(shotSettled.y, baseBallY, smooth) + Math.sin(smooth * Math.PI) * 0.12;
                ballZ = THREE.MathUtils.lerp(shotSettled.z, 0, smooth);
            } else {
                shotActive = false;
            }
        } else if (!reducedMotion) {
            // Subtle breathing lift on center spot
            ballY = baseBallY + Math.sin(elapsed * 2.2) * 0.015;
        }

        ballMesh.position.set(ballX, ballY, ballZ);

        // Realistic ball spin
        spinBoost = Math.max(0, spinBoost - dt * 5.8);
        const spinRate = reducedMotion ? 0.08 : 0.45 + spinBoost;
        ballMesh.rotation.y += dt * spinRate;
        ballMesh.rotation.z -= dt * spinRate * 0.65 * kickDirection;

        // Goal net highlight & subtle recoil when scored
        const baseNetColor = 0xaec3eb;
        const voltNetColor = 0xd4f653;
        if (netFlashProgress < 1) {
            netFlashProgress = Math.min(1, netFlashProgress + dt * 1.45);
            const activeGoal = scoredSide === 'right' ? rightGoal : leftGoal;
            const inactiveGoal = scoredSide === 'right' ? leftGoal : rightGoal;
            const intensity = Math.sin((1 - netFlashProgress) * Math.PI * 0.5);
            activeGoal.netMat.color.setHex(baseNetColor).lerp(new THREE.Color(voltNetColor), intensity);
            activeGoal.netMat.opacity = 0.34 + intensity * 0.56;
            const recoil = Math.sin(netFlashProgress * Math.PI * 3) * (1 - netFlashProgress) * 0.045;
            activeGoal.netMesh.position.x = kickDirection * recoil;
            inactiveGoal.netMat.color.setHex(baseNetColor);
            inactiveGoal.netMat.opacity = 0.34;
            inactiveGoal.netMesh.position.x = 0;
        } else {
            leftGoal.netMat.color.setHex(baseNetColor);
            leftGoal.netMat.opacity = 0.34;
            leftGoal.netMesh.position.x = 0;
            rightGoal.netMat.color.setHex(baseNetColor);
            rightGoal.netMat.opacity = 0.34;
            rightGoal.netMesh.position.x = 0;
        }

        // Dynamic contact shadow reacts to ball height
        const heightAboveCourt = Math.max(0.01, ballY - surfaceY - ballRadius);
        const shadowScale = THREE.MathUtils.clamp(1.15 - heightAboveCourt * 0.45, 0.45, 1.2);
        shadowMesh.position.x = ballX;
        shadowMesh.position.z = ballZ;
        shadowMesh.scale.set(shadowScale, shadowScale, 1);
        shadowMat.opacity = THREE.MathUtils.clamp(0.76 - heightAboveCourt * 0.35, 0.18, 0.76);

        // Court impact ripple ring
        if (rippleProgress < 1) {
            rippleProgress = Math.min(1, rippleProgress + dt * 1.45);
            const scale = 1 + rippleProgress * 6.5;
            rippleMesh.scale.set(scale, scale, 1);
            rippleMat.opacity = (1 - rippleProgress) * 0.7;
        } else {
            rippleMat.opacity = 0;
        }

        // Gliding tactical pass pulses along splines
        if (!reducedMotion) {
            trajectories.forEach((tr) => {
                const u = (((elapsed * tr.speed + tr.offset) % 1) + 1) % 1;
                tr.curve.getPointAt(u, tr.pulse.position);
            });
        }

        renderer.render(scene, camera);
    };

    // Render one frame immediately, then run RAF
    renderer.render(scene, camera);
    if (!reducedMotion) {
        rafId = window.requestAnimationFrame(renderFrame);
    } else {
        // Still allow manual drag/preset updates cleanly
        rafId = window.requestAnimationFrame(renderFrame);
    }

    const destroy = () => {
        disposed = true;
        window.clearTimeout(badgeTimer);
        if (rafId) window.cancelAnimationFrame(rafId);
        timer.dispose();
        if (resizeObserver) resizeObserver.disconnect();
        if (visibilityObserver) visibilityObserver.disconnect();
        viewButtons.forEach((btn) => btn.removeEventListener('click', onViewClick));
        kickButtons.forEach((btn) => btn.removeEventListener('click', triggerKick));
        container.removeEventListener('pointerdown', onPointerDown);
        window.removeEventListener('pointermove', onPointerMove);
        window.removeEventListener('pointerup', onPointerUp);
        container.removeEventListener('pointerleave', onPointerLeave);

        scene.traverse((obj) => {
            if (obj.geometry) obj.geometry.dispose();
            if (obj.material) {
                if (Array.isArray(obj.material)) {
                    obj.material.forEach((m) => m.dispose());
                } else {
                    obj.material.dispose();
                }
            }
        });
        colorTexture.dispose();
        bumpTexture.dispose();
        shadowTex.dispose();
        if (centerLogoTex) centerLogoTex.dispose();
        renderer.dispose();
        if (canvas.parentNode === container) {
            container.removeChild(canvas);
        }
        delete container.dataset.arenaMounted;
    };

    return { destroy, setPreset, triggerKick, getPreset: () => activePreset };
}
