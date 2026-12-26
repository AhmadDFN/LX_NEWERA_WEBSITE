<script module lang="ts">
    import { dashboard } from '@/routes';

    export const layout = {
        breadcrumbs: [{ title: 'Lobby', href: dashboard() }],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import PageHeader from '@/components/dashboard/PageHeader.svelte';
    import AgendaPanel from '@/components/lobby/AgendaPanel.svelte';
    import type { AgendaItem } from '@/components/lobby/AgendaPanel.svelte';
    import DivisionCard from '@/components/lobby/DivisionCard.svelte';
    import type { DivisionStats } from '@/components/lobby/DivisionCard.svelte';
    import NextMatchPanel from '@/components/lobby/NextMatchPanel.svelte';
    import type { NextMatch } from '@/components/lobby/NextMatchPanel.svelte';
    import { winRate } from '@/lib/battlePerformance';

    type Result = {
        id: number;
        division: string;
        opponent: string | null;
        date: string | null;
        score_for: number | null;
        score_against: number | null;
        result: 'win' | 'loss' | 'draw' | 'points';
        points: number | null;
    };

    let {
        summary,
        divisionsStats = [],
        recentResults = [],
        nextMatch = null,
        briefing = [],
        rosterSummary = null,
        agenda = [],
        myTeams = [],
        recentActivity = [],
        pendingWork = null,
        pathways = null,
    }: {
        summary: {
            members: number;
            teams: number;
            matches: number;
            upcoming: number;
        };
        divisionsStats?: DivisionStats[];
        recentResults?: Result[];
        nextMatch?: NextMatch | null;
        briefing?: { label: string; text: string }[];
        rosterSummary?: { active: number; published: number } | null;
        agenda?: AgendaItem[];
        myTeams?: { division: string; name: string }[];
        recentActivity?: AgendaItem[];
        pendingWork?: { negotiations: number; unplaced: number } | null;
        pathways?: {
            competitive: number;
            casual: number;
            trial: number;
        } | null;
    } = $props();

    const today = new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'full',
        timeZone: 'Asia/Jakarta',
    }).format(new Date());
    const shortDate = new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        timeZone: 'Asia/Jakarta',
    });
    const note = (label: string) =>
        briefing.find((item) => item.label === label)?.text.replace(/\.$/, '');
    // Operation is scored by points, so it never enters the combined win rate.
    const combined = $derived(
        winRate(
            divisionsStats
                .filter((division) => division.slug !== 'operation')
                .reduce(
                    (total, division) => ({
                        played: total.played + division.played,
                        wins: total.wins + division.wins,
                    }),
                    { played: 0, wins: 0 },
                ),
        ),
    );
    const figures = $derived([
        ['Member', summary.members],
        ['Tim', summary.teams],
        ['Pertandingan', summary.matches],
        ['Mendatang', summary.upcoming],
        ['WR Warfare & Detonation', combined],
    ]);
    const tasks = $derived(
        pendingWork
            ? [
                  {
                      count: pendingWork.negotiations,
                      label: 'negosiasi scrim perlu ditinjau',
                      href: '/management/scrims',
                  },
                  {
                      count: pendingWork.unplaced,
                      label: 'pemain aktif belum punya divisi',
                      href: '/management/roster?tab=placement',
                  },
              ].filter((task) => task.count > 0)
            : [],
    );
    const outcomes = {
        win: 'Menang',
        loss: 'Kalah',
        draw: 'Seri',
        points: 'Poin',
    };

    const polling = $derived(Boolean(nextMatch?.rsvp));
    $effect(() => {
        if (!polling) {
            return;
        }

        const poll = router.poll(
            15000,
            { only: ['nextMatch'] },
            { background: 'pause' },
        );

        return () => poll.stop();
    });
    const textLink =
        'inline-flex min-h-11 items-center text-sm font-medium text-[var(--nexus-cyan)] hover:underline focus-visible:outline-2 focus-visible:outline-[var(--nexus-cyan)]';
</script>

<AppHead title="Lobby — LX NEXUS" />

<div class="min-w-0 space-y-6 [overflow-wrap:anywhere]">
    {#snippet request()}
        <Link
            href="/management/scrims/builder"
            class="inline-flex min-h-11 items-center rounded-lg bg-[#d4af37] px-5 text-sm font-semibold text-slate-950 transition-opacity hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.98]"
            >Request Scrim</Link
        >
    {/snippet}
    <PageHeader
        title="Lobby"
        meta={`${today} WIB`}
        actions={pendingWork ? request : undefined}
    />

    <NextMatchPanel match={nextMatch} />

    <dl class="flex flex-wrap gap-x-8 gap-y-3 text-sm">
        {#each figures as [label, value] (label)}
            <div class="flex items-baseline gap-2">
                <dt class="text-[var(--nexus-text-secondary)]">{label}</dt>
                <dd class="font-medium tabular-nums">{value}</dd>
            </div>
        {/each}
    </dl>

    {#if divisionsStats.length}
        <section
            aria-label="Divisi"
            class="grid gap-4 md:grid-cols-2 xl:grid-cols-3"
        >
            {#each divisionsStats as stats (stats.slug)}
                <DivisionCard {stats} />
            {/each}
        </section>
    {/if}

    <div class="grid gap-4 lg:grid-cols-2">
        {#if pendingWork}
            <section
                class="lx-nexus-panel min-w-0 p-5"
                aria-labelledby="work-heading"
            >
                <h2 id="work-heading" class="font-medium">Perlu ditindak</h2>
                {#if tasks.length}
                    <ul
                        class="mt-3 divide-y divide-[var(--nx-hairline)] text-sm"
                    >
                        {#each tasks as task (task.href)}
                            <li>
                                <Link
                                    href={task.href}
                                    class="flex min-h-14 items-center gap-4 py-2 hover:text-[var(--nexus-cyan)] focus-visible:outline-2 focus-visible:outline-[var(--nexus-cyan)]"
                                >
                                    <span
                                        class="min-w-8 text-xl font-medium tabular-nums"
                                        >{task.count}</span
                                    >
                                    <span>{task.label}</span>
                                </Link>
                            </li>
                        {/each}
                    </ul>
                {:else}<p
                        class="mt-3 py-3 text-sm text-[var(--nexus-text-secondary)]"
                    >
                        Tidak ada tugas menunggu
                    </p>{/if}
            </section>
        {/if}

        <section
            class={[
                'lx-nexus-panel min-w-0 p-5',
                !pendingWork && 'lg:col-span-2',
            ]}
            aria-labelledby="results-heading"
        >
            <div class="flex min-h-6 items-center justify-between gap-3">
                <h2 id="results-heading" class="font-medium">Hasil terbaru</h2>
                {#if recentResults.length}<Link
                        href="/battle-records"
                        class={`${textLink} -my-2.5`}>Lihat semua</Link
                    >{/if}
            </div>
            {#if recentResults.length}
                <ul class="mt-3 divide-y divide-[var(--nx-hairline)] text-sm">
                    {#each recentResults as result (result.id)}
                        <li
                            class="flex min-h-14 items-center justify-between gap-4 py-2"
                        >
                            <span class="min-w-0">
                                <span class="block font-medium"
                                    >{result.opponent || 'Lawan'}</span
                                >
                                <span
                                    class="block text-[var(--nexus-text-secondary)]"
                                    >{divisionsStats.find(
                                        (d) => d.slug === result.division,
                                    )?.name ?? result.division}{result.date
                                        ? `, ${shortDate.format(new Date(result.date))}`
                                        : ''}</span
                                >
                            </span>
                            <span class="shrink-0 text-right">
                                <span
                                    class="block text-[var(--nexus-text-secondary)]"
                                    >{outcomes[result.result]}</span
                                >
                                <span
                                    class="block font-mono text-base font-medium"
                                    >{result.result === 'points'
                                        ? result.points
                                        : `${result.score_for}–${result.score_against}`}</span
                                >
                            </span>
                        </li>
                    {/each}
                </ul>
            {:else}<p
                    class="mt-3 py-3 text-sm text-[var(--nexus-text-secondary)]"
                >
                    Belum ada hasil final
                </p>{/if}
        </section>
    </div>

    <div class="grid gap-4 lg:grid-cols-[2fr_1fr]">
        <AgendaPanel
            upcoming={agenda}
            recent={recentActivity}
            week={note('Agenda 7 Hari')}
        />
        <section
            class="lx-nexus-panel min-w-0 p-5"
            aria-labelledby="roster-heading"
        >
            <h2 id="roster-heading" class="font-medium">
                {myTeams.length ? 'Tim saya' : 'Roster aktif'}
            </h2>
            {#if myTeams.length}
                <ul class="mt-3 space-y-3">
                    {#each myTeams as team (`${team.division}-${team.name}`)}
                        <li>
                            <span class="block font-medium">{team.name}</span>
                            <span
                                class="text-sm text-[var(--nexus-text-secondary)]"
                                >{team.division}</span
                            >
                        </li>
                    {/each}
                </ul>
            {:else}
                <p class="mt-3 text-3xl font-medium tabular-nums">
                    {rosterSummary?.active ?? '—'}
                </p>
                <p class="mt-1 text-sm text-[var(--nexus-text-secondary)]">
                    {rosterSummary
                        ? `${rosterSummary.published} tampil di roster publik`
                        : 'Data roster belum tersedia'}
                </p>
            {/if}
            <dl
                class="mt-4 space-y-2 border-t border-[var(--nx-hairline)] pt-4 text-sm"
            >
                {#each [...(pathways ? [['Competitive', pathways.competitive], ['Casual', pathways.casual], ['Trial', pathways.trial]] : []), ['Rekrutmen', note('Rekrutmen') ?? '—']] as [label, value] (label)}
                    <div class="flex justify-between gap-3">
                        <dt class="text-[var(--nexus-text-secondary)]">
                            {label}
                        </dt>
                        <dd class="font-medium tabular-nums">{value}</dd>
                    </div>
                {/each}
            </dl>
        </section>
    </div>
</div>
