// Public labels from 2026_12_31_000001_seed_scrim_map_pools.
export const MAP_POOLS = {
    warfare: [
        'Ascension',
        'Cracked',
        'Threshold',
        'Trench Lines',
        'Trainwreck',
        'Cyclone',
        'Fault',
        'Aftershock',
        'Zenith Port',
        'The Mog',
        'Coliseum',
        'Monument',
        'Knife Edge',
        'Shafted',
    ],
    detonation: ['Power Station', 'Shariq Manor', 'Transit'],
    operation: [
        'Zero Dam',
        'Layali Grove',
        'Space City',
        'Brakkesh',
        'Tide Prison',
        'AZ3',
    ],
} as const;

export type MapMode = keyof typeof MAP_POOLS;
export type MapName = (typeof MAP_POOLS)[MapMode][number];
export type MapSeries = 1 | 2 | 3 | 4;
export type MapDraw = {
    mode: MapMode;
    series: MapSeries;
    excluded: MapName[];
    picks: MapName[];
    history: MapName[][];
};

export function emptyMapDraw(
    mode: MapMode = 'warfare',
    series: MapSeries = 1,
): MapDraw {
    return { mode, series, excluded: [], picks: [], history: [] };
}

export function availableMaps(draw: MapDraw): MapName[] {
    return MAP_POOLS[draw.mode].filter(
        (map) => !draw.excluded.includes(map) && !draw.picks.includes(map),
    );
}

export function drawMaps(
    draw: MapDraw,
    action: 'one' | 'all' | 'reroll',
    randomIndex: (length: number) => number,
): MapDraw {
    const restart = action === 'reroll';

    if (restart && !draw.picks.length) {
        return draw;
    }

    const picks = restart ? [] : [...draw.picks];
    const pool = availableMaps({ ...draw, picks });
    const remaining = draw.series - picks.length;

    if (remaining <= 0 || pool.length < remaining) {
        return draw;
    }

    const count = action === 'one' ? 1 : remaining;

    for (let i = 0; i < count; i++) {
        const [map] = pool.splice(randomIndex(pool.length), 1);
        picks.push(map);
    }

    return {
        ...draw,
        picks,
        history: restart ? [...draw.history, [...draw.picks]] : draw.history,
    };
}

export function mapSummary({ mode, series, picks }: MapDraw): string[] {
    const title = mode[0].toUpperCase() + mode.slice(1);
    const fixed = series === 2 || series === 4 ? ` (${series} game tetap)` : '';

    return [
        `${title} · BO${series}${fixed}`,
        ...picks.map((map, i) => `${i + 1}. ${map}`),
    ];
}

const STORAGE_KEY = 'lx-draft-maps-v1';

function restore(value: unknown): MapDraw | null {
    if (!value || typeof value !== 'object') {
        return null;
    }

    const { mode, series, excluded, picks, history } =
        value as Partial<MapDraw>;

    if (
        typeof mode !== 'string' ||
        !Object.hasOwn(MAP_POOLS, mode) ||
        !series ||
        ![1, 2, 3, 4].includes(series)
    ) {
        return null;
    }

    const pool: readonly MapName[] = MAP_POOLS[mode];
    const valid = (maps: unknown, limit: number): maps is MapName[] =>
        Array.isArray(maps) &&
        maps.length <= limit &&
        new Set(maps).size === maps.length &&
        maps.every((map) => pool.includes(map));

    if (!valid(excluded, pool.length)) {
        return null;
    }

    const validPicks = (maps: unknown): maps is MapName[] =>
        valid(maps, series) && maps.every((map) => !excluded.includes(map));

    if (
        !validPicks(picks) ||
        !Array.isArray(history) ||
        !history.every((maps) => validPicks(maps) && maps.length > 0)
    ) {
        return null;
    }

    if (
        (picks.length || history.length) &&
        pool.length - excluded.length < series
    ) {
        return null;
    }

    return { mode, series, excluded, picks, history };
}

export function loadMapDraw(): MapDraw {
    try {
        return (
            restore(JSON.parse(localStorage.getItem(STORAGE_KEY) ?? 'null')) ??
            emptyMapDraw()
        );
    } catch {
        return emptyMapDraw();
    }
}

export function saveMapDraw(draw: MapDraw): boolean {
    try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(draw));

        return true;
    } catch {
        return false;
    }
}

export function clearMapDraw(): boolean {
    try {
        localStorage.removeItem(STORAGE_KEY);

        return true;
    } catch {
        return false;
    }
}
