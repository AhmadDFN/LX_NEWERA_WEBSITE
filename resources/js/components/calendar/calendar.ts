export const whatsappLabels = {
    unpublished: 'Belum dipublikasikan',
    sending: 'Sedang diproses',
    queued: 'Masuk antrean WhatsApp',
    review: 'Perlu pemeriksaan',
};

export type CalendarEvent = {
    whatsapp_status?: keyof typeof whatsappLabels;
    id: number;
    title: string;
    category: string;
    division_id: number | null;
    team_id: number | null;
    pic_user_id: number | null;
    opponent: string | null;
    format: string | null;
    starts_at: string;
    ends_at: string;
    status: string;
    notes: string | null;
    series_key: string | null;
    version: number;
    discord_status: string;
    discord_destination: {
        label: string;
        ready: boolean;
        reason: string | null;
    } | null;
    discord_publishable: boolean;
    discord_publish_reason: string | null;
    division_slug?: string | null;
    division: string | null;
    team: string | null;
    pic: string | null;
    start_game_wib?: string | null;
    scrim?: {
        zenaf: boolean;
        interval_minutes: number;
        deadline: string | null;
        can_extend: boolean;
        match_id: number;
        version: number;
        status: string;
        open_room_at: string | null;
        start_game_overridden?: boolean;
        start_game_at: string | null;
        scheduled_ends_at: string | null;
    };
};

export type Division = {
    id: number;
    name: string;
    supports_scrim: boolean;
    teams: { id: number; name: string }[];
};

export type Person = { id: number; label: string };

export const categories: Record<string, string> = {
    scrim: 'Scrim',
    internal: 'Internal / Latihan',
    tournament: 'Turnamen',
    meeting: 'Meeting',
};

export const statuses: Record<string, string> = {
    tentative: 'Tentatif',
    confirmed: 'Terkonfirmasi',
    completed: 'Selesai',
    cancelled: 'Dibatalkan',
};

export const scrimStatuses: Record<string, string> = {
    BOOKING: 'Booking',
    BID: 'Draf',
    NEGOTIABLE: 'Negosiasi',
    PENDING: 'Diajukan',
    CONFIRMED: 'Terkonfirmasi',
    LIVE: 'Berlangsung',
    COMPLETED: 'Selesai',
    CANCELLED: 'Dibatalkan',
    DECLINED: 'Ditolak',
};

export const statusColors: Record<string, string> = {
    tentative:
        'border-amber-500/50 bg-amber-500/10 text-amber-700 dark:text-amber-300',
    confirmed:
        'border-yellow-500/60 bg-yellow-500/10 text-yellow-700 dark:text-yellow-300',
    completed:
        'border-emerald-500/50 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
    cancelled: 'border-destructive/50 bg-destructive/10 text-destructive',
};

export const colors: Record<string, string> = {
    scrim: 'border-cyan-500/50 bg-cyan-500/10',
    internal: 'border-emerald-500/50 bg-emerald-500/10',
    tournament: 'border-yellow-500/50 bg-yellow-500/10',
    meeting: 'border-violet-500/50 bg-violet-500/10',
};

export function civilDate(value: string): Date {
    return new Date(value.slice(0, 10) + 'T00:00:00Z');
}

export function dateKey(value: Date): string {
    return value.toISOString().slice(0, 10);
}

export function addDays(value: string, days: number): string {
    const date = civilDate(value);
    date.setUTCDate(date.getUTCDate() + days);

    return dateKey(date);
}

export function weekStart(value: string): string {
    return addDays(value, -((civilDate(value).getUTCDay() + 6) % 7));
}

export function monthShift(value: string, offset: number): string {
    const date = civilDate(value);
    date.setUTCDate(1);
    date.setUTCMonth(date.getUTCMonth() + offset);

    return dateKey(date);
}

export function dayLabel(value: string): string {
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'full',
        timeZone: 'UTC',
    }).format(civilDate(value));
}

export function monthLabel(value: string): string {
    return new Intl.DateTimeFormat('id-ID', {
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC',
    }).format(civilDate(value));
}

export function onDate(event: CalendarEvent, date: string): boolean {
    return (
        event.starts_at < addDays(date, 1) + 'T00:00' &&
        event.ends_at > date + 'T00:00'
    );
}
export function divisionDot(event: CalendarEvent): string {
    switch (event.division_slug) {
        case 'warfare':
            return 'bg-cyan-400';
        case 'detonation':
            return 'bg-amber-400';
        case 'operation':
            return 'bg-emerald-400';
        default:
            return 'bg-zinc-400';
    }
}
