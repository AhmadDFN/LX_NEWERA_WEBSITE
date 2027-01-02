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
    LatheGeometry,
    Mesh,
    MeshBasicMaterial,
    MeshStandardMaterial,
    PlaneGeometry,
    RingGeometry,
    ShaderMaterial,
    SphereGeometry,
    Sprite,
    SpriteMaterial,
    SRGBColorSpace,
    Vector2,
} from 'three';
import { GOLD } from './stage';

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
                    color += vec3(0.16, 0.09, 0.02) * exp(-abs(vHeight - 0.02) * 16.0);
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
                tint: { value: new Color(color) },
                power: { value: 0 },
            },
            vertexShader: `
                varying float vUp;
                void main() {
                    vUp = uv.y;
                    gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
                }`,
            fragmentShader: `
                uniform vec3 tint;
                uniform float power;
                varying float vUp;
                void main() {
                    gl_FragColor = vec4(tint * power * pow(1.0 - vUp, 2.5) * 0.55, 1.0);
                }`,
        }),
    );
    beam.position.y = 6.5;
    beam.visible = false;
    pad.add(base, edge, centre, beam);

    return { pad, beam };
}

/** One closed outline turned around its axis, so a whole team is one draw call. */
export const podShape = () =>
    new LatheGeometry(
        [
            [0, 0],
            [0.34, 0.06],
            [0.44, 0.24],
            [0.44, 0.34],
            [0.36, 0.42],
            [0.36, 0.86],
            [0.2, 1.16],
            [0, 1.24],
        ].map(([x, y]) => new Vector2(x, y)),
        10,
    );

export const podBand = () => new CylinderGeometry(0.385, 0.385, 0.13, 10);

export function pod(color: string) {
    const group = new Group();
    const band = new Mesh(podBand(), glow(color));
    band.position.y = 0.66;
    const flame = new Mesh(
        new CylinderGeometry(0.05, 0.3, 5, 10, 1, true),
        new MeshBasicMaterial({
            color,
            transparent: true,
            opacity: 0.22,
            blending: AdditiveBlending,
            depthWrite: false,
            side: DoubleSide,
        }),
    );
    flame.position.y = 3.6;
    // Brake jets, lit just before the landing.
    const jets = new Group();

    for (const x of [-0.3, 0.3]) {
        const jet = new Mesh(
            new CylinderGeometry(0.13, 0.03, 1.7, 8, 1, true),
            flame.material.clone(),
        );
        jet.material.color.set('#fff3c4');
        jet.material.opacity = 0.85;
        jet.position.set(x, -0.85, 0);
        jets.add(jet);
    }

    jets.visible = false;
    group.add(new Mesh(podShape(), metal('#d6dee8')), band, flame, jets);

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
        const cabin = new Mesh(new CircleGeometry(1.32, 14), glow('#ffe7a3'));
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
        wall.position.z = 3.72;
        plane.add(wall);

        for (let i = 0; i < 4; i++) {
            const rib = new Mesh(
                new RingGeometry(1.19, 1.37, 14),
                i === 3 ? trim : hull,
            );
            rib.position.z = 3.8 + i * 0.32;
            plane.add(rib);
        }

        const strip = glow('#ffe4a1');

        for (const side of [-1, 1]) {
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
        box([1.87, 0.15, 1.35], [0, -1.09, 4.23], dark);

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

    plane.add(ramp);

    const lamp = new Mesh(new SphereGeometry(0.2, 10, 8), glow('#ef4444'));
    lamp.position.set(0, 1.85, 5);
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

/** Text as a sprite, 6 wide and 1.5 high at scale 1. Long names shrink, then cut. */
export function label(text: string, color: string, font: string) {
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

    while (letters.length > 1 && width(size, shown) > 368) {
        letters.pop();
        shown = `${letters.join('').trimEnd()}…`;
    }

    context.textAlign = 'center';
    context.textBaseline = 'middle';
    context.lineJoin = 'round';
    context.lineWidth = 12;
    context.strokeStyle = 'rgba(2,6,18,0.9)';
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
