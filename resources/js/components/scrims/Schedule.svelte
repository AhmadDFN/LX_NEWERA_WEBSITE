<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import Readiness from '@/components/nexus/Readiness.svelte';
    import CloseMatch from './CloseMatch.svelte';
    import type { MatchSummary } from './match';

    let {
        match,
        interval,
    }: {
        match: MatchSummary & {
            open_room_at: string | null;
            ends_at: string | null;
            can: Record<string, boolean>;
        };
        interval: number;
    } = $props();
    let manualStart = $state(false);
    let cancelling = $state(false);
    let busy = $state(false);
    let errors = $state<string[]>([]);
    const visit = {
        preserveScroll: true,
        onStart: () => {
            busy = true;
            errors = [];
        },
        onError: (values: Record<string, string>) => {
            errors = Object.values(values).map(String);
        },
        onFinish: () => {
            busy = false;
        },
    };

    function schedule(event: SubmitEvent & { currentTarget: HTMLFormElement }) {
        event.preventDefault();

        if (busy) {
            return;
        }

        const form = new FormData(event.currentTarget);
        router.put(
            `/management/scrims/${match.id}/schedule`,
            {
                version: match.version,
                timezone: 'Asia/Jakarta',
                open_room_at: String(form.get('open_room_at')),
                ends_at: String(form.get('ends_at')),
                ...(manualStart
                    ? {
                          start_game_at: String(form.get('start_game_at')),
                          override_reason: String(form.get('override_reason')),
                      }
                    : {}),
            },
            visit,
        );
    }
    function confirm() {
        if (!busy) {
            router.post(
                `/management/scrims/${match.id}/confirm`,
                { version: match.version },
                visit,
            );
        }
    }
</script>

<div class="space-y-4">
    {#if match.can.confirm}
        <div
            class="nx-raised flex flex-wrap items-center justify-between gap-3 p-4"
        >
            <p class="min-w-0 flex-1 basis-60 text-sm">
                Match sudah ada di kalender, tetapi belum dikonfirmasi. Anggota
                melihat match dan RSVP setelah dikonfirmasi.
            </p>
            <button
                type="button"
                class="nx-btn nx-btn-cyan"
                disabled={busy}
                onclick={confirm}>Konfirmasi match</button
            >
        </div>
    {/if}
    {#if match.scheduled}
        <p
            role="status"
            class="nx-data flex flex-wrap items-center gap-x-4 gap-y-1"
        >
            <span
                >{match.status === 'CANCELLED'
                    ? 'Jadwal yang dibatalkan'
                    : 'Terjadwal'} · {match.date_wib} · Open Room {match.open_room_wib}
                · Start Game {match.start_game_wib} WIB</span
            >
            {#key match.calendar_date}<Link
                    href={`/calendar?date=${match.calendar_date}&event=${match.calendar_event_id}`}
                    class="inline-flex min-h-11 items-center text-[var(--nexus-cyan)] hover:underline md:min-h-0"
                    >Lihat di Jadwal LX →</Link
                >{/key}
        </p>
        <Readiness {match} detail />
    {/if}
    {#if match.can.schedule}
        <form onsubmit={schedule} class="min-w-0 space-y-4">
            <div class="grid min-w-0 gap-4 sm:grid-cols-2">
                <label class="min-w-0"
                    ><span class="nx-label">Open Room (WIB)</span><input
                        class="nx-field mt-1"
                        name="open_room_at"
                        type="datetime-local"
                        required
                        value={match.open_room_at ?? ''}
                    /></label
                >
                <label class="min-w-0"
                    ><span class="nx-label">Selesai (WIB)</span><input
                        class="nx-field mt-1"
                        name="ends_at"
                        type="datetime-local"
                        required
                        value={match.ends_at ?? ''}
                    /></label
                >
            </div>
            <label class="flex min-h-11 items-center gap-2 text-sm md:min-h-0">
                <input
                    type="checkbox"
                    class="size-4 accent-[var(--nexus-cyan)]"
                    bind:checked={manualStart}
                />
                Atur Start Game secara manual (otomatis: Open Room +{interval} menit)
            </label>
            {#if manualStart}
                <div class="grid min-w-0 gap-4 sm:grid-cols-2">
                    <label class="min-w-0"
                        ><span class="nx-label">Start Game (WIB)</span><input
                            class="nx-field mt-1"
                            name="start_game_at"
                            type="datetime-local"
                            required
                        /></label
                    >
                    <label class="min-w-0"
                        ><span class="nx-label"
                            >Alasan perubahan (tercatat di log)</span
                        ><input
                            class="nx-field mt-1"
                            name="override_reason"
                            maxlength="200"
                            required
                        /></label
                    >
                </div>
            {/if}
            {#each errors as error, i (i)}<p
                    class="text-sm text-[var(--nexus-red)]"
                    role="alert"
                >
                    {error}
                </p>{/each}
            <div
                class="flex justify-end border-t border-[var(--nx-hairline)] pt-4"
            >
                <button
                    disabled={busy}
                    class={['nx-btn', !match.can.confirm && 'nx-btn-cyan']}
                    >{match.scheduled
                        ? 'Perbarui jadwal'
                        : 'Jadwalkan di kalender'}</button
                >
            </div>
        </form>
    {:else if match.can.edit}
        <p class="text-sm text-[var(--nexus-text-muted)]">
            Ubah status ke Pending atau Confirmed di langkah Kesepakatan sebelum
            menjadwalkan.
        </p>
    {:else if !match.scheduled}
        <p class="text-sm text-[var(--nexus-text-muted)]">
            Match ini tidak punya jadwal.
        </p>
    {/if}
    {#if match.can.cancel}
        <div class="border-t border-[var(--nx-hairline)] pt-4">
            <CloseMatch {match} mode="cancel" bind:open={cancelling} />
        </div>
    {/if}
</div>
