import {
    AdditiveBlending,
    BackSide,
    BoxGeometry,
    CanvasTexture,
    CapsuleGeometry,
    CircleGeometry,
    Color,
    CylinderGeometry,
    DoubleSide,
    Group,
    Mesh,
    MeshBasicMaterial,
    MeshStandardMaterial,
    PlaneGeometry,
    RingGeometry,
    ShaderMaterial,
    SkinnedMesh,
    SphereGeometry,
    Sprite,
    SpriteMaterial,
    SRGBColorSpace,
} from 'three';
import { mergeGeometries } from 'three/addons/utils/BufferGeometryUtils.js';

import { clone } from 'three/addons/utils/SkeletonUtils.js';
import { LEG } from './gait';
import type { Body } from './pose';
import { GOLD } from './stage';

// Fade the silhouette of additive cylinders in camera space.
const plumeVertex = `
    varying float vUp;
    varying vec3 vNormal;
    varying vec3 vEye;
    void main() {
        vec4 view = modelViewMatrix * vec4(position, 1.0);
        vUp = uv.y;
        vNormal = normalMatrix * normal;
        vEye = -view.xyz;
        gl_Position = projectionMatrix * view;
    }`;
const plumeFragment = `
    uniform vec3 tint;
    uniform float power;
    uniform float reverseFlow;
    uniform float decay;
    varying float vUp;
    varying vec3 vNormal;
    varying vec3 vEye;
    void main() {
        float edge = abs(dot(normalize(vNormal), normalize(vEye)));
        float distanceAlong = mix(vUp, 1.0 - vUp, reverseFlow);
        float strength = pow(max(0.0, 1.0 - distanceAlong), decay);
        gl_FragColor = vec4(tint * power * strength * edge * edge, 1.0);
    }`;

const metal = (color: string) =>
    new MeshStandardMaterial({
        color,
        roughness: 0.55,
        metalness: 0.35,
        flatShading: true,
    });
const glow = (color: string, opacity = 1) =>
    new MeshBasicMaterial({
        color,
        transparent: opacity < 1,
        opacity,
        depthWrite: opacity === 1,
        side: DoubleSide,
    });

/** Hills around a flat landing area; the lines follow the height like a map. */
export function terrain(flat: number, segments: number) {
    const size = 260;
    const geometry = new PlaneGeometry(size, size, segments, segments);
    geometry.rotateX(-Math.PI / 2);
    const position = geometry.attributes.position;

    for (let i = 0; i < position.count; i++) {
        const x = position.getX(i);
        const z = position.getZ(i);
        const rise = Math.min(
            1,
            Math.max(0, (Math.hypot(x, z) - flat) / (size / 2 - flat)),
        );
        const ridge =
            1 -
            Math.abs(
                Math.sin(x * 0.055 + Math.sin(z * 0.04) * 1.7) *
                    Math.cos(z * 0.06 + Math.sin(x * 0.03)),
            );
        position.setY(
            i,
            Math.sqrt(rise) *
                (ridge * ridge * 26 + Math.sin(x * 0.19 + z * 0.13) * 1.6 + 2),
        );
    }

    geometry.computeVertexNormals();

    return new Mesh(
        geometry,
        new ShaderMaterial({
            uniforms: { airborne: { value: 0 } },
            vertexShader: `
                varying vec3 vPlace;
                varying vec3 vNormal2;
                varying float vDepth;
                void main() {
                    vPlace = position;
                    vNormal2 = normal;
                    vec4 eye = modelViewMatrix * vec4(position, 1.0);
                    vDepth = -eye.z;
                    gl_Position = projectionMatrix * eye;
                }`,
            fragmentShader: `
                varying vec3 vPlace;
                varying vec3 vNormal2;
                varying float vDepth;
                uniform float airborne;
                float line(float value) {
                    float width = max(fwidth(value), 0.0001);
                    return 1.0 - min(abs(fract(value - 0.5) - 0.5) / width, 1.0);
                }
                void main() {
                    float height = clamp(vPlace.y / 24.0, 0.0, 1.0);
                    vec3 color = mix(vec3(0.004, 0.016, 0.028), vec3(0.03, 0.11, 0.15), height);
                    float light = max(dot(normalize(vNormal2), normalize(vec3(-0.5, 0.7, 0.4))), 0.0);
                    color *= 0.35 + light * 1.1;
                    float contour = line(vPlace.y / 1.8) * smoothstep(0.3, 1.2, vPlace.y);
                    float grid = max(line(vPlace.x / 5.0), line(vPlace.z / 5.0));
                    color += vec3(0.05, 0.45, 0.55) * (contour * 0.55 + grid * 0.07);
                    color = mix(color, vec3(0.002, 0.012, 0.024), smoothstep(70.0, 190.0, vDepth));
                    // Restore contour lines only when the tactical board returns.
                    vec3 ridge = mix(vec3(.009,.024,.045),vec3(.115,.174,.213),height);
                    ridge *= .42 + light * .85;
                    float edge = pow(max(dot(normalize(vNormal2),normalize(vec3(.84,.26,-.52))),0.),3.);
                    ridge += edge * vec3(.36,.16,.051) * height;
                    float haze = smoothstep(8.,125.,vDepth) * .82;
                    ridge = mix(ridge,vec3(.135,.208,.262),haze);
                    color = mix(color,ridge,airborne);
                    gl_FragColor = vec4(color, 1.0);
                    #include <colorspace_fragment>
                }`,
        }),
    );
}

export function sky() {
    return new Mesh(
        new SphereGeometry(240, 24, 16),
        new ShaderMaterial({
            side: BackSide,
            depthWrite: false,
            vertexShader: `
                varying float vHeight;
                void main() {
                    vHeight = normalize(position).y;
                    gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
                }`,
            fragmentShader: `
                varying float vHeight;
                void main() {
                    vec3 low = vec3(0.01, 0.07, 0.1);
                    vec3 high = vec3(0.001, 0.004, 0.012);
                    vec3 color = mix(low, high, smoothstep(-0.05, 0.45, vHeight));
                    color += vec3(.41,.18,.055) * exp(-abs(vHeight - .015) * 10.);
                    gl_FragColor = vec4(color, 1.0);
                    #include <colorspace_fragment>
                }`,
        }),
    );
}

export function landingPad(color: string) {
    const pad = new Group();
    const base = new Mesh(
        new CylinderGeometry(2.5, 2.9, 0.5, 6),
        metal('#1b2a3a'),
    );
    base.position.y = 0.25;
    const edge = new Mesh(new RingGeometry(2.1, 2.3, 6, 1), glow(color));
    edge.rotation.set(-Math.PI / 2, 0, Math.PI / 6);
    edge.position.y = 0.52;
    const centre = new Mesh(new RingGeometry(0.5, 0.6, 24), glow(color, 0.5));
    centre.rotation.x = -Math.PI / 2;
    centre.position.y = 0.52;
    const beam = new Mesh(
        new CylinderGeometry(2, 2, 12, 24, 1, true),
        new ShaderMaterial({
            transparent: true,
            depthWrite: false,
            side: DoubleSide,
            blending: AdditiveBlending,
            uniforms: {
                tint: { value: new Color(color).multiplyScalar(0.38) },
                power: { value: 0 },
                reverseFlow: { value: 0 },
                decay: { value: 5.0 },
            },
            vertexShader: plumeVertex,
            fragmentShader: plumeFragment,
        }),
    );
    beam.position.y = 6.5;
    beam.visible = false;
    pad.add(base, edge, centre, beam);

    return { pad, beam };
}

/** Local +Z faces the camera. Merge rigid pieces to bound draw calls per wave. */
const block = (
    w: number,
    h: number,
    d: number,
    x: number,
    y: number,
    z: number,
) => new BoxGeometry(w, h, d).translate(x, y, z);
const helmet = () =>
    new SphereGeometry(0.185, 10, 7).scale(1, 1.12, 1.06).translate(0, 1.63, 0);
const vest = () =>
    new CylinderGeometry(0.315, 0.225, 0.61, 8)
        .scale(1, 1, 0.68)
        .translate(0, 1.1, 0);
const sides = [-1, 1];

// Static board silhouettes share two instanced meshes for the entire roster.
export const operatorShape = () =>
    mergeGeometries([
        helmet(),
        vest(),
        ...sides.flatMap((side) => [
            block(0.18, 0.83, 0.21, side * 0.14, 0.415, 0),
            block(0.14, 0.61, 0.19, side * 0.34, 1.06, 0),
            block(0.2, 0.15, 0.32, side * 0.14, 0.075, 0.04),
        ]),
    ]);
export const insignia = () => block(0.58, 0.15, 0.43, 0, 1.22, 0);

/**
 * The operator comes from two files with the same joints: one for a close look
 * and one with fewer triangles for a wave. To use another model, replace the
 * files and keep the joint names and the mesh names Cloth, Accent and Lens.
 * See docs/audit/LX-OPERATOR.md.
 */
const models: { near?: Group; far?: Group } = {};

/** Cloth gets a quiet camouflage and a weave that stay in place when it moves. */
function dress(material: MeshStandardMaterial) {
    material.onBeforeCompile = (shader) => {
        shader.vertexShader = shader.vertexShader
            .replace('void main() {', 'varying vec3 vRest;\nvoid main() {')
            .replace(
                '#include <begin_vertex>',
                '#include <begin_vertex>\nvRest = position;',
            );
        shader.fragmentShader = shader.fragmentShader
            .replace(
                'void main() {',
                `varying vec3 vRest;
                float speck(vec3 p) {
                    p = fract(p * .1031);
                    p += dot(p, p.yzx + 33.33);
                    return fract((p.x + p.y) * p.z);
                }
                float patches(vec3 p) {
                    vec3 i = floor(p), f = fract(p);
                    f = f * f * (3. - 2. * f);
                    vec2 o = vec2(0., 1.);
                    return mix(
                        mix(mix(speck(i), speck(i + o.yxx), f.x),
                            mix(speck(i + o.xyx), speck(i + o.yyx), f.x), f.y),
                        mix(mix(speck(i + o.xxy), speck(i + o.yxy), f.x),
                            mix(speck(i + o.xyy), speck(i + o.yyy), f.x), f.y),
                        f.z);
                }
                void main() {`,
            )
            .replace(
                '#include <color_fragment>',
                `#include <color_fragment>
                vec3 cell = floor(vRest * 150.) / 150. + 7.;
                float shape = patches(cell * vec3(13., 9., 13.)) * .7
                    + patches(cell * 31.) * .3;
                diffuseColor.rgb *= shape < .42 ? .6 : shape > .6 ? 1.42 : 1.;
                float weave = sin(vRest.y * 900.) * sin((vRest.x + vRest.z) * 900.);
                float close = 1. - smoothstep(.0006, .0025, fwidth(vRest.y));
                diffuseColor.rgb *= 1. + .1 * weave * close;`,
            );
    };
}

async function fetchModel(size: 'near' | 'far') {
    if (models[size]) {
        return;
    }

    try {
        const { GLTFLoader } =
            await import('three/addons/loaders/GLTFLoader.js');
        const url =
            size === 'near'
                ? new URL('./vanguard.glb', import.meta.url)
                : new URL('./vanguard-far.glb', import.meta.url);
        const { scene } = await new GLTFLoader().loadAsync(url.href);
        scene.traverse((item) => {
            if (item instanceof SkinnedMesh) {
                // Every copy uses this geometry, so a film must not release it.
                item.userData.shared = true;
                // The bounds are those of the first pose.
                item.frustumCulled = false;

                if (item.name === 'Cloth') {
                    dress(item.material);
                } else if (item.name === 'Lens') {
                    item.material.emissive.set('#8a5b10');
                }
            }
        });
        models[size] = scene;
    } catch {
        // The box figure below takes over when a file does not arrive.
    }
}

/** Waits for the close model. The one for waves may come a little later. */
export async function preloadOperator() {
    const far = fetchModel('far');
    await fetchModel('near');
    void far;
}

/** Frees what the graphics card holds; the files stay for the next arena. */
export function releaseOperators() {
    for (const model of Object.values(models)) {
        model.traverse((item) => {
            if (item instanceof SkinnedMesh) {
                item.geometry.dispose();
                item.material.dispose();
            }
        });
    }
}

function rig(size: 'near' | 'far'): Body | undefined {
    const source = models[size] ?? models.near;

    if (!source) {
        return;
    }

    const body = clone(source);
    const bone = (name: string) => body.getObjectByName(name)!;

    return {
        body,
        chest: bone('chest'),
        head: bone('head'),
        limbs: sides.map((side) => {
            const mark = side < 0 ? 'L' : 'R';

            return {
                side,
                arm: bone('arm' + mark),
                elbow: bone('elbow' + mark),
                thigh: bone('thigh' + mark),
                calf: bone('shin' + mark),
                foot: bone('foot' + mark),
            };
        }),
    };
}

/** `far` has fewer triangles for a wave, and `light` is made of boxes. */
export function operator(color: string, size: 'near' | 'far' | 'light') {
    const group = new Group();
    const accent = glow(color);
    const real = size === 'light' ? undefined : rig(size);
    const model = real ?? lightOperator();

    if (real) {
        const marks = real.body.getObjectByName('Accent');

        if (marks instanceof SkinnedMesh) {
            marks.material = accent;
        }
    } else {
        for (const { arm } of model.limbs) {
            arm.add(new Mesh(block(0.172, 0.032, 0.207, 0, -0.05, 0), accent));
        }

        model.head.add(
            new Mesh(block(0.05, 0.012, 0.25, 0, 0.3, -0.01), accent),
        );
    }

    group.add(model.body);

    return { ...thrusters(group, color), ...model };
}

/** One solid figure, for the many small operators of a big wave. */
export function distantOperator(color: string) {
    const group = new Group();
    const body = new Group();
    body.add(
        new Mesh(operatorShape(), metal('#5f7389')),
        new Mesh(insignia(), glow(color)),
    );
    group.add(body);
    const model: Body = {
        body,
        chest: new Group(),
        head: new Group(),
        limbs: [],
    };

    return { ...thrusters(group, color), ...model };
}

/** The same joints in a few boxes, for the light view. */
function lightOperator(): Body {
    const body = new Group();
    const suit = metal('#3a4b63');
    const armour = metal('#7f93a8');
    const hips = new Group();
    hips.position.y = LEG.hip;
    const chest = new Group();
    chest.position.y = 0.14;
    const head = new Group();
    head.position.y = 0.48;
    chest.add(
        new Mesh(
            mergeGeometries([
                block(0.36, 0.42, 0.24, 0, 0.17, 0),
                block(0.32, 0.43, 0.17, 0, 0.25, -0.185),
            ]),
            suit,
        ),
        new Mesh(block(0.375, 0.32, 0.25, 0, 0.24, 0.05), armour),
        head,
    );
    head.add(
        new Mesh(
            new SphereGeometry(0.15, 10, 7)
                .scale(0.95, 1.1, 1.05)
                .translate(0, 0.13, 0),
            suit,
        ),
        new Mesh(block(0.21, 0.065, 0.07, 0, 0.11, 0.135), glow(GOLD)),
    );
    hips.add(new Mesh(block(0.34, 0.2, 0.25, 0, 0.02, 0), suit), chest);
    body.add(hips);

    const limbs = sides.map((side) => {
        const arm = new Group();
        arm.position.set(side * 0.265, 0.35, 0);
        const elbow = new Group();
        elbow.position.y = -0.3;
        elbow.add(new Mesh(block(0.105, 0.34, 0.115, 0, -0.17, 0), suit));
        arm.add(
            new Mesh(block(0.13, 0.32, 0.15, 0, -0.14, 0), suit),
            new Mesh(block(0.165, 0.15, 0.2, side * 0.017, -0.015, 0), armour),
            elbow,
        );
        chest.add(arm);
        const thigh = new Group();
        thigh.position.set(side * 0.105, 0, 0);
        const calf = new Group();
        calf.position.y = -LEG.thigh;
        const foot = new Group();
        foot.position.y = -LEG.shin;
        foot.add(new Mesh(block(0.13, 0.11, 0.29, 0, -0.045, 0.055), suit));
        calf.add(
            new Mesh(block(0.125, 0.37, 0.14, 0, -0.18, 0), suit),
            new Mesh(block(0.13, 0.28, 0.07, 0, -0.08, 0.06), armour),
            foot,
        );
        thigh.add(new Mesh(block(0.18, 0.44, 0.2, 0, -0.2, 0), suit), calf);
        hips.add(thigh);

        return { side, arm, elbow, thigh, calf, foot };
    });

    return { body, chest, head, limbs };
}

function thrusters(group: Group, color: string) {
    const flame = new Mesh(
        new CylinderGeometry(0.035, 0.21, 5, 12, 1, true),
        new ShaderMaterial({
            uniforms: {
                tint: { value: new Color(color) },
                power: { value: 0.29 },
                reverseFlow: { value: 0 },
                decay: { value: 1.85 },
            },
            vertexShader: plumeVertex,
            fragmentShader: plumeFragment,
            transparent: true,
            blending: AdditiveBlending,
            depthWrite: false,
            side: DoubleSide,
        }),
    );
    flame.position.set(0, 4.05, -0.26);
    // Brake jets, lit just before the landing.
    const jets = new Group();

    for (const x of [-0.172, 0.172]) {
        const jet = new Mesh(
            new CylinderGeometry(0.035, 0.1, 1.7, 10, 1, true),
            flame.material.clone(),
        );
        jet.material.uniforms.tint.value.set('#fff3c4');
        jet.material.uniforms.power.value = 1.35;
        jet.material.uniforms.reverseFlow.value = 1;
        jet.position.set(x, 0.27, -0.24);
        jets.add(jet);
    }

    jets.visible = false;
    group.add(flame, jets);

    return { group, flame, jets };
}

/** An invented cargo plane. The nose points to -z and the ramp is at the back. */
export function cargoPlane(radar = false) {
    const plane = new Group();
    const hull = metal('#33465a');
    const dark = metal('#1d2b3a');
    const box = (
        size: [number, number, number],
        at: [number, number, number],
        material: MeshStandardMaterial | MeshBasicMaterial = hull,
    ) => {
        const mesh = new Mesh(new BoxGeometry(...size), material);
        mesh.position.set(...at);
        plane.add(mesh);

        return mesh;
    };
    const body = new Mesh(
        new CapsuleGeometry(1.7, 10, 6, radar ? 28 : 14),
        hull,
    );
    body.rotation.x = Math.PI / 2;
    body.position.z = -3;
    plane.add(body);
    const tail = new Mesh(
        new CylinderGeometry(1.62, 1.78, 3.6, 14, 1, true),
        radar ? hull : metal('#33465a'),
    );
    tail.rotation.x = Math.PI / 2;
    tail.position.z = 3.1;
    const frame = new Mesh(new RingGeometry(1.3, 1.62, 14), dark);
    frame.position.z = 4.9;
    plane.add(tail, frame);

    if (!radar) {
        const cabin = new Mesh(new CircleGeometry(1.32, 14), glow('#203953'));
        cabin.position.z = 4.6;
        plane.add(cabin);
    } else {
        hull.color.set('#8295a5');
        hull.roughness = 0.39;
        hull.flatShading = false;
        dark.color.set('#364c60');

        const trim = metal('#eca849');
        const glass = metal('#10293b');
        glass.roughness = 0.18;
        glass.emissive.set('#073044');
        // Recessed bulkhead, concentric structural ribs and runway lamps.
        const wall = new Mesh(new CircleGeometry(1.36, 16), glass);
        wall.position.z = 3.04;
        plane.add(wall);

        for (let i = 0; i < 4; i++) {
            const rib = new Mesh(
                new RingGeometry(1.19, 1.37, 14),
                i === 3 ? trim : hull,
            );
            rib.position.z = 3.12 + i * 0.52;
            plane.add(rib);
        }

        const strip = glow('#ffe4a1');

        for (const side of [-1, 1]) {
            for (const z of [3.32, 3.94, 4.56]) {
                box([0.15, 0.24, 0.43], [side * 0.78, -0.7, z], dark);
                box([0.038, 0.041, 0.39], [side * 0.575, -0.99, z], strip);
            }

            for (const z of [-7.4, -6.75, -6.1, -5.45, -4.8]) {
                box([0.098, 0.34, 0.38], [side * 1.62, 0.48, z], glass);
            }

            box([0.046, 0.085, 6.4], [side * 1.69, -0.14, -4.12], dark);
            const visor = box(
                [1.3, 0.62, 1.35],
                [side * 0.68, 0.71, -8.65],
                glass,
            );
            visor.rotation.y = -side * 0.42;
            visor.rotation.x = 0.31;
            box([0.09, 1.2, 0.1], [side * 0.87, 0, 4.44], strip);
            box([0.18, 0.17, 10.1], [side * 1.65, 0.28, -2.6], trim);
            box([0.6, 0.31, 2.95], [side * 10.5, 1.6, -3.4], trim);
            box(
                [0.16, 0.95, 1.8],
                [side * 11.92, 1.95, -3.25],
                hull,
            ).rotation.z = -side * 0.25;
            box([5.7, 0.1, 0.08], [side * 5, 1.6, -4.87], strip);
            box([0.08, 0.46, 2.23], [side * 0.18, 4.1, 3.3], trim);
        }

        box([1.28, 0.08, 0.08], [0, 0.79, 4.36], strip);
        box([1.87, 0.15, 1.95], [0, -1.09, 3.94], dark);

        for (const z of [-7, -5.8, -1, 1.2]) {
            const seam = new Mesh(
                new CylinderGeometry(1.715, 1.715, 0.1, 28, 1, true),
                dark,
            );
            seam.rotation.x = Math.PI / 2;
            seam.position.z = z;
            plane.add(seam);
        }
    }

    box([24, 0.28, 2.9], [0, 1.6, -3.4], dark);
    box([0.35, 3.6, 2.2], [0, 3, 3.3], dark);
    box([8.4, 0.22, 1.7], [0, 4.7, 3.6], dark);

    const props = [-8, -4.4, 4.4, 8].map((x) => {
        const engine = new Mesh(new CylinderGeometry(0.5, 0.36, 2.6, 10), hull);
        engine.rotation.x = -Math.PI / 2;
        engine.position.set(x, 1.3, -4.6);
        const blades = new Group();
        blades.position.set(x, 1.3, -6);
        blades.add(
            new Mesh(new CircleGeometry(1.35, 20), glow('#9fdcec', 0.12)),
            new Mesh(new BoxGeometry(2.6, 0.14, 0.05), dark),
            new Mesh(new BoxGeometry(0.14, 2.6, 0.05), dark),
        );
        plane.add(engine, blades);

        return blades;
    });

    for (const [x, color] of [
        [-12, '#ef4444'],
        [12, '#22c55e'],
    ] as const) {
        const lamp = new Mesh(new SphereGeometry(0.16, 8, 6), glow(color));
        lamp.position.set(x, 1.6, -3.4);
        plane.add(lamp);
    }

    const ramp = new Group();
    ramp.position.set(0, -1.1, 4.85);
    const plate = new Mesh(new BoxGeometry(1.9, 0.14, 2.6), dark);
    plate.position.z = 1.3;
    ramp.add(plate);

    if (radar) {
        const rail = glow('#ffc467');

        for (const side of [-1, 1]) {
            const guide = new Mesh(new BoxGeometry(0.065, 0.08, 2.56), rail);
            guide.position.set(side * 0.85, 0.08, 1.3);
            ramp.add(guide);
        }

        for (let i = 0; i < 7; i++) {
            const tread = new Mesh(new BoxGeometry(1.45, 0.05, 0.09), hull);
            tread.position.set(0, 0.08, 0.24 + i * 0.36);
            ramp.add(tread);
        }
    }

    // The outside of the closed hatch faces the camera before it opens.
    const shell = new MeshStandardMaterial({
        color: '#4f6579',
        emissive: '#16232f',
        roughness: 0.7,
        metalness: 0.1,
    });
    ramp.add(
        new Mesh(
            mergeGeometries([
                block(1.86, 0.05, 2.52, 0, -0.09, 1.3),
                ...[0.5, 1.02, 1.54, 2.06].map((z) =>
                    block(1.62, 0.05, 0.07, 0, -0.13, z),
                ),
                ...sides.map((side) =>
                    block(0.09, 0.07, 2.4, side * 0.8, -0.13, 1.3),
                ),
            ]),
            shell,
        ),
        new Mesh(
            mergeGeometries(
                [-2, -1, 0, 1, 2].map((i) =>
                    new BoxGeometry(0.12, 0.03, 0.3)
                        .rotateY(0.6)
                        .translate(i * 0.3, -0.135, 2.34),
                ),
            ),
            glow('#e0a13c'),
        ),
    );
    plane.add(ramp);

    const lamp = new Mesh(new SphereGeometry(0.085, 10, 8), glow('#ef4444'));
    lamp.position.set(0, 1.46, 5);

    for (const side of sides) {
        const strip = new Mesh(
            block(0.07, 1.38, 0.07, side * 1.12, 0, 5.12),
            lamp.material,
        );
        plane.add(strip);
    }

    plane.add(lamp);

    for (const x of [-8, -4.4, 4.4, 8]) {
        const heat = new Mesh(
            new CylinderGeometry(0.3, 0.05, 3.4, 8, 1, true),
            new MeshBasicMaterial({
                color: '#ffb25c',
                transparent: true,
                opacity: 0.3,
                blending: AdditiveBlending,
                depthWrite: false,
                side: DoubleSide,
            }),
        );
        heat.rotation.x = -Math.PI / 2;
        heat.position.set(x, 1.3, -1.7);
        plane.add(heat);
    }

    // Two small jets fly along when a whole wave jumps.
    const escorts = new Group();

    for (const side of [-1, 1]) {
        const jet = new Group();
        const nose = new Mesh(new CylinderGeometry(0.1, 0.55, 5, 8), dark);
        nose.rotation.x = -Math.PI / 2;
        const wing = new Mesh(new CylinderGeometry(0.2, 3, 0.12, 3), hull);
        wing.rotation.y = Math.PI;
        wing.position.z = 0.8;
        const fire = new Mesh(new SphereGeometry(0.32, 8, 6), glow('#7dd3fc'));
        fire.position.z = 2.6;
        jet.add(nose, wing, fire);
        jet.position.set(side * 17, side * 1.5 + 2, 5);
        escorts.add(jet);
    }

    plane.add(escorts);

    return { plane, props, ramp, lamp, escorts };
}

/** A soft round texture for clouds and landing dust. */
export function puffTexture() {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 128;
    const context = canvas.getContext('2d')!;

    for (let i = 0; i < 9; i++) {
        const angle = (i / 8) * Math.PI * 2;
        const x = 64 + (i < 8 ? Math.cos(angle) * 20 : 0);
        const y = 64 + (i < 8 ? Math.sin(angle) * 14 : 0);
        const shade = context.createRadialGradient(x, y, 0, x, y, 40);
        shade.addColorStop(0, 'rgba(255,255,255,0.3)');
        shade.addColorStop(1, 'rgba(255,255,255,0)');
        context.fillStyle = shade;
        context.fillRect(0, 0, 128, 128);
    }

    return new CanvasTexture(canvas);
}

/** The rotating sweep of the radar phase, drawn flat over the map. */
export function radarDisc(radius: number) {
    const mesh = new Mesh(
        new CircleGeometry(radius, 64),
        new ShaderMaterial({
            transparent: true,
            depthTest: false,
            depthWrite: false,
            blending: AdditiveBlending,
            uniforms: { angle: { value: 0 }, power: { value: 1 } },
            vertexShader: `
                varying vec2 vPlace;
                void main() {
                    vPlace = uv * 2.0 - 1.0;
                    gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
                }`,
            fragmentShader: `
                uniform float angle;
                uniform float power;
                varying vec2 vPlace;
                float ring(float value, float at) {
                    return 1.0 - smoothstep(0.0, max(fwidth(value), 0.0001) * 1.5, abs(value - at));
                }
                void main() {
                    float far = length(vPlace);
                    float behind = fract((angle - atan(vPlace.y, vPlace.x)) / 6.2831853);
                    float beam = pow(1.0 - behind, 7.0) * 0.55 + smoothstep(0.994, 1.0, 1.0 - behind) * 0.6;
                    float lines = ring(far, 0.33) + ring(far, 0.66) + ring(far, 0.985) * 2.0;
                    lines += (1.0 - smoothstep(0.0, 0.004, min(abs(vPlace.x), abs(vPlace.y)))) * 0.6;
                    float bearing = atan(vPlace.y,vPlace.x);
                    float tick = abs(fract(bearing * 19.098593 + 0.5) - 0.5);
                    float scale = smoothstep(0.895,0.9,far) * step(far,0.958);
                    float major = step(0.995,cos(bearing * 12.0));
                    float marks = (1.0-smoothstep(0.025,0.09,tick))*scale;
                    float grid = ring(far,0.49)+ring(far,0.82)+ring(far,0.965);
                    vec3 color = vec3(0.035, 0.82, 0.98) * (beam + lines * 0.25 + marks*0.62 + grid*0.17);
                    color += vec3(1.0,0.72,0.28) * major * scale;
                    gl_FragColor = vec4(color * power * step(far, 1.0), 1.0);
                }`,
        }),
    );
    mesh.rotation.x = -Math.PI / 2;
    mesh.position.y = 1;
    mesh.renderOrder = 5;

    return mesh;
}

/** The corners that close in on a chosen name. */
export function lockFrame() {
    const mesh = new Mesh(
        new RingGeometry(1.5, 1.68, 4, 1),
        new MeshBasicMaterial({
            color: GOLD,
            transparent: true,
            opacity: 0,
            depthTest: false,
            side: DoubleSide,
        }),
    );
    mesh.rotation.x = -Math.PI / 2;
    mesh.renderOrder = 7;

    return mesh;
}

/**
 * Text as a sprite, 6 wide and 1.5 high at scale 1. Long names shrink, then
 * lose their middle: names of one squad often differ only at the end.
 */
export function label(
    text: string,
    color: string,
    font: string,
    plate = false,
) {
    const canvas = document.createElement('canvas');
    canvas.width = 384;
    canvas.height = 96;
    const context = canvas.getContext('2d')!;
    const width = (size: number, value = text) => {
        context.font = `800 ${size}px ${font}`;

        return context.measureText(value).width;
    };
    let size = 62;

    while (size > 40 && width(size) > 368) {
        size -= 2;
    }

    const letters = Array.from(text);
    let shown = text;

    for (
        let keep = letters.length - 1;
        keep > 1 && width(size, shown) > 368;
        keep--
    ) {
        const end = Math.floor(keep / 2);
        shown = `${letters
            .slice(0, keep - end)
            .join('')
            .trimEnd()}…${letters.slice(-end).join('').trimStart()}`;
    }

    context.textAlign = 'center';
    context.textBaseline = 'middle';
    context.lineJoin = 'round';
    context.lineWidth = 12;
    context.strokeStyle = 'rgba(2,6,18,0.9)';

    if (plate) {
        const span = Math.min(384, width(size, shown) + 36);
        context.fillStyle = 'rgba(2, 11, 25, 0.94)';
        context.fillRect(192 - span / 2, 0, span, 96);
        context.fillStyle = color;
        context.fillRect(192 - span / 2, 0, 5, 96);
    }

    context.strokeText(shown, 192, 50);
    context.fillStyle = color;
    context.fillText(shown, 192, 50);
    const map = new CanvasTexture(canvas);
    map.colorSpace = SRGBColorSpace;
    const sprite = new Sprite(
        new SpriteMaterial({
            map,
            transparent: true,
            depthTest: false,
            depthWrite: false,
        }),
    );
    sprite.scale.set(6, 1.5, 1);
    sprite.renderOrder = 8;

    return sprite;
}
