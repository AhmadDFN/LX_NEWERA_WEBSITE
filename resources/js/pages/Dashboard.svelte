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
    import AppHead from '@/components/AppHead.svelte';

    type NextMatch = {
        id: number;
        status: string;
        opponent: string;
        team: string | null;
        division: { slug: string; name: string };
        series: string | null;
        date_wib: string | null;
        open_room_wib: string | null;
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
        nextMatch = null,
        briefing = [],
        rosterSummary = null,
        agenda = [],
        myTeams = [],
        recentActivity = [],
    }: {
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
</script>

<AppHead title="Lobby — LX NEXUS" />

<div class="min-w-0 space-y-4 [overflow-wrap:anywhere]">
    <!-- REF-01 Lobby Hero -->
    <section
        class="lx-nexus-panel relative isolate overflow-hidden p-5 sm:p-8"
        aria-labelledby="lobby-heading"
    >
        <img
            src="/images/logo-lx.png"
            alt=""
            class="pointer-events-none absolute right-4 bottom-2 -z-10 size-28 object-contain opacity-15 sm:right-8 sm:size-44 sm:opacity-25"
        />
        <p
            class="font-mono text-xs font-semibold tracking-[0.22em] text-[var(--nexus-gold)] uppercase"
        >
            WELCOME TO /// LX NEXUS
        </p>
        <h1
            id="lobby-heading"
            class="mt-2 text-3xl font-extrabold tracking-tight uppercase sm:text-5xl"
        >
            LUXURY ELITE
        </h1>
        <p
            class="mt-2 max-w-2xl text-sm leading-relaxed text-[var(--nexus-text-secondary)] sm:text-base"
        >
            {name ? `Selamat datang, ${name}. ` : 'Selamat datang di LX. '}
            · {roleLabel}
        </p>
    </section>

    <!-- REF-01 44:56 Main Split -->
    <div class="grid gap-5 lg:grid-cols-12">
        <!-- Left 44% (5 cols): Next Match -->
        <article
            class="lx-nexus-gold-frame flex flex-col justify-between gap-5 p-6 lg:col-span-5"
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
                            class="text-2xl font-bold tracking-tight"
                        >
                            {nextMatch.team ?? 'LX'}
                            <span class="text-[var(--nexus-gold)]">VS</span>
                            {nextMatch.opponent}
                        </h2>
                    </div>

                    <dl
                        class="grid grid-cols-2 gap-3 rounded-lg border border-[var(--nexus-border)] bg-[var(--nexus-glass)] p-3 text-sm sm:grid-cols-4"
                    >
                        <div>
                            <dt
                                class="text-xs text-[var(--nexus-text-secondary)]"
                            >
                                Tanggal
                            </dt>
                            <dd class="font-semibold">
                                {nextMatch.date_wib ?? '-'}
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="text-xs text-[var(--nexus-text-secondary)]"
                            >
                                Open Room
                            </dt>
                            <dd class="font-semibold">
                                {nextMatch.open_room_wib ?? '-'} WIB
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="text-xs text-[var(--nexus-text-secondary)]"
                            >
                                Start Game
                            </dt>
                            <dd class="font-semibold">
                                {nextMatch.start_game_wib ?? '-'} WIB
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="text-xs text-[var(--nexus-text-secondary)]"
                            >
                                Status
                            </dt>
                            <dd class="font-semibold">{nextMatch.status}</dd>
                        </div>
                    </dl>
                {:else}
                    <div class="space-y-2" data-state="empty">
                        <h2
                            id="next-match-heading"
                            class="text-xl font-semibold"
                        >
                            Belum ada scrim terjadwal
                        </h2>
                        <p
                            class="text-sm leading-relaxed text-[var(--nexus-text-secondary)]"
                        >
                            Jadwal pertandingan terkonfirmasi akan tampil di
                            sini beserta jam Open Room dan Start Game.
                        </p>
                    </div>
                {/if}
            </div>

            <div class="flex flex-wrap gap-3">
                <Link
                    href={nextMatch?.calendar_date
                        ? `/calendar?date=${nextMatch.calendar_date}&event=${nextMatch.event_id}`
                        : '/calendar'}
                    class="motion-safe:active:scale-[0.98] inline-flex min-h-11 items-center gap-2 rounded-lg bg-[var(--nexus-gold)] px-5 py-2.5 text-sm font-semibold text-slate-950 transition-opacity hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.97]"
                >
                    <CalendarDays class="size-4" aria-hidden="true" />
                    <span>{nextMatch ? 'Detail Jadwal' : 'Buka Jadwal LX'}</span
                    >
                    <ArrowUpRight class="size-4" aria-hidden="true" />
                </Link>
            </div>
        </article>

        <!-- Right 56% (7 cols): Briefing (56%) + Roster (44%) + Recent Activity -->
        <div class="grid gap-4 lg:col-span-7">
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
                            <p
                                class="text-sm text-[var(--nexus-text-secondary)]"
                            >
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
                            <p
                                class="text-xs text-[var(--nexus-text-secondary)]"
                            >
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
        </div>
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
