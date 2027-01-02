import assert from 'node:assert/strict';
import test from 'node:test';
import { footAt, LEG, reach, steps } from '../../resources/js/lib/drop/gait.ts';

test('the leg puts the ankle where it is asked', () => {
    for (const [up, ahead] of [
        [-0.7, 0.3],
        [-0.72, -0.34],
        [-0.42, 0.28],
        [-0.4, -0.36],
    ]) {
        const { thigh, knee } = reach(up, ahead);
        const y =
            -LEG.thigh * Math.cos(thigh) - LEG.shin * Math.cos(thigh + knee);
        const z =
            -LEG.thigh * Math.sin(thigh) - LEG.shin * Math.sin(thigh + knee);
        assert.ok(Math.hypot(y - up, z - ahead) < 1e-6);
        assert.ok(knee >= 0, 'a knee never bends forward');
    }

    assert.ok(Object.values(reach(-3, 0)).every(Number.isFinite));
});

test('a planted foot stays on its print until the heel lifts', () => {
    for (const distance of [3.48, 4.2]) {
        const prints = steps(distance);
        assert.ok(prints.at(-1) < distance);

        for (const first of [true, false]) {
            const seen = new Set();
            let before;

            for (let way = 0; way <= distance; way += 0.01) {
                const foot = footAt(way, prints, first);

                if (foot.planted) {
                    const print = [0, ...prints].find(
                        (at) =>
                            foot.ahead >= at - 1e-9 && foot.ahead <= at + 0.061,
                    );
                    assert.notEqual(print, undefined);
                    seen.add(print);
                }

                assert.ok(foot.up >= LEG.ankle - 1e-9);
                assert.ok(!before || foot.ahead >= before.ahead - 0.03);
                assert.ok(!before || Math.abs(foot.up - before.up) < 0.05);
                before = foot;
            }

            assert.ok(seen.size >= 2);
        }
    }
});
