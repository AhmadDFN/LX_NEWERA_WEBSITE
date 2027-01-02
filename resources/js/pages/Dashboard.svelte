<script module lang="ts">
    import { dashboard } from '@/routes';

    export const layout = {
        breadcrumbs: [{ title: 'Lobby', href: dashboard() }],
    };
</script>

<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import AgendaPanel from '@/components/lobby/AgendaPanel.svelte';
    import type { AgendaItem } from '@/components/lobby/AgendaPanel.svelte';
    import DivisionCard from '@/components/lobby/DivisionCard.svelte';
    import type { DivisionStats } from '@/components/lobby/DivisionCard.svelte';
    import MatchHero from '@/components/nexus/MatchHero.svelte';
    import PageHead from '@/components/nexus/PageHead.svelte';
    import LiveRsvp from '@/components/scrims/LiveRsvp.svelte';
    import type { MatchSummary } from '@/components/scrims/match';
    import { outcomeTones, winRate } from '@/lib/battlePerformance';
    import type { Outcome } from '@/lib/battlePerformance';

    type Result = {
        id: number;
        division: string;
        opponent: string | null;
        date: string | null;
        score_for: number | null;
        score_against: number | null;
        result: Outcome;
        points: number | null;
        placements: number[];
        maps?: string[];
    };

    let {
        division = null,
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
        division?: string | null;
        summary: {
            members: number;
            teams: number;
            matches: number;
            upcoming: number;
        };
        divisionsStats?: DivisionStats[];
        recentResults?: Result[];
        nextMatch?: MatchSummary | null;
        briefing?: { label: string; text: string }[];
        rosterSummary?: { active: number; published: number } | null;
        agenda?: AgendaItem[];
        myTeams?: { division: string; name: string }[];
        recentActivity?: AgendaItem[];
        pendingWork?: { plan: number; result: number; unplaced: number } | null;
        pathways?: {
            competitive: number;
            casual: number;
            trial: number;
        } | null;
    } = $props();

    const role = $derived(page.props.auth.effectiveRole);
    const canManagePeople = $derived(
        role === 'management' || role === 'superadmin',
    );

    const shortDate = new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        timeZone: 'Asia/Jakarta',
    });
    const note = (label: string) =>
        briefing.find((item) => item.label === label)?.text.replace(/\.$/, '');
    const scoped = (path: string, params: Record<string, string> = {}) => {
        const query = new URLSearchParams(params);

        if (division) {
            query.set('division', division);
        }

        return query.size ? `${path}?${query}` : path;
    };
    const quotas = $derived(
        new Map(
            (page.props.divisionQuotas ?? []).map((quota) => [
                quota.slug,
                `${quota.starter}+${quota.substitute}`,
            ]),
        ),
    );
    // Operation is scored by points, so it never enters a win rate.
    const record = $derived(
        divisionsStats
            .filter((stats) => stats.slug !== 'operation')
            .reduce(
                (total, stats) => ({
                    played: total.played + stats.played,
                    wins: total.wins + stats.wins,
                    losses: total.losses + stats.losses,
                    draws: total.draws + stats.draws,
                }),
                { played: 0, wins: 0, losses: 0, draws: 0 },
            ),
    );
    const operation = $derived(
        divisionsStats.find((stats) => stats.slug === 'operation'),
    );

    type Tile = {
        code: string;
        tone: string;
        value: string | number;
        title: string;
        note: string;
        href: string;
    };
    const tiles = $derived<Tile[]>(
        pendingWork
            ? [
                  {
                      code: 'Jadwal',
                      tone: 'gold',
                      value: pendingWork.plan,
                      title: 'Belum dijadwalkan',
                      note: 'Tinjau bid dan jadwalkan',
                      href: scoped('/scrims', { tab: 'plan' }),
                  },
                  {
                      code: 'Hasil',
                      tone: 'emerald',
                      value: pendingWork.result,
                      title: 'Hasil belum final',
                      note: 'Isi skor lalu finalisasi',
                      href: scoped('/scrims', { tab: 'result' }),
                  },
                  {
                      code: 'Roster',
                      tone: 'cyan',
                      value: pendingWork.unplaced,
                      title: 'Pemain belum berdivisi',
                      note: 'Tempatkan ke tim',
                      href: '/management/roster?category=unplaced',
                  },
              ].filter((tile) => tile.value > 0)
            : [
                  {
                      code: 'Tim',
                      tone: 'cyan',
                      value: '',
                      title:
                          myTeams.map((team) => team.name).join(', ') ||
                          'Belum masuk tim',
                      note:
                          myTeams.map((team) => team.division).join(', ') ||
                          'Lihat roster Luxury Elite',
                      href: '/roster',
                  },
                  {
                      code: 'RSVP',
                      tone: 'gold',
                      value: nextMatch?.rsvp?.mine ?? '',
                      title: nextMatch?.rsvp
                          ? nextMatch.rsvp.mine
                              ? 'RSVP sudah dijawab'
                              : 'RSVP belum dijawab'
                          : 'Tidak ada RSVP dibuka',
                      note:
                          nextMatch?.rsvp && nextMatch.rsvp_deadline_wib
                              ? `Ditutup ${nextMatch.rsvp_deadline_wib} WIB`
                              : 'Lihat jadwal scrim',
                      href: scoped('/scrims'),
                  },
                  {
                      code: 'Agenda',
                      tone: 'emerald',
                      value: parseInt(note('Agenda 7 Hari') ?? '') || 0,
                      title: 'Agenda 7 hari ke depan',
                      note: 'Buka Jadwal LX',
                      href: '/calendar',
                  },
              ],
    );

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
</script>

<AppHead title="Lobby — LX NEXUS" />

{#snippet create()}
    {#key division}<Link
            href={scoped('/management/scrims/builder')}
            class="nx-btn nx-btn-gold self-start sm:self-auto"
            >+ Request / Buat Scrim</Link
        >{/key}
{/snippet}

<div class="min-w-0 space-y-6 [overflow-wrap:anywhere]">
    <PageHead
        code="01"
        eyebrow="Lobby & Command Hub"
        title="Luxury Elite Tactical Overview"
        actions={pendingWork ? create : undefined}
    />

    {#if canManagePeople}
        <nav aria-label="Anggota dan akun" class="flex flex-wrap gap-2">
            <Link href="/management/roster" class="nx-btn"
                >Anggota &amp; Tim</Link
            >
            {#if role === 'superadmin'}
                <Link href="/superadmin/accounts" class="nx-btn"
                    >Akun Login</Link
                >
                <Link href="/superadmin/accounts?role=management" class="nx-btn"
                    >Akun Pengurus</Link
                >
            {:else}
                <Link href="/management/accounts" class="nx-btn"
                    >Akun Anggota</Link
                >
            {/if}
            <Link href="/management/staff" class="nx-btn">Profil Pengurus</Link>
        </nav>
    {/if}

    {#if nextMatch}
        {#snippet footer()}
            <p class="nx-data text-[var(--nexus-text-muted)]">
                {#if division === 'operation'}
                    Poin Operation: <strong class="text-[var(--nexus-gold)]"
                        >{operation?.played ? operation.points : '—'}</strong
                    >
                {:else}
                    Win Rate {division ?? 'Warfare & Detonation'}:
                    <strong class="text-[var(--nexus-emerald)]"
                        >{winRate(record)}</strong
                    >{#if record.played}&nbsp;<span class="inline-block"
                            >({record.wins}W - {record.losses}L - {record.draws}D)</span
                        >{/if}
                {/if}
            </p>
            <div class="flex min-w-0 flex-wrap items-center gap-3">
                {#if nextMatch?.rsvp}
                    <span
                        class="nx-data text-[11px] text-[var(--nexus-text-muted)]"
                        >RSVP ANDA{nextMatch.rsvp.mine
                            ? ''
                            : ' · BELUM DIJAWAB'}:</span
                    >
                    <LiveRsvp
                        matchId={nextMatch.id}
                        response={nextMatch.rsvp}
                        primary
                    />
                {/if}
                {#key nextMatch?.id}<Link
                        href={pendingWork
                            ? `/management/scrims/${nextMatch?.id}`
                            : `/calendar?date=${nextMatch?.calendar_date}&event=${nextMatch?.calendar_event_id}`}
                        class="nx-btn"
                        >{pendingWork ? 'Kelola match' : 'Lihat jadwal'}</Link
                    >{/key}
            </div>
        {/snippet}
        <MatchHero match={nextMatch} heading="Upcoming scrim" {footer} />
    {:else}
        <section
            class="nx-card nx-hero flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6"
            data-state="empty"
            aria-labelledby="next-match-heading"
        >
            <div class="min-w-0">
                <h2 id="next-match-heading" class="text-lg font-bold">
                    Belum ada scrim terjadwal
                </h2>
                <p class="mt-1 text-sm text-[var(--nexus-text-muted)]">
                    Match terkonfirmasi tampil di sini beserta hitung mundur dan
                    RSVP.
                </p>
            </div>
            <Link href="/calendar" class="nx-btn">Buka Jadwal LX</Link>
        </section>
    {/if}

    {#if divisionsStats.length}
        <section
            aria-label="Divisi"
            class={['grid gap-4', !division && 'md:grid-cols-3']}
        >
            {#each divisionsStats as stats (stats.slug)}
                <DivisionCard {stats} quota={quotas.get(stats.slug)} />
            {/each}
        </section>
    {/if}

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="min-w-0 space-y-5 lg:col-span-2">
            <section class="space-y-3" aria-labelledby="work-heading">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="work-heading" class="nx-label">
                        // {pendingWork ? 'Perlu ditindak' : 'Untuk Anda'}
                    </h2>
                    <p
                        class="nx-data text-[11px] text-[var(--nexus-cyan)] uppercase"
                    >
                        {summary.members} member · {summary.teams} tim · {summary.matches}
                        match
                    </p>
                </div>
                {#if tiles.length}
                    <ul class="grid gap-3 sm:grid-cols-3">
                        {#each tiles as tile, index (tile.code)}
                            <li class="min-w-0">
                                {#key tile.href}<Link
                                        href={tile.href}
                                        class="nx-tile nx-lift block h-full p-3.5"
                                    >
                                        <span
                                            class="nx-tone flex items-start justify-between gap-2 font-mono"
                                            data-tone={tile.tone}
                                        >
                                            <span class="text-[11px] uppercase"
                                                >0{index + 1} // {tile.code}</span
                                            >
                                            <span
                                                class="text-xl leading-none font-bold"
                                                >{tile.value}</span
                                            >
                                        </span>
                                        <span
                                            class="mt-1 block text-sm font-semibold"
                                            >{tile.title}</span
                                        >
                                        <span
                                            class="mt-0.5 block text-xs text-[var(--nexus-text-muted)]"
                                            >{tile.note}</span
                                        >
                                    </Link>{/key}
                            </li>
                        {/each}
                    </ul>
                {:else}
                    <p
                        class="nx-tile p-3.5 text-sm text-[var(--nexus-text-muted)]"
                    >
                        Tidak ada tugas menunggu
                    </p>
                {/if}
            </section>
            <AgendaPanel upcoming={agenda} recent={recentActivity} />
        </div>

        <div class="min-w-0 space-y-5">
            <section
                class="nx-card min-w-0 space-y-3 p-4"
                aria-labelledby="results-heading"
            >
                <div class="flex items-center justify-between gap-3">
                    <h2 id="results-heading" class="nx-label">Hasil terbaru</h2>
                    {#key division}<Link
                            href={scoped('/battle-records')}
                            class="nx-data -my-3 inline-flex min-h-11 items-center text-[11px] text-[var(--nexus-cyan)] hover:underline"
                            >Lihat semua →</Link
                        >{/key}
                </div>
                {#if recentResults.length}
                    <ul class="space-y-2.5">
                        {#each recentResults as result (result.id)}
                            <li
                                class="nx-raised flex items-center justify-between gap-2 p-2.5"
                            >
                                <span class="min-w-0">
                                    <span class="block text-sm font-bold"
                                        >vs {result.opponent || 'Lawan'}</span
                                    >
                                    <span
                                        class="nx-data block text-[11px] text-[var(--nexus-text-muted)] uppercase"
                                        >{[
                                            result.division,
                                            result.maps?.join(', ') ||
                                                (result.date &&
                                                    shortDate.format(
                                                        new Date(result.date),
                                                    )),
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}</span
                                    >
                                </span>
                                <span
                                    class="nx-chip"
                                    data-tone={outcomeTones[result.result]}
                                    >{result.result === 'points'
                                        ? `#${Math.min(...result.placements)} ${result.points} poin`
                                        : `${result.result} ${result.score_for} – ${result.score_against}`}</span
                                >
                            </li>
                        {/each}
                    </ul>
                {:else}<p class="text-sm text-[var(--nexus-text-muted)]">
                        Belum ada hasil final
                    </p>{/if}
            </section>
            <section
                class="nx-card min-w-0 space-y-3 p-4"
                aria-labelledby="roster-heading"
            >
                <div class="flex items-center justify-between gap-3">
                    <h2 id="roster-heading" class="nx-label">Roster aktif</h2>
                    <span
                        class="font-mono text-xl font-bold text-[var(--nexus-cyan)]"
                        >{rosterSummary?.active ?? '—'}</span
                    >
                </div>
                <dl class="nx-data space-y-3">
                    {#each [...(pathways ? [['Competitive', pathways.competitive], ['Casual', pathways.casual], ['Trial', pathways.trial]] : []), ['Tampil di roster publik', rosterSummary?.published ?? '—'], ['Rekrutmen', note('Rekrutmen') ?? '—']] as [label, value] (label)}
                        <div class="flex justify-between gap-3">
                            <dt class="text-[var(--nexus-text-muted)]">
                                {label}
                            </dt>
                            <dd class="font-bold">{value}</dd>
                        </div>
                    {/each}
                </dl>
            </section>
        </div>
    </div>
</div>
