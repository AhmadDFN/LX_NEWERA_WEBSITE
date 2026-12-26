<script module lang="ts">
    import { dashboard } from '@/routes';

    export const layout = {
        breadcrumbs: [
            { title: 'Lobby', href: dashboard() },
            { title: 'Scrim Center', href: '/scrims' },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import ArrowUpRight from 'lucide-svelte/icons/arrow-up-right';

    import Crosshair from 'lucide-svelte/icons/crosshair';
    import Flame from 'lucide-svelte/icons/flame';

    import Shield from 'lucide-svelte/icons/shield';

    import AppHead from '@/components/AppHead.svelte';
    import LiveRsvp from '@/components/scrims/LiveRsvp.svelte';
    import type { ResponseSummary } from '@/components/scrims/LiveRsvp.svelte';
    import { context, scrimLink } from '@/components/scrims/navigation';
    import ScrimAdminTabs from '@/components/scrims/ScrimAdminTabs.svelte';

    type MatchSummary = {
        id: number;
        status: string;
        opponent: string;
        team: string;
        division: { slug: string; name: string };
        series: string;
        date_wib: string;
        open_room_wib: string;
        start_game_wib: string;
        rsvp_deadline_wib: string | null;
        calendar_event_id: number | null;
        rsvp?: ResponseSummary | null;
        calendar_date: string | null;
    };

    type NegotiationSummary = {
        id: number;
        status: string;
        opponent: string;
        division: string;
    };

    let {
        divisions = [],
        activeDivision = null,
        featured = null,
        upcoming = [],
        recentResults = [],
        negotiations = [],
        canManage = false,
    }: {
        divisions?: { slug: string; name: string }[];
        activeDivision?: string | null;
        featured?: MatchSummary | null;
        upcoming?: MatchSummary[];
        recentResults?: MatchSummary[];
        negotiations?: NegotiationSummary[];
        canManage?: boolean;
    } = $props();

    const polling = $derived(upcoming.some((item) => item.rsvp));
    $effect(() => {
        if (!polling) {
            return;
        }

        const poll = router.poll(15000, { only: ['featured', 'upcoming'] });

        return () => poll.stop();
    });

    function filterLink(slug?: string) {
        const params = context();

        if (slug) {
            params.set('division', slug);
        } else {
            params.delete('division');
        }

        return params.size ? `/scrims?${params}` : '/scrims';
    }

    const modeStyle = (slug: string) =>
        slug === 'warfare'
            ? {
                  border: 'border-l-4 border-l-[var(--nexus-warfare)]',
                  icon: Crosshair,
                  color: 'text-[var(--nexus-warfare)]',
              }
            : slug === 'detonation'
              ? {
                    border: 'border-l-4 border-l-[var(--nexus-detonation)]',
                    icon: Flame,
                    color: 'text-[var(--nexus-detonation)]',
                }
              : {
                    border: 'border-l-4 border-l-[var(--nexus-operation)]',
                    icon: Shield,
                    color: 'text-[var(--nexus-operation)]',
                };
</script>

<AppHead title="Scrim Center — LX NEXUS" />

<div class="min-w-0 space-y-4 [overflow-wrap:anywhere]">
    {#if canManage}<ScrimAdminTabs active="overview" />{/if}
    <div class="space-y-6">
        <div
            class="grid grid-cols-2 gap-3 lg:grid-cols-4"
            role="navigation"
            aria-label="Filter divisi scrim"
        >
            <Link
                href={filterLink()}
                aria-current={!activeDivision ? 'page' : undefined}
                class={`lx-nexus-panel min-w-0 aria-current:underline motion-safe:active:scale-[0.97] flex min-h-11 items-center justify-center rounded-lg px-4 py-3 text-sm font-semibold transition-colors ${!activeDivision ? 'border-[var(--nexus-gold)] text-[var(--nexus-gold)]' : 'text-[var(--nexus-text-secondary)] hover:text-[var(--nexus-text)]'}`}
            >
                Semua Divisi
            </Link>
            {#each divisions as div (div.slug)}
                {@const style = modeStyle(div.slug)}
                {@const Icon = style.icon}
                <Link
                    href={filterLink(div.slug)}
                    aria-current={activeDivision === div.slug
                        ? 'page'
                        : undefined}
                    class={`lx-nexus-panel min-w-0 aria-current:underline motion-safe:active:scale-[0.97] flex min-h-16 items-center gap-2 rounded-lg px-2 py-3 transition-colors ${style.border} ${activeDivision === div.slug ? 'ring-1 ring-[var(--nexus-gold)]' : ''}`}
                >
                    <Icon
                        class={`size-5 shrink-0 ${style.color}`}
                        aria-hidden="true"
                    />
                    <span class="font-semibold">{div.name}</span>
                </Link>
            {/each}
        </div>

        <!-- Featured Match Banner -->
        <section
            class="lx-nexus-gold-frame space-y-4 p-6"
            aria-labelledby="featured-scrim-heading"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span
                    class="font-mono text-xs font-semibold tracking-widest text-[var(--nexus-gold)] uppercase"
                >
                    FEATURED MATCH
                </span>
                {#if featured}
                    <span
                        class="rounded border border-[var(--nexus-border)] px-2.5 py-0.5 text-xs font-medium"
                    >
                        {featured.status}
                    </span>
                {/if}
            </div>

            {#if featured}
                <div class="space-y-1">
                    <p
                        class="text-xs font-medium tracking-wide text-[var(--nexus-cyan)] uppercase"
                    >
                        {featured.division.name} · {featured.series}
                    </p>
                    <h1
                        id="featured-scrim-heading"
                        class="text-2xl font-extrabold tracking-tight sm:text-3xl"
                    >
                        {featured.team}
                        <span class="text-[var(--nexus-gold)]">VS</span>
                        {featured.opponent}
                    </h1>
                </div>
                <dl
                    class="grid grid-cols-2 gap-3 rounded-lg border border-[var(--nexus-border)] bg-[var(--nexus-glass)] p-3 text-sm sm:grid-cols-4"
                >
                    <div>
                        <dt class="text-xs text-[var(--nexus-text-secondary)]">
                            Tanggal
                        </dt>
                        <dd class="font-semibold">{featured.date_wib}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[var(--nexus-text-secondary)]">
                            Open Room
                        </dt>
                        <dd class="font-semibold">
                            {featured.open_room_wib} WIB
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[var(--nexus-text-secondary)]">
                            Start Game
                        </dt>
                        <dd class="font-semibold">
                            {featured.start_game_wib} WIB
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[var(--nexus-text-secondary)]">
                            Seri
                        </dt>
                        <dd class="font-semibold">{featured.series}</dd>
                    </div>
                </dl>
                <div class="flex flex-wrap gap-3">
                    <Link
                        href={featured.calendar_date
                            ? `/calendar?date=${featured.calendar_date}&event=${featured.calendar_event_id}`
                            : '/calendar'}
                        class="motion-safe:active:scale-[0.97] inline-flex min-h-11 items-center gap-2 rounded-lg bg-[var(--nexus-gold)] px-5 py-2.5 text-sm font-semibold text-[var(--nexus-canvas)]"
                    >
                        <span>Detail Jadwal</span>
                        <ArrowUpRight class="size-4" aria-hidden="true" />
                    </Link>
                </div>
            {:else}
                <div class="space-y-3" data-state="empty">
                    <h1
                        id="featured-scrim-heading"
                        class="text-xl font-semibold"
                    >
                        Belum ada scrim terjadwal{activeDivision
                            ? ` untuk divisi ini`
                            : ''}
                    </h1>
                    {#if activeDivision}
                        <Link
                            href={filterLink()}
                            class="motion-safe:active:scale-[0.97] inline-flex min-h-11 items-center text-sm font-medium text-[var(--nexus-cyan)] hover:underline"
                        >
                            Tampilkan semua divisi
                        </Link>
                    {/if}
                </div>
            {/if}
        </section>

        <!-- Bottom Summary Panels -->
        <div
            class={`grid gap-4 ${canManage ? 'xl:grid-cols-3' : 'md:grid-cols-2'}`}
        >
            <article class="lx-nexus-panel min-w-0 space-y-3 p-3 sm:p-5">
                <h2
                    class="font-mono text-xs font-semibold tracking-widest text-[var(--nexus-cyan)] uppercase"
                >
                    Mendatang
                </h2>
                {#if upcoming.length > 0}
                    <ul class="divide-y divide-[var(--nexus-border)] text-sm">
                        {#each upcoming as item (item.id)}
                            <li class="py-2">
                                <p class="font-medium">
                                    {item.team} vs {item.opponent}
                                </p>
                                <p
                                    class="text-xs text-[var(--nexus-text-secondary)]"
                                >
                                    {item.division.name} · {item.date_wib} · {item.open_room_wib}
                                    WIB
                                </p>
                                {#if item.rsvp}
                                    <p class="text-xs">
                                        Batas RSVP: {item.rsvp_deadline_wib} WIB
                                    </p>
                                    <LiveRsvp
                                        matchId={item.id}
                                        response={item.rsvp}
                                    />
                                {/if}
                                {#if canManage}<Link
                                        href={scrimLink(
                                            'matches',
                                            item.id,
                                            'overview',
                                        )}
                                        class="inline-flex min-h-11 items-center text-sm text-[var(--nexus-cyan)] underline motion-safe:active:scale-[0.97]"
                                        >Kelola jadwal</Link
                                    >{/if}
                            </li>
                        {/each}
                    </ul>
                {:else}
                    <p class="text-sm text-[var(--nexus-text-secondary)]">
                        Belum ada jadwal mendatang.
                    </p>
                {/if}
            </article>

            <article class="lx-nexus-panel min-w-0 space-y-3 p-3 sm:p-5">
                <h2
                    class="font-mono text-xs font-semibold tracking-widest text-[var(--nexus-gold)] uppercase"
                >
                    Hasil terbaru
                </h2>
                {#if recentResults.length > 0}
                    <ul class="divide-y divide-[var(--nexus-border)] text-sm">
                        {#each recentResults as item (item.id)}
                            <li class="py-2">
                                <p class="font-medium">
                                    {item.team} vs {item.opponent}
                                </p>
                                <p
                                    class="text-xs text-[var(--nexus-text-secondary)]"
                                >
                                    {item.division.name} · {item.date_wib}
                                </p>
                                {#if canManage}<Link
                                        href={scrimLink(
                                            'records',
                                            item.id,
                                            'overview',
                                        )}
                                        class="inline-flex min-h-11 items-center text-sm text-[var(--nexus-cyan)] underline motion-safe:active:scale-[0.97]"
                                        >Buka hasil</Link
                                    >{/if}
                            </li>
                        {/each}
                    </ul>
                {:else}
                    <p class="text-sm text-[var(--nexus-text-secondary)]">
                        Belum ada hasil pertandingan tercatat.
                    </p>
                {/if}
            </article>

            {#if canManage}
                <article class="lx-nexus-panel min-w-0 space-y-3 p-3 sm:p-5">
                    <div class="flex items-center justify-between gap-2">
                        <h2
                            class="font-mono text-xs font-semibold tracking-widest text-[var(--nexus-cyan)] uppercase"
                        >
                            Negosiasi
                        </h2>
                    </div>
                    {#if negotiations.length > 0}
                        <ul
                            class="divide-y divide-[var(--nexus-border)] text-sm"
                        >
                            {#each negotiations as item (item.id)}
                                <li class="py-2">
                                    <p class="font-medium">{item.opponent}</p>
                                    <p
                                        class="text-xs text-[var(--nexus-text-secondary)]"
                                    >
                                        {item.division} · {item.status}
                                    </p>
                                    {#if canManage}<Link
                                            href={scrimLink(
                                                'builder',
                                                item.id,
                                                'overview',
                                            )}
                                            class="inline-flex min-h-11 items-center text-sm text-[var(--nexus-cyan)] underline motion-safe:active:scale-[0.97]"
                                            >Lanjutkan</Link
                                        >{/if}
                                </li>
                            {/each}
                        </ul>
                    {:else}
                        <p class="text-sm text-[var(--nexus-text-secondary)]">
                            Tidak ada negosiasi terbuka.
                        </p>
                    {/if}
                </article>
            {/if}
        </div>
    </div>
</div>
