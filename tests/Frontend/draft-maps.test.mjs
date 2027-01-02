import assert from 'node:assert/strict';
import test from 'node:test';
import { randomIndex } from '../../resources/js/lib/draft.ts';
import {
    MAP_POOLS,
    availableMaps,
    clearMapDraw,
    drawMaps,
    emptyMapDraw,
    loadMapDraw,
    mapSummary,
    saveMapDraw,
} from '../../resources/js/lib/draftMaps.ts';

const first = () => 0;
test('23 approved map names belong to their respective pools', () => {
    assert.deepEqual(
        Object.values(MAP_POOLS).map((pool) => pool.length),
        [14, 3, 6],
    );
    assert.equal(new Set(Object.values(MAP_POOLS).flat()).size, 23);

    for (const [mode, pool] of Object.entries(MAP_POOLS)) {
        for (const series of [1, 2, 3, 4]) {
            const draw = drawMaps(
                emptyMapDraw(mode, series),
                'all',
                randomIndex,
            );
            assert.equal(draw.picks.length, series > pool.length ? 0 : series);
            assert.equal(new Set(draw.picks).size, draw.picks.length);
            assert.ok(draw.picks.every((map) => pool.includes(map)));
            assert.equal(
                mapSummary(draw)[0].includes('game tetap'),
                series % 2 === 0,
            );
        }
    }
});

test('one then all skips exclusions and draws only remaining slots', () => {
    const draw = {
        ...emptyMapDraw('operation', 4),
        excluded: ['Zero Dam', 'Space City'],
    };
    const partial = drawMaps(draw, 'one', first);
    assert.deepEqual(draw.picks, []);
    assert.deepEqual(partial.picks, ['Layali Grove']);
    assert.deepEqual(availableMaps(partial), [
        'Brakkesh',
        'Tide Prison',
        'AZ3',
    ]);
    const result = drawMaps(partial, 'all', first);
    assert.deepEqual(mapSummary(result), [
        'Operation · BO4 (4 game tetap)',
        '1. Layali Grove',
        '2. Brakkesh',
        '3. Tide Prison',
        '4. AZ3',
    ]);
    assert.equal(drawMaps(result, 'one', first), result);
});

test('insufficient maps block even the first draw', () => {
    const draw = { ...emptyMapDraw('detonation', 3), excluded: ['Transit'] };
    assert.equal(drawMaps(draw, 'one', first), draw);
    assert.equal(drawMaps(draw, 'all', first), draw);
});

test('reroll restarts the whole series and archives the previous picks', () => {
    const draw = drawMaps(emptyMapDraw('detonation', 2), 'all', first);
    const result = drawMaps(draw, 'reroll', (n) => n - 1);
    assert.deepEqual(result.history, [['Power Station', 'Shariq Manor']]);
    assert.deepEqual(result.picks, ['Transit', 'Shariq Manor']);
    assert.deepEqual(draw.history, []);
});

test('local restore rejects malformed, inconsistent and out-of-pool draws', (t) => {
    const descriptor = Object.getOwnPropertyDescriptor(
        globalThis,
        'localStorage',
    );
    t.after(() => {
        if (descriptor) {
            Object.defineProperty(globalThis, 'localStorage', descriptor);
        } else {
            delete globalThis.localStorage;
        }
    });
    const storage = new Map();
    Object.defineProperty(globalThis, 'localStorage', {
        configurable: true,
        value: {
            getItem: (key) => storage.get(key) ?? null,
            setItem: (key, value) => storage.set(key, value),
            removeItem: (key) => storage.delete(key),
        },
    });
    const draw = drawMaps(
        drawMaps(emptyMapDraw('detonation', 2), 'all', first),
        'reroll',
        first,
    );
    assert.ok(saveMapDraw(draw));
    assert.deepEqual(loadMapDraw(), draw);
    const [key] = storage.keys();

    for (const change of [
        { mode: 'constructor' },
        { series: 5 },
        { series: '2' },
        { picks: ['Zero Dam'] },
        { picks: ['Transit', 'Transit'] },
        { excluded: ['Power Station'] },
        { history: [['Transit', 'Transit']] },
        { picks: null },
        { excluded: ['Transit', 'Transit'] },
    ]) {
        storage.set(key, JSON.stringify({ ...draw, ...change }));
        assert.deepEqual(loadMapDraw(), emptyMapDraw());
    }

    storage.set(key, '{');
    assert.deepEqual(loadMapDraw(), emptyMapDraw());
    assert.ok(clearMapDraw());
    assert.equal(storage.size, 0);
    Object.defineProperty(globalThis, 'localStorage', {
        get() {
            throw new Error('blocked');
        },
    });
    assert.deepEqual(loadMapDraw(), emptyMapDraw());
    assert.equal(saveMapDraw(draw), false);
    assert.equal(clearMapDraw(), false);
});
