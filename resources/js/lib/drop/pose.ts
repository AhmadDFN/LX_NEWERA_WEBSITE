import { MathUtils } from 'three';
import type { Object3D } from 'three';
import { footAt, LEG, reach } from './gait';

export type Limb = {
    side: number;
    arm: Object3D;
    elbow: Object3D;
    thigh: Object3D;
    calf: Object3D;
    foot: Object3D;
};
export type Body = {
    body: Object3D;
    chest: Object3D;
    head: Object3D;
    limbs: Limb[];
};

const { lerp, smoothstep } = MathUtils;

/** Bends one leg so its ankle is at a height and depth under the operator. */
function plant(
    limb: Limb,
    hip: number,
    { up, ahead, pitch }: { up: number; ahead: number; pitch: number },
) {
    const { thigh, knee } = reach(up - hip, ahead);
    limb.thigh.rotation.x = thigh;
    limb.calf.rotation.x = knee;
    // The sole keeps its own angle to the floor.
    limb.foot.rotation.x = pitch - thigh - knee;
}

/**
 * The run to the edge. `way` is the distance covered and `floor` gives the
 * height of the floor at a distance. Returns the height of the operator.
 */
export function run(
    { body, chest, head, limbs }: Body,
    way: number,
    distance: number,
    prints: number[],
    floor: (way: number) => number,
) {
    const go = smoothstep(way, 0, 0.45);
    const brace = smoothstep(way, distance - 0.75, distance);
    const each = prints[0];
    // Lowest halfway each step, highest when both feet are in the air.
    const bounce = Math.cos((way / each) * Math.PI * 2);
    const drop = 0.1 * go + 0.022 * bounce * go + 0.05 * brace;
    const here = floor(way);
    body.position.y = -drop;
    body.position.x = 0.022 * go * Math.sin((way / each) * Math.PI);

    for (const limb of limbs) {
        const foot = footAt(way, prints, limb.side > 0);
        plant(limb, LEG.hip - drop, {
            ahead: foot.ahead - way,
            up: foot.up + floor(foot.ahead) - here,
            pitch: foot.pitch,
        });
    }

    // Each arm goes with the other leg.
    const [left, right] = limbs.map((limb) => limb.thigh.rotation.x);
    const lean = (right - left) * go;
    limbs.forEach(({ side, arm, elbow }) => {
        arm.rotation.x = lerp(-side * lean * 0.62, 0.55, brace);
        arm.rotation.z = side * (0.13 + 0.16 * brace);
        elbow.rotation.x = lerp(-0.3, -1.45, go) + 0.75 * brace;
    });
    chest.rotation.set(
        0.06 + 0.2 * go + 0.2 * brace,
        lean * 0.16,
        body.position.x * 1.6,
    );
    head.rotation.set(-0.16 * go - 0.16 * brace, -lean * 0.12, 0);

    return here;
}

/** Standing at 0, down on one knee with a fist to the floor at 1. */
export function kneel({ body, chest, head, limbs }: Body, low: number) {
    const drop = 0.385 * low;
    body.position.set(0, -drop, 0);

    for (const limb of limbs) {
        const back = limb.side > 0;
        plant(limb, LEG.hip - drop, {
            ahead: (back ? -0.36 : 0.27) * low,
            up: LEG.ankle + (back ? 0.03 * low : 0),
            pitch: back ? 1.05 * low : 0,
        });
        limb.thigh.rotation.z = limb.side * (0.05 + 0.1 * low);
        limb.arm.rotation.x = lerp(-0.04, back ? -0.02 : -0.5, low);
        limb.arm.rotation.z = limb.side * lerp(0.13, back ? 0.1 : 0.34, low);
        limb.elbow.rotation.x = lerp(-0.22, back ? -0.12 : -1.1, low);
    }

    chest.rotation.set(0.02 + 0.72 * low, -0.16 * low, 0);
    head.rotation.set(-0.28 * low, 0, 0);
}
