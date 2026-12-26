export function winRate({ played, wins }: { played: number; wins: number }) {
    return played ? `${Number(((wins * 100) / played).toFixed(1))}%` : '—';
}

export type Outcome = 'win' | 'loss' | 'draw' | 'points';

export const outcomeTones: Record<Outcome, string> = {
    win: 'emerald',
    loss: 'red',
    draw: 'amber',
    points: 'gold',
};
