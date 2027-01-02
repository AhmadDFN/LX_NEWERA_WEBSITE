import type { gsap } from 'gsap';
import {
    Group,
    Mesh,
    MeshBasicMaterial,
    PlaneGeometry,
    MathUtils,
    Sprite,
    SpriteMaterial,
    Vector3,
} from 'three';
import type { LineSegments, ShaderMaterial, Texture } from 'three';
import type { Pick } from '../draft';
import { burst, shockwave, wind } from './fx';
import { steps } from './gait';
import { seatSpot } from './layout';
import type { Pad } from './layout';
import { kneel, run } from './pose';
import { factionColor, GOLD } from './stage';
import type { Stage } from './stage';
import { distantOperator, label, operator } from './world';
import type { cargoPlane } from './world';

export type Team = { pad: Pad; beam: Mesh; name: Sprite; taken: number };
type Props = {
    plane: ReturnType<typeof cargoPlane>;
    clouds: Group;
    puff: Texture;
    teams: Map<number, Team>;
};

const HEIGHT = 46;
const FOV = 42;
/** Inside the plane: where the run starts, and the edge of the ramp. */
const START = 4.2;
const EDGE = 7.3;
/** Only these run down the ramp; a bigger wave joins them in the air. */
const RUNNERS = 10;
const ROW = 0.17;

/** The cabin floor, then the slope of the open ramp. */
const floorAt = (z: number) => (z < 4.85 ? -1.015 : -1.03 - (z - 4.85) * 0.287);

/** From the fly-by to the landing and back to the board. Starts at 0. */
export function descent(
    stage: Stage,
    timeline: gsap.core.Timeline,
    picks: Pick[],
    { plane: craft, clouds, puff, teams }: Props,
) {
    const { cast, eye, look, lens, boardEye } = stage;
    const { plane, props, ramp, lamp, escorts } = craft;
    const before = [...cast.children];
    const single = picks.length === 1;
    const { radar } = stage;
    const roster = picks.length <= 10;
    const placed = new Map<number, number>();
    const wide = stage.aspect < 1 ? 3 : 5;
    const actors = picks.flatMap((pick, index) => {
        const team = teams.get(pick.team.id);

        if (!team) {
            return [];
        }

        const order = placed.get(pick.team.id) ?? 0;
        placed.set(pick.team.id, order + 1);
        const color = factionColor(team.pad.faction);
        const actor =
            index < RUNNERS
                ? operator(
                      color,
                      stage.lite ? 'light' : single ? 'near' : 'far',
                  )
                : distantOperator(color);
        actor.group.visible = false;
        const name = label(pick.player.name, GOLD, stage.font);
        name.position.set(team.pad.x, 1, team.pad.z + 0.9);
        name.visible = false;
        name.userData.stays = true;
        cast.add(actor.group, name);

        return [
            {
                ...actor,
                name,
                team,
                spot: seatSpot(team.pad, team.taken + order),
                row: index < RUNNERS ? Math.floor(index / 2) : index % 5,
                lane: single ? 0 : index % 2 ? 0.42 : -0.42,
                runs: index < RUNNERS,
                out: false,
                // The places of a wave in the air, five wide on a laptop.
                air: new Vector3(
                    single
                        ? 0
                        : ((index % wide) -
                              (Math.min(picks.length, wide) - 1) / 2) *
                              1.6,
                    -0.55 * Math.floor(index / wide),
                    -1.5 * Math.floor(index / wide),
                ),
            },
        ];
    });
    const middle = new Vector3();
    const centre = () => {
        middle.set(0, 0, 0);
        actors.forEach((actor) => middle.add(actor.group.position));

        return middle.divideScalar(actors.length || 1);
    };
    const gusts: [LineSegments, LineSegments] = [
        wind(stage.lite ? 40 : 120, 'back'),
        wind(stage.lite ? 50 : 160, 'up'),
    ];
    const [back, up] = gusts;
    cast.add(back, up);

    const behind = 1;
    const sprint = 0.98;
    const leave = behind + 0.95 + sprint;
    const rows = Math.max(...actors.map(({ row }) => row), 0);
    const fall = leave + 0.5 + rows * ROW;
    const landing = fall + (single ? 1.9 : 1.6);
    const home = landing + (single ? 1.8 : 1.3);

    // The fly-by: the camera waits in the air and the plane roars past.
    // A distant, warm light behind the aircraft silhouettes the wings.
    const sunset = new Group();

    if (!stage.lite) {
        for (const [width, height, opacity] of [
            [90, 55, 0.52],
            [90, 2, 0.58],
            [13, 13, 0.95],
        ]) {
            const flare = new Sprite(
                new SpriteMaterial({
                    map: puff,
                    color: '#ffb05c',
                    opacity,
                    transparent: true,
                    depthWrite: false,
                }),
            );
            flare.scale.set(width, height, 1);
            sunset.add(flare);
        }

        sunset.visible = false;
        cast.add(sunset);
    }

    const fly = () => {
        sunset.visible = true;

        stage.shot('flight');
        before.forEach((item) => (item.visible = false));
        stage.teams(null);
        clouds.visible = plane.visible = back.visible = true;
        escorts.visible = !single;
        plane.position.set(0, HEIGHT, 46);
        plane.rotation.z = 0.16;
        ramp.rotation.x = -1.5;
        lamp.material.color.set('#ef4444');
        lens.roll = 0;
        lens.fov = FOV;
        stage.phase('Mendekati zona terjun');
        stage.sound('engine', fall + 0.6);
        stage.follow(() => {
            const wide = stage.aspect < 1 ? 1.35 : 1;

            const approach = (46 - plane.position.z) / 44;
            eye.set(-14 * wide, HEIGHT - 6 + approach * 9, -14 * wide);
            lens.roll = 0.12 - approach * 0.21;

            look.set(0, HEIGHT, plane.position.z - 3);

            if (!stage.lite) {
                sunset.position
                    .copy(look)
                    .sub(eye)
                    .normalize()
                    .multiplyScalar(126)
                    .add(eye);
                sunset.position.x -= 24;
                sunset.position.y += 12;
            }

            back.position.copy(eye);
        });
    };

    timeline.call(fly, undefined, 0.15);

    timeline.to(
        props.map((blades) => blades.rotation),
        { z: '+=130', duration: landing, ease: 'none' },
        0,
    );

    // The plane is reused. Start each pass from the same point, instead of
    // tweening from where the previous film left it.
    timeline.fromTo(
        plane.position,
        { z: 46 },
        {
            z: 2,
            duration: behind - 0.15,
            ease: 'none',
            immediateRender: false,
        },
        0.15,
    );

    timeline.fromTo(
        lens,
        { shake: 0 },
        {
            shake: 0.16,
            duration: behind * 0.8,
            ease: 'power2.in',
            immediateRender: false,
        },
        0.1,
    );

    // Behind the plane: red lamp, ramp, green lamp, run, jump.
    const ride = { way: 0, back: 0 };
    const sprints = Array.from({ length: rows + 1 }, (_, row) => {
        // The second row stands close behind; the others come up from inside.
        const start = START - (row ? 0.72 : 0);
        const distance = EDGE - start;

        return { time: 0, start, distance, prints: steps(distance, 0.95) };
    });

    sprints.forEach((item, row) =>
        timeline.to(
            item,
            { time: 1, duration: sprint, ease: 'none' },
            leave - sprint + row * ROW,
        ),
    );
    const march = () => {
        for (const actor of actors) {
            if (!actor.runs || actor.out) {
                continue;
            }

            const { time, start, distance, prints } = sprints[actor.row];
            const way = distance * time * (0.5 + 0.5 * time);
            const y = run(actor, way, distance, prints, (at) =>
                floorAt(start + at),
            );
            actor.flame.visible = false;
            actor.group.visible =
                actor.row < 2 || sprints[actor.row - 1].time > 0.3;
            actor.group.position.set(
                actor.lane,
                HEIGHT + y,
                plane.position.z + start + way,
            );
        }
    };
    timeline.call(
        () => {
            sunset.visible = false;
            stage.shot('bay');
            stage.phase('Membuka palka');
            stage.sound('ready');
            lens.shake = 0.035;
            lens.roll = 0;
            stage.follow(() => {
                march();
                const sway = ride.way;
                const ahead = sprints[0].time;
                const side = radar ? -1 : 1;
                const { back: away } = ride;
                eye.set(
                    side * (6.5 - 5.93 * sway),
                    HEIGHT + 3.1 - 3.23 * sway + 1.6 * away,
                    plane.position.z +
                        18 -
                        8.55 * sway +
                        ahead * 2.3 +
                        away * (stage.aspect < 1 ? 13 : 7),
                );
                look.set(
                    0,
                    HEIGHT - 0.12 - ahead * 0.56 - 0.9 * away,
                    plane.position.z + 4.5 + ahead * 3.1 + 2.5 * away,
                );
                back.position.copy(eye);
            });
        },
        undefined,
        behind,
    );

    if (!single) {
        timeline.to(
            ride,
            { back: 1, duration: fall - leave + 0.35, ease: 'sine.inOut' },
            leave - 0.35,
        );
    }

    timeline
        .to(
            plane.position,
            { z: -18, duration: landing - behind, ease: 'none' },
            behind + 0.01,
        )
        .to(
            plane.rotation,
            { z: -0.05, duration: 1.1, ease: 'sine.inOut' },
            behind,
        )
        .to(ride, { way: 1, duration: 1.4, ease: 'power2.out' }, behind + 0.01)
        .to(
            ramp.rotation,
            {
                x: 0.28,
                duration: 0.7,
                ease: 'power2.inOut',
            },
            behind + 0.2,
        )
        .call(
            () => {
                lamp.material.color.set('#22c55e');

                stage.shot('jump');

                stage.phase('Lampu hijau, terjun');
                stage.sound('go');
            },
            undefined,
            leave - sprint,
        );
    timeline.call(() => stage.sound('ramp'), undefined, behind + 0.2);
    gusts.forEach((gust, index) => {
        const { run, power } = (gust.material as ShaderMaterial).uniforms;
        const from = index ? fall : 0;
        timeline
            .to(run, { value: 400, duration: landing, ease: 'none' }, from)
            .to(power, { value: index ? 0.5 : 0.32, duration: 0.3 }, from);
    });

    actors.forEach((actor) =>
        timeline.call(
            () => {
                actor.out = true;
                actor.group.visible = actor.flame.visible = true;
                actor.group.position.set(
                    actor.lane,
                    HEIGHT + floorAt(EDGE),
                    plane.position.z + EDGE,
                );
            },
            undefined,
            leave + actor.row * ROW,
        ),
    );

    if (single) {
        timeline.call(
            () => {
                const offset = eye.clone().sub(look);
                stage.follow(() => {
                    look.copy(centre());
                    look.y += 0.87;
                    eye.copy(look).add(offset);
                    back.position.copy(eye);
                });
            },
            undefined,
            leave + 0.01,
        );
    }

    // The dive, with a wider lens and wind for speed.
    const dive = { way: 0 };
    const orbit = { angle: 0, near: 0 };
    const from = new Vector3();
    const relative = new Vector3();
    timeline.call(
        () => {
            from.copy(eye);
            relative.copy(eye).sub(centre());
            back.visible = false;
            up.visible = true;
            stage.teams(roster ? null : undefined);
            stage.phase('Menembus awan');
            stage.sound('wind', landing - fall);
            stage.follow(() => {
                const at = centre();
                const way = dive.way;
                const join = MathUtils.smoothstep(way, 0, 0.34);

                if (single) {
                    // Circles the operator on the way down and on around the pad.
                    const angle = 0.25 + way * 1.05 - orbit.angle;
                    const far =
                        4.7 + 0.8 * Math.sin(way * Math.PI) + orbit.near;
                    eye.set(
                        at.x + Math.sin(angle) * far,
                        at.y + 3.8 - way * 2.1,
                        at.z + Math.cos(angle) * far,
                    );
                    // On the pad the name takes the lower part of the picture.
                    look.set(at.x, at.y + 0.92 - orbit.near * 0.2, at.z);
                    eye.lerpVectors(from.copy(at).add(relative), eye, join);
                } else {
                    const pull = MathUtils.smoothstep(way, 0.35, 1);
                    eye.set(at.x + 5 - way * 5, at.y + 7, at.z + 14);
                    eye.lerpVectors(from.copy(at).add(relative), eye, join);
                    eye.lerp(boardEye, pull);
                    look.copy(at).multiplyScalar(1 - pull);
                }

                up.position.copy(eye);
            });
        },
        undefined,
        fall,
    );
    timeline
        .to(
            dive,
            { way: 1, duration: landing - fall, ease: 'none' },
            fall + 0.01,
        )
        .to(lens, { fov: 55, shake: 0.05, duration: 0.5 }, fall)
        .to(
            lens,
            { roll: single ? 0.22 : 0.1, duration: 0.7, ease: 'sine.inOut' },
            fall,
        )
        .to(
            lens,
            { fov: FOV, roll: 0, shake: 0, duration: 0.55, ease: 'power2.in' },
            landing - 0.55,
        )
        .set(plane, { visible: false }, landing - 0.3)
        .set(up, { visible: false }, landing - 0.1);

    actors.forEach((actor, index) => {
        const { group, flame, jets, name, spot, team } = actor;
        const touch = landing + (single ? 0 : (index / actors.length) * 0.4);
        const tint = factionColor(team.pad.faction);

        const out = leave + actor.row * ROW;
        const { body, chest, head, limbs } = actor;

        // Arched in the air, with the head up to see the ground.
        timeline
            .to(body.position, { x: 0, y: 0, duration: 0.3 }, out)
            .to(chest.rotation, { x: -0.2, y: 0, z: 0, duration: 0.45 }, out)
            .to(head.rotation, { x: -0.5, y: 0, duration: 0.4 }, out)
            .to(chest.rotation, { x: 0.1, duration: 0.4 }, touch - 0.5)
            .to(head.rotation, { x: 0.25, duration: 0.4 }, touch - 0.5);

        for (const { arm, elbow, thigh, calf, foot, side } of limbs) {
            const spread = single ? 1.3 : 1.05;
            timeline
                .to(
                    arm.rotation,
                    {
                        x: -0.35,
                        z: side * spread,
                        duration: 0.42,
                        ease: 'power2.out',
                    },
                    out,
                )
                .to(elbow.rotation, { x: -0.85, duration: 0.42 }, out)
                .to(
                    thigh.rotation,
                    { x: side * 0.16 + 0.12, z: side * 0.22, duration: 0.4 },
                    out,
                )
                .to(calf.rotation, { x: 0.95 - side * 0.2, duration: 0.4 }, out)
                .to(foot.rotation, { x: 0.55, duration: 0.3 }, out)
                // Upright for the jets: arms in, legs under the body.
                .to(
                    arm.rotation,
                    { x: -0.15, z: side * 0.5, duration: 0.4 },
                    touch - 0.48,
                )
                .to(elbow.rotation, { x: -0.5, duration: 0.4 }, touch - 0.48)
                .to(
                    thigh.rotation,
                    { x: -0.18, z: side * 0.06, duration: 0.32 },
                    touch - 0.36,
                )
                .to(calf.rotation, { x: 0.3, duration: 0.32 }, touch - 0.36)
                .to(foot.rotation, { x: 0.25, duration: 0.3 }, touch - 0.36);
        }

        // Down on one knee, a moment to settle, then up.
        const low = { way: 0.12 };
        timeline
            .to(
                low,
                {
                    way: 1,
                    duration: 0.16,
                    ease: 'power2.out',
                    onUpdate: () => kneel(actor, low.way),
                },
                touch,
            )
            .to(
                low,
                {
                    way: 0,
                    duration: single ? 0.85 : 0.6,
                    ease: 'power2.inOut',
                    onUpdate: () => kneel(actor, low.way),
                },
                touch + (single ? 0.62 : 0.34),
            );

        if (single) {
            // Breathing, and a look over the squad.
            timeline
                .to(
                    chest.rotation,
                    { x: 0.055, duration: 0.55, ease: 'sine.inOut' },
                    touch + 1.5,
                )
                .to(
                    head.rotation,
                    { y: 0.5, duration: 0.5, ease: 'sine.inOut' },
                    touch + 1.3,
                );
        }

        if (single) {
            timeline.to(
                group.rotation,
                { y: 0, duration: home - landing, ease: 'sine.inOut' },
                touch,
            );
        }

        if (!stage.lite && picks.length <= 10) {
            const shadow = new Mesh(
                new PlaneGeometry(2.4, 2.4),
                new MeshBasicMaterial({
                    map: puff,
                    color: '#020611',
                    transparent: true,
                    depthWrite: false,
                    opacity: 0,
                }),
            );
            shadow.rotation.x = -Math.PI / 2;
            shadow.position.set(spot.x, 0.54, spot.z);
            cast.add(shadow);
            timeline.to(
                shadow.material,
                { opacity: 0.92, duration: 0.36 },
                touch - 0.36,
            );
            timeline.fromTo(
                shadow.scale,
                { x: 1.6, y: 1.6 },
                { x: spot.scale, y: spot.scale, duration: 0.36 },
                touch - 0.36,
            );
        }

        timeline
            .to(
                group.position,
                {
                    x: actor.air.x,
                    y: HEIGHT - 2.4 + actor.air.y,
                    z: `+=${4.2 + actor.air.z}`,
                    duration: fall - out,
                    ease: 'power1.out',
                },
                out + 0.01,
            )
            .to(
                group.rotation,
                { x: 0.95, duration: fall - out, ease: 'sine.out' },
                out + 0.01,
            )
            .to(group.rotation, { x: 0, duration: 0.5 }, touch - 0.65)
            .to(
                group.rotation,
                {
                    y: single ? 1.12 : 0,
                    duration: touch - fall,
                    ease: 'power1.out',
                },
                fall,
            )
            .to(
                group.position,
                { y: 3.4, duration: touch - fall - 0.35, ease: 'power1.in' },
                fall,
            )
            // The jets catch the operator just above the pad.
            .to(
                group.position,
                { y: 0.5, duration: 0.35, ease: 'power2.out' },
                touch - 0.35,
            )
            .to(
                group.position,
                {
                    x: spot.x,
                    z: spot.z,
                    duration: touch - fall - 0.3,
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
            .set(flame, { visible: false }, touch - 0.35)
            .set(jets, { visible: true }, touch - 0.45)
            .fromTo(
                jets.scale,
                { y: 0.2 },
                { y: 1, duration: 0.2, immediateRender: false },
                touch - 0.45,
            )
            .set(jets, { visible: false }, touch + 0.05);

        if (!roster) {
            timeline
                .call(() => (name.visible = true), undefined, touch)
                .fromTo(
                    name.scale,
                    { x: 3, y: 0.75 },
                    {
                        x: 6,
                        y: 1.5,
                        duration: 0.5,
                        ease: 'power2.out',
                        immediateRender: false,
                    },
                    touch,
                );
        }

        land(
            stage,
            timeline,
            touch,
            team,
            puff,
            picks.length > RUNNERS ? 2 : 7,
        );
        shockwave(
            cast,
            timeline,
            touch,
            [team.pad.x, 0.6, team.pad.z],
            tint,
            6,
        );
        burst(cast, timeline, touch, [spot.x, 0.6, spot.z], {
            colors: [tint, '#ffffff', GOLD],
            // Low and wide, so the operator stays in sight.
            count: single ? (stage.lite ? 20 : 54) : stage.lite ? 5 : 12,
            reach: single ? 9 : 4,
            lift: 4,
            gravity: 9,
            size: single ? 0.075 : 0.07,
            seconds: 0.68,
        });
    });

    // The operators of a wave land close together, so a few sounds stand for all.
    const heard = single ? 1 : Math.min(actors.length, 5);

    for (let i = 0; i < heard; i++) {
        const touch = landing + (i / heard) * (single ? 0 : 0.4);
        timeline
            .call(() => stage.sound('jet'), undefined, touch - 0.45)
            .call(() => stage.sound('thud'), undefined, touch);
    }

    timeline.call(
        () => {
            stage.shot('impact');
            stage.phase('Mendarat');
        },
        undefined,
        landing,
    );
    timeline.call(
        () => stage.shot('land'),
        undefined,
        landing + (single ? 0.58 : 0.66),
    );

    const rise = { way: 0 };
    timeline
        .call(
            () =>
                stage.phase(
                    single
                        ? `Mendarat di ${picks[0].team.name}`
                        : 'Semua mendarat',
                ),
            undefined,
            landing + (single ? 0.58 : 0.66),
        )
        .fromTo(
            lens,
            { shake: single ? 0.19 : 0.14 },
            { shake: 0, duration: 0.5, immediateRender: false },
            landing,
        );

    if (single) {
        timeline.to(
            orbit,
            {
                angle: 1.3,
                near: 2.4,
                duration: home - landing + 0.1,
                ease: 'sine.inOut',
            },
            landing - 0.1,
        );
    }

    // Back to the board, from wherever the landing left the camera.
    const last = new Vector3();
    const seen = new Vector3();
    timeline.call(
        () => {
            last.copy(eye);
            seen.copy(look);
            stage.sound('whoosh');
            clouds.visible = false;
            stage.teams(roster ? null : undefined);
            stage.follow(() => {
                eye.lerpVectors(last, boardEye, rise.way);
                look.copy(seen).multiplyScalar(1 - rise.way);
            });
        },
        undefined,
        home,
    );
    timeline.to(
        rise,
        { way: 1, duration: 0.85, ease: 'power3.inOut' },
        home + 0.01,
    );
    timeline.to({}, { duration: 0.35 }, home + 0.86);
}

function land(
    stage: Stage,
    timeline: gsap.core.Timeline,
    at: number,
    { pad, beam }: Team,
    puff: Texture,
    clouds: number,
) {
    const power = (beam.material as ShaderMaterial).uniforms.power;
    timeline
        .set(beam, { visible: true }, at)
        .fromTo(power, { value: 0 }, { value: 1, duration: 0.15 }, at)
        .to(power, { value: 0.45, duration: 0.25 }, at + 0.2)
        .to(power, { value: 0, duration: 0.9 }, at + 0.5)
        .set(beam, { visible: false }, at + 1.45);

    const count = stage.lite ? Math.min(3, clouds) : clouds;

    for (let i = 0; i < count; i++) {
        const dust = new Sprite(
            new SpriteMaterial({
                map: puff,
                color: '#8fb4c4',
                transparent: true,
                opacity: 0,
                depthWrite: false,
            }),
        );
        const angle = (i / count) * Math.PI * 2;
        dust.position.set(pad.x, 0.8, pad.z);
        stage.cast.add(dust);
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

/** The last seat is filled: sweep across the lit pads. */
export function celebration(
    stage: Stage,
    timeline: gsap.core.Timeline,
    teams: Map<number, Team>,
) {
    const { cast, reach, lite } = stage;
    const colors = ['#f7b33c', '#ffdf99', '#fff8d8'];
    const reveal = { way: 0 };
    timeline.to(reveal, { way: 1, ease: 'sine.inOut', duration: 3.2 }, 0);
    const list = [...teams.values()];
    timeline.call(
        () => {
            stage.shot('complete');
            stage.teams();
            stage.follow(() => {
                const arc = Math.sin(reveal.way * Math.PI);
                const room = Math.min(1, arc * 2);
                // Back and up, so the title has free space above the board.
                stage.eye.copy(stage.boardEye).multiplyScalar(1 + 0.2 * room);
                stage.eye.x += Math.sin(reveal.way * Math.PI * 2) * reach * 0.1;
                stage.look.set(0, 0, 0);
                stage.look.z = -0.1 * stage.boardEye.y * 1.19 * room;
            });
            stage.phase('Semua tim lengkap');
            stage.sound('party');
        },
        undefined,
        0,
    );

    list.forEach(({ pad, beam }, index) => {
        const at = (index / list.length) * 0.9;
        const power = (beam.material as ShaderMaterial).uniforms.power;
        timeline
            .set(beam, { visible: true }, at)
            .fromTo(
                power,
                { value: 0 },
                { value: 1, duration: 0.25, immediateRender: false },
                at,
            )
            .to(power, { value: 0, duration: 1.4 }, at + 0.5)
            .set(beam, { visible: false }, at + 1.95);
        shockwave(
            cast,
            timeline,
            at,
            [pad.x, 0.6, pad.z],
            factionColor(pad.faction),
            5,
        );
    });

    for (const [at, x] of [
        [0.1, -0.75],
        [0.35, 0.75],
        [0.86, -0.94],
    ]) {
        burst(cast, timeline, at, [x * reach, 1, x ? reach * 0.5 : 0], {
            colors,
            count: lite ? 14 : 42,
            reach: reach * 1.1,
            lift: reach * 1.3,
            gravity: reach * 0.75,
            size: Math.min(0.12, reach * 0.006),
            seconds: 3,
            paper: false,
        });
    }

    timeline.to({}, { duration: 3.2 }, 0);
}
