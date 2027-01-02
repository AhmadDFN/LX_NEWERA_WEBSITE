export type Player = { id: number; name: string; pro: boolean };
export type Team = { id: number; name: string; slots: number };
export type Faction = { id: number; name: string; teams: Team[] };
export type Mode = 'balanced' | 'random';
export type Draft = {
    factions: Faction[];
    players: Player[];
    /** Player id to team id. Players without an entry are reserves. */
    seats: Record<number, number>;
    /** Team id to player id. */
    leaders: Record<number, number>;
};
export type Pick = { player: Player; team: Team; candidates: Player[] };
/** Returns a whole number from 0 to 2^32 - 1. */
export type Source = () => number;

export const LIMITS = {
    players: 200,
    name: 40,
    factions: 4,
    teams: 12,
    slots: 20,
};

const RANGE = 2 ** 32;

export const secureSource: Source = () =>
    crypto.getRandomValues(new Uint32Array(1))[0];

/** Even chance for every index: values past the last full block are redrawn. */
export function randomIndex(length: number, source: Source = secureSource) {
    const limit = RANGE - (RANGE % length);
    let value = source();

    while (value >= limit) {
        value = source();
    }

    return value % length;
}

export function shuffle<T>(items: T[], source: Source = secureSource): T[] {
    const result = [...items];

    for (let i = result.length - 1; i > 0; i--) {
        const j = randomIndex(i + 1, source);
        [result[i], result[j]] = [result[j], result[i]];
    }

    return result;
}

export function emptyDraft(): Draft {
    const team = (index: number): Team => ({
        id: index + 1,
        name: `Tim ${String.fromCharCode(65 + index)}`,
        slots: 4,
    });

    return {
        factions: [0, 1].map((faction) => ({
            id: faction + 1,
            name: `Fraksi ${faction + 1}`,
            teams: [0, 1, 2, 3, 4].map((index) => team(faction * 5 + index)),
        })),
        players: [],
        seats: {},
        leaders: {},
    };
}

export const allTeams = (draft: Draft) =>
    draft.factions.flatMap((faction) => faction.teams);

export const capacity = (teams: Team[]) =>
    teams.reduce((sum, team) => sum + team.slots, 0);

export const seated = (draft: Draft, teamId: number) =>
    draft.players.filter((player) => draft.seats[player.id] === teamId);

export const reserves = (draft: Draft) =>
    draft.players.filter((player) => draft.seats[player.id] === undefined);

export const nameKey = (name: string) => name.toLocaleLowerCase('id');

/** One name per line, with an optional ", Pro" or ", Normal" at the end. */
export function parseNames(text: string, forcePro = false) {
    return text
        .split(/\r?\n/)
        .map((line) => {
            const match = line.match(/^(.*?)(?:[,;\t]\s*(pro|normal)\s*)?$/i);
            const name = (match?.[1] ?? line)
                .replace(/\s+/g, ' ')
                .trim()
                .slice(0, LIMITS.name);

            return {
                name,
                pro: forcePro || match?.[2]?.toLowerCase() === 'pro',
            };
        })
        .filter((entry) => entry.name !== '');
}

/** Keeps the items with the lowest share; shares are compared as fractions. */
function lowest<T>(
    items: T[],
    used: (item: T) => number,
    size: (item: T) => number,
) {
    let best: T[] = [];

    for (const item of items) {
        const difference = best.length
            ? used(item) * size(best[0]) - used(best[0]) * size(item)
            : -1;

        if (difference < 0) {
            best = [item];
        } else if (difference === 0) {
            best.push(item);
        }
    }

    return best;
}

/**
 * Draws the next player and seat, or null when players or seats run out.
 * Balanced mode seats Pro players first and spreads them over factions, then
 * teams. Ties between equal factions or teams are drawn too.
 */
export function nextPick(
    draft: Draft,
    mode: Mode,
    targetId: number | null = null,
    source: Source = secureSource,
): Pick | null {
    const pool = reserves(draft);
    const count = (team: Team, proOnly = false) =>
        seated(draft, team.id).filter((player) => !proOnly || player.pro)
            .length;
    const open = allTeams(draft).filter(
        (team) =>
            count(team) < team.slots &&
            (targetId === null || team.id === targetId),
    );

    if (!pool.length || !open.length) {
        return null;
    }

    const pros = pool.filter((player) => player.pro);
    const normals = pool.filter((player) => !player.pro);
    let candidates = pool;

    if (mode === 'balanced') {
        const wantsPro =
            targetId === null || count(open[0], true) === 0 || !normals.length;
        candidates = pros.length && wantsPro ? pros : normals;
    }

    const byPro = mode === 'balanced' && candidates === pros;
    const factions = draft.factions.filter((faction) =>
        faction.teams.some((team) => open.includes(team)),
    );
    const faction = pickOne(
        lowest(
            factions,
            (item) =>
                item.teams.reduce((sum, team) => sum + count(team, byPro), 0),
            (item) => capacity(item.teams),
        ),
        source,
    );
    let teams = lowest(
        faction.teams.filter((team) => open.includes(team)),
        (team) => count(team, byPro),
        (team) => team.slots,
    );

    if (byPro) {
        teams = lowest(
            teams,
            (team) => count(team),
            (team) => team.slots,
        );
    }

    return {
        player: pickOne(candidates, source),
        team: pickOne(teams, source),
        candidates,
    };
}

function pickOne<T>(items: T[], source: Source) {
    return items[randomIndex(items.length, source)];
}

/** Every pick until players or seats run out, in the order they are drawn. */
function drawPicks(
    draft: Draft,
    mode: Mode,
    targetId: number | null,
    source: Source,
): Pick[] {
    const working = { ...draft, seats: { ...draft.seats } };
    const picks: Pick[] = [];
    let pick = nextPick(working, mode, targetId, source);

    while (pick) {
        picks.push(pick);
        working.seats[pick.player.id] = pick.team.id;
        pick = nextPick(working, mode, targetId, source);
    }

    return picks;
}

export const seatPicks = (draft: Draft, picks: Pick[]): Draft => ({
    ...draft,
    seats: {
        ...draft.seats,
        ...Object.fromEntries(
            picks.map(({ player, team }) => [player.id, team.id]),
        ),
    },
});

export const drawAll = (
    draft: Draft,
    mode: Mode,
    targetId: number | null = null,
    source: Source = secureSource,
) => seatPicks(draft, drawPicks(draft, mode, targetId, source));

/**
 * One player for each open team. The wave is taken from a full draw, so a
 * draft played in waves is as fair as one that is drawn at once.
 */
export function nextWave(
    draft: Draft,
    mode: Mode,
    targetId: number | null = null,
    source: Source = secureSource,
): Pick[] {
    const first = new Map<number, Pick>();

    for (const pick of drawPicks(draft, mode, targetId, source)) {
        if (!first.has(pick.team.id)) {
            first.set(pick.team.id, pick);
        }
    }

    return [...first.values()];
}

/** Drops seats and leaders that no longer fit after a team or player change. */
export function tidy(draft: Draft): Draft {
    const seats: Draft['seats'] = {};
    const leaders: Draft['leaders'] = {};

    for (const team of allTeams(draft)) {
        for (const player of seated(draft, team.id).slice(0, team.slots)) {
            seats[player.id] = team.id;

            if (draft.leaders[team.id] === player.id) {
                leaders[team.id] = player.id;
            }
        }
    }

    return { ...draft, seats, leaders };
}

/** Swaps two seats. One of the two may be a reserve. */
export function swapSeats(draft: Draft, first: number, second: number): Draft {
    const seats = { ...draft.seats };
    const [a, b] = [seats[first], seats[second]];

    for (const [id, seat] of [
        [first, b],
        [second, a],
    ]) {
        if (seat === undefined) {
            delete seats[id];
        } else {
            seats[id] = seat;
        }
    }

    return tidy({ ...draft, seats });
}

export function draftText(draft: Draft, showPro: boolean, date: string) {
    const label = (player: Player, leader: boolean) =>
        player.name +
        (leader ? ' (Leader)' : '') +
        (showPro && player.pro ? ' (Pro)' : '');
    const lines = ['LX DRAFT', date];

    for (const faction of draft.factions) {
        lines.push('', faction.name.toUpperCase());

        for (const team of faction.teams) {
            const names = seated(draft, team.id).map((player) =>
                label(player, draft.leaders[team.id] === player.id),
            );
            lines.push(`${team.name}: ${names.join(', ') || '-'}`);
        }
    }

    const rest = reserves(draft);

    if (rest.length) {
        lines.push(
            '',
            `Cadangan: ${rest.map((player) => label(player, false)).join(', ')}`,
        );
    }

    return lines.join('\n');
}

/** Reads a saved draft; anything malformed gives null instead of a broken page. */
export function restoreDraft(json: string | null): Draft | null {
    try {
        const data = JSON.parse(json ?? 'null') as Draft | null;
        const text = (value: unknown) =>
            typeof value === 'string' && value.length <= LIMITS.name;
        const ids = new Set<number>();
        const fresh = (id: unknown) =>
            Number.isSafeInteger(id) &&
            !ids.has(id as number) &&
            ids.add(id as number);

        if (
            !data ||
            !Array.isArray(data.factions) ||
            !data.factions.length ||
            data.factions.length > LIMITS.factions ||
            !Array.isArray(data.players) ||
            data.players.length > LIMITS.players ||
            typeof data.seats !== 'object' ||
            typeof data.leaders !== 'object' ||
            !data.seats ||
            !data.leaders
        ) {
            return null;
        }

        const valid =
            data.factions.every(
                (faction) =>
                    fresh(faction.id) &&
                    text(faction.name) &&
                    faction.teams.length <= LIMITS.teams,
            ) &&
            (ids.clear(), true) &&
            allTeams(data).every(
                (team) =>
                    fresh(team.id) &&
                    text(team.name) &&
                    Number.isInteger(team.slots) &&
                    team.slots >= 1 &&
                    team.slots <= LIMITS.slots,
            ) &&
            (ids.clear(), true) &&
            data.players.every(
                (player) =>
                    fresh(player.id) &&
                    text(player.name) &&
                    typeof player.pro === 'boolean',
            );

        return valid ? tidy(data) : null;
    } catch {
        return null;
    }
}
