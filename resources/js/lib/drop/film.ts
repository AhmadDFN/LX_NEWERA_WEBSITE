import { gsap } from 'gsap';
import {
    Color,
    DirectionalLight,
    Group,
    HemisphereLight,
    InstancedMesh,
    LineSegments,
    MathUtils,
    Mesh,
    MeshBasicMaterial,
    MeshStandardMaterial,
    Object3D,
    Points,
    PerspectiveCamera,
    Scene,
    SkinnedMesh,
    Sprite,
    SpriteMaterial,
    Vector3,
    WebGLRenderer,
} from 'three';
import type { Texture } from 'three';
import { LIMITS, seated } from '../draft';
import type { Draft, Pick } from '../draft';
import { celebration, descent } from './descent';
import type { Team } from './descent';
import { padColumns, padLayout, seatSpot } from './layout';
import type { Style } from './layout';
import { selections } from './select';
import type { Cue } from './sound';
import { factionColor } from './stage';
import type { RadarShot, Stage } from './stage';
import {
    cargoPlane,
    label,
    landingPad,
    insignia,
    operatorShape,
    puffTexture,
    releaseOperators,
    sky,
    terrain,
} from './world';

type Options = {
    lite: boolean;
    /** Width over height of the stage, for the rows of the board. */
    aspect: number;
    onshot: (shot: RadarShot) => void;
    onphase: (text: string) => void;
    onsound: (cue: Cue, seconds?: number) => void;
    /** The picture stutters, also in the light version when `lite` is true. */
    onslow: (lite: boolean) => void;
    onlost: () => void;
};

const FOV = 42;

export type Playing = {
    fast: boolean;
    style: Style;
    /** These picks fill the draft, so the film ends with a celebration. */
    last: boolean;
};

/** Shows picks that are already drawn. It never chooses a player or a team. */
export class DropFilm {
    readonly #renderer: WebGLRenderer;
    readonly #scene = new Scene();
    readonly #camera = new PerspectiveCamera(FOV, 1, 0.5, 520);
    readonly #options: Options;
    readonly #pads = new Map<number, Team>();
    readonly #reach: number;
    readonly #plane = cargoPlane();
    #transport?: ReturnType<typeof cargoPlane>;
    readonly #clouds = new Group();
    readonly #ground: ReturnType<typeof terrain>;
    readonly #puff: Texture;
    readonly #operators: InstancedMesh;
    readonly #bands: InstancedMesh;
    readonly #font: string;
    /** Everything that belongs to one film and is thrown away after it. */
    #cast = new Group();
    #eye = new Vector3();
    #look = new Vector3();
    #boardEye = new Vector3();
    #lens = { fov: FOV, roll: 0, shake: 0 };
    #follow: (() => void) | null = null;
    #timeline: gsap.core.Timeline | null = null;
    #done: (() => void) | null = null;
    /** The shape of the stage when the film was made. */
    #aspect = 1;
    #skipping = false;
    #lite: boolean;
    #frames: number[] = [];
    #before = 0;
    #lastDraw = 0;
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
            const { pad: mesh, beam } = landingPad(factionColor(pad.faction));
            mesh.position.set(pad.x, 0, pad.z);
            const name = label(
                pad.name || 'Tim',
                factionColor(pad.faction),
                this.#font,
            );
            name.position.set(pad.x, 0.4, pad.z + 3.3);
            this.#pads.set(pad.teamId, { pad, beam, name, taken: 0 });
            this.#scene.add(mesh, name);
        }

        this.#operators = new InstancedMesh(
            operatorShape(),
            new MeshStandardMaterial({
                color: '#d6dee8',
                roughness: 0.5,
                flatShading: true,
            }),
            LIMITS.players,
        );
        this.#bands = new InstancedMesh(
            insignia(),
            new MeshBasicMaterial(),
            LIMITS.players,
        );
        // The operators move between films, so the first bounds would be wrong.
        this.#operators.frustumCulled = this.#bands.frustumCulled = false;

        this.#puff = puffTexture();
        this.#plane.plane.visible = false;

        for (let i = 0; i < 70; i++) {
            const cloud = new Sprite(
                new SpriteMaterial({
                    map: this.#puff,
                    color:
                        i % 5 === 0 ? '#ffc989' : i % 3 ? '#7898ac' : '#d8ecfa',
                    transparent: true,
                    opacity: i % 5 === 0 ? 0.25 : 0.43,
                    depthWrite: false,
                }),
            );
            const size = 12 + Math.random() * 16;
            const angle = Math.random() * Math.PI * 2;
            const far = 5 + Math.sqrt(Math.random()) * 62;
            cloud.scale.set(size * 1.7, size, 1);
            cloud.position.set(
                Math.cos(angle) * far,
                18 + Math.random() * 20,
                Math.sin(angle) * far,
            );
            this.#clouds.add(cloud);
        }

        this.#clouds.visible = false;
        const moon = new DirectionalLight('#bfe9ff', 2.4);
        moon.position.set(-30, 60, 30);
        const rim = new DirectionalLight('#ffb84d', 1.3);
        rim.position.set(40, 12, -50);
        this.#ground = terrain(this.#reach + 3, options.lite ? 80 : 150);
        this.#scene.add(
            sky(),
            this.#ground,
            new HemisphereLight('#8fd3e8', '#0b1a26', 1.1),
            moon,
            rim,
            this.#operators,
            this.#bands,
            this.#plane.plane,
            this.#clouds,
            this.#cast,
        );
        this.seats(draft);
        this.setLite(options.lite);
        gsap.ticker.add(this.#tick);
    }

    /** The operators that stand on the pads before and after a film. */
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
                this.#operators.setMatrixAt(index, place.matrix);

                place.updateMatrix();
                this.#bands.setMatrixAt(index, place.matrix);
                this.#bands.setColorAt(
                    index,
                    tint.set(factionColor(team.pad.faction)),
                );
            }
        }

        this.#operators.count = this.#bands.count = index;
        this.#operators.instanceMatrix.needsUpdate = true;
        this.#bands.instanceMatrix.needsUpdate = true;

        if (this.#bands.instanceColor) {
            this.#bands.instanceColor.needsUpdate = true;
        }

        // The landed operators are part of the board now; only the names stay.
        for (const actor of this.#cast.children) {
            actor.visible = actor.userData.stays === true;
        }

        this.#dirty = true;
    }

    setLite(lite: boolean) {
        this.#lite = lite;
        this.#frames = [];
        this.#resolution(
            this.#renderer.domElement.clientWidth,
            this.#renderer.domElement.clientHeight,
        );
        this.#clouds.children.forEach((cloud, index) => {
            cloud.visible = lite ? index % 5 === 0 : index % 3 !== 0;
        });
        this.#dirty = true;
    }

    #resolution(width: number, height: number) {
        const limit = this.#lite ? 1 : width < 640 ? 1.5 : 2;
        // Limit fill rate on high-DPI devices, including landscape tablets.
        const budget = this.#lite ? 820000 : 2100000;
        const ratio = Math.min(
            devicePixelRatio,
            limit,
            Math.sqrt(budget / Math.max(1, width * height)),
        );

        if (ratio !== this.#renderer.getPixelRatio()) {
            this.#renderer.setPixelRatio(ratio);
        }
    }

    resize(width: number, height: number) {
        if (!width || !height) {
            return;
        }

        this.#resolution(width, height);
        this.#renderer.setSize(width, height, false);
        this.#camera.aspect = width / height;
        this.#camera.updateProjectionMatrix();
        this.#frameBoard();

        if (!this.#timeline) {
            this.#eye.copy(this.#boardEye);
            this.#look.set(0, 0, 0);
        }

        this.#dirty = true;
        // A new size empties the canvas, so draw before it shows.
        this.#tick(gsap.ticker.time);
    }

    /** Moves the board camera back until every pad and its name is in view. */
    #frameBoard() {
        const point = new Vector3();
        const camera = this.#camera.clone();
        camera.fov = FOV;
        camera.updateProjectionMatrix();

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
    play(picks: Pick[], { fast, style, last }: Playing): Promise<void> {
        this.#clearCast();
        this.#frames = [];
        this.#skipping = false;
        this.#aspect = this.#camera.aspect;
        const radar = style === 'radar';
        const stage = this.#stage(radar);

        if (!this.#lite && !this.#transport) {
            this.#transport = cargoPlane(true);
            this.#transport.plane.visible = false;
            this.#scene.add(this.#transport.plane);
        }

        const opening = this.#operators.count === 0;
        stage.shot(opening ? 'init' : 'scan');

        if (opening) {
            stage.phase('Inisialisasi misi');
        }

        const film = gsap.timeline({ onComplete: () => this.#end() });
        const select = gsap.timeline();
        const drop = gsap.timeline();
        this.#timeline = film;
        selections[style](stage, select, picks);
        descent(stage, drop, picks, {
            plane:
                !stage.lite && this.#transport ? this.#transport : this.#plane,
            clouds: this.#clouds,
            puff: this.#puff,
            teams: this.#pads,
        });
        const intro = opening ? 0.78 : 0.02;
        film.call(() => stage.shot('scan'), undefined, intro)
            .add(select, intro)
            // The wheel leaves the stage by itself; the others hold the name.
            .add(
                drop,
                intro + select.duration() + (style === 'wheel' ? -0.3 : 0.05),
            );

        if (last) {
            const party = gsap.timeline();
            celebration(stage, party, this.#pads);
            film.add(party, '-=0.5');
        }

        // A wave shows more names at once and has to keep up the pace.
        film.timeScale((fast ? 2.4 : 1) * (picks.length > 1 ? 1.15 : 1));

        return new Promise((resolve) => (this.#done = resolve));
    }

    #stage(radar: boolean): Stage {
        return {
            radar,
            shot: this.#options.onshot,
            cast: this.#cast,
            font: this.#font,
            aspect: this.#camera.aspect,
            reach: this.#reach,
            lite: this.#lite,
            eye: this.#eye,
            look: this.#look,
            boardEye: this.#boardEye,
            lens: this.#lens,
            phase: this.#options.onphase,
            sound: (cue, seconds = 1) => {
                // A skip runs through every scene that is left at once.
                if (!this.#skipping) {
                    const speed = this.#timeline?.timeScale() ?? 1;
                    this.#options.onsound(cue, seconds / speed);
                }
            },
            follow: (step) => (this.#follow = step),
            teams: (only) => this.#showTeams(only),
            cut: (timeline, at, change) => this.#cut(timeline, at, change),
        };
    }

    finish() {
        this.#skipping = true;
        this.#timeline?.progress(1);
    }

    #end() {
        this.#timeline = null;
        this.#follow = null;
        this.#plane.plane.visible = false;

        if (this.#transport) {
            this.#transport.plane.visible = false;
        }

        this.#options.onshot(null);
        this.#clouds.visible = false;
        this.#showTeams();
        // Keep only the latest labels on the board, even after the final wave.
        const names = this.#cast.children.filter(
            (actor) => actor.userData.stays,
        );
        this.#cast.remove(...names);
        this.#clearCast();

        for (const label of names) {
            label.visible = true;
        }

        this.#cast.add(...names);
        this.#eye.copy(this.#boardEye);
        this.#look.set(0, 0, 0);
        Object.assign(this.#lens, { fov: FOV, roll: 0, shake: 0 });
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
            .to(canvas, { opacity: 0, duration: 0.14, ease: 'none' }, at)
            .call(change, undefined, at + 0.15)
            .to(canvas, { opacity: 1, duration: 0.2, ease: 'none' }, at + 0.17);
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
        } else if (
            !this.#dirty &&
            (this.#lite || now - this.#lastDraw < 1000 / 15)
        ) {
            // Only the slow idle drift needs repainting between draws.
            return;
        }

        this.#lastDraw = now;
        this.#follow?.();
        this.#camera.position.copy(this.#eye);

        if (!this.#timeline && !this.#lite) {
            // The board breathes a little while it waits.
            this.#camera.position.x += Math.sin(time * 0.35) * 1.1;
        }

        const { roll, shake } = this.#lens;
        const fov = this.#fov();

        if (shake) {
            this.#camera.position.x += (Math.random() - 0.5) * shake;
            this.#camera.position.y += (Math.random() - 0.5) * shake;
        }

        if (this.#camera.fov !== fov) {
            this.#camera.fov = fov;
            this.#camera.updateProjectionMatrix();
        }

        this.#camera.lookAt(this.#look);
        this.#camera.rotateZ(roll);
        this.#ground.material.uniforms.airborne.value = this.#clouds.visible
            ? 1
            : 0;

        if (this.#clouds.visible) {
            this.#clouds.rotation.y = time * 0.014;
        }

        this.#renderer.render(this.#scene, this.#camera);
        this.#dirty = false;
    };

    /** Full screen on a phone can make the stage narrower in the middle of a film. */
    #fov() {
        const { fov } = this.#lens;
        const { aspect } = this.#camera;

        if (!this.#timeline || aspect >= this.#aspect) {
            return fov;
        }

        const half = Math.tan(MathUtils.degToRad(fov / 2));

        return MathUtils.radToDeg(
            2 * Math.atan((half * this.#aspect) / aspect),
        );
    }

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
        release(this.#scene, this.#puff);
        releaseOperators();
        this.#puff.dispose();
        this.#renderer.dispose();
        this.#renderer.forceContextLoss();
        this.#done?.();
        this.#done = null;
    }
}

function release(root: Object3D, keep?: Texture) {
    const maps = new Set<Texture>();
    root.traverse((item) => {
        if (!(
            item instanceof Mesh ||
            item instanceof Sprite ||
            item instanceof Points ||
            item instanceof LineSegments
        )) {
            return;
        }

        if (item instanceof SkinnedMesh) {
            item.skeleton.dispose();
        }

        const shared = item.userData.shared === true;

        if (!(item instanceof Sprite) && !shared) {
            item.geometry.dispose();
        }

        if (item instanceof InstancedMesh) {
            item.dispose();
        }

        for (const material of [item.material].flat()) {
            if (
                (material instanceof MeshBasicMaterial ||
                    material instanceof SpriteMaterial) &&
                material.map &&
                material.map !== keep
            ) {
                maps.add(material.map);
            }

            // Of a shared model only the faction colour is its own.
            if (!shared || material instanceof MeshBasicMaterial) {
                material.dispose();
            }
        }
    });

    for (const map of maps) {
        map.dispose();
    }
}
