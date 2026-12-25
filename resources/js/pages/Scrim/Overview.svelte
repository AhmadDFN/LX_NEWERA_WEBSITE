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
    import { Link } from '@inertiajs/svelte';
    import ArrowUpRight from 'lucide-svelte/icons/arrow-up-right';
    import CalendarDays from 'lucide-svelte/icons/calendar-days';
    import Crosshair from 'lucide-svelte/icons/crosshair';
    import Flame from 'lucide-svelte/icons/flame';
    import Plus from 'lucide-svelte/icons/plus';
    import Shield from 'lucide-svelte/icons/shield';
    import Swords from 'lucide-svelte/icons/swords';
    import Trophy from 'lucide-svelte/icons/trophy';
    import AppHead from '@/components/AppHead.svelte';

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

    const modeStyle = (slug: string) =>
        slug === 'warfare'
            ? {
                  border: 'border-l-4 border-l-[#22C55E]',
                  icon: Crosshair,
                  color: 'text-[#22C55E]',
              }
            : slug === 'detonation'
              ? {
                    border: 'border-l-4 border-l-[#EF4444]',
                    icon: Flame,
                    color: 'text-[#EF4444]',
                }
              : {
                    border: 'border-l-4 border-l-[#3B82F6]',
                    icon: Shield,
                    color: 'text-[#3B82F6]',
                };
</script>

<AppHead title="Scrim Center — LX NEXUS" />

<div class="grid gap-6 lg:grid-cols-12">
    <!-- REF-02 Contextual XMB Rail (232px / 3 cols) -->
    <aside class="space-y-3 lg:col-span-3" aria-label="Navigasi Scrim Center">
        <nav class="lx-nexus-panel space-y-1 p-3">
            {#if canManage}
                <Link
                    href="/management/scrims/builder"
                    class="mb-3 flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-[var(--nexus-gold)] px-4 py-2.5 text-sm font-semibold text-slate-950 transition-opacity hover:opacity-90"
                >
                    <Plus class="size-4" aria-hidden="true" />
                    <span>Buat Scrim</span>
                </Link>
            {/if}
            <Link
                href="/scrims"
                class="flex min-h-11 items-center gap-2.5 rounded-md border-l-3 border-l-[var(--nexus-gold)] bg-[var(--nexus-glass)] px-3 py-2 text-sm font-semibold text-[var(--nexus-gold)]"
            >
                <Swords class="size-4" aria-hidden="true" />
                <span>Overview</span>
            </Link>
            <Link
                href="/calendar"
                class="flex min-h-11 items-center gap-2.5 rounded-md px-3 py-2 text-sm text-[var(--nexus-text-secondary)] hover:bg-[var(--nexus-glass)] hover:text-[var(--nexus-text)]"
            >
                <CalendarDays class="size-4" aria-hidden="true" />
                <span>Jadwal</span>
            </Link>
            {#if canManage}
                <Link
                    href="/management/scrims"
                    class="flex min-h-11 items-center gap-2.5 rounded-md px-3 py-2 text-sm text-[var(--nexus-text-secondary)] hover:bg-[var(--nexus-glass)] hover:text-[var(--nexus-text)]"
                >
                    <span>Negosiasi</span>
                </Link>
                <Link
                    href="/management/scrims/records"
                    class="flex min-h-11 items-center gap-2.5 rounded-md px-3 py-2 text-sm text-[var(--nexus-text-secondary)] hover:bg-[var(--nexus-glass)] hover:text-[var(--nexus-text)]"
                >
                    <Trophy class="size-4" aria-hidden="true" />
                    <span>Hasil &amp; Media</span>
                </Link>
            {/if}
        </nav>
    </aside>

    <!-- Main War Room Workspace (9 cols) -->
    <div class="space-y-6 lg:col-span-9">
        <!-- Division Selector Strip: All + 3 Division Cards -->
        <div
            class="grid gap-3 sm:grid-cols-4"
            role="navigation"
            aria-label="Filter divisi scrim"
        >
            <Link
                href="/scrims"
                class={`lx-nexus-panel flex min-h-11 items-center justify-center rounded-lg px-4 py-3 text-sm font-semibold transition-colors ${!activeDivision ? 'border-[var(--nexus-gold)] text-[var(--nexus-gold)]' : 'text-[var(--nexus-text-secondary)] hover:text-[var(--nexus-text)]'}`}
            >
                Semua Divisi
            </Link>
            {#each divisions as div (div.slug)}
                {@const style = modeStyle(div.slug)}
                {@const Icon = style.icon}
                <Link
                    href={`/scrims?division=${div.slug}`}
                    class={`lx-nexus-panel flex min-h-16 items-center gap-3 rounded-lg px-4 py-3 transition-colors ${style.border} ${activeDivision === div.slug ? 'ring-1 ring-[var(--nexus-gold)]' : ''}`}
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
                            ? `/calendar?date=${featured.calendar_date}`
                            : '/calendar'}
                        class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-[var(--nexus-gold)] px-5 py-2.5 text-sm font-semibold text-slate-950"
                    >
                        <span>Detail Jadwal</span>
                        <ArrowUpRight class="size-4" aria-hidden="true" />
                    </Link>
                    {#if canManage}
                        <Link
                            href="/management/scrims/records"
                            class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-[var(--nexus-border)] px-4 py-2.5 text-sm font-medium"
                        >
                            Hasil &amp; Media
                        </Link>
                    {/if}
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
                            href="/scrims"
                            class="inline-flex min-h-11 items-center text-sm font-medium text-[var(--nexus-cyan)] hover:underline"
                        >
                            Tampilkan semua divisi
                        </Link>
                    {/if}
                </div>
            {/if}
        </section>

        <!-- Bottom Summary Panels -->
        <div
            class={`grid gap-4 ${canManage ? 'md:grid-cols-3' : 'md:grid-cols-2'}`}
        >
            <article class="lx-nexus-panel space-y-3 p-5">
                <h2
                    class="font-mono text-xs font-semibold tracking-widest text-[var(--nexus-cyan)] uppercase"
                >
                    UPCOMING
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
                                    {item.date_wib} · {item.open_room_wib} WIB
                                </p>
                            </li>
                        {/each}
                    </ul>
                {:else}
                    <p class="text-sm text-[var(--nexus-text-secondary)]">
                        Belum ada jadwal mendatang.
                    </p>
                {/if}
            </article>

            <article class="lx-nexus-panel space-y-3 p-5">
                <h2
                    class="font-mono text-xs font-semibold tracking-widest text-[var(--nexus-gold)] uppercase"
                >
                    RECENT RESULTS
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
                <article class="lx-nexus-panel space-y-3 p-5">
                    <div class="flex items-center justify-between gap-2">
                        <h2
                            class="font-mono text-xs font-semibold tracking-widest text-[var(--nexus-cyan)] uppercase"
                        >
                            NEGOTIATION
                        </h2>
                        <Link
                            href="/management/scrims"
                            class="text-xs text-[var(--nexus-cyan)] hover:underline"
                        >
                            Semua
                        </Link>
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
