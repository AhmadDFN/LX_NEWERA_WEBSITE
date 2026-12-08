export type CalendarEvent = {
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
    division: string | null;
    team: string | null;
    pic: string | null;
};

export type Division = {
    id: number;
    name: string;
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
