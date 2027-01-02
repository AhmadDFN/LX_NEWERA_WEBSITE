import type { Draft } from './draft';
import { groups } from './draftFiles';

const palette = ['#5be7ff', '#ffcd68', '#ad9dff', '#78f4ba', '#bdc8d8'];
const unit = 496;

// Pack complete teams into the shortest column. Split a large reserve list into cards.
export function posterLayout(draft: Draft, lines = 0) {
    const cards = groups(draft).flatMap((group) => {
        if (group.players.length <= 20) {
            return [group];
        }

        return Array.from(
            { length: Math.ceil(group.players.length / 20) },
            (_, i) => ({
                ...group,
                team: group.team + ' ' + (i + 1),
                players: group.players.slice(i * 20, (i + 1) * 20),
                slots: Math.min(20, group.players.length - i * 20),
            }),
        );
    });
    const columns = Math.min(
        cards.length,
        draft.players.length > 72 || cards.length > 16 ? 3 : 2,
    );
    const ends = Array<number>(Math.max(columns, 1)).fill(168 + lines * 34);
    const boxes = cards.map((card) => {
        const column = ends.indexOf(Math.min(...ends));
        const y = ends[column];
        const h = 104 + Math.max(1, card.players.length) * 43;
        ends[column] += h + 16;

        return { ...card, x: 32 + column * unit, y, h };
    });

    return {
        width: ends.length * unit + 48,
        height: Math.max(...ends) + 58,
        boxes,
    };
}

export async function renderPng(
    draft: Draft,
    showPro: boolean,
    summary: string[] = [],
) {
    const { width, height, boxes } = posterLayout(draft, summary.length);
    const canvas = document.createElement('canvas');
    const scale = Math.min(
        1.5,
        4096 / height,
        Math.sqrt(12_000_000 / (width * height)),
    );
    canvas.width = Math.ceil(width * scale);
    canvas.height = Math.ceil(height * scale);
    const ctx = canvas.getContext('2d');

    if (!ctx) {
        throw new Error('Canvas');
    }

    ctx.scale(scale, scale);
    function label(
        value: string,
        x: number,
        y: number,
        max: number,
        size: number,
        color: string,
        weight = 600,
        right = false,
    ) {
        if (!ctx) {
            return;
        }

        ctx.fillStyle = color;
        ctx.textAlign = right ? 'right' : 'left';
        ctx.font = weight + ' ' + size + 'px "Instrument Sans", sans-serif';
        ctx.fillText(value, x, y, max);
    }
    ctx.fillStyle = '#080f1a';
    ctx.fillRect(0, 0, width, height);
    const glow = ctx.createLinearGradient(0, 0, width, 160);
    glow.addColorStop(0, '#143747');
    glow.addColorStop(1, '#0d1627');
    ctx.fillStyle = glow;
    ctx.fillRect(0, 0, width, 144);
    ctx.strokeStyle = '#ffffff0d';

    for (let i = width; i > width * 0.5; i -= 15) {
        ctx.beginPath();
        ctx.moveTo(i, 0);
        ctx.lineTo(i - 90, 144);
        ctx.stroke();
    }

    label(
        'LUXURY ELITE    /    TEAM ROSTER',
        32,
        42,
        width - 64,
        17,
        '#69e7fb',
    );
    label('LX DRAFT', 30, 111, width - 248, 62, '#fff', 800);
    label(
        draft.players.length + ' PEMAIN',
        width - 32,
        76,
        190,
        24,
        '#ffce73',
        700,
        true,
    );
    label(
        new Date().toLocaleDateString('id-ID', { dateStyle: 'long' }),
        width - 32,
        109,
        190,
        18,
        '#b9cadb',
        500,
        true,
    );

    summary.forEach((line, i) =>
        label(
            line,
            32,
            178 + i * 34,
            width - 64,
            24,
            i ? '#fff' : '#69e7fb',
            700,
        ),
    );

    for (const { x, y, h, players, team, index, slots, faction } of boxes) {
        const accent = palette[index];
        ctx.fillStyle = '#121f30';
        ctx.fillRect(x, y, 480, h);
        ctx.fillStyle = accent;
        ctx.fillRect(x, y, 5, 85);
        label(faction || 'BELUM MASUK TIM', x + 20, y + 30, 438, 18, accent);
        label(team, x + 20, y + 67, 336, 30, '#f6fbff', 700);
        label(
            players.length + ' / ' + slots,
            x + 460,
            y + 66,
            90,
            21,
            accent,
            600,
            true,
        );

        if (!players.length) {
            label('Slot kosong', x + 20, y + 118, 400, 20, '#a8b6c8');
        }

        players.forEach((p, i) => {
            const top = y + 88 + i * 43;
            const pro = showPro && p.pro;
            ctx.fillStyle = i % 2 ? '#162537' : '#0d1929';
            ctx.fillRect(x, top, 480, 43);
            const color = p.leader ? '#ffce73' : '#f1f7ff';
            label(
                String(i + 1).padStart(2, '0'),
                x + 16,
                top + 29,
                32,
                17,
                '#8298b2',
            );
            const available = 405 - (pro ? 54 : 0) - (p.leader ? 76 : 0);
            ctx.font = '600 23px "Instrument Sans", sans-serif';

            if (ctx.measureText(p.name).width > available * 1.2) {
                const chars = Array.from(p.name);
                const half = Math.ceil(chars.length / 2);
                // Break at the space nearest the middle, or through a long word.
                const mid =
                    chars
                        .flatMap((char, at) => (char === ' ' ? [at + 1] : []))
                        .sort((a, b) => Math.abs(a - half) - Math.abs(b - half))
                        .find((at) => Math.abs(at - half) < half / 2) ?? half;
                label(
                    chars.slice(0, mid).join(''),
                    x + 54,
                    top + 18,
                    available,
                    17,
                    color,
                );
                label(
                    chars.slice(mid).join(''),
                    x + 54,
                    top + 37,
                    available,
                    17,
                    color,
                );
            } else {
                label(p.name, x + 54, top + 29, available, 23, color);
            }

            if (p.leader) {
                label(
                    'LEADER',
                    x + 460 - (pro ? 54 : 0),
                    top + 28,
                    69,
                    16,
                    color,
                    700,
                    true,
                );
            }

            if (pro) {
                label('PRO', x + 460, top + 28, 47, 16, '#68eaff', 700, true);
            }
        });
    }

    label('LX   /   LUXURY ELITE', 32, height - 24, width - 64, 16, '#859ab3');

    return new Promise<Blob>((resolve, reject) =>
        canvas.toBlob(
            (blob) => (blob ? resolve(blob) : reject(new Error('PNG'))),
            'image/png',
        ),
    );
}
