/**
 * Leg maths for the operator, in metres. Heights go up and depths go forward.
 * A planted foot keeps its place on the floor while the body passes over it.
 */
export const LEG = { thigh: 0.424, shin: 0.436, hip: 0.942, ankle: 0.082 };

const clamp = (value: number, low: number, high: number) =>
    Math.min(high, Math.max(low, value));
const smooth = (value: number, low = 0, high = 1) => {
    const way = clamp((value - low) / (high - low), 0, 1);

    return way * way * (3 - 2 * way);
};

/** Turns of hip and knee that bring the ankle `up` and `ahead` of the hip. */
export function reach(up: number, ahead: number) {
    const { thigh: a, shin: b } = LEG;
    const far = clamp(Math.hypot(up, ahead), 0.2, a + b - 0.002);
    const swing = Math.atan2(-ahead, -up);
    const bend = (one: number, two: number, across: number) =>
        Math.acos(
            clamp(
                (one * one + two * two - across * across) / (2 * one * two),
                -1,
                1,
            ),
        );

    return { thigh: swing - bend(a, far, b), knee: Math.PI - bend(a, b, far) };
}

export type Foot = {
    /** Of the ankle, from the spot where the run starts. */
    ahead: number;
    up: number;
    /** Positive lifts the heel. */
    pitch: number;
    planted: boolean;
};

/** Steps that end on the last bit of floor before the jump. */
export function steps(distance: number, length = 0.87) {
    const count = Math.max(2, Math.round(distance / length));
    const each = (distance - 0.06) / count;

    return Array.from({ length: count }, (_, index) => (index + 1) * each);
}

/**
 * Where one foot is when the body has come `way` far. The feet take turns,
 * and `first` tells whether this one makes the first step.
 */
export function footAt(way: number, prints: number[], first: boolean): Foot {
    const each = prints[0];
    const hold = each * 0.4;
    // The heel comes up before the foot leaves.
    const roll = (past: number) => smooth(past, hold * 0.35, hold * 1.1);
    let from = 0;

    for (let index = first ? 0 : 1; index < prints.length; index += 2) {
        const to = prints[index];
        const lift = index < 2 && first ? 0 : from + hold;
        const land = to - hold;

        if (way < lift) {
            break;
        }

        if (way < land) {
            const part = (way - lift) / (land - lift);
            const rolled = lift ? roll(hold) : 0;
            const start = from + 0.06 * rolled;

            return {
                ahead: start + (to - start) * smooth(part),
                up:
                    LEG.ankle +
                    0.085 * rolled * (1 - part) +
                    0.2 * Math.sin(Math.PI * part),
                pitch:
                    0.85 * rolled * (1 - part) -
                    0.22 * Math.sin(Math.PI * part),
                planted: false,
            };
        }

        from = to;
    }

    const rolled = way > 0 ? roll(way - from) : 0;

    return {
        ahead: from + 0.06 * rolled,
        up: LEG.ankle + 0.085 * rolled,
        pitch: 0.85 * rolled,
        planted: true,
    };
}
