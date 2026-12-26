<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import Meter from '@/components/nexus/Meter.svelte';
    import PageHead from '@/components/nexus/PageHead.svelte';
    import MediaVault from '@/components/scrims/MediaVault.svelte';
    import { outcomeTones, winRate } from '@/lib/battlePerformance';
    import type { Outcome } from '@/lib/battlePerformance';

    type Division = {
        slug: string;
        name: string;
        played: number;
        points?: number;
        best_placement?: number;
        wins: number;
        losses: number;
        draws: number;
    };
    type Battle = {
        id: number;
        division: string;
        team: string | null;
        opponent: string | null;
        date: string | null;
        score_for: number | null;
        score_against: number | null;
        result: Outcome;
        points: number | null;
        placements: number[];
        maps: string[];
        format: string | null;
        media_count: number;
    };
    type Filters = { division?: string; opponent?: string; result?: string };
    let {
        divisionsStats,
        records,
        filters,
        pagination,
        canManage = false,
    }: {
        divisionsStats: Division[];
        records: Battle[];
        filters: Filters;
        pagination: { page: number; last: number; total: number };
        canManage?: boolean;
    } = $props();

    let selected = $state<number | null>(null);

    const quotas = $derived(
        new Map(
            (page.props.divisionQuotas ?? []).map((quota) => [
                quota.slug,
                ` (${quota.starter}+${quota.substitute})`,
            ]),
        ),
    );
    const combined = $derived(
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
    type Card = {
        id: string;
        label: string;
        tone: string;
        stats: Omit<Division, 'slug' | 'name'>;
    };
    const cards = $derived<Card[]>([
        {
            id: 'combined',
            label: 'Warfare + Detonation',
            tone: 'emerald',
            stats: combined,
        },
        ...divisionsStats.map((stats) => ({
            id: stats.slug,
            label: stats.slug + (quotas.get(stats.slug) ?? ''),
            tone: stats.slug === 'operation' ? 'gold' : 'cyan',
            stats,
        })),
    ]);
    const outcomes = [
        ['', 'Semua'],
        ['win', 'Win'],
        ['loss', 'Loss'],
        ['draw', 'Draw'],
        ['points', 'Poin'],
    ];

    function url(changes: Partial<Filters> & { page?: number }) {
        const params = new URLSearchParams();

        for (const [key, value] of Object.entries({ ...filters, ...changes })) {
            if (value) {
                params.set(key, String(value));
            }
        }

        return params.size ? `/battle-records?${params}` : '/battle-records';
    }
    function search(event: SubmitEvent & { currentTarget: HTMLFormElement }) {
        event.preventDefault();
        const value = new FormData(event.currentTarget).get('opponent');
        router.get(
            url({ opponent: String(value ?? '').trim() }),
            {},
            { preserveScroll: true },
        );
    }
    const dateFormat = new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        timeZone: 'Asia/Jakarta',
    });
    const day = (battle: Battle) =>
        battle.date ? dateFormat.format(new Date(battle.date)) : '—';
    const score = (battle: Battle) =>
        battle.result === 'points'
            ? `${battle.points} poin`
            : `${battle.score_for ?? '—'} – ${battle.score_against ?? '—'}`;
    const outcome = (battle: Battle) =>
        battle.result === 'points'
            ? `#${battle.placements.join(' · #')}`
            : battle.result;
    const divisionTone = (slug: string) =>
        slug === 'operation' ? 'gold' : 'cyan';
    const link =
        'inline-flex min-h-11 items-center text-[var(--nexus-cyan)] hover:underline md:min-h-0';
</script>

<AppHead title="Battle Records & WR — LX NEXUS" />

{#snippet actions(battle: Battle)}
    <span class="nx-data flex flex-wrap items-center justify-end gap-x-4">
        {#if battle.media_count}
            <button
                type="button"
                class={link}
                aria-expanded={selected === battle.id}
                onclick={() =>
                    (selected = selected === battle.id ? null : battle.id)}
                >{selected === battle.id
                    ? 'Tutup media'
                    : `Lihat ${battle.media_count} media →`}</button
            >
        {:else if !canManage}<span class="text-[var(--nexus-text-muted)]"
                ><span aria-hidden="true">—</span><span class="sr-only"
                    >Belum ada media</span
                ></span
            >{/if}
        {#if canManage}<Link
                href={`/management/scrims/${battle.id}?step=result`}
                class={link}
                >Kelola<span class="sr-only"> vs {battle.opponent}</span></Link
            >{/if}
    </span>
{/snippet}
{#snippet chip(battle: Battle)}<span
        class="nx-chip max-w-48 whitespace-normal"
        data-tone={outcomeTones[battle.result]}>{outcome(battle)}</span
    >{/snippet}

<div class="min-w-0 space-y-6 [overflow-wrap:anywhere]">
    <PageHead
        code="04"
        eyebrow="Battle Records & Win Rate"
        title="Hasil Scrim & Analitik Win Rate"
        tone="emerald"
    />

    <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {#each cards as { id, label, tone, stats } (id)}
            <li class="nx-card min-w-0 space-y-2.5 p-4">
                <p
                    class="nx-data flex items-center justify-between gap-2 text-[11px] text-[var(--nexus-text-muted)] uppercase"
                >
                    <span>{label}</span><span class="shrink-0"
                        >{stats.played} match</span
                    >
                </p>
                <p
                    class="flex flex-wrap items-baseline justify-between gap-2 font-mono"
                >
                    <strong class="nx-tone text-3xl" data-tone={tone}
                        >{id === 'operation'
                            ? stats.played
                                ? stats.points
                                : '—'
                            : winRate(stats)}</strong
                    >
                    <span class="text-xs"
                        >{#if !stats.played}Belum ada hasil{:else if id === 'operation'}Terbaik
                            #{stats.best_placement}{:else}{stats.wins}W · {stats.losses}L
                            · {stats.draws}D{/if}</span
                    >
                </p>
                {#if id === 'operation'}
                    <p
                        class="nx-tone font-mono text-[11px] leading-1.5 uppercase"
                        data-tone="gold"
                    >
                        Dihitung dengan poin
                    </p>
                {:else}<Meter
                        value={stats.wins}
                        max={stats.played}
                        tone="emerald"
                    />{/if}
            </li>
        {/each}
    </ul>

    <div
        class="nx-raised flex flex-wrap items-center justify-between gap-3 px-4 py-2.5"
    >
        <nav
            aria-label="Filter hasil"
            class="flex flex-wrap items-center gap-1.5"
        >
            <span class="nx-label mr-1">Hasil:</span>
            {#each outcomes as [value, label] (value)}
                {#key url({ result: value })}<Link
                        href={url({ result: value })}
                        preserveScroll
                        aria-current={(filters.result ?? '') === value
                            ? 'page'
                            : undefined}
                        class="nx-pill px-2.5 uppercase not-aria-[current=page]:border-transparent"
                        >{label}</Link
                    >{/key}
            {/each}
        </nav>
        {#key filters.opponent}
            <form
                role="search"
                class="flex w-full gap-2 sm:w-auto"
                onsubmit={search}
            >
                <input
                    type="search"
                    name="opponent"
                    maxlength="100"
                    class="nx-field sm:w-52"
                    aria-label="Cari lawan"
                    placeholder="Cari lawan"
                    value={filters.opponent ?? ''}
                />
                <button class="nx-btn shrink-0">Cari</button>
            </form>
        {/key}
    </div>

    {#if records.length}
        <div class="nx-card hidden min-w-0 lg:block">
            <div class="relative overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <caption class="sr-only"
                        >Hasil scrim final, terbaru lebih dulu</caption
                    >
                    <thead>
                        <tr class="border-b border-[var(--nx-hairline)]">
                            {#each ['Tanggal (WIB)', 'Divisi', 'Tim LX', 'Lawan', 'Map', 'Format', 'Skor', 'Hasil'] as column (column)}
                                <th
                                    scope="col"
                                    class="p-3 font-mono text-[11px] font-semibold whitespace-nowrap text-[var(--nexus-text-muted)] uppercase"
                                    >{column}</th
                                >
                            {/each}
                            <th
                                scope="col"
                                class="p-3 text-right font-mono text-[11px] font-semibold text-[var(--nexus-text-muted)] uppercase"
                                >Media / VOD</th
                            >
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--nx-hairline)]">
                        {#each records as battle (battle.id)}
                            <tr class="hover:bg-[var(--nexus-raised)]">
                                <td
                                    class="nx-data p-3 whitespace-nowrap text-[var(--nexus-text-muted)]"
                                    >{day(battle)}</td
                                >
                                <td
                                    class="nx-data nx-tone p-3 font-bold uppercase"
                                    data-tone={divisionTone(battle.division)}
                                    >{battle.division}</td
                                >
                                <td class="p-3">{battle.team ?? 'LX'}</td>
                                <td class="min-w-28 p-3 font-bold"
                                    >{battle.opponent || '—'}</td
                                >
                                <td class="p-3 text-[var(--nexus-text-muted)]"
                                    >{battle.maps.join(', ') || '—'}</td
                                >
                                <td
                                    class="nx-data p-3 whitespace-nowrap text-[var(--nexus-text-muted)]"
                                    >{battle.format || '—'}</td
                                >
                                <td
                                    class="nx-data p-3 font-bold whitespace-nowrap"
                                    >{score(battle)}</td
                                >
                                <td class="p-3">{@render chip(battle)}</td>
                                <td class="p-3 text-right"
                                    >{@render actions(battle)}</td
                                >
                            </tr>
                            {#if selected === battle.id}
                                <tr
                                    ><td colspan="9" class="p-4"
                                        ><MediaVault
                                            member
                                            matchId={battle.id}
                                        /></td
                                    ></tr
                                >
                            {/if}
                        {/each}
                    </tbody>
                </table>
            </div>
        </div>
        <ul class="space-y-3 lg:hidden">
            {#each records as battle (battle.id)}
                <li class="nx-card min-w-0 space-y-2 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="nx-data nx-tone font-bold uppercase"
                            data-tone={divisionTone(battle.division)}
                            >{battle.division}</span
                        >{@render chip(battle)}
                    </div>
                    <div class="flex items-baseline justify-between gap-3">
                        <span class="min-w-0 font-bold"
                            >{battle.team ?? 'LX'} vs {battle.opponent ||
                                '—'}</span
                        >
                        <span class="shrink-0 font-mono font-bold"
                            >{score(battle)}</span
                        >
                    </div>
                    <div
                        class="flex flex-wrap items-center justify-between gap-x-3"
                    >
                        <span class="nx-data text-[var(--nexus-text-muted)]"
                            >{[
                                day(battle),
                                battle.maps.join(', '),
                                battle.format,
                            ]
                                .filter(Boolean)
                                .join(' · ')}</span
                        >{@render actions(battle)}
                    </div>
                    {#if selected === battle.id}<MediaVault
                            member
                            matchId={battle.id}
                        />{/if}
                </li>
            {/each}
        </ul>
    {:else}
        <div class="nx-card p-8 text-center" data-state="empty">
            <p class="font-bold">
                {filters.division || filters.result || filters.opponent
                    ? 'Tidak ada hasil yang cocok'
                    : 'Belum ada hasil final'}
            </p>
            <p class="mt-1 text-sm text-[var(--nexus-text-muted)]">
                Hasil scrim tampil di sini setelah difinalisasi pengurus.
            </p>
        </div>
    {/if}

    {#if pagination.last > 1 || pagination.page > 1}
        <nav
            aria-label="Halaman pertandingan"
            class="flex flex-wrap items-center justify-between gap-3"
        >
            <span class="nx-data text-[var(--nexus-text-muted)]"
                >Halaman {pagination.page} dari {pagination.last} · {pagination.total}
                match</span
            >
            {#key `${pagination.page}-${url({})}`}
                <span class="flex gap-2">
                    {#if pagination.page > 1}<Link
                            href={url({ page: pagination.page - 1 })}
                            class="nx-btn">Sebelumnya</Link
                        >{/if}
                    {#if pagination.page < pagination.last}<Link
                            href={url({ page: pagination.page + 1 })}
                            class="nx-btn">Berikutnya</Link
                        >{/if}
                </span>
            {/key}
        </nav>
    {/if}
</div>
