<script module lang="ts">
    import type { ResponseSummary } from '@/components/scrims/LiveRsvp.svelte';

    export type NextMatch = {
        id: number;
        status: string;
        opponent: string;
        team: string | null;
        division: { slug: string; name: string };
        series: string | null;
        date_wib: string | null;
        open_room_wib: string | null;
        start_iso: string | null;
        start_game_wib: string | null;
        rsvp: ResponseSummary | null;
        rsvp_deadline_wib: string | null;
        calendar_date: string;
        event_id: number;
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import LiveRsvp from '@/components/scrims/LiveRsvp.svelte';

    let { match }: { match: NextMatch | null } = $props();

    let now = $state(Date.now());
    onMount(() => {
        const timer = window.setInterval(() => (now = Date.now()), 1000);

        return () => window.clearInterval(timer);
    });
    const countdown = $derived.by(() => {
        const start = Date.parse(match?.start_iso ?? '');

        if (!Number.isFinite(start)) {
            return { text: 'Jam belum ditentukan' };
        }

        const seconds = Math.ceil((start - now) / 1000);

        if (seconds <= 0) {
            return { text: 'Waktu mulai tercapai' };
        }

        const days = Math.floor(seconds / 86400);

        return {
            days: days ? `${days} hari` : '',
            clock: [
                Math.floor(seconds / 3600) % 24,
                Math.floor(seconds / 60) % 60,
                seconds % 60,
            ]
                .map((n) => String(n).padStart(2, '0'))
                .join(':'),
        };
    });
    const link =
        'inline-flex min-h-11 items-center rounded-lg border border-[var(--nexus-border)] px-4 text-sm font-medium transition-colors hover:bg-[var(--nexus-raised)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.98]';
</script>

<section class="lx-match-panel" aria-labelledby="next-match-heading">
    {#if match}
        <div
            class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1 text-sm text-[var(--nexus-text-secondary)]"
        >
            <h2
                id="next-match-heading"
                class="font-medium text-[var(--nexus-text)]"
            >
                Pertandingan berikutnya
            </h2>
            <p>
                {[match.division.name, match.series, match.status]
                    .filter(Boolean)
                    .join(' · ')}
            </p>
        </div>

        <div
            class="grid items-center gap-6 py-8 text-center md:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] md:gap-10"
        >
            <div
                class="flex min-w-0 items-center justify-center gap-4 md:justify-start md:text-left"
            >
                <img
                    src="/images/logo-lx.png"
                    alt=""
                    class="size-14 shrink-0 scale-125 object-cover"
                />
                <p class="min-w-0 text-xl font-semibold sm:text-2xl">
                    {match.team ?? 'LX'}
                </p>
            </div>
            <div data-testid="countdown">
                {#if countdown.clock}
                    {#if countdown.days}<p
                            class="text-sm text-[var(--nexus-text-secondary)]"
                        >
                            {countdown.days}
                        </p>{/if}
                    <p
                        role="timer"
                        class="font-mono text-4xl font-medium text-[var(--nexus-cyan)] sm:text-5xl"
                    >
                        {countdown.clock}
                    </p>
                    <p class="mt-1 text-sm text-[var(--nexus-text-secondary)]">
                        menuju Start Game
                    </p>
                {:else}
                    <p class="font-medium">{countdown.text}</p>
                {/if}
            </div>
            <div class="min-w-0 md:text-right">
                <p class="text-sm text-[var(--nexus-text-secondary)]">Lawan</p>
                <p class="text-xl font-semibold sm:text-2xl">
                    {match.opponent}
                </p>
            </div>
        </div>

        <div
            class="grid gap-6 border-t border-[var(--nx-hairline)] pt-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,26rem)] lg:items-end"
        >
            <div class="space-y-4">
                <dl class="flex flex-wrap gap-x-8 gap-y-3 text-sm">
                    {#each [['Tanggal', match.date_wib], ['Open Room', match.open_room_wib && `${match.open_room_wib} WIB`], ['Start Game', match.start_game_wib && `${match.start_game_wib} WIB`]] as [label, value] (label)}
                        <div>
                            <dt class="text-[var(--nexus-text-secondary)]">
                                {label}
                            </dt>
                            <dd class="font-medium tabular-nums">
                                {value || '—'}
                            </dd>
                        </div>
                    {/each}
                </dl>
                {#key match.event_id}<Link
                        href={`/calendar?date=${match.calendar_date}&event=${match.event_id}`}
                        class={link}>Detail jadwal</Link
                    >{/key}
            </div>
            {#if match.rsvp}
                <div>
                    <LiveRsvp matchId={match.id} response={match.rsvp} />
                    {#if match.rsvp_deadline_wib}<p
                            class="text-xs text-[var(--nexus-text-secondary)]"
                        >
                            Batas RSVP {match.rsvp_deadline_wib} WIB
                        </p>{/if}
                </div>
            {/if}
        </div>
    {:else}
        <div
            class="flex flex-wrap items-center justify-between gap-4"
            data-state="empty"
        >
            <div class="min-w-0">
                <h2 id="next-match-heading" class="text-xl font-semibold">
                    Belum ada scrim terjadwal
                </h2>
                <p
                    class="mt-1 max-w-xl text-sm text-[var(--nexus-text-secondary)]"
                >
                    Jadwal pertandingan terkonfirmasi akan tampil di sini
                    beserta jam Open Room dan Start Game.
                </p>
            </div>
            <Link href="/calendar" class={link}>Buka Jadwal LX</Link>
        </div>
    {/if}
</section>
