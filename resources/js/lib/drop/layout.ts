import type { Draft } from '../draft';

export type Pad = {
    teamId: number;
    name: string;
    faction: number;
    slots: number;
    x: number;
    z: number;
};

export const PAD_GAP = 7;
const FACTION_GAP = 3;

/** The row length that shows the pads largest on a stage of this shape. */
export function padColumns(draft: Draft, aspect: number) {
    const needed = (columns: number) => {
        const pads = padLayout(draft, columns);
        const width = Math.max(...pads.map((pad) => pad.x), 0) * 2 + PAD_GAP;
        const depth = Math.max(...pads.map((pad) => pad.z), 0) * 2 + PAD_GAP;

        // The board camera looks down at an angle, which shortens the depth.
        return Math.max(width / aspect, depth * 0.85);
    };

    return [2, 3, 4, 5, 6, 7, 8].reduce((best, columns) =>
        needed(columns) < needed(best) ? columns : best,
    );
}

/** Landing pads in rows, one block for each faction, centred on 0. */
export function padLayout(draft: Draft, columns: number): Pad[] {
    const pads: Pad[] = [];
    let z = 0;

    draft.factions.forEach((faction, index) => {
        for (let i = 0; i < faction.teams.length; i += columns) {
            const row = faction.teams.slice(i, i + columns);
            row.forEach((team, column) =>
                pads.push({
                    teamId: team.id,
                    name: team.name,
                    faction: index,
                    slots: team.slots,
                    x: (column - (row.length - 1) / 2) * PAD_GAP,
                    z,
                }),
            );
            z += PAD_GAP;
        }

        if (faction.teams.length) {
            z += FACTION_GAP;
        }
    });

    const middle = (pads.at(-1)?.z ?? 0) / 2;

    return pads.map((pad) => ({ ...pad, z: pad.z - middle }));
}

/** Where a player stands on a pad, and how large the pod is drawn there. */
export function seatSpot(pad: Pad, seat: number) {
    const angle = (seat / pad.slots) * Math.PI * 2 - Math.PI / 2;
    const radius = pad.slots === 1 ? 0 : 1.4;

    return {
        x: pad.x + Math.cos(angle) * radius,
        z: pad.z + Math.sin(angle) * radius,
        scale: pad.slots > 10 ? 0.6 : 1,
    };
}

/** The ways a name can be drawn on stage. They never change the result. */
export const STYLES = { radar: 'Radar', cards: 'Kartu', wheel: 'Roda' };
export type Style = keyof typeof STYLES;
