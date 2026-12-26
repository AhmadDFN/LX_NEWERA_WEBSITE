<script module lang="ts">
    import { dashboard } from '@/routes';

    export const layout = {
        breadcrumbs: [{ title: 'Lobby', href: dashboard() }],
    };
</script>

<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import Activity from 'lucide-svelte/icons/activity';
    import ArrowUpRight from 'lucide-svelte/icons/arrow-up-right';
    import CalendarDays from 'lucide-svelte/icons/calendar-days';
    import RadioTower from 'lucide-svelte/icons/radio-tower';
    import Swords from 'lucide-svelte/icons/swords';
    import Users from 'lucide-svelte/icons/users';
    import { onMount } from 'svelte';
    import AppHead from '@/components/AppHead.svelte';
    import { winRate } from '@/lib/battlePerformance';

    type NextMatch = {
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
        calendar_date: string;
        event_id: number;
    };

    type BriefingItem = { label: string; text: string };
    type RosterSummary = { active: number; published: number } | null;
    type ActivityItem = {
        id: number;
        title: string;
        category: string;
        when_wib: string;
        calendar_date: string;
    };

    let {
        summary,
        divisionsStats = [],
        nextMatch = null,
        briefing = [],
        rosterSummary = null,
        agenda = [],
        myTeams = [],
        recentActivity = [],
    }: {
        summary?: {
            members: number;
            teams: number;
            matches: number;
            upcoming: number;
        };
        divisionsStats?: Array<{
            slug: string;
            name: string;
            played: number;
            wins: number;
            losses: number;
            draws: number;
            points?: number;
            best_placement?: number;
            capacity: { teams: number; starter: number; substitute: number };
            starters: number;
            substitutes: number;
        }>;
        nextMatch?: NextMatch | null;
        briefing?: BriefingItem[];
        rosterSummary?: RosterSummary;
        agenda?: ActivityItem[];
        myTeams?: { division: string; name: string }[];
        recentActivity?: ActivityItem[];
    } = $props();

    const role = $derived(page.props.auth.effectiveRole);
    const name = $derived(
        page.props.auth.viewAs ? null : page.props.auth.user?.name,
    );
    const roleLabel = $derived(
        role === 'superadmin'
            ? 'Superadmin'
            : role === 'management'
              ? 'Management'
              : 'Member',
    );
    const manage = $derived(role === 'management' || role === 'superadmin');
    const actions = $derived([
        ['Jadwal LX', '/calendar', 'WIB'],
        ['Roster & Tim', '/roster', 'LX'],
        ['Battle Records', '/battle-records', 'WR%'],
        ...(manage
            ? [
                  ['Akun Member', '/management/accounts', 'Akun'],
                  ['Impor Roster', '/management/roster/import', 'XLSX'],
                  ['Konten Publik', '/management/content', 'Web'],
              ]
            : [
                  ['Scrim Center', '/scrims', 'VS'],
                  ['Profil Saya', '/settings/profile', 'Akun'],
                  ['Beranda LX', '/', 'Web'],
              ]),
    ]);
    const divisions = [
        ['warfare', 'Warfare'],
        ['detonation', 'Detonation'],
        ['operation', 'Operation'],
    ] as const;
    const totals = $derived(
        divisionsStats
            .filter((d) => d.slug !== 'operation')
            .reduce(
                (acc, d) => ({
                    played: acc.played + d.played,
                    wins: acc.wins + d.wins,
                    losses: acc.losses + d.losses,
                    draws: acc.draws + d.draws,
                }),
                { played: 0, wins: 0, losses: 0, draws: 0 },
            ),
    );
    let now = $state(Date.now());
    onMount(() => {
        const timer = window.setInterval(() => (now = Date.now()), 1000);

        return () => window.clearInterval(timer);
    });
    const countdown = $derived.by(() => {
        const start = Date.parse(nextMatch?.start_iso ?? '');

        if (!Number.isFinite(start)) {
            return 'Jam belum ditentukan';
        }

        const seconds = Math.ceil((start - now) / 1000);

        if (seconds <= 0) {
            return 'Waktu mulai tercapai';
        }

        return [
            Math.floor(seconds / 3600),
            Math.floor(seconds / 60) % 60,
            seconds % 60,
        ]
            .map((n) => String(n).padStart(2, '0'))
            .join(':');
    });
</script>

<AppHead title="Lobby — LX NEXUS" />

<div class="min-w-0 space-y-4 tabular-nums [overflow-wrap:anywhere]">
    <header class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <p
                class="font-mono text-xs tracking-widest text-[var(--nexus-gold)]"
            >
                LX NEXUS / LOBBY
            </p>
            <h1 class="text-2xl font-extrabold tracking-tight">Command Hub</h1>
        </div>
        <p class="text-sm text-[var(--nexus-text-secondary)]">
            {name ? `Selamat datang, ${name}` : 'Luxury Elite'} · {roleLabel}
        </p>
    </header>
    <article
        class="lx-nexus-gold-frame grid items-center gap-5 p-5 sm:p-7 xl:grid-cols-[1fr_auto]"
        aria-labelledby="next-match-heading"
    >
        <div class="space-y-4">
            <div class="flex items-center justify-between gap-2">
                <span
                    class="font-mono text-xs font-semibold tracking-widest text-[var(--nexus-gold)] uppercase"
                >
                    NEXT MATCH
                </span>
                <Swords
                    class="size-4 text-[var(--nexus-gold)]"
                    aria-hidden="true"
                />
            </div>

            {#if nextMatch}
                <div class="space-y-2">
                    <p
                        class="text-xs font-medium tracking-wide text-[var(--nexus-cyan)] uppercase"
                    >
                        {nextMatch.division.name}
                        {#if nextMatch.series}
                            · {nextMatch.series}{/if}
                    </p>
                    <h2
                        id="next-match-heading"
                        class="text-2xl font-extrabold tracking-tight sm:text-4xl"
                    >
                        <img
                            src="/images/logo-lx.png"
                            alt=""
                            class="inline-block size-12 object-contain"
                        />
                        {nextMatch.team ?? 'LX'}
                        <span class="text-[var(--nexus-gold)]">VS</span>
                        {nextMatch.opponent}
                    </h2>
                </div>

                <dl
                    class="grid grid-cols-2 gap-3 rounded-lg border border-[var(--nexus-border)] bg-[var(--nexus-glass)] p-3 text-sm sm:grid-cols-4"
                >
                    <div>
                        <dt class="text-xs text-[var(--nexus-text-secondary)]">
                            Tanggal
                        </dt>
                        <dd class="font-semibold">
                            {nextMatch.date_wib ?? '-'}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[var(--nexus-text-secondary)]">
                            Open Room
                        </dt>
                        <dd class="font-semibold">
                            {nextMatch.open_room_wib
                                ? `${nextMatch.open_room_wib} WIB`
                                : '—'}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[var(--nexus-text-secondary)]">
                            Start Game
                        </dt>
                        <dd class="font-semibold">
                            {nextMatch.start_game_wib
                                ? `${nextMatch.start_game_wib} WIB`
                                : '—'}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-[var(--nexus-text-secondary)]">
                            Status
                        </dt>
                        <dd class="font-semibold">{nextMatch.status}</dd>
                    </div>
                </dl>
            {:else}
                <div class="space-y-2" data-state="empty">
                    <h2 id="next-match-heading" class="text-xl font-semibold">
                        Belum ada scrim terjadwal
                    </h2>
                    <p
                        class="text-sm leading-relaxed text-[var(--nexus-text-secondary)]"
                    >
                        Jadwal pertandingan terkonfirmasi akan tampil di sini
                        beserta jam Open Room dan Start Game.
                    </p>
                </div>
            {/if}
        </div>

        <div class="space-y-3 xl:text-right">
            {#if nextMatch}<div>
                    <p
                        class="font-mono text-xs tracking-widest uppercase text-[var(--nexus-text-secondary)]"
                    >
                        Countdown WIB
                    </p>
                    <p
                        role="timer"
                        class="font-mono font-bold text-[var(--nexus-cyan)] {countdown.includes(
                            ':',
                        )
                            ? 'text-3xl'
                            : 'text-sm'}"
                    >
                        {countdown}
                    </p>
                </div>{/if}
            <div class="flex flex-wrap gap-3 xl:flex-col">
                <Link
                    href="/scrims"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-[#d4af37] px-4 text-sm font-bold text-slate-950 hover:brightness-110 motion-safe:active:scale-[0.97]"
                    ><Swords class="size-4" />Buka Lobby Scrim</Link
                >
                <Link
                    href={nextMatch?.calendar_date
                        ? `/calendar?date=${nextMatch.calendar_date}&event=${nextMatch.event_id}`
                        : '/calendar'}
                    class="motion-safe:active:scale-[0.98] inline-flex min-h-11 items-center gap-2 rounded-lg border border-[var(--nexus-border)] px-4 py-2 text-sm font-semibold transition-opacity hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.97]"
                >
                    <CalendarDays class="size-4" aria-hidden="true" />
                    <span>{nextMatch ? 'Detail Jadwal' : 'Buka Jadwal LX'}</span
                    >
                    <ArrowUpRight class="size-4" aria-hidden="true" />
                </Link>
            </div>
        </div>
    </article>
    {#if summary}
        <dl class="lx-nexus-panel grid grid-cols-2 gap-4 p-4 sm:grid-cols-4">
            {#each [['Member', summary.members], ['Tim', summary.teams], ['Pertandingan', summary.matches], ['Mendatang', summary.upcoming]] as [label, value] (label)}
                <div class="border-l-2 border-[var(--nexus-cyan)] pl-3">
                    <dt class="text-xs text-[var(--nexus-text-secondary)]">
                        {label}
                    </dt>
                    <dd class="text-2xl font-bold">{value}</dd>
                </div>
            {/each}
        </dl>
    {:else}<p>Ringkasan belum tersedia.</p>{/if}
    <section class="lx-nexus-panel p-4">
        <h2 class="font-semibold">Division WR & Readiness</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            {#snippet record(stats: typeof totals)}<p
                    class="text-2xl font-bold text-[var(--nexus-cyan)]"
                >
                    {winRate(stats)} <span class="text-xs">WR</span>
                </p>
                <p class="text-xs text-[var(--nexus-text-secondary)]">
                    {stats.played
                        ? `${stats.wins}W · ${stats.losses}L · ${stats.draws}D`
                        : 'Belum ada hasil'}
                </p>{/snippet}
            <div class="space-y-1 p-3">
                <h3 class="font-semibold text-[var(--nexus-gold)]">
                    Warfare & Detonation
                </h3>
                {@render record(totals)}
            </div>
            {#each divisions as [slug, label] (slug)}
                {@const stats = divisionsStats.find((d) => d.slug === slug)}
                {@const main = stats?.capacity.starter ?? 0}
                {@const reserve = stats?.capacity.substitute ?? 0}
                <div
                    class="space-y-1 rounded-lg border border-[var(--nexus-border)] p-3"
                >
                    <h3
                        class="flex flex-wrap justify-between gap-1 font-semibold"
                    >
                        {stats?.name ?? label}<span
                            class="font-mono text-sm text-[var(--nexus-gold)]"
                            >{stats?.capacity.teams ?? 0} tim · {main}+{reserve}</span
                        >
                    </h3>
                    {#if stats}
                        {#if slug === 'operation'}
                            <p class="text-xl font-bold tabular-nums">
                                {stats.played ? `${stats.points} poin` : '—'}
                            </p>
                            <p class="text-xs">
                                {stats.played
                                    ? `Peringkat terbaik #${stats.best_placement}`
                                    : 'Belum ada hasil'}
                            </p>
                        {:else}
                            {@render record(stats)}
                        {/if}
                        <p class="pt-2 text-xs">
                            {#if main + reserve === 0}Belum ada tim{:else}Starter
                                {stats.starters}/{main} · Cadangan {stats.substitutes}/{reserve}{/if}
                        </p>
                        <div
                            class="flex h-1 overflow-hidden rounded-full bg-[var(--nexus-border)]"
                        >
                            <span
                                class="bg-[var(--nexus-cyan)]"
                                style:width={`${(100 * Math.min(main, stats.starters)) / Math.max(1, main + reserve)}%`}
                            ></span><span
                                class="bg-[var(--nexus-gold)]"
                                style:width={`${(100 * Math.min(reserve, stats.substitutes)) / Math.max(1, main + reserve)}%`}
                            ></span>
                        </div>
                    {:else}<p
                            class="text-sm text-[var(--nexus-text-secondary)]"
                        >
                            Data divisi belum tersedia.
                        </p>{/if}
                </div>
            {/each}
        </div>
    </section>
    <nav
        aria-label="Quick Actions"
        class="grid grid-cols-2 gap-3 sm:grid-cols-3 2xl:grid-cols-6"
    >
        {#each actions as [label, href, tag] (href)}<Link
                {href}
                class="lx-nexus-panel space-y-2 p-4 text-sm font-semibold hover:text-[var(--nexus-cyan)] focus-visible:outline-2 motion-safe:active:scale-[0.98]"
                ><span
                    class="flex items-center justify-between font-mono text-xs text-[var(--nexus-gold)] uppercase"
                    >{tag}<ArrowUpRight
                        class="size-4"
                        aria-hidden="true"
                    /></span
                ><span class="block">{label}</span></Link
            >{/each}
    </nav>
    <div class="grid gap-4 sm:grid-cols-12">
        <!-- Daily Briefing -->
        <article
            class="lx-nexus-panel flex flex-col justify-between gap-3 p-5 sm:col-span-7"
            aria-labelledby="briefing-heading"
        >
            <div class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2
                        id="briefing-heading"
                        class="font-mono text-xs font-semibold tracking-widest text-[var(--nexus-cyan)] uppercase"
                    >
                        DAILY BRIEFING
                    </h2>
                    <RadioTower
                        class="size-4 text-[var(--nexus-cyan)]"
                        aria-hidden="true"
                    />
                </div>
                {#if briefing.length > 0}
                    <ul class="space-y-2 text-sm">
                        {#each briefing as item (item.label)}
                            <li class="flex items-start gap-2">
                                <span
                                    class="mt-1.5 size-1.5 shrink-0 rotate-45 border border-[var(--nexus-gold)]"
                                    aria-hidden="true"
                                ></span>
                                <span
                                    ><strong class="font-medium"
                                        >{item.label}:</strong
                                    >
                                    <span
                                        class="text-[var(--nexus-text-secondary)]"
                                        >{item.text}</span
                                    ></span
                                >
                            </li>
                        {/each}
                    </ul>
                {:else}
                    <p class="text-sm text-[var(--nexus-text-secondary)]">
                        Belum ada catatan harian.
                    </p>
                {/if}
            </div>
            <Link
                href="/calendar"
                class="motion-safe:active:scale-[0.98] inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-[var(--nexus-cyan)] hover:underline"
            >
                <span>Lihat agenda lengkap</span>
                <ArrowUpRight class="size-4" aria-hidden="true" />
            </Link>
        </article>

        <!-- Roster Status -->
        <article
            class="lx-nexus-panel flex flex-col justify-between gap-3 p-5 sm:col-span-5"
            aria-labelledby="roster-heading"
        >
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <h2
                        id="roster-heading"
                        class="font-mono text-xs font-semibold tracking-widest text-[var(--nexus-gold)] uppercase"
                    >
                        {myTeams.length ? 'MY TEAM' : 'ROSTER STATUS'}
                    </h2>
                    <Users
                        class="size-4 text-[var(--nexus-gold)]"
                        aria-hidden="true"
                    />
                </div>
                {#each myTeams as team (team)}<p class="font-semibold">
                        {team.name}
                        <span
                            class="block text-xs text-[var(--nexus-text-secondary)]"
                            >{team.division}</span
                        >
                    </p>{:else}<p
                        class="text-3xl font-extrabold tracking-tight"
                    >
                        {rosterSummary ? rosterSummary.active : '—'}
                    </p>
                    <p class="text-xs text-[var(--nexus-text-secondary)]">
                        {rosterSummary
                            ? `${rosterSummary.published} profil tampil di roster publik`
                            : 'Data roster belum tersedia'}
                    </p>{/each}
            </div>
            <Link
                href="/roster"
                class="motion-safe:active:scale-[0.98] inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-[var(--nexus-gold)] hover:underline"
            >
                <span>Buka Roster Publik</span>
                <ArrowUpRight class="size-4" aria-hidden="true" />
            </Link>
        </article>
    </div>
    <div class="grid gap-4 lg:grid-cols-2">
        <article class="lx-nexus-panel min-w-0 p-5">
            <h2
                class="mb-3 font-mono text-xs font-semibold tracking-widest text-[var(--nexus-cyan)]"
            >
                AGENDA MENDATANG
            </h2>
            <ul class="divide-y divide-[var(--nexus-border)] text-sm">
                {#each agenda as event (event.id)}<li>
                        <Link
                            href={`/calendar?date=${event.calendar_date}&event=${event.id}`}
                            class="motion-safe:active:scale-[0.98] flex min-h-11 flex-wrap items-center justify-between gap-2 py-2 hover:text-[var(--nexus-cyan)]"
                            ><span>{event.title}</span><span class="text-xs"
                                >{event.when_wib} WIB</span
                            ></Link
                        >
                    </li>{:else}<li>Belum ada agenda mendatang.</li>{/each}
            </ul>
        </article>
        <article
            class="lx-nexus-panel min-w-0 p-5 space-y-3"
            aria-labelledby="activity-heading"
        >
            <div class="flex items-center justify-between gap-2">
                <h2
                    id="activity-heading"
                    class="font-mono text-xs font-semibold tracking-widest text-[var(--nexus-cyan)] uppercase"
                >
                    RECENT ACTIVITY
                </h2>
                <Activity
                    class="size-4 text-[var(--nexus-cyan)]"
                    aria-hidden="true"
                />
            </div>

            {#if recentActivity.length > 0}
                <ul class="divide-y divide-[var(--nexus-border)] text-sm">
                    {#each recentActivity as act (act.id)}
                        <li
                            class="flex flex-wrap items-center justify-between gap-2 py-2"
                        >
                            <span
                                class="min-w-0 font-medium [overflow-wrap:anywhere]"
                                >{act.title}</span
                            >
                            <span
                                class="text-xs text-[var(--nexus-text-secondary)]"
                                >{act.when_wib} WIB</span
                            >
                        </li>
                    {/each}
                </ul>
            {:else}
                <p class="text-sm text-[var(--nexus-text-secondary)]">
                    Belum ada aktivitas kalender dalam 7 hari terakhir.
                </p>
            {/if}
        </article>
    </div>
</div>
