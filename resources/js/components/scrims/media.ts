import type { Outcome } from '@/lib/battlePerformance';

export type Kind = 'screenshot' | 'evidence' | 'vod';
export type Visibility = 'PRIVATE' | 'MEMBER_VISIBLE' | 'ARCHIVED';
export type MediaItem = {
    id: number;
    match_id: number;
    kind: Kind;
    game_number: number | null;
    /** null when the reader is a member. */
    visibility: Visibility | null;
    preview_url: string | null;
    download_url: string | null;
    vod_url: string | null;
};
export type Result = {
    result: Outcome;
    score_for: number | null;
    score_against: number | null;
    points: number | null;
};
export type GalleryItem = MediaItem & {
    division: string | null;
    opponent: string | null;
    date: string | null;
    result: Result | null;
};

export const kinds: Record<Kind, { label: string; tone?: string }> = {
    screenshot: { label: 'Scoreboard', tone: 'emerald' },
    evidence: { label: 'Bukti', tone: 'gold' },
    vod: { label: 'VOD Review', tone: 'cyan' },
};
export const states: Record<Visibility, { label: string; tone?: string }> = {
    PRIVATE: { label: 'Privat', tone: 'amber' },
    MEMBER_VISIBLE: { label: 'Terlihat anggota', tone: 'emerald' },
    ARCHIVED: { label: 'Arsip' },
};
export const vodPattern =
    /^https:\/\/(?:(?:www\.)?youtube\.com\/watch\?v=[\w-]{11}|youtu\.be\/[\w-]{11}|(?:www\.)?twitch\.tv\/videos\/\d{1,20})$/;

export const part = (item: { game_number: number | null }) =>
    item.game_number ? `Game ${item.game_number}` : 'Seluruh match';

export const resultLabel = (result: Result) =>
    result.result === 'points'
        ? `${result.points} poin`
        : `${result.result} ${result.score_for}–${result.score_against}`;

const dateFormat = new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'Asia/Jakarta',
});
export const day = (date: string | null) =>
    date ? dateFormat.format(new Date(date)) : 'Belum dijadwalkan';

/** Calls the JSON media routes and turns every refusal into a readable message. */
export async function request(
    url: string,
    signal?: AbortSignal,
    body?: FormData,
) {
    const headers = new Headers({ Accept: 'application/json' });

    if (body) {
        const token = document.cookie
            .split('; ')
            .find((cookie) => cookie.startsWith('XSRF-TOKEN='));

        if (!token) {
            throw new Error('Muat ulang halaman untuk memperbarui sesi.');
        }

        headers.set(
            'X-XSRF-TOKEN',
            decodeURIComponent(token.slice('XSRF-TOKEN='.length)),
        );
    }

    const response = await fetch(url, {
        method: body ? 'POST' : 'GET',
        body,
        headers,
        signal,
        mode: 'same-origin',
        credentials: 'same-origin',
        cache: 'no-store',
        redirect: 'error',
    });

    if (response.status === 422) {
        const { errors } = await response.json();

        throw new Error(
            Object.values<string[]>(errors ?? {})[0]?.[0] ??
                'Periksa data media.',
        );
    }

    if ([401, 419].includes(response.status)) {
        throw new Error('Sesi berakhir. Muat ulang halaman.');
    }

    if (response.status === 403) {
        throw new Error('Anda tidak memiliki akses ke media ini.');
    }

    if (response.status === 429) {
        throw new Error('Terlalu banyak permintaan. Coba lagi sebentar lagi.');
    }

    if (!response.ok) {
        throw new Error('Media tidak tersedia. Coba lagi.');
    }

    return response.json();
}

/** A failed fetch throws TypeError, whose text means nothing to the reader. */
export const reasonText = (reason: unknown, fallback: string) =>
    reason instanceof Error && !(reason instanceof TypeError)
        ? reason.message
        : fallback;
