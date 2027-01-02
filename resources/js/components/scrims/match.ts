import type { ResponseSummary } from './LiveRsvp.svelte';

/** Shape of App\Services\ScrimMatchSummary plus the current actor's RSVP. */
export type MatchSummary = {
    id: number;
    version: number;
    status: string;
    opponent: string;
    team: string | null;
    division: { slug: string; name: string };
    series: string | null;
    scheduled: boolean;
    date_wib: string | null;
    open_room_wib: string | null;
    start_game_wib: string | null;
    start_iso: string | null;
    calendar_date: string | null;
    calendar_event_id: number | null;
    rsvp_deadline_wib: string | null;
    rsvp_open: boolean;
    quota: number;
    rsvp?: ResponseSummary | null;
};

export const matchName = (match: MatchSummary) =>
    match.series === 'Zenaf'
        ? 'Operation · Zenaf'
        : `${match.team ?? 'LX'} vs ${match.opponent}`;

export const matchTime = (match: MatchSummary) =>
    match.date_wib
        ? `${match.date_wib} · ${match.start_game_wib} WIB`
        : 'Belum ada tanggal';

export function rsvpState(match: MatchSummary): { text: string; tone: string } {
    if (match.series === 'Zenaf') {
        return { text: 'Jadwal Zenaf', tone: 'cyan' };
    }

    if (match.status === 'BOOKING') {
        return { text: 'Slot dipesan', tone: 'amber' };
    }

    if (match.status === 'LIVE') {
        return { text: 'Sedang berlangsung', tone: 'cyan' };
    }

    if (match.status === 'PENDING') {
        return { text: 'Menunggu konfirmasi', tone: 'amber' };
    }

    return match.rsvp_open
        ? { text: 'RSVP dibuka', tone: 'emerald' }
        : { text: 'RSVP ditutup', tone: 'gold' };
}
