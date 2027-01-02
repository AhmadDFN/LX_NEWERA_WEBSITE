import type { Draft, Player } from './draft';

export type Entry = Pick<Player, 'name' | 'pro'>;
type Row = Entry & { line: number; reason: string };
export const template = '\uFEFFNama,Tipe\r\n';

// One player per physical line. Keep a malformed quote from swallowing later players.
function fields(line: string, delimiter: string) {
    const cells: string[] = [];
    let value = '',
        quoted = false,
        closed = false;

    for (let i = 0; i < line.length; i++) {
        const c = line[i];

        if (quoted) {
            if (c !== '"') {
                value += c;
            } else if (line[i + 1] === '"') {
                value += '"';
                i++;
            } else {
                quoted = false;
                closed = true;
            }
        } else if (c === delimiter) {
            cells.push(value.trim());
            value = '';
            closed = false;
        } else if (c === '"' && !value.trim() && !closed) {
            value = '';
            quoted = true;
        } else if (c === '"' || (closed && c.trim())) {
            return null;
        } else {
            value += c;
        }
    }

    return quoted ? null : [...cells, value.trim()];
}

/** Spreadsheets pad short rows with empty cells at the end. */
function trimmed(cells: string[] | null) {
    while (cells && cells.length > 1 && !cells.at(-1)) {
        cells.pop();
    }

    return cells;
}

export function previewCsv(
    text: string,
    players: Player[],
    limits: { players: number; name: number },
    key: (name: string) => string,
) {
    const seen = new Set(players.map((p) => key(p.name)));
    const rows: Row[] = [];
    let room = limits.players - players.length;
    const lines = text.replace(/^\uFEFF/, '').split(/\r\n?|\n/);
    let first = true;
    let delimiter = ',';
    let whole = false;
    const separator = (line: string) =>
        line.replace(/"(?:[^"]|"")*"/g, '').match(/[,;\t]/)?.[0];

    for (const [index, line] of lines.entries()) {
        if (!line.replace(/[;,\t]/g, '').trim()) {
            continue;
        }

        if (first) {
            const explicit = separator(line);
            whole = /^\s*"nama\s*,\s*tipe"\s*;*\s*$/i.test(line);
            delimiter = explicit ?? ',';

            // A single-cell heading gives no clue about the sheet's separator.
            if (!explicit && (whole || /^\s*"?nama"?\s*$/i.test(line))) {
                for (const data of lines.slice(index + 1)) {
                    const detected = separator(data);

                    if (detected) {
                        delimiter = detected;
                        break;
                    }
                }
            }
        }

        let cells = trimmed(fields(line, delimiter));

        // Excel may save the entire template as one quoted cell per row.
        if (whole && cells?.length === 1) {
            cells = trimmed(fields(cells[0], ','));
        }

        const name = (cells?.[0] ?? '').replace(/\s+/g, ' ');
        const type = cells?.[1]?.toLowerCase() ?? '';
        const header =
            first &&
            /^nama$/i.test(name) &&
            (!type || type === 'tipe') &&
            cells &&
            cells.length <= 2;
        first = false;

        if (header) {
            continue;
        }

        let reason = '';

        if (!cells) {
            reason = 'Tanda kutip salah';
        } else if (cells.length > 2) {
            reason = 'Lebih dari dua kolom';
        } else if (!name) {
            reason = 'Nama kosong';
        } else if (name.length > limits.name) {
            reason = 'Nama terlalu panjang';
        } else if (!['', 'pro', 'normal'].includes(type)) {
            reason = 'Tipe tidak dikenal';
        } else if (seen.has(key(name))) {
            reason = 'Nama duplikat';
        } else if (room <= 0) {
            reason = 'Daftar penuh';
        } else {
            seen.add(key(name));
            room--;
        }

        rows.push({
            name: name.slice(0, limits.name + 1),
            pro: type === 'pro',
            line: index + 1,
            reason,
        });

        if (rows.length > 1000) {
            throw new Error('Maksimal 1.000 baris per berkas.');
        }
    }

    if (!rows.length) {
        throw new Error('Belum ada data pemain di berkas ini.');
    }

    return rows;
}

export function groups(draft: Draft) {
    const result = draft.factions.flatMap((faction, index) =>
        faction.teams.map((team) => ({
            faction: faction.name,
            index,
            team: team.name,
            slots: team.slots,
            players: draft.players
                .filter((p) => draft.seats[p.id] === team.id)
                .map((p) => ({
                    ...p,
                    leader: draft.leaders[team.id] === p.id,
                })),
        })),
    );
    const rest = draft.players.filter((p) => draft.seats[p.id] === undefined);

    if (rest.length) {
        result.push({
            faction: '',
            index: 4,
            team: 'Cadangan',
            slots: rest.length,
            players: rest.map((p) => ({ ...p, leader: false })),
        });
    }

    return result;
}

function quote(value: string) {
    // A quoted cell can still be interpreted as a formula by a spreadsheet.
    const safe = /^[\s\p{Cc}\p{Cf}]*[=+@\-＝＋＠－]/u.test(value)
        ? "'" + value
        : value;

    return '"' + safe.replaceAll('"', '""') + '"';
}
export function resultsCsv(
    draft: Draft,
    showPro: boolean,
    summary: string[] = [],
) {
    const rows = [
        ['Fraksi', 'Tim', 'Nama', 'Leader', ...(showPro ? ['Tipe'] : [])],
    ];

    for (const group of groups(draft)) {
        for (const p of group.players) {
            rows.push([
                group.faction,
                group.team,
                p.name,
                p.leader ? 'Ya' : '',
                ...(showPro ? [p.pro ? 'Pro' : 'Normal'] : []),
            ]);
        }
    }

    if (summary.length) {
        rows[0].push(
            'Seri',
            ...summary.slice(1).map((_, i) => 'Map ' + (i + 1)),
        );
        const series = summary.map((line, i) =>
            i === 0 ? line : line.replace(/^\d+\. /, ''),
        );

        for (const row of rows.slice(1)) {
            row.push(...series);
        }
    }

    return (
        '\uFEFF' +
        rows.map((row) => row.map(quote).join(',')).join('\r\n') +
        '\r\n'
    );
}
export function download(name: string, file: Blob | string) {
    const link = document.createElement('a');
    link.href = URL.createObjectURL(
        typeof file === 'string'
            ? new Blob([file], { type: 'text/csv;charset=utf-8' })
            : file,
    );
    link.download = name;
    document.body.append(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(link.href), 30000);
}
