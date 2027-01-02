import { gsap } from 'gsap';
import {
    Color,
    DirectionalLight,
    Group,
    HemisphereLight,
    InstancedMesh,
    MathUtils,
    Mesh,
    MeshBasicMaterial,
    MeshStandardMaterial,
    Object3D,
    PerspectiveCamera,
    Scene,
    Sprite,
    SpriteMaterial,
    Vector3,
    WebGLRenderer,
} from 'three';
import type { Texture, ShaderMaterial } from 'three';
import { LIMITS, seated } from '../draft';
import type { Draft, Pick } from '../draft';
import { padColumns, padLayout, seatSpot } from './layout';
import type { Pad } from './layout';
import {
    cargoPlane,
    FACTION_COLORS,
    GOLD,
    label,
    landingPad,
    lockFrame,
    pod,
    podBand,
    podShape,
    puffTexture,
    radarDisc,
    sky,
    terrain,
} from './world';

type Options = {
    lite: boolean;
    /** Width over height of the stage, for the rows of the board. */
    aspect: number;
    onphase: (text: string) => void;
    /** The picture stutters, also in the light version when `lite` is true. */
    onslow: (lite: boolean) => void;
    onlost: () => void;
};

const PLANE_HEIGHT = 46;
const FOV = 42;
const color = (faction: number) =>
    FACTION_COLORS[faction % FACTION_COLORS.length];

/** Shows picks that are already drawn. It never chooses a player or a team. */
export class DropFilm {
    readonly #renderer: WebGLRenderer;
    readonly #scene = new Scene();
    readonly #camera = new PerspectiveCamera(FOV, 1, 0.5, 520);
    readonly #options: Options;
    readonly #pads = new Map<
        number,
        { pad: Pad; beam: Mesh; name: Sprite; taken: number }
    >();
    readonly #reach: number;
    readonly #radar: Mesh;
    readonly #plane = cargoPlane();
    readonly #clouds = new Group();
    readonly #puff: Texture;
    readonly #pods: InstancedMesh;
    readonly #bands: InstancedMesh;
    readonly #font: string;
    /** Everything that belongs to one film and is thrown away after it. */
    #cast = new Group();
    #eye = new Vector3();
    #look = new Vector3();
    #boardEye = new Vector3();
    #follow: (() => void) | null = null;
    #timeline: gsap.core.Timeline | null = null;
    #done: (() => void) | null = null;
    #lite: boolean;
    #frames: number[] = [];
    #before = 0;
    #dirty = true;
    /** Set by the page: nothing is drawn while the stage is off screen. */
    visible = true;

    constructor(canvas: HTMLCanvasElement, draft: Draft, options: Options) {
        this.#options = options;
        this.#lite = options.lite;
        this.#renderer = new WebGLRenderer({
            canvas,
            antialias: !options.lite,
            powerPreference: 'high-performance',
        });
        canvas.addEventListener('webglcontextlost', this.#lost);
        this.#font = getComputedStyle(canvas).fontFamily;

        const pads = padLayout(draft, padColumns(draft, options.aspect));
        this.#reach =
            Math.max(...pads.map((pad) => Math.hypot(pad.x, pad.z)), 0) + 6;

        for (const pad of pads) {
            const { pad: mesh, beam } = landingPad(color(pad.faction));
            mesh.position.set(pad.x, 0, pad.z);
            const name = label(
                pad.name || 'Tim',
                color(pad.faction),
                this.#font,
            );
            name.position.set(pad.x, 0.4, pad.z + 3.3);
            this.#pads.set(pad.teamId, { pad, beam, name, taken: 0 });
            this.#scene.add(mesh, name);
        }

        this.#pods = new InstancedMesh(
            podShape(),
            new MeshStandardMaterial({
                color: '#d6dee8',
                roughness: 0.5,
                flatShading: true,
            }),
            LIMITS.players,
        );
        this.#bands = new InstancedMesh(
            podBand(),
            new MeshBasicMaterial(),
            LIMITS.players,
        );
        // The pods move between films, so the first bounds would be wrong.
        this.#pods.frustumCulled = this.#bands.frustumCulled = false;

        this.#puff = puffTexture();
        this.#radar = radarDisc(this.#reach + 5);
        this.#radar.visible = this.#plane.plane.visible = false;

        for (let i = 0; i < 70; i++) {
            const cloud = new Sprite(
                new SpriteMaterial({
                    map: this.#puff,
                    color: i % 3 ? '#7ea6b8' : '#a9c6d2',
                    transparent: true,
                    opacity: 0.4,
                    depthWrite: false,
                }),
            );
            const size = 12 + Math.random() * 16;
            const angle = Math.random() * Math.PI * 2;
            const far = 5 + Math.sqrt(Math.random()) * 62;
            cloud.scale.set(size * 1.7, size, 1);
            cloud.position.set(
                Math.cos(angle) * far,
                21 + Math.random() * 12,
                Math.sin(angle) * far,
            );
            this.#clouds.add(cloud);
        }

        this.#clouds.visible = false;
        const moon = new DirectionalLight('#bfe9ff', 2.4);
        moon.position.set(-30, 60, 30);
        const rim = new DirectionalLight('#ffb84d', 1.3);
        rim.position.set(40, 12, -50);
        this.#scene.add(
            sky(),
            terrain(this.#reach + 3, options.lite ? 80 : 150),
            new HemisphereLight('#8fd3e8', '#0b1a26', 1.1),
            moon,
            rim,
            this.#pods,
            this.#bands,
            this.#radar,
            this.#plane.plane,
            this.#clouds,
            this.#cast,
        );
        this.seats(draft);
        this.setLite(options.lite);
        gsap.ticker.add(this.#tick);
    }

    /** The pods that stand on the pads before and after a film. */
    seats(draft: Draft) {
        const place = new Object3D();
        const tint = new Color();
        let index = 0;

        for (const team of this.#pads.values()) {
            team.taken = seated(draft, team.pad.teamId).length;

            for (let seat = 0; seat < team.taken; seat++, index++) {
                const spot = seatSpot(team.pad, seat);
                place.position.set(spot.x, 0.5, spot.z);
                place.scale.setScalar(spot.scale);
                place.updateMatrix();
                this.#pods.setMatrixAt(index, place.matrix);
                place.position.y += 0.66 * spot.scale;
                place.updateMatrix();
                this.#bands.setMatrixAt(index, place.matrix);
                this.#bands.setColorAt(
                    index,
                    tint.set(color(team.pad.faction)),
                );
            }
        }

        this.#pods.count = this.#bands.count = index;
        this.#pods.instanceMatrix.needsUpdate = true;
        this.#bands.instanceMatrix.needsUpdate = true;

        if (this.#bands.instanceColor) {
            this.#bands.instanceColor.needsUpdate = true;
        }

        // The landed pods are part of the board now; only the names stay.
        for (const actor of this.#cast.children) {
            actor.visible = actor.userData.stays === true;
        }

        this.#dirty = true;
    }

    setLite(lite: boolean) {
        this.#lite = lite;
        this.#frames = [];
        this.#renderer.setPixelRatio(lite ? 1 : Math.min(devicePixelRatio, 2));
        this.#clouds.children.forEach((cloud, index) => {
            cloud.visible = !lite || index % 4 === 0;
        });
        this.#dirty = true;
    }

    resize(width: number, height: number) {
        if (!width || !height) {
            return;
        }

        this.#renderer.setSize(width, height, false);
        this.#camera.aspect = width / height;
        this.#camera.updateProjectionMatrix();
        this.#frameBoard();

        if (!this.#timeline) {
            this.#eye.copy(this.#boardEye);
            this.#look.set(0, 0, 0);
        }

        this.#dirty = true;
    }

    /** Moves the board camera back until every pad and its name is in view. */
    #frameBoard() {
        const point = new Vector3();
        const camera = this.#camera.clone();

        for (let distance = 14; distance < 220; distance += 2) {
            camera.position.set(0, distance * 0.84, distance * 0.54);
            camera.lookAt(0, 0, 0);
            camera.updateMatrixWorld();
            const fits = [...this.#pads.values()].every(({ pad }) =>
                [-3.2, 3.2].every((x) =>
                    [-3, 4.2].every((z) => {
                        point.set(pad.x + x, 1, pad.z + z).project(camera);

                        return (
                            Math.abs(point.x) < 0.97 &&
                            point.y < 0.94 &&
                            // The status line covers the lowest part.
                            point.y > -0.76
                        );
                    }),
                ),
            );

            if (fits) {
                break;
            }
        }

        this.#boardEye.copy(camera.position);
    }

    /** Resolves when the film ends, is skipped, or is thrown away. */
    play(picks: Pick[], fast: boolean): Promise<void> {
        this.#clearCast();
        this.#frames = [];
        const timeline = gsap.timeline({ onComplete: () => this.#end() });
        this.#timeline = timeline;
        this.#radarScene(timeline, picks);
        this.#dropScene(timeline, picks);
        timeline.timeScale(fast ? 2.4 : 1);

        return new Promise((resolve) => (this.#done = resolve));
    }

    finish() {
        this.#timeline?.progress(1);
    }

    #end() {
        this.#timeline = null;
        this.#follow = null;
        this.#radar.visible = false;
        this.#plane.plane.visible = false;
        this.#clouds.visible = false;
        this.#showTeams();
        this.#eye.copy(this.#boardEye);
        this.#look.set(0, 0, 0);
        this.#renderer.domElement.style.opacity = '1';
        this.#dirty = true;
        this.#done?.();
        this.#done = null;
    }

    /** All team names, only one, or none with null. */
    #showTeams(only?: number | null) {
        for (const [id, { name }] of this.#pads) {
            name.visible = only === undefined || only === id;
        }
    }

    #clearCast() {
        this.#timeline?.kill();
        this.#scene.remove(this.#cast);
        release(this.#cast, this.#puff);
        this.#cast = new Group();
        this.#scene.add(this.#cast);
    }

    #cut(timeline: gsap.core.Timeline, at: number, change: () => void) {
        const canvas = this.#renderer.domElement;
        timeline
            .to(canvas, { opacity: 0, duration: 0.16, ease: 'none' }, at - 0.16)
            .call(change, undefined, at)
            .to(
                canvas,
                { opacity: 1, duration: 0.22, ease: 'none' },
                at + 0.02,
            );
    }

    /** 0 to 2 s: the sweep lights the possible names and locks the drawn ones. */
    #radarScene(timeline: gsap.core.Timeline, picks: Pick[]) {
        const disc = this.#radar.material as ShaderMaterial;
        const radius = this.#reach + 5;
        const half = MathUtils.degToRad(FOV / 2);
        const height =
            (radius * 1.06) /
            (Math.tan(half) * Math.min(1, this.#camera.aspect));
        const chosen = picks.map((pick) => pick.player);
        const ids = new Set(chosen.map((player) => player.id));
        const others = gsap.utils
            .shuffle([...picks[0].candidates])
            .filter((player) => !ids.has(player.id))
            .slice(
                0,
                Math.max(0, (this.#options.aspect < 1 ? 8 : 13) - ids.size),
            );
        const blips = gsap.utils.shuffle([
            ...chosen.map((player) => ({ player, hit: true })),
            ...others.map((player) => ({ player, hit: false })),
        ]);
        const size = (radius / 15) * (blips.length > 16 ? 0.62 : 0.95);

        timeline.call(
            () => {
                this.#radar.visible = true;
                this.#showTeams(null);
                this.#follow = null;
                this.#eye.set(0, height, 0.01);
                this.#look.set(0, 0, 0);
                this.#options.onphase('Radar mencari nama');
            },
            undefined,
            0,
        );
        disc.uniforms.angle.value = 0;
        timeline.fromTo(
            disc.uniforms.angle,
            { value: 0 },
            { value: Math.PI * 4, duration: 2.1, ease: 'power1.out' },
            0,
        );

        blips.forEach(({ player, hit }, index) => {
            // Sunflower spacing keeps the names apart at any count.
            const far = radius * 0.84 * Math.sqrt((index + 0.5) / blips.length);
            const angle = index * 2.39996;
            const x = Math.cos(angle) * far * 0.86;
            const z = Math.sin(angle) * far;
            const name = label(player.name, '#a5f3fc', this.#font);
            name.scale.multiplyScalar(size);
            name.position.set(x, 2, z);
            const material = name.material;
            material.opacity = 0;
            this.#cast.add(name);
            const seen = 0.1 + ((index * 0.618) % 1) * 0.75;
            timeline.to(material, { opacity: 0.85, duration: 0.18 }, seen);
            timeline.to(material, { opacity: 0.3, duration: 0.5 }, seen + 0.2);

            if (!hit) {
                timeline.to(material, { opacity: 0, duration: 0.2 }, 1.45);

                return;
            }

            const locked = label(player.name, GOLD, this.#font);
            locked.scale.copy(name.scale).multiplyScalar(1.15);
            locked.position.copy(name.position);
            locked.material.opacity = 0;
            const frame = lockFrame();
            frame.position.set(x, 2, z);
            this.#cast.add(locked, frame);
            timeline
                .set(material, { opacity: 0 }, 1.45)
                .set(locked.material, { opacity: 1 }, 1.45)
                .to(
                    frame.material as MeshBasicMaterial,
                    { opacity: 1, duration: 0.1 },
                    1.2,
                )
                .fromTo(
                    frame.scale,
                    { x: size * 6, y: size * 6 },
                    {
                        x: size * (ids.size > 4 ? 1.9 : 2.5),
                        y: size * (ids.size > 4 ? 1.9 : 2.5),
                        duration: 0.45,
                        ease: 'back.out(1.6)',
                    },
                    1.2,
                )
                .fromTo(
                    frame.rotation,
                    { z: Math.PI / 2 },
                    { z: 0, duration: 0.45, ease: 'power2.out' },
                    1.2,
                );
        });
        timeline.call(
            () =>
                this.#options.onphase(
                    picks.length === 1
                        ? `${chosen[0].name} terpilih`
                        : `${picks.length} pemain terpilih`,
                ),
            undefined,
            1.45,
        );
    }

    /** 2.2 to 6 s: the ramp opens, the pods fall and land, the board returns. */
    #dropScene(timeline: gsap.core.Timeline, picks: Pick[]) {
        const { plane, props, ramp } = this.#plane;
        const blips = [...this.#cast.children];
        const single = picks.length === 1;
        const middle = new Vector3();
        const ride = { way: 0 };
        const placed = new Map<number, number>();
        const actors = picks.flatMap((pick, index) => {
            const team = this.#pads.get(pick.team.id);

            if (!team) {
                return [];
            }

            const order = placed.get(pick.team.id) ?? 0;
            placed.set(pick.team.id, order + 1);
            const actor = pod(color(team.pad.faction));
            actor.group.visible = false;
            const name = label(pick.player.name, GOLD, this.#font);
            name.visible = false;
            name.userData.stays = true;
            this.#cast.add(actor.group, name);

            return [
                {
                    ...actor,
                    name,
                    team,
                    spot: seatSpot(team.pad, team.taken + order),
                    // Two rows, so a wave leaves the ramp as a group.
                    start: new Vector3(
                        ((index % 5) - (Math.min(picks.length, 5) - 1) / 2) *
                            0.5,
                        -0.6 - Math.floor(index / 5) * 0.2,
                        6.4 + Math.floor(index / 5) * 1.1,
                    ),
                },
            ];
        });
        const centre = () => {
            middle.set(0, 0, 0);
            actors.forEach((actor) => middle.add(actor.group.position));

            return middle.divideScalar(actors.length || 1);
        };

        this.#cut(timeline, 2.2, () => {
            blips.forEach((blip) => (blip.visible = false));
            this.#radar.visible = false;
            this.#clouds.visible = plane.visible = true;
            plane.position.set(0, PLANE_HEIGHT, 16);
            ramp.rotation.x = -1.5;
            this.#options.onphase('Palka terbuka');
            this.#follow = () => {
                this.#eye.set(
                    plane.position.x + 7.5 - ride.way * 2,
                    PLANE_HEIGHT + 2.6,
                    plane.position.z + 17 - ride.way * 3,
                );
                this.#look.set(0, PLANE_HEIGHT - 0.2, plane.position.z + 3);
            };
        });
        timeline
            .to(ride, { way: 1, duration: 1.2, ease: 'power1.inOut' }, 2.2)
            .to(plane.position, { z: -4, duration: 1.5, ease: 'none' }, 2.21)
            .to(ramp.rotation, { x: 0.28, duration: 0.6 }, 2.4)
            .to(
                props.map((blades) => blades.rotation),
                { z: '+=60', duration: 3, ease: 'none' },
                2.2,
            );

        const leave = 3.05;
        const fall = 3.5;
        const landing = 4.75;
        const dive = { way: 0 };
        const from = new Vector3();
        timeline.call(
            () => {
                for (const actor of actors) {
                    actor.group.visible = true;
                    actor.group.position.copy(actor.start).add(plane.position);
                    actor.name.visible = single;
                }
            },
            undefined,
            leave,
        );
        timeline.call(
            () => {
                from.copy(this.#eye);
                this.#showTeams(single ? picks[0].team.id : undefined);
                this.#options.onphase('Terjun');
                this.#follow = () => {
                    const at = centre();
                    const way = dive.way;

                    if (single) {
                        this.#eye.set(
                            at.x + 2.6,
                            at.y + 4.8 - way * 1.2,
                            at.z + 11.5,
                        );
                        this.#eye.lerpVectors(
                            from,
                            this.#eye,
                            Math.min(1, way * 4),
                        );
                        this.#look.set(at.x, at.y + 0.6 - way * 0.6, at.z);
                    } else {
                        const pull = MathUtils.smoothstep(way, 0.25, 1);
                        this.#eye.set(at.x + 2, at.y + 9, at.z + 15);
                        this.#eye.lerpVectors(
                            from,
                            this.#eye,
                            Math.min(1, way * 4),
                        );
                        this.#eye.lerp(this.#boardEye, pull);
                        this.#look.copy(at).multiplyScalar(1 - pull);
                    }
                };
            },
            undefined,
            fall,
        );
        timeline.to(dive, { way: 1, duration: landing - fall }, fall);
        timeline.set(plane, { visible: false }, landing - 0.3);

        for (const actor of actors) {
            const { group, flame, name, spot, team } = actor;
            const late = single ? 0 : Math.random() * 0.25;
            const touch = landing + late;
            timeline
                .to(
                    group.position,
                    {
                        y: () => PLANE_HEIGHT - 2.2,
                        z: '+=3.5',
                        duration: fall - leave,
                        ease: 'power1.out',
                    },
                    leave + 0.01,
                )
                .to(
                    group.position,
                    { y: 0.5, duration: touch - fall, ease: 'sine.in' },
                    fall,
                )
                .to(
                    group.position,
                    {
                        x: spot.x,
                        z: spot.z,
                        duration: touch - fall,
                        ease: 'power2.out',
                    },
                    fall,
                )
                .to(
                    group.scale,
                    {
                        x: spot.scale,
                        y: spot.scale,
                        z: spot.scale,
                        duration: 0.3,
                    },
                    touch - 0.3,
                )
                .set(flame, { visible: false }, touch)
                .call(() => (name.visible = true), undefined, touch);
            this.#landing(timeline, touch, team);
        }

        const rise = { way: 0 };
        timeline.eventCallback('onUpdate', () => {
            const landed = timeline.time() >= landing + 0.3;

            for (const { group, name, team } of actors) {
                if (landed || !single) {
                    // High in the close-up, then flat on its pad, so it never
                    // covers the team name of the row behind.
                    const high = single ? 1 - rise.way : 0;
                    name.position.set(
                        team.pad.x,
                        1 + high * 2.4,
                        team.pad.z + 0.9 - high * 1.5,
                    );
                    name.scale.set(6, 1.5, 1);
                } else {
                    name.position.copy(group.position);
                    name.position.y += 2.1;
                    name.scale.set(4, 1, 1);
                }
            }
        });
        timeline.call(
            () =>
                this.#options.onphase(
                    single
                        ? `Mendarat di ${picks[0].team.name}`
                        : 'Semua mendarat',
                ),
            undefined,
            landing + 0.1,
        );

        // Back to the board, from wherever the landing left the camera.
        const last = new Vector3();
        const seen = new Vector3();
        const up = landing + (single ? 0.75 : 0.35);
        timeline.call(
            () => {
                last.copy(this.#eye);
                seen.copy(this.#look);
                this.#clouds.visible = false;
                this.#showTeams();
                this.#follow = () => {
                    this.#eye.lerpVectors(last, this.#boardEye, rise.way);
                    this.#look.copy(seen).multiplyScalar(1 - rise.way);
                };
            },
            undefined,
            up,
        );
        timeline.to(
            rise,
            { way: 1, duration: 0.8, ease: 'power2.inOut' },
            up + 0.01,
        );
        timeline.to({}, { duration: 0.35 });
    }

    #landing(
        timeline: gsap.core.Timeline,
        at: number,
        { pad, beam }: { pad: Pad; beam: Mesh },
    ) {
        const power = (beam.material as ShaderMaterial).uniforms.power;
        timeline
            .set(beam, { visible: true }, at)
            .fromTo(power, { value: 0 }, { value: 1, duration: 0.15 }, at)
            .to(power, { value: 0, duration: 1.1 }, at + 0.3)
            .set(beam, { visible: false }, at + 1.45);

        for (let i = 0; i < (this.#lite ? 3 : 7); i++) {
            const dust = new Sprite(
                new SpriteMaterial({
                    map: this.#puff,
                    color: '#8fb4c4',
                    transparent: true,
                    opacity: 0,
                    depthWrite: false,
                }),
            );
            const angle = (i / 7) * Math.PI * 2;
            dust.position.set(pad.x, 0.8, pad.z);
            this.#cast.add(dust);
            timeline
                .set(dust.material, { opacity: 0.6 }, at)
                .fromTo(
                    dust.scale,
                    { x: 1, y: 1 },
                    { x: 5, y: 3.5, duration: 0.9, ease: 'power2.out' },
                    at,
                )
                .to(
                    dust.position,
                    {
                        x: pad.x + Math.cos(angle) * 3,
                        z: pad.z + Math.sin(angle) * 3,
                        duration: 0.9,
                        ease: 'power2.out',
                    },
                    at,
                )
                .to(dust.material, { opacity: 0, duration: 0.9 }, at);
        }
    }

    #tick = (time: number) => {
        const now = performance.now();
        const gap = now - this.#before;
        this.#before = now;

        if (!this.visible || document.hidden) {
            return;
        }

        if (this.#timeline) {
            this.#measure(gap);
        } else if (this.#lite && !this.#dirty) {
            return;
        }

        this.#follow?.();
        this.#camera.position.copy(this.#eye);

        if (!this.#timeline && !this.#lite) {
            // The board breathes a little while it waits.
            this.#camera.position.x += Math.sin(time * 0.35) * 1.1;
        }

        this.#camera.lookAt(this.#look);
        this.#renderer.render(this.#scene, this.#camera);
        this.#dirty = false;
    };

    /** Looks at a second of film at a time; single long frames don't count. */
    #measure(gap: number) {
        if (gap > 400) {
            return;
        }

        this.#frames.push(gap);

        if (this.#frames.length < 30) {
            return;
        }

        const middle = this.#frames.sort((a, b) => a - b)[15];
        this.#frames = [];

        if (middle > (this.#lite ? 90 : 38)) {
            this.#options.onslow(this.#lite);
        }
    }

    #lost = (event: Event) => {
        event.preventDefault();
        this.#options.onlost();
    };

    dispose() {
        gsap.ticker.remove(this.#tick);
        this.#renderer.domElement.removeEventListener(
            'webglcontextlost',
            this.#lost,
        );
        this.#timeline?.kill();
        this.#timeline = null;
        release(this.#scene);
        this.#puff.dispose();
        this.#renderer.dispose();
        this.#renderer.forceContextLoss();
        this.#done?.();
        this.#done = null;
    }
}

function release(root: Object3D, keep?: Texture) {
    root.traverse((item) => {
        if (!(item instanceof Mesh || item instanceof Sprite)) {
            return;
        }

        if (item instanceof Mesh) {
            item.geometry.dispose();
        }

        if (item instanceof InstancedMesh) {
            item.dispose();
        }

        if (item instanceof Sprite && item.material.map !== keep) {
            item.material.map?.dispose();
        }

        for (const material of [item.material].flat()) {
            material.dispose();
        }
    });
}
