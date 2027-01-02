<script lang="ts">
    import { onMount } from 'svelte';
    import type { Snippet } from 'svelte';
    import { matchTime, rsvpState } from '@/components/scrims/match';
    import type { MatchSummary } from '@/components/scrims/match';
    import StatusChip from './StatusChip.svelte';

    let {
        match,
        heading,
        footer,
    }: { match: MatchSummary; heading?: string; footer?: Snippet } = $props();

    let now = $state(Date.now());
    onMount(() => {
        const timer = window.setInterval(() => (now = Date.now()), 1000);

        return () => window.clearInterval(timer);
    });
    const rsvp = $derived(rsvpState(match));
    const countdown = $derived.by(() => {
        const start = Date.parse(match.start_iso ?? '');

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
</script>

<section
    class="nx-card nx-hero min-w-0 overflow-hidden"
    aria-labelledby="match-hero-heading"
>
    <div
        class="h-0.5 bg-linear-to-r from-[#22d3ee] via-[#d4af37] to-transparent"
        aria-hidden="true"
    ></div>
    <div class="p-5 sm:p-6">
        <h2 id="match-hero-heading" class="sr-only">
            {heading ?? 'Ringkasan match'}
        </h2>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <span
                    class="nx-chip border border-[rgb(34_211_238/45%)]"
                    data-tone="cyan"
                    >{heading ? `${heading} · ` : ''}{match.division
                        .slug}{match.series ? ` ${match.series}` : ''}</span
                >
                <StatusChip status={match.status} />
            </div>
            <p class="nx-data text-[var(--nexus-text-muted)]">
                {matchTime(match)}
            </p>
        </div>
        {#if match.series === 'Zenaf'}
            <p class="text-lg font-semibold">Jadwal Operation · Zenaf</p>
        {:else}
            <div class="grid items-center gap-4 lg:grid-cols-11">
                <div class="flex min-w-0 items-center gap-3.5 lg:col-span-4">
                    <span
                        class="size-12 shrink-0 overflow-hidden rounded-lg border border-[#d4af37]/60 bg-[#020612]"
                    >
                        <img
                            src="/images/logo-lx.png"
                            alt=""
                            class="size-full scale-125 object-cover"
                        />
                    </span>
                    <div class="min-w-0">
                        <p class="nx-data nx-tone text-[11px]" data-tone="gold">
                            TIM LX
                        </p>
                        <p class="text-lg leading-tight font-bold uppercase">
                            {match.team ?? 'LX'}
                        </p>
                        {#if match.rsvp && match.quota}<p
                                class="nx-data text-[var(--nexus-text-muted)]"
                            >
                                {match.rsvp.counts.IN}/{match.quota} siap hadir
                            </p>{/if}
                    </div>
                </div>
                <div
                    class="border-y border-[var(--nx-hairline)] py-3 text-center lg:col-span-3 lg:border-x lg:border-y-0 lg:py-0"
                    data-testid="countdown"
                >
                    {#if countdown.clock}
                        <p class="nx-eyebrow">
                            T-minus{countdown.days ? ` ${countdown.days}` : ''}
                        </p>
                        <p
                            role="timer"
                            class="font-mono text-3xl font-bold text-[var(--nexus-cyan)]"
                        >
                            {countdown.clock}
                        </p>
                    {:else}
                        <p class="font-semibold">{countdown.text}</p>
                    {/if}
                    <p
                        class="nx-data nx-tone text-[11px] uppercase"
                        data-tone={rsvp.tone}
                    >
                        {rsvp.text}
                    </p>
                </div>
                <div
                    class="flex min-w-0 items-center gap-3.5 lg:col-span-4 lg:justify-end lg:text-right"
                >
                    <span
                        class="flex size-12 shrink-0 items-center justify-center rounded-lg border border-[#22d3ee]/50 bg-[#020612] font-mono text-sm font-bold text-[#22d3ee] lg:order-2"
                        aria-hidden="true">VS</span
                    >
                    <div class="min-w-0">
                        <p class="nx-data nx-tone text-[11px]" data-tone="cyan">
                            LAWAN
                        </p>
                        <p
                            class="text-lg leading-tight font-bold [overflow-wrap:anywhere] uppercase"
                        >
                            {match.opponent}
                        </p>
                        <p class="nx-data text-[var(--nexus-text-muted)]">
                            Open Room {match.open_room_wib ?? '—'} WIB
                        </p>
                    </div>
                </div>
            </div>
        {/if}
        {#if footer}
            <div
                class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-[var(--nx-hairline)] pt-4"
            >
                {@render footer()}
            </div>
        {/if}
    </div>
</section>
