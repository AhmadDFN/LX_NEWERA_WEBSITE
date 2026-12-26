export function winRate({ played, wins }: { played: number; wins: number }) {
    return played ? `${Number(((wins * 100) / played).toFixed(1))}%` : '—';
}
