import { gsap } from 'gsap';
import {
    BoxGeometry,
    CanvasTexture,
    CircleGeometry,
    ConeGeometry,
    CylinderGeometry,
    DoubleSide,
    Group,
    MathUtils,
    Mesh,
    MeshBasicMaterial,
    MeshStandardMaterial,
    PlaneGeometry,
    RingGeometry,
    SRGBColorSpace,
    TorusGeometry,
    Vector3,
} from 'three';
import type { ShaderMaterial, Texture } from 'three';
import type { Pick } from '../draft';
import { burst, shockwave } from './fx';
import type { Style } from './layout';
import { GOLD } from './stage';
import type { Stage } from './stage';
import { label, lockFrame, radarDisc } from './world';

const FOV = 42;
const SPARKS = ['#fde68a', '#facc15', '#ffffff', '#22d3ee'];
/** The cards and the wheel turn high above the map, in the dark. */
const ROOM = new Vector3(0, 110, 0);
const half = Math.tan(MathUtils.degToRad(FOV / 2));
const fit = (width: number, height: number, aspect: number) =>
    Math.max(height / 2 / half, width / 2 / (half * aspect));
const flat = (color: string, opacity = 1) =>
    new MeshBasicMaterial({
        color,
        transparent: opacity < 1,
        opacity,
        side: DoubleSide,
    });

/** The drawn names and some other possible ones, in a random order. */
function shownNames(picks: Pick[], limit: number) {
    const ids = new Set(picks.map((pick) => pick.player.id));
    const others = gsap.utils
        .shuffle([...picks[0].candidates])
        .filter((player) => !ids.has(player.id))
        .slice(0, Math.max(0, limit - ids.size));

    return gsap.utils.shuffle([
        ...picks.map(({ player }) => ({ name: player.name, hit: true })),
        ...others.map((player) => ({ name: player.name, hit: false })),
    ]);
}

const chosenText = (picks: Pick[]) =>
    picks.length === 1
        ? `${picks[0].player.name} terpilih`
        : `${picks.length} pemain terpilih`;

function chosen(stage: Stage, picks: Pick[]) {
    stage.shot('identified');
    stage.phase(chosenText(picks));
    stage.sound('lock');
}

/** Each scene adds itself to an empty timeline; its length is its own. */
export const selections: Record<
    Style,
    (stage: Stage, timeline: gsap.core.Timeline, picks: Pick[]) => void
> = { radar, cards, wheel };

function radar(stage: Stage, timeline: gsap.core.Timeline, picks: Pick[]) {
    const { cast, eye, look, lens } = stage;
    const radius = stage.reach + 5;
    const height = (radius * 1.06) / (half * Math.min(1, stage.aspect));
    const single = picks.length === 1;
    const disc = radarDisc(radius);
    const angle = (disc.material as ShaderMaterial).uniforms.angle;
    const blips = shownNames(picks, stage.aspect < 1 ? 6 : 9);
    const size = (radius / 15) * (blips.length > 9 ? 0.93 : 1.15);
    const lock = 1.7;
    const camera = { tilt: 0.85, near: 1 };
    const target = new Vector3();
    cast.add(disc);

    timeline.call(
        () => {
            stage.teams(null);
            stage.phase('Radar mencari nama');
            stage.follow(() => {
                // Swings from a low angle to straight above, then leans in.
                const far = height * camera.near;
                eye.set(
                    Math.sin(camera.tilt) * far * 0.35,
                    Math.cos(camera.tilt) * far,
                    Math.sin(camera.tilt) * far + 0.01,
                );
                look.copy(target).multiplyScalar(
                    MathUtils.smoothstep(1 - camera.near, 0, 0.57),
                );
                eye.x += look.x;
                eye.z += look.z;
            });
        },
        undefined,
        0,
    );
    timeline
        .to(camera, { tilt: 0, duration: 1.3, ease: 'power3.out' }, 0)
        .fromTo(
            lens,
            { roll: -0.35 },
            { roll: 0, duration: 1.3, ease: 'power3.out' },
            0,
        )
        .fromTo(
            angle,
            { value: 0 },
            { value: Math.PI * 5, duration: 2.5, ease: 'power1.out' },
            0,
        );

    for (const at of [0.15, 0.75, 1.35]) {
        shockwave(cast, timeline, at, [0, 1.2, 0], '#22d3ee', radius);
        timeline.call(() => stage.sound('ping'), undefined, at);
    }

    blips.forEach(({ name: text, hit }, index) => {
        // Centre each row and reserve clearance below for the status strip.
        const columns = Math.ceil(Math.sqrt(blips.length));
        const rows = Math.ceil(blips.length / columns);
        const row = Math.floor(index / columns);
        const count = Math.min(columns, blips.length - row * columns);
        const x =
            ((index % columns) - (count - 1) / 2) * radius * (1.6 / columns);
        const z = ((row - (rows - 1) / 2) * (1.48 / rows) - 0.055) * radius;
        const name = label(text, '#effcff', stage.font, true);
        name.scale.multiplyScalar(size);
        name.position.set(x, 2, z);
        const material = name.material;
        material.opacity = 0;
        const dot = new Mesh(new CircleGeometry(0.28 * size, 12), flat(GOLD));
        dot.rotation.x = -Math.PI / 2;
        dot.position.set(x, 1.5, z + 1.1 * size);
        dot.scale.setScalar(0.001);
        cast.add(name, dot);
        const seen = 0.2 + ((index * 0.618) % 1) * 0.9;
        timeline
            .to(
                dot.scale,
                { x: 1, y: 1, duration: 0.3, ease: 'back.out(4)' },
                seen,
            )
            .to(material, { opacity: 1, duration: 0.15 }, seen)
            .to(material, { opacity: 0.96, duration: 0.5 }, seen + 0.25);

        if (!hit) {
            timeline
                .to(material, { opacity: 0, duration: 0.25 }, lock)
                .to(dot.scale, { x: 0, y: 0, duration: 0.25 }, lock);

            return;
        }

        target.set(x, 0, z);
        const locked = label(text, GOLD, stage.font, true);
        locked.position.copy(name.position);
        locked.material.opacity = 0;
        const frame = lockFrame();
        frame.position.set(x, 2, z);
        cast.add(locked, frame);
        const wide = size * (picks.length > 4 ? 1.9 : 2.5);
        timeline
            .set(material, { opacity: 0 }, lock)
            .set(dot, { visible: false }, lock)
            .set(locked.material, { opacity: 1 }, lock)
            .fromTo(
                locked.scale,
                { x: size * 14, y: size * 3.5 },
                {
                    x: size * (single ? 6.9 : 6),
                    y: size * (single ? 1.73 : 1.5),
                    duration: 0.45,
                    ease: 'back.out(1.8)',
                },
                lock,
            )
            .to(
                frame.material as MeshBasicMaterial,
                { opacity: 1, duration: 0.1 },
                lock - 0.35,
            )
            .fromTo(
                frame.scale,
                { x: size * 9, y: size * 9 },
                { x: wide, y: wide, duration: 0.6, ease: 'back.out(1.6)' },
                lock - 0.35,
            )
            .fromTo(
                frame.rotation,
                { z: Math.PI },
                { z: 0, duration: 0.6, ease: 'power2.out' },
                lock - 0.35,
            );
        shockwave(cast, timeline, lock, [x, 2.1, z], GOLD, size * 6);
    });

    if (single) {
        timeline.to(
            camera,
            { near: 0.43, duration: 0.75, ease: 'power2.inOut' },
            lock,
        );
        burst(cast, timeline, lock, [target.x, 2, target.z], {
            colors: SPARKS,
            count: stage.lite ? 30 : 90,
            reach: 14 * size,
            lift: 8,
            gravity: 6,
            size: 0.42 * size,
            seconds: 1,
        });
    }

    timeline.call(() => chosen(stage, picks), undefined, lock);
    timeline.to({}, { duration: 0.95 }, lock);
}

/** A row of glowing frames behind the cards and the wheel. */
function room(stage: Stage, timeline: gsap.core.Timeline) {
    const tunnel = new Group();
    tunnel.position.copy(ROOM);

    for (let i = 0; i < 12; i++) {
        const frame = new Mesh(
            new RingGeometry(12.6, 12.9, 6, 1),
            flat(i % 3 ? '#155e75' : '#a16207', 0.75),
        );
        frame.position.z = -6 - i * 7;
        frame.rotation.z = i * 0.09;
        tunnel.add(frame);
    }

    stage.cast.add(tunnel);
    timeline.fromTo(
        tunnel.position,
        { z: -16 },
        { z: 4, duration: 4, ease: 'none' },
        0,
    );
    timeline.fromTo(
        tunnel.rotation,
        { z: 0 },
        { z: 0.7, duration: 4, ease: 'none' },
        0,
    );

    return tunnel;
}

const CARD = { width: 2.7, height: 3.6 };

function cardTexture(text: string | null, gold: boolean, font: string) {
    const canvas = document.createElement('canvas');
    canvas.width = 288;
    canvas.height = 384;
    const context = canvas.getContext('2d')!;
    const main = gold ? GOLD : '#22d3ee';
    const fill = context.createLinearGradient(0, 0, 288, 384);
    fill.addColorStop(0, gold ? '#5b4208' : '#10283a');
    fill.addColorStop(1, gold ? '#171003' : '#050b16');
    context.fillStyle = fill;
    context.fillRect(0, 0, 288, 384);
    context.strokeStyle = main;
    const foil = context.createLinearGradient(0, 0, 288, 160);
    foil.addColorStop(0, 'rgba(255,255,255,0)');
    foil.addColorStop(0.36, 'rgba(255,255,255,0.12)');
    foil.addColorStop(0.37, 'rgba(255,255,255,0.025)');
    foil.addColorStop(0.8, 'rgba(255,255,255,0)');
    context.fillStyle = foil;
    context.fillRect(6, 6, 276, 372);
    context.fillStyle = main;

    for (const x of [6, 250]) {
        for (const y of [6, 370]) {
            context.fillRect(x, y, 32, 8);
        }
    }

    context.lineWidth = 4;
    context.strokeRect(6, 6, 276, 372);
    context.globalAlpha = 0.35;
    context.lineWidth = 2;

    for (let i = 0; i < 9; i++) {
        context.beginPath();
        context.moveTo(-60 + i * 50, 384);
        context.lineTo(60 + i * 50, 0);
        context.stroke();
    }

    context.globalAlpha = 1;
    context.textAlign = 'center';
    context.textBaseline = 'middle';
    context.fillStyle = main;

    if (text === null) {
        context.font = `800 130px ${font}`;
        context.fillText('LX', 144, 196);
    } else {
        context.font = `800 40px ${font}`;
        context.textAlign = 'left';
        context.fillText('LX', 24, 43);
        context.font = 'bold 15px monospace';
        context.fillText('OPERATOR  /  ID', 94, 42);
        context.fillRect(23, 76, 242, 2);
        context.fillRect(23, 302, 242, 2);

        for (let i = 0; i < 31; i++) {
            context.fillRect(24 + i * 4, 326, i % 3 === 0 ? 3 : 1, 26);
        }

        context.textAlign = 'center';
        context.fillText(gold ? 'LOCKED' : 'ACTIVE', 213, 340);
        context.globalAlpha = 0.16;
        context.beginPath();
        context.arc(144, 147, 42, 0, 2 * Math.PI);
        context.fill();
        context.beginPath();
        context.ellipse(144, 254, 86, 62, 0, Math.PI, 2 * Math.PI);
        context.fill();
        context.fillRect(58, 254, 172, 23);
        context.globalAlpha = 1;
        // At most three lines; a word that is still too long is cut.
        let size = 52;
        let lines: string[] = [];

        for (; size >= 26; size -= 2) {
            context.font = `800 ${size}px ${font}`;
            lines = [''];

            for (const word of text.split(' ')) {
                const joined = `${lines.at(-1)} ${word}`.trim();

                if (context.measureText(joined).width <= 240) {
                    lines[lines.length - 1] = joined;
                } else {
                    lines.push(word);
                }
            }

            lines = lines.filter(Boolean);

            if (
                lines.length <= 3 &&
                lines.every((line) => context.measureText(line).width <= 240)
            ) {
                break;
            }
        }

        context.fillStyle = '#ffffff';
        lines
            .slice(0, 3)
            .forEach((line, index, all) =>
                context.fillText(
                    line,
                    144,
                    215 + (index - (all.length - 1) / 2) * size * 1.15,
                    246,
                ),
            );
        context.fillStyle = main;
        context.fillRect(24, 86, 34, 5);
    }

    const map = new CanvasTexture(canvas);
    map.colorSpace = SRGBColorSpace;
    map.anisotropy = 4;

    return map;
}

function card(front: Texture, back: Texture) {
    const group = new Group();
    const shape = new PlaneGeometry(CARD.width, CARD.height);
    const face = new Mesh(shape, new MeshBasicMaterial({ map: front }));
    const rear = new Mesh(shape, new MeshBasicMaterial({ map: back }));
    rear.rotation.y = Math.PI;
    face.position.z = 0.02;
    rear.position.z = -0.02;
    group.add(face, rear);

    return { group, face };
}

function cards(stage: Stage, timeline: gsap.core.Timeline, picks: Pick[]) {
    room(stage, timeline);
    timeline.call(
        () => {
            stage.teams(null);
            stage.phase('Kartu dikocok');
        },
        undefined,
        0,
    );

    if (picks.length === 1) {
        cardRow(stage, timeline, picks);
    } else {
        cardDeal(stage, timeline, picks);
    }
}

/** One draw: the row races past and stops with the drawn card in front. */
function cardRow(stage: Stage, timeline: gsap.core.Timeline, picks: Pick[]) {
    const { cast, eye, look, lens, font } = stage;
    const COUNT = 34;
    const STOP = 28;
    const ring = 11;
    const names = shownNames(picks, 11);
    const others = names.filter((entry) => !entry.hit);
    const back = cardTexture(null, false, font);
    const maps = (others.length ? others : names).map(({ name }) =>
        cardTexture(name, false, font),
    );
    const own = cardTexture(picks[0].player.name, false, font);
    const gold = cardTexture(picks[0].player.name, true, font);
    const row = Array.from({ length: COUNT }, (_, index) => {
        const item = card(
            index === STOP ? own : maps[index % maps.length],
            back,
        );
        cast.add(item.group);

        return item;
    });
    const drawn = row[STOP];
    const move = { scroll: 0, out: 0, drop: 0, way: 0 };
    const distance = fit(CARD.width * 2.5, CARD.height * 1.9, stage.aspect);
    const stop = 2.55;

    if (!stage.lite) {
        const glint = new Mesh(
            new PlaneGeometry(CARD.width - 0.15, 0.045),
            flat('#fff6c7', 0.8),
        );
        glint.position.set(0, 1.68, 0.09);
        glint.visible = false;
        drawn.group.add(glint);
        timeline
            .set(glint, { visible: true }, stop + 0.43)
            .to(
                glint.position,
                { y: -1.68, duration: 0.49, ease: 'sine.inOut' },
                stop + 0.43,
            )
            .set(glint, { visible: false }, stop + 0.92);
    }

    let passed = 0;
    const place = () => {
        if (Math.round(move.scroll) !== passed) {
            passed = Math.round(move.scroll);
            stage.sound('tick');
        }

        row.forEach(({ group }, index) => {
            const angle = (index - move.scroll) * 0.275;
            group.visible = Math.abs(angle) < 1.7;
            const main = index === STOP;
            const fall = main ? 0 : move.drop * (1 + Math.abs(angle));
            group.position.set(
                ROOM.x + Math.sin(angle) * ring,
                ROOM.y - fall * 9,
                ROOM.z + ring - Math.cos(angle) * ring + (main ? move.out : 0),
            );
            group.rotation.set(
                fall * 1.6,
                -angle + (main ? move.way * Math.PI * 2 : 0),
                0,
            );
        });
        eye.set(
            ROOM.x + (1 - Math.min(1, move.scroll / STOP)) * 5,
            ROOM.y + 0.8,
            ROOM.z + distance,
        );
        look.copy(ROOM);
    };

    timeline
        .call(() => stage.follow(place), undefined, 0)
        .fromTo(
            move,
            { scroll: 0 },
            {
                scroll: STOP + (Math.random() - 0.5) * 0.7,
                duration: 2.3,
                ease: 'power3.out',
            },
            0,
        )
        .to(
            move,
            { scroll: STOP, duration: 0.25, ease: 'power2.inOut' },
            stop - 0.25,
        )
        .fromTo(
            lens,
            { roll: 0.14, fov: 56 },
            { roll: 0, fov: FOV, duration: 2, ease: 'power2.out' },
            0,
        )
        .to(move, { drop: 1, duration: 0.7, ease: 'power2.in' }, stop)
        .to(
            move,
            { out: distance * 0.28, duration: 0.7, ease: 'back.out(1.5)' },
            stop,
        )
        .to(move, { way: 1, duration: 0.7, ease: 'power2.out' }, stop)
        .call(
            () => {
                const face = drawn.face.material;
                face.map = gold;
                own.dispose();
                chosen(stage, picks);
            },
            undefined,
            stop + 0.12,
        );
    shockwave(
        cast,
        timeline,
        stop + 0.1,
        [ROOM.x, ROOM.y, ROOM.z + 0.5],
        GOLD,
        7,
        false,
    );
    burst(cast, timeline, stop + 0.1, [ROOM.x, ROOM.y, ROOM.z + 1], {
        colors: SPARKS,
        count: stage.lite ? 40 : 130,
        reach: 12,
        lift: 9,
        gravity: 9,
        size: 0.22,
        seconds: 1.3,
    });
    timeline.to({}, { duration: 1.25 }, stop);
}

/** A wave: a shuffled deck deals one card for each team, then they all turn. */
function cardDeal(stage: Stage, timeline: gsap.core.Timeline, picks: Pick[]) {
    const { cast, eye, look, lens, font } = stage;
    const gap = { x: CARD.width * 1.12, y: CARD.height * 1.1 };
    const columns = Math.min(
        picks.length,
        Math.max(
            1,
            Math.round(
                Math.sqrt((picks.length * stage.aspect * gap.y) / gap.x),
            ),
        ),
    );
    const rows = Math.ceil(picks.length / columns);
    const distance = fit(columns * gap.x + 1, rows * gap.y + 2.4, stage.aspect);
    const back = cardTexture(null, false, font);
    const deal = 1.15;
    const step = Math.min(0.06, 0.7 / picks.length);
    const turn = deal + picks.length * step + 0.35;

    timeline
        .call(
            () => {
                stage.follow(null);
                stage.sound('shuffle', 0.95);
                look.set(ROOM.x, ROOM.y - 0.5, ROOM.z);
            },
            undefined,
            0,
        )
        .fromTo(
            eye,
            { x: ROOM.x + 6, y: ROOM.y + 5, z: ROOM.z + 12 },
            {
                x: ROOM.x,
                y: ROOM.y - 0.5,
                z: ROOM.z + distance,
                duration: 1.7,
                ease: 'power2.inOut',
            },
            0.01,
        )
        .fromTo(
            lens,
            { roll: -0.2 },
            { roll: 0, duration: 1.7, ease: 'power2.inOut' },
            0,
        );

    // A big wave deals faster than an ear can follow.
    const heard = Math.min(picks.length, 12);

    for (let i = 0; i < heard; i++) {
        timeline.call(
            () => stage.sound('flick'),
            undefined,
            deal + (i / heard) * picks.length * step,
        );
    }

    picks.forEach((pick, index) => {
        const { group } = card(cardTexture(pick.player.name, true, font), back);
        cast.add(group);
        const line = Math.floor(index / columns);
        const inLine = Math.min(columns, picks.length - line * columns);
        const side = index % 2 ? 1 : -1;
        const depth = index * 0.07;
        group.rotation.y = Math.PI;
        group.position.set(ROOM.x, ROOM.y, ROOM.z + depth);

        for (const [at, far] of [
            [0.1, 2.3],
            [0.5, -2.3],
        ]) {
            timeline
                .to(
                    group.position,
                    {
                        x: ROOM.x + side * far,
                        duration: 0.18,
                        ease: 'power2.out',
                    },
                    at + depth * 0.1,
                )
                .to(
                    group.rotation,
                    { z: side * far * 0.12, duration: 0.18 },
                    at + depth * 0.1,
                )
                .to(
                    group.position,
                    { x: ROOM.x, duration: 0.18, ease: 'power2.in' },
                    at + 0.2 + depth * 0.1,
                )
                .to(group.rotation, { z: 0, duration: 0.18 }, at + 0.2);
        }

        timeline
            .to(
                group.position,
                {
                    x: ROOM.x + ((index % columns) - (inLine - 1) / 2) * gap.x,
                    y: ROOM.y + ((rows - 1) / 2 - line) * gap.y,
                    z: ROOM.z,
                    duration: 0.5,
                    ease: 'back.out(1.2)',
                },
                deal + index * step,
            )
            .fromTo(
                group.rotation,
                { z: 0 },
                {
                    z: Math.PI * 2 * side,
                    duration: 0.5,
                    ease: 'power2.out',
                    immediateRender: false,
                },
                deal + index * step,
            )
            .to(
                group.rotation,
                { y: 0, duration: 0.5, ease: 'back.out(1.4)' },
                turn + (index % columns) * 0.05 + line * 0.05,
            );
    });

    timeline.call(() => stage.sound('whoosh'), undefined, turn - 0.05);
    timeline.call(() => chosen(stage, picks), undefined, turn + 0.3);

    // Keep the sparks behind the faces so every row stays readable.
    for (const side of [-1, 1]) {
        burst(
            cast,
            timeline,
            turn + (side < 0 ? 0.25 : 0.4),
            [ROOM.x + (side * columns * gap.x) / 2, ROOM.y, ROOM.z - 1],
            {
                colors: SPARKS,
                count: stage.lite ? 14 : 48,
                reach: Math.min(distance * 0.55, 8),
                lift: distance * 0.4,
                gravity: 9,
                size: distance * 0.014,
                seconds: 0.65,
            },
        );
    }

    timeline.to({}, { duration: 1.45 }, turn);
}

function wheel(stage: Stage, timeline: gsap.core.Timeline, picks: Pick[]) {
    const { cast, eye, look, lens, font } = stage;
    room(stage, timeline);
    const single = picks.length === 1;
    const shown = shownNames(picks, single ? 12 : 0);
    const parts = [...shown];

    // A wheel needs some parts to look like one, so few names come back twice.
    while (parts.length < 6) {
        parts.push(...shown.slice(0, 6 - parts.length));
    }

    const slice = (Math.PI * 2) / parts.length;
    const R = 5;
    const disc = new Group();
    disc.position.copy(ROOM);
    const size = Math.min(0.62, (slice * 3.5) / 1.35);
    const sectors = parts.map(({ name }, index) => {
        const color = ['#0e3447', '#081826', '#123047'][
            parts.length % 3 === 1 && index === parts.length - 1 ? 1 : index % 3
        ];
        const sector = new Mesh(
            new CircleGeometry(
                R,
                Math.max(3, Math.ceil(48 / parts.length)),
                (index - 0.5) * slice,
                slice,
            ),
            flat(color),
        );
        const edge = new Mesh(new PlaneGeometry(R, 0.05), flat('#22d3ee', 0.6));
        edge.position.set(
            (Math.cos((index + 0.5) * slice) * R) / 2,
            (Math.sin((index + 0.5) * slice) * R) / 2,
            0.02,
        );
        edge.rotation.z = (index + 0.5) * slice;
        const text = label(name, '#ffffff', font);
        const plate = new Mesh(
            new PlaneGeometry(6, 1.5),
            new MeshBasicMaterial({
                map: text.material.map,
                transparent: true,
                depthWrite: false,
            }),
        );
        text.material.dispose();
        plate.scale.setScalar(size);
        plate.position.set(
            Math.cos(index * slice) * 3.15,
            Math.sin(index * slice) * 3.15,
            0.05,
        );
        plate.rotation.z = index * slice;
        disc.add(sector, edge, plate);

        return { sector, plate };
    });
    const steel = (color: string) =>
        new MeshStandardMaterial({
            color,
            roughness: 0.6,
            metalness: 0.05,
            flatShading: true,
        });
    const rim = new Mesh(
        new TorusGeometry(R + 0.2, 0.12, 8, 80),
        steel('#d4af37'),
    );
    const hub = new Mesh(
        new CylinderGeometry(0.9, 1.1, 0.5, 6),
        flat('#f6c765'),
    );
    hub.rotation.x = Math.PI / 2;
    hub.position.z = 0.25;
    const mark = label('LX', '#020612', font);
    const badge = new Mesh(
        new PlaneGeometry(3, 0.75),
        new MeshBasicMaterial({ map: mark.material.map, transparent: true }),
    );
    mark.material.dispose();
    badge.position.z = 0.53;
    disc.add(rim, hub, badge);

    const lamps = Array.from({ length: 24 }, (_, index) => {
        const lamp = new Mesh(
            new BoxGeometry(0.09, 0.27, 0.06),
            flat(index % 2 ? '#fff7d6' : '#22d3ee'),
        );
        const angle = (index / 24) * Math.PI * 2;
        lamp.position.set(
            Math.cos(angle) * (R + 0.2),
            Math.sin(angle) * (R + 0.2),
            0.3,
        );
        lamp.rotation.z = angle - Math.PI / 2;
        disc.add(lamp);

        return lamp;
    });
    const pointer = new Mesh(new ConeGeometry(0.34, 0.96, 4), flat('#ffce64'));
    pointer.rotation.z = Math.PI / 2;
    pointer.position.set(ROOM.x + R + 0.55, ROOM.y, ROOM.z + 0.5);
    pointer.visible = single;
    const bezel = new Mesh(
        new RingGeometry(R + 0.44, R + 0.48, 96),
        flat('#71d7ef', 0.65),
    );
    bezel.position.z = 0.04;
    disc.add(bezel);
    cast.add(disc, pointer);

    const winner = parts.findIndex((part) => part.hit);
    const end =
        Math.PI * 2 * 6 -
        winner * slice +
        (single ? (Math.random() - 0.5) * slice * 0.6 : 0);
    // Orient labels for the final camera without flipping during the spin.
    sectors.forEach(({ plate }, index) => {
        if (Math.cos(index * slice + end) < 0) {
            plate.rotation.z += Math.PI;
        }
    });
    const distance = fit(R * 2 + 2.6, R * 2 + 3.2, stage.aspect);
    const view = { way: 0, near: 0 };
    const stop = 3;
    let passed = 0;

    timeline
        .call(
            () => {
                stage.teams(null);
                stage.phase('Roda berputar');
                stage.follow(() => {
                    const far = distance * (1 - view.near * 0.42);
                    eye.set(
                        ROOM.x - (1 - view.way) * 7 + view.near * 2.3,
                        ROOM.y - (1 - view.way) * 5,
                        ROOM.z + far - (1 - view.way) * 4,
                    );
                    // A little lower, so the status line stays clear of the rim.
                    look.set(ROOM.x + view.near * 2.3, ROOM.y - 0.5, ROOM.z);
                    // The pointer clicks over each edge, and the lamps chase.
                    badge.rotation.z = -disc.rotation.z;
                    const edge = disc.rotation.z / slice + 0.5;

                    if (Math.floor(edge) !== passed) {
                        passed = Math.floor(edge);
                        stage.sound('tick');
                    }

                    pointer.rotation.z =
                        Math.PI / 2 +
                        (timeline.time() < stop
                            ? (1 - (edge - Math.floor(edge))) * 0.35
                            : 0);
                    const beat = Math.floor(timeline.time() * 12);
                    lamps.forEach((lamp, index) =>
                        lamp.scale.setScalar((index + beat) % 3 ? 0.6 : 1.5),
                    );
                });
            },
            undefined,
            0,
        )
        .to(view, { way: 1, duration: 1.3, ease: 'power3.out' }, 0)
        .fromTo(
            lens,
            { roll: 0.3 },
            { roll: 0, duration: 1.3, ease: 'power3.out' },
            0,
        )
        .fromTo(
            disc.rotation,
            { z: 0 },
            { z: end, duration: stop, ease: 'power3.out' },
            0,
        )
        .call(() => chosen(stage, picks), undefined, stop);

    sectors.forEach(({ sector, plate }, index) => {
        const lit = single ? index === winner : parts[index].hit;
        const at = stop + (single ? 0 : (index / parts.length) * 0.45);

        if (!lit) {
            timeline.to(
                sector.material.color,
                { r: 0.004, g: 0.01, b: 0.018, duration: 0.3 },
                stop,
            );
            timeline.set(plate.material, { opacity: 0.25 }, stop);

            return;
        }

        timeline
            .to(
                sector.material.color,
                {
                    r: single ? 0.75 : 0.03,
                    g: single ? 0.45 : 0.22,
                    b: single ? 0.03 : 0.3,
                    duration: 0.15,
                },
                at,
            )
            .to(
                plate.scale,
                {
                    x: size * (single ? 1.15 : 1),
                    y: size * (single ? 1.15 : 1),
                    duration: 0.35,
                    ease: 'back.out(3)',
                },
                at,
            )
            .to(
                [sector.position, plate.position],
                { z: '+=0.3', duration: 0.3, ease: 'back.out(2)' },
                at,
            );
    });
    timeline.to(
        view,
        { near: single ? 1 : 0, duration: 0.6, ease: 'power2.inOut' },
        stop,
    );
    shockwave(
        cast,
        timeline,
        stop,
        [ROOM.x + (single ? 3.2 : 0), ROOM.y, ROOM.z + 0.8],
        GOLD,
        single ? 5 : 9,
        false,
    );
    burst(
        cast,
        timeline,
        stop,
        [ROOM.x + (single ? 3.2 : 0), ROOM.y, ROOM.z + 1],
        {
            colors: SPARKS,
            count: stage.lite ? 40 : 140,
            reach: 12,
            lift: 9,
            gravity: 9,
            size: 0.22,
            seconds: 1.3,
        },
    );

    // The wheel is the hatch door: it swings open before the jump.
    const open = stop + 0.95;
    timeline
        .to(
            [disc.rotation],
            { y: -1.9, duration: 0.55, ease: 'power2.in' },
            open,
        )
        .to(
            disc.position,
            { x: ROOM.x - 7, duration: 0.55, ease: 'power2.in' },
            open,
        )
        .to(
            pointer.position,
            { x: '+=6', duration: 0.5, ease: 'power2.in' },
            open,
        );
}
