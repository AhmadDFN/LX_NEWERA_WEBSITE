<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import { scrimLink } from './navigation';
    let {
        match,
    }: {
        match: {
            id: number;
            status: string;
            version: number;
            scheduled: boolean;
            open_room_at: string | null;
            ends_at: string | null;
        };
    } = $props();
    let manualStart = $state(false);
    let busy = $state(false);
    let errors = $state<string[]>([]);
    const eligible = $derived(['PENDING', 'CONFIRMED'].includes(match.status));
    function schedule(event: SubmitEvent & { currentTarget: HTMLFormElement }) {
        event.preventDefault();

        if (busy) {
            return;
        }

        const form = new FormData(event.currentTarget);
        busy = true;
        errors = [];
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
            {
                preserveScroll: true,
                onError: (values) => {
                    errors = Object.values(values).map(String);
                },
                onFinish: () => {
                    busy = false;
                },
            },
        );
    }
</script>

<div class="space-y-3">
    {#if !match.scheduled && (eligible || ['BID', 'NEGOTIABLE'].includes(match.status))}
        <Link
            href={scrimLink('builder', match.id, 'matches')}
            class="inline-flex min-h-11 items-center text-sm text-[var(--nexus-cyan)] underline motion-safe:active:scale-[0.97]"
            >Ubah scrim</Link
        >
    {/if}
    {#if match.scheduled}<p role="status">
            Terjadwal · {match.open_room_at?.replace('T', ' ')} WIB
        </p>
        <Link
            href={`/calendar?date=${match.open_room_at?.slice(0, 10) ?? ''}`}
            class="inline-flex min-h-11 items-center text-sm text-[var(--nexus-cyan)] underline motion-safe:active:scale-[0.97]"
            >Lihat di kalender</Link
        >{/if}
    {#if eligible}
        <form onsubmit={schedule} class="grid min-w-0 gap-3 sm:grid-cols-2">
            <label class="min-w-0 text-sm"
                >Buka ruang (WIB)<input
                    class="block min-h-11 w-full min-w-0 rounded-md border bg-background px-2"
                    name="open_room_at"
                    type="datetime-local"
                    required
                    value={match.open_room_at ?? ''}
                /></label
            >
            <label class="min-w-0 text-sm"
                >Selesai (WIB)<input
                    class="block min-h-11 w-full min-w-0 rounded-md border bg-background px-2"
                    name="ends_at"
                    type="datetime-local"
                    required
                    value={match.ends_at ?? ''}
                /></label
            >
            <label
                class="flex min-h-11 items-center gap-2 text-sm sm:col-span-2"
            >
                <input type="checkbox" bind:checked={manualStart} /> Atur Start Game
                secara manual
            </label>
            {#if manualStart}
                <label class="min-w-0 text-sm"
                    >Start Game (WIB)
                    <input
                        class="block min-h-11 w-full min-w-0 rounded-md border bg-background px-2"
                        name="start_game_at"
                        type="datetime-local"
                        required
                    />
                </label>
                <label class="min-w-0 text-sm"
                    >Alasan perubahan (tercatat di log)
                    <input
                        class="block min-h-11 w-full min-w-0 rounded-md border bg-background px-2"
                        name="override_reason"
                        maxlength="200"
                        required
                    />
                </label>
            {/if}
            {#each errors as error, i (i)}<p
                    class="text-sm text-red-300 sm:col-span-2"
                    role="alert"
                >
                    {error}
                </p>{/each}
            <button
                disabled={busy}
                class="min-h-11 rounded-md bg-primary px-3 font-semibold text-primary-foreground disabled:opacity-60 motion-safe:active:scale-[0.97]"
                >{match.scheduled
                    ? 'Perbarui jadwal'
                    : 'Jadwalkan di kalender'}</button
            >
        </form>
    {:else if ['BID', 'NEGOTIABLE'].includes(match.status)}<p>
            Ubah status ke Pending atau Confirmed sebelum menjadwalkan.
        </p>{/if}
    <Link
        href={scrimLink('records', match.id, 'matches')}
        class="inline-flex min-h-11 items-center text-sm text-[var(--nexus-cyan)] underline motion-safe:active:scale-[0.97]"
        >Buka hasil dan media</Link
    >
</div>
