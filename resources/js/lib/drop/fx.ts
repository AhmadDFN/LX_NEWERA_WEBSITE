import {
    AdditiveBlending,
    BufferAttribute,
    BufferGeometry,
    Color,
    DoubleSide,
    LineSegments,
    Mesh,
    MeshBasicMaterial,
    NormalBlending,
    Points,
    RingGeometry,
    ShaderMaterial,
} from 'three';
import type { Group } from 'three';

type Burst = {
    colors: string[];
    count: number;
    /** How far the pieces fly, sideways and up. */
    reach: number;
    lift: number;
    gravity: number;
    size: number;
    seconds: number;
    /** Paper that turns while it falls, instead of glowing sparks. */
    paper?: boolean;
};

/** Pieces thrown from one point. The graphics card moves them; only `age` changes. */
function thrown(options: Burst) {
    const { count, reach, lift, colors, paper } = options;
    const speed = new Float32Array(count * 3);
    const tint = new Float32Array(count * 3);
    const seed = new Float32Array(count);
    const shade = new Color();

    for (let i = 0; i < count; i++) {
        const angle = Math.random() * Math.PI * 2;
        const far = Math.sqrt(Math.random()) * reach;
        speed.set(
            [
                Math.cos(angle) * far,
                lift * (0.35 + Math.random() * 0.65),
                Math.sin(angle) * far,
            ],
            i * 3,
        );
        shade.set(colors[i % colors.length]).toArray(tint, i * 3);
        seed[i] = Math.random();
    }

    const geometry = new BufferGeometry();
    geometry.setAttribute('position', new BufferAttribute(speed, 3));
    geometry.setAttribute('tint', new BufferAttribute(tint, 3));
    geometry.setAttribute('seed', new BufferAttribute(seed, 1));
    const material = new ShaderMaterial({
        transparent: true,
        depthWrite: false,
        blending: paper ? NormalBlending : AdditiveBlending,
        uniforms: {
            age: { value: 0 },
            gravity: { value: options.gravity },
            size: { value: options.size },
            seconds: { value: options.seconds },
            paper: { value: paper ? 1 : 0 },
        },
        vertexShader: `
            attribute vec3 tint;
            attribute float seed;
            uniform float age;
            uniform float gravity;
            uniform float size;
            uniform float seconds;
            uniform float paper;
            varying vec3 vTint;
            varying float vFade;
            varying float vTurn;
            void main() {
                float drag = (1.0 - exp(-age * 2.2)) / 2.2;
                vec3 place = position * vec3(drag, drag, drag);
                place.y -= gravity * age * age * mix(0.5, 0.22, paper) * (0.6 + seed * 0.8);
                place.x += paper * sin(age * 4.0 + seed * 40.0) * 0.5;
                vTint = tint;
                vFade = 1.0 - smoothstep(0.55, 1.0, age / seconds);
                vTurn = abs(cos(age * (5.0 + seed * 7.0) + seed * 30.0));
                vec4 eye = modelViewMatrix * vec4(place, 1.0);
                gl_PointSize = size * projectionMatrix[1][1] * 400.0 / -eye.z * (0.6 + seed * 0.6);
                gl_Position = projectionMatrix * eye;
            }`,
        fragmentShader: `
            uniform float paper;
            varying vec3 vTint;
            varying float vFade;
            varying float vTurn;
            void main() {
                vec2 at = gl_PointCoord * 2.0 - 1.0;
                float spark = pow(max(0.0, 1.0 - length(at)), 1.6);
                float sheet = step(abs(at.x), 0.7) * step(abs(at.y), 0.15 + vTurn * 0.75);
                float alpha = mix(spark, sheet, paper) * vFade;
                if (alpha < 0.01) discard;
                gl_FragColor = vec4(vTint * mix(1.0, 0.55 + vTurn * 0.6, paper), alpha);
                #include <colorspace_fragment>
            }`,
    });
    const points = new Points(geometry, material);
    points.frustumCulled = false;
    points.visible = false;
    points.renderOrder = 6;

    return { points, age: material.uniforms.age as { value: number } };
}

export function burst(
    cast: Group,
    timeline: gsap.core.Timeline,
    at: number,
    place: [number, number, number],
    options: Burst,
) {
    const { points, age } = thrown(options);
    points.position.set(...place);
    cast.add(points);
    timeline
        .set(points, { visible: true }, at)
        .fromTo(
            age,
            { value: 0 },
            {
                value: options.seconds,
                duration: options.seconds,
                ease: 'none',
                immediateRender: false,
            },
            at,
        )
        .set(points, { visible: false }, at + options.seconds);
}

/** A ring that runs outwards over the ground or around a name. */
export function shockwave(
    cast: Group,
    timeline: gsap.core.Timeline,
    at: number,
    place: [number, number, number],
    color: string,
    size: number,
    flat = true,
) {
    const ring = new Mesh(
        new RingGeometry(0.86, 1, 48),
        new MeshBasicMaterial({
            color,
            transparent: true,
            opacity: 0,
            depthWrite: false,
            blending: AdditiveBlending,
            side: DoubleSide,
        }),
    );
    ring.position.set(...place);
    ring.rotation.x = flat ? -Math.PI / 2 : 0;
    ring.renderOrder = 6;
    cast.add(ring);
    timeline
        .fromTo(
            ring.scale,
            { x: 0.2, y: 0.2 },
            { x: size, y: size, duration: 0.8, ease: 'power3.out' },
            at,
        )
        .fromTo(
            ring.material,
            { opacity: 0.9 },
            { opacity: 0, duration: 0.8, immediateRender: false },
            at,
        );
}

/** Lines of wind that run past the camera. Move the object with the camera. */
export function wind(count: number, direction: 'up' | 'back') {
    const place = new Float32Array(count * 6);
    const tail = new Float32Array(count * 2);

    for (let i = 0; i < count; i++) {
        const angle = Math.random() * Math.PI * 2;
        const far = 3.5 + Math.random() * 11;
        const along = Math.random() * 40;
        const spot = [Math.cos(angle) * far, along, Math.sin(angle) * far];
        place.set([...spot, ...spot], i * 6);
        tail.set([0, 1], i * 2);
    }

    const geometry = new BufferGeometry();
    geometry.setAttribute('position', new BufferAttribute(place, 3));
    geometry.setAttribute('tail', new BufferAttribute(tail, 1));
    const lines = new LineSegments(
        geometry,
        new ShaderMaterial({
            transparent: true,
            depthWrite: false,
            blending: AdditiveBlending,
            uniforms: { run: { value: 0 }, power: { value: 0 } },
            vertexShader: `
                attribute float tail;
                uniform float run;
                varying float vTail;
                void main() {
                    vTail = tail;
                    vec3 place = position;
                    place.y = mod(place.y + run, 40.0) - 20.0 - tail * 2.6;
                    gl_Position = projectionMatrix * modelViewMatrix * vec4(place, 1.0);
                }`,
            fragmentShader: `
                uniform float power;
                varying float vTail;
                void main() {
                    gl_FragColor = vec4(vec3(0.6, 0.88, 1.0) * (1.0 - vTail) * power, 1.0);
                }`,
        }),
    );
    lines.frustumCulled = false;
    lines.visible = false;

    if (direction === 'back') {
        lines.rotation.x = Math.PI / 2;
    }

    return lines;
}
