import assert from 'node:assert/strict';
import test from 'node:test';
import {
    allTeams, draftText, drawAll, emptyDraft, nextPick, nextWave, parseNames, randomIndex,
    reserves, restoreDraft, seated, seatPicks, swapSeats, tidy,
} from '../../resources/js/lib/draft.ts';
import { padColumns, padLayout } from '../../resources/js/lib/drop/layout.ts';

const withPlayers = (total, pros) => ({
    ...emptyDraft(),
    players: Array.from({ length: total }, (_, i) => ({ id: i + 1, name: `Contoh ${i + 1}`, pro: i < pros })),
});
const factionCount = (draft, test = () => true) =>
    draft.factions.map((f) => f.teams.flatMap((t) => seated(draft, t.id)).filter(test).length);
const spread = (values) => Math.max(...values) - Math.min(...values);

// Chi-square for equal chances; the bound is the 1-in-a-million tail.
function assertEven(counts, bound) {
    const expected = counts.reduce((a, b) => a + b, 0) / counts.length;
    const chi = counts.reduce((sum, n) => sum + (n - expected) ** 2 / expected, 0);
    assert.ok(chi < bound, `chi-square ${chi} for ${counts}`);
}

test('random index redraws the uneven tail', () => {
    const values = [2 ** 32 - 1, 7];
    assert.equal(randomIndex(10, () => values.shift()), 7);
    assert.equal(values.length, 0);
});

test('every waiting player has the same chance in full random', () => {
    const draft = withPlayers(10, 3);
    const counts = Array(10).fill(0);

    for (let i = 0; i < 20000; i++) {
        counts[nextPick(draft, 'random').player.id - 1]++;
    }

    assertEven(counts, 45);
});

test('a player lands in every team equally often in both modes', () => {
    for (const mode of ['random', 'balanced']) {
        const counts = Array(10).fill(0);

        for (let i = 0; i < 1500; i++) {
            counts[drawAll(withPlayers(19, 6), mode).seats[1] - 1]++;
        }

        assertEven(counts, 45);
    }
});

test('balanced spreads Pro players over factions, then teams', () => {
    for (let pros = 0; pros <= 40; pros++) {
        for (const total of [pros, 19, 40, 47]) {
            if (total < pros) {
                continue;
            }

            const draft = drawAll(withPlayers(total, pros), 'balanced');
            const perTeam = allTeams(draft).map((t) => seated(draft, t.id).filter((p) => p.pro).length);
            assert.ok(spread(factionCount(draft, (p) => p.pro)) <= 1, `${pros}/${total}`);
            assert.ok(spread(perTeam) <= 1, `${pros}/${total}: ${perTeam}`);
            assert.ok(spread(factionCount(draft)) <= 1);
            assert.ok(allTeams(draft).every((t) => seated(draft, t.id).length <= t.slots));
            assert.equal(reserves(draft).length, Math.max(0, total - 40));
        }
    }
});

test('balanced shows only the players that can be drawn', () => {
    const draft = withPlayers(8, 2);
    assert.ok(nextPick(draft, 'balanced').candidates.every((p) => p.pro));
    draft.seats = { 1: 1, 2: 6 };
    assert.ok(nextPick(draft, 'balanced').candidates.every((p) => !p.pro));
});

test('a chosen team is filled alone and stops when full', () => {
    const draft = drawAll(withPlayers(12, 4), 'balanced', 3);
    assert.equal(seated(draft, 3).length, 4);
    assert.equal(seated(draft, 3).filter((p) => p.pro).length, 1);
    assert.equal(reserves(draft).length, 8);
    assert.equal(nextPick(draft, 'balanced', 3), null);
});

test('uneven team sizes are filled by share', () => {
    const draft = withPlayers(12, 0);
    draft.factions = [
        { id: 1, name: 'A', teams: [{ id: 1, name: 'A1', slots: 8 }] },
        { id: 2, name: 'B', teams: [{ id: 2, name: 'B1', slots: 4 }, ] },
    ];
    const done = drawAll(draft, 'random');
    assert.deepEqual([seated(done, 1).length, seated(done, 2).length], [8, 4]);
});

test('no team or no player gives no pick', () => {
    assert.equal(nextPick(emptyDraft(), 'random'), null);
    const none = { ...withPlayers(3, 0), factions: [{ id: 1, name: 'A', teams: [] }] };
    assert.equal(nextPick(none, 'balanced'), null);
});

test('names keep commas that are not a tier', () => {
    assert.deepEqual(parseNames(' ipay , Pro\n\nXtreme\r\nA, B\nC,normal\n, Pro'), [
        { name: 'ipay', pro: true }, { name: 'Xtreme', pro: false },
        { name: 'A, B', pro: false }, { name: 'C', pro: false },
    ]);
    assert.equal(parseNames('A', true)[0].pro, true);
});

test('shrinking a team returns the extra players and their crown', () => {
    const draft = withPlayers(4, 0);
    draft.seats = { 1: 1, 2: 1, 3: 1, 4: 1 };
    draft.leaders = { 1: 4 };
    draft.factions[0].teams[0].slots = 2;
    const next = tidy(draft);
    assert.deepEqual(next.seats, { 1: 1, 2: 1 });
    assert.deepEqual(next.leaders, {});
});

test('swapping works between teams and with a reserve', () => {
    const draft = { ...withPlayers(3, 0), seats: { 1: 1, 2: 6 }, leaders: { 1: 1 } };
    const teams = swapSeats(draft, 1, 2);
    assert.deepEqual(teams.seats, { 1: 6, 2: 1 });
    assert.deepEqual(teams.leaders, {});
    assert.deepEqual(swapSeats(draft, 1, 3).seats, { 2: 6, 3: 1 });
});

test('saved drafts survive a round trip and broken ones are ignored', () => {
    const draft = drawAll(withPlayers(19, 6), 'balanced');
    assert.deepEqual(restoreDraft(JSON.stringify(draft)), draft);
    const twice = structuredClone(draft);
    twice.players[1].id = 1;

    for (const bad of [null, '', '{', '[]', '{"factions":[]}', JSON.stringify(twice),
        JSON.stringify({ ...draft, players: 'x' }), JSON.stringify({ ...draft, seats: null })]) {
        assert.equal(restoreDraft(bad), null);
    }
});

test('copied text lists leaders, Pro marks on request, and reserves', () => {
    const draft = { ...withPlayers(3, 1), seats: { 1: 1, 2: 1 }, leaders: { 1: 1 } };
    const text = draftText(draft, true, '2 Januari 2027');
    assert.match(text, /Tim A: Contoh 1 \(Leader\) \(Pro\), Contoh 2/);
    assert.match(text, /Cadangan: Contoh 3/);
    assert.doesNotMatch(draftText(draft, false, ''), /\(Pro\)/);
});

test('a wave holds one player for each open team and never repeats a name', () => {
    for (const [total, pros] of [[40, 10], [19, 6], [55, 23], [3, 1]]) {
        let draft = withPlayers(total, pros);
        let waves = 0;

        for (let wave = nextWave(draft, 'balanced'); wave.length; wave = nextWave(draft, 'balanced')) {
            assert.equal(new Set(wave.map((p) => p.team.id)).size, wave.length);
            assert.equal(new Set(wave.map((p) => p.player.id)).size, wave.length);
            draft = seatPicks(draft, wave);
            waves++;
            assert.ok(spread(factionCount(draft, (p) => p.pro)) <= 1);
        }

        assert.equal(Object.keys(draft.seats).length, Math.min(total, 40));
        assert.ok(allTeams(draft).every((t) => seated(draft, t.id).length <= t.slots));
        assert.ok(allTeams(draft).every((t) => Math.abs(seated(draft, t.id).filter((p) => p.pro).length - pros / 10) < 1));
        assert.equal(waves, Math.ceil(Math.min(total, 40) / 10));
    }
});

test('waves give every player the same chance in full random mode', () => {
    const counts = Array(12).fill(0);
    const draft = { ...withPlayers(12, 4), factions: [{ id: 1, name: 'F', teams: [{ id: 1, name: 'A', slots: 2 }, { id: 2, name: 'B', slots: 3 }] }] };

    for (let i = 0; i < 6000; i++) {
        const first = seatPicks(draft, nextWave(draft, 'random'));
        const second = seatPicks(first, nextWave(first, 'random'));
        Object.keys(second.seats).forEach((id) => counts[id - 1]++);
    }

    assertEven(counts, 60);
});

test('a wave respects the chosen team', () => {
    const wave = nextWave(withPlayers(12, 2), 'balanced', 4);
    assert.deepEqual(wave.map((p) => p.team.id), [4]);
});

test('landing pads never overlap, for the default and the largest draft', () => {
    const large = { ...emptyDraft(), factions: [1, 2, 3, 4].map((f) => ({ id: f, name: `F${f}`, teams: Array.from({ length: 12 }, (_, i) => ({ id: f * 100 + i, name: 'T', slots: 20 })) })) };

    for (const draft of [emptyDraft(), large]) {
        for (const columns of [3, 6]) {
            const pads = padLayout(draft, columns);
            assert.equal(pads.length, allTeams(draft).length);
            pads.forEach((a, i) => pads.slice(i + 1).forEach((b) => assert.ok(Math.hypot(a.x - b.x, a.z - b.z) >= 7)));
        }
    }

    assert.deepEqual(padLayout({ ...emptyDraft(), factions: [] }, 3), []);
    assert.equal(padColumns(emptyDraft(), 0.8), 3);
    assert.equal(padColumns(emptyDraft(), 1.6), 5);
    assert.ok(padColumns(large, 0.8) > 3);
});
