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
import { seatSpot } from './layout';
import type { Pad } from './layout';
import { factionColor, GOLD } from './stage';
import type { Stage } from './stage';
import { label, operator } from './world';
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
    const actors = picks.flatMap((pick, index) => {
        const team = teams.get(pick.team.id);

        if (!team) {
            return [];
        }

        const order = placed.get(pick.team.id) ?? 0;
        placed.set(pick.team.id, order + 1);
        const actor = operator(
            factionColor(team.pad.faction),
            !stage.lite && (index === 0 || picks.length <= 10),
        );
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
                // Two rows, so a wave leaves the ramp as a group.
                start: new Vector3(
                    ((index % 5) - (Math.min(picks.length, 5) - 1) / 2) * 0.86,
                    -1.45 - Math.floor(index / 5) * 0.35,
                    7.7 + Math.floor(index / 5) * 1.6,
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

    const behind = 1.05;
    const leave = 3.05;
    const fall = leave + 0.5;
    const landing = fall + (single ? 1.94 : 1.68);
    const home = landing + (single ? 1.85 : 1.35);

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

    // Behind the plane: red lamp, ramp, green lamp, jump.
    const ride = { way: 0, stride: 0 };
    const lead = actors[0];
    const torso = lead?.body.getObjectByName('chest');
    const elbows = ['L', 'R'].map((s) =>
        lead?.body.getObjectByName('elbow' + s),
    );
    let onboard = true;
    timeline.to(
        ride,
        { stride: 1, duration: 0.79, ease: 'none' },
        leave - 0.79,
    );
    timeline.call(
        () => {
            sunset.visible = false;
            stage.shot('bay');
            stage.phase('Membuka palka');
            stage.sound('ready');
            lens.shake = 0.035;
            lens.roll = 0;
            stage.follow(() => {
                const sway = ride.way;

                if (onboard && lead) {
                    const t = ride.stride;
                    // Two strides. The recovering leg folds while the other pushes off.
                    const phase = t * Math.PI * 4;
                    const run = MathUtils.smoothstep(t, 0, 0.14);
                    const brace = MathUtils.smoothstep(t, 0.8, 1);
                    const swing = Math.sin(phase) * run;

                    for (const { side, arm, thigh, calf } of lead.limbs) {
                        const lift = Math.max(0, side * Math.cos(phase));
                        thigh.rotation.x =
                            -0.12 - side * swing * 0.72 - 0.44 * brace;
                        calf.rotation.x =
                            0.24 + 0.94 * lift * run + 0.46 * brace;
                        arm.rotation.x = side * swing * 0.74 + 0.32 * brace;
                        arm.rotation.z = side * (0.12 + 0.18 * brace);
                    }

                    if (torso) {
                        torso.rotation.x = 0.11 + 0.2 * run + 0.15 * brace;
                        torso.rotation.y = swing * 0.24;
                    }

                    for (const elbow of elbows) {
                        if (elbow) {
                            elbow.rotation.x = -0.48 - 0.59 * run;
                        }
                    }

                    lead.flame.visible = false;
                    lead.group.visible = true;
                    lead.group.position.set(
                        0.055 * swing,
                        HEIGHT -
                            1.01 -
                            Math.max(0, t * 3.48 - 0.65) * 0.265 +
                            0.075 * swing * swing -
                            0.12 * brace,
                        plane.position.z + 4.2 + 3.48 * t,
                    );
                }

                const side = radar ? -1 : 1;
                eye.set(
                    side * (6.5 - 5.93 * sway),
                    HEIGHT + 3.1 - 3.23 * sway,
                    plane.position.z + 18 - 8.55 * sway + ride.stride * 2.3,
                );
                look.set(
                    0,
                    HEIGHT - 0.12 - ride.stride * 0.56,
                    plane.position.z + 4.5 + ride.stride * 3.1,
                );
                back.position.copy(eye);
            });
        },
        undefined,
        behind,
    );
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
            leave - 0.78,
        );
    timeline.call(() => stage.sound('ramp'), undefined, behind + 0.2);
    gusts.forEach((gust, index) => {
        const { run, power } = (gust.material as ShaderMaterial).uniforms;
        const from = index ? fall : 0;
        timeline
            .to(run, { value: 400, duration: landing, ease: 'none' }, from)
            .to(power, { value: index ? 0.5 : 0.32, duration: 0.3 }, from);
    });

    timeline.call(
        () => {
            onboard = false;
            const offset = eye.clone().sub(look);
            stage.follow(() => {
                const target = centre();
                look.copy(target);
                look.y += 0.87;
                eye.copy(look).add(offset);
                back.position.copy(eye);
            });

            for (const actor of actors) {
                actor.flame.visible = true;
                actor.group.visible = true;
                actor.group.position.copy(actor.start).add(plane.position);

                if (actor === lead) {
                    actor.group.position.set(
                        0,
                        HEIGHT - 1.88,
                        plane.position.z + 7.68,
                    );
                }
            }
        },
        undefined,
        leave,
    );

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
                    look.set(at.x, at.y + 0.92, at.z);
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

        const spine = actor.body.getObjectByName('chest');

        if (spine) {
            timeline
                .to(
                    spine.rotation,
                    { x: 0.26, y: -0.14, z: 0.1, duration: 0.48 },
                    leave,
                )
                .to(
                    spine.rotation,
                    { x: 0.08, y: 0, z: 0, duration: 0.36 },
                    touch - 0.42,
                )
                .to(spine.rotation, { x: 0.72, duration: 0.14 }, touch)
                .to(spine.rotation, { x: 0.07, duration: 0.58 }, touch + 0.14);

            for (const suffix of ['L', 'R']) {
                const elbow = actor.body.getObjectByName('elbow' + suffix)!;
                timeline
                    .to(elbow.rotation, { x: -0.72, duration: 0.45 }, leave)
                    .to(elbow.rotation, { x: -0.25, duration: 0.42 }, touch);
            }
        }

        // Spread on exit, draw in to brake, absorb contact with both knees.
        for (const { arm, thigh, calf, side } of actor.limbs) {
            const spread = single ? 1.36 : 0.38;
            timeline
                .to(
                    arm.rotation,
                    { z: side * spread, x: -0.28, duration: 0.39 },
                    leave,
                )
                .to(
                    arm.rotation,
                    { z: side * 0.25, x: -0.48, duration: 0.38 },
                    touch - 0.45,
                )
                .to(
                    arm.rotation,
                    { z: side * 0.12, x: 0, duration: 0.42 },
                    touch + 0.12,
                )
                .to(
                    thigh.rotation,
                    { x: side * 0.44 - 0.32, duration: 0.32 },
                    leave,
                )
                .to(
                    calf.rotation,
                    { x: 0.82 - side * 0.21, duration: 0.32 },
                    leave,
                )
                .to(thigh.rotation, { x: 0, duration: 0.24 }, touch - 0.28)
                .to(calf.rotation, { x: 0, duration: 0.24 }, touch - 0.28)
                .to(
                    thigh.rotation,
                    { x: -0.92, z: side * 0.15, duration: 0.12 },
                    touch,
                )
                .to(calf.rotation, { x: 1.84, duration: 0.12 }, touch)
                .to(
                    [thigh.rotation, calf.rotation],
                    { x: 0, z: 0, duration: 0.54, ease: 'sine.inOut' },
                    touch + 0.12,
                );
        }

        if (single) {
            timeline.to(
                group.rotation,
                { y: 0, duration: home - landing, ease: 'sine.inOut' },
                touch,
            );
        }

        timeline
            .to(actor.body.position, { y: -0.34, duration: 0.12 }, touch)
            .to(
                actor.body.position,
                { y: 0, duration: 0.54, ease: 'sine.inOut' },
                touch + 0.12,
            );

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
                    y: HEIGHT - 2.4,
                    z: '+=4',
                    duration: fall - leave,
                    ease: 'power1.out',
                },
                leave + 0.01,
            )
            .to(
                group.rotation,
                { x: 0.65, duration: fall - leave, ease: 'sine.out' },
                leave + 0.01,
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

        land(stage, timeline, touch, team, puff);
        shockwave(
            cast,
            timeline,
            touch,
            [team.pad.x, 0.6, team.pad.z],
            tint,
            6,
        );
        burst(cast, timeline, touch, [spot.x, 0.7, spot.z], {
            colors: [tint, '#ffffff', GOLD],
            count: single ? (stage.lite ? 24 : 76) : stage.lite ? 5 : 12,
            reach: single ? 3.9 : 2.5,
            lift: 11,
            gravity: 16,
            size: single ? 0.12 : 0.1,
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
        landing + (single ? 0.46 : 0.66),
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
            landing + (single ? 0.46 : 0.66),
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
) {
    const power = (beam.material as ShaderMaterial).uniforms.power;
    timeline
        .set(beam, { visible: true }, at)
        .fromTo(power, { value: 0 }, { value: 1, duration: 0.15 }, at)
        .to(power, { value: 0.45, duration: 0.25 }, at + 0.2)
        .to(power, { value: 0, duration: 0.9 }, at + 0.5)
        .set(beam, { visible: false }, at + 1.45);

    for (let i = 0; i < (stage.lite ? 3 : 7); i++) {
        const dust = new Sprite(
            new SpriteMaterial({
                map: puff,
                color: '#8fb4c4',
                transparent: true,
                opacity: 0,
                depthWrite: false,
            }),
        );
        const angle = (i / 7) * Math.PI * 2;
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
