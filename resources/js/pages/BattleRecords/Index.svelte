<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import MediaVault from '@/components/scrims/MediaVault.svelte';
    import { winRate } from '@/lib/battlePerformance';

    let selectedMatch = $state<number | null>(null);

    type Division = {
        slug: string;
        name: string;
        played: number;
        points?: number;
        best_placement?: number;
        wins: number;
        losses: number;
        draws: number;
        starters: number;
        substitutes: number;
    };
    type Battle = {
        id: number;
        division: string;
        opponent: string | null;
        date: string | null;
        score_for: number | null;
        score_against: number | null;
        result: 'win' | 'loss' | 'draw' | 'points';
        points: number | null;
        placements: number[];
        maps: string[];
        format: string | null;
    };
    let {
        divisionsStats,
        records: history,
        filters,
        pagination,
    }: {
        divisionsStats: Division[];
        records: Battle[];
        filters: { division?: string; opponent?: string; result?: string };
        pagination: { page: number; last: number; total: number };
    } = $props();
    const division = $derived(filters.division);
    const operation = $derived(
        divisionsStats.find((d) => d.slug === 'operation'),
    );
    const pointsOnly = $derived(
        division === 'operation' || filters.result === 'points',
    );
    function url(page: number) {
        const params = new URLSearchParams({ page: String(page) });

        for (const [key, value] of Object.entries(filters)) {
            if (value) {
                params.set(key, value);
            }
        }

        return `/battle-records?${params}`;
    }
    const names = $derived(
        new Map(divisionsStats.map((d) => [d.slug, d.name])),
    );
    const label = $derived(
        division ? (names.get(division) ?? division) : 'Semua divisi',
    );
    const stats = $derived.by(() => {
        const total = { played: 0, wins: 0, losses: 0, draws: 0 };

        for (const d of divisionsStats) {
            if (d.slug === 'operation' || (division && division !== d.slug)) {
                continue;
            }

            total.played += d.played;
            total.wins += d.wins;
            total.losses += d.losses;
            total.draws += d.draws;
        }

        return total;
    });
    const dateFormat = new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        timeZone: 'Asia/Jakarta',
    });
    const badges = {
        points: 'text-[var(--nexus-gold)]',
        win: 'bg-emerald-500/15 text-emerald-800 dark:text-emerald-400',
        loss: 'bg-rose-500/15 text-rose-800 dark:text-rose-400',
        draw: 'bg-slate-500/15 text-[var(--nexus-text)]',
    };
</script>

<svelte:head><title>Battle Records &amp; WR</title></svelte:head>

<div class="min-w-0 space-y-5 text-[var(--nexus-text)] tabular-nums">
    <header>
        <p
            class="font-mono text-[11px] text-emerald-800 uppercase dark:text-emerald-400"
        >
            Module 04 · Battle Records &amp; Win Rate
        </p>
        <h1 class="text-2xl font-bold">Hasil Scrim &amp; Kalkulasi WR</h1>
    </header>
    <form
        action="/battle-records"
        method="get"
        class="flex flex-wrap items-end gap-3 text-sm"
    >
        <label
            >Divisi<select
                name="division"
                class="block rounded border bg-background p-2"
            >
                <option value="">Semua divisi</option>
                {#each divisionsStats as d (d.slug)}<option
                        value={d.slug}
                        selected={division === d.slug}>{d.name}</option
                    >{/each}
            </select></label
        >
        <label
            >Hasil<select
                name="result"
                class="block rounded border bg-background p-2"
            >
                {#each [['', 'Semua'], ['win', 'Menang'], ['loss', 'Kalah'], ['draw', 'Seri'], ['points', 'Poin']] as [value, text] (value)}
                    <option {value} selected={filters.result === value}
                        >{text}</option
                    >
                {/each}
            </select></label
        >
        <label class="min-w-0"
            >Lawan<input
                name="opponent"
                maxlength="100"
                value={filters.opponent ?? ''}
                class="block w-full rounded border bg-background p-2"
            /></label
        >
        <button
            class="rounded bg-primary p-2 text-primary-foreground motion-safe:active:scale-[0.98]"
            >Terapkan</button
        >
        <Link
            href="/battle-records"
            class="p-2 underline motion-safe:active:scale-[0.98]">Reset</Link
        >
    </form>
    <dl
        aria-live="polite"
        class="grid grid-cols-2 gap-3 font-mono md:grid-cols-3"
    >
        <div class="panel col-span-2 p-4 md:col-span-1">
            <dt>
                {pointsOnly
                    ? 'Poin Operation'
                    : `Win rate (${division ? label : 'Warfare & Detonation'})`}
            </dt>
            <dd class="text-emerald-800 dark:text-emerald-400">
                {pointsOnly ? (operation?.points ?? '—') : winRate(stats)}
            </dd>
        </div>
        <div class="panel p-4">
            <dt>Total pertandingan</dt>
            <dd>{pagination.total}</dd>
        </div>
        <div class="panel p-4">
            {#if pointsOnly}
                <dt>Peringkat terbaik</dt>
                <dd>
                    {operation?.best_placement
                        ? `#${operation.best_placement}`
                        : '—'}
                </dd>
            {:else}
                <dt>Menang · Kalah · Seri</dt>
                <dd>
                    {stats.played
                        ? `${stats.wins} · ${stats.losses} · ${stats.draws}`
                        : '—'}
                </dd>
                <dd class="draws">{stats.played} pertandingan untuk WR</dd>
            {/if}
        </div>
    </dl>
    {#if history.length}
        <div class="panel overflow-x-auto">
            <table class="w-full text-left font-mono text-xs">
                <caption class="sr-only">Riwayat scrim · {label}</caption>
                <thead
                    ><tr
                        >{#each ['Tanggal', 'Divisi', 'Lawan', 'Map', 'Format', 'Skor', 'Hasil'] as column (column)}<th
                                scope="col">{column}</th
                            >{/each}</tr
                    ></thead
                >
                <tbody>
                    {#each history as battle (battle.id)}
                        <tr
                            class="border-t border-[var(--nexus-border)] hover:bg-[var(--nexus-raised)]"
                        >
                            <td
                                class="whitespace-nowrap text-[var(--nexus-text-muted)]"
                                >{battle.date
                                    ? dateFormat.format(new Date(battle.date))
                                    : '—'}</td
                            >
                            <td class="capitalize"
                                >{names.get(battle.division) ??
                                    battle.division}</td
                            >
                            <td
                                class="min-w-28 font-sans text-sm font-semibold wrap-anywhere"
                                >{battle.opponent || '—'}
                                <button
                                    type="button"
                                    class="block min-h-11 underline"
                                    aria-expanded={selectedMatch === battle.id}
                                    onclick={() =>
                                        (selectedMatch =
                                            selectedMatch === battle.id
                                                ? null
                                                : battle.id)}
                                >
                                    {selectedMatch === battle.id
                                        ? 'Tutup media'
                                        : 'Lihat media'}
                                </button></td
                            >
                            <td>{battle.maps.join(', ') || '—'}</td>
                            <td>{battle.format || '—'}</td>
                            <td class="font-bold whitespace-nowrap"
                                >{#if battle.result === 'points'}{battle.points} poin{:else}{battle.score_for ??
                                        '—'} : {battle.score_against ??
                                        '—'}{/if}</td
                            >
                            <td
                                ><span
                                    class="rounded px-2 py-0.5 font-bold uppercase {badges[
                                        battle.result
                                    ]}"
                                    >{battle.result === 'points'
                                        ? `#${battle.placements.join(' · #')}`
                                        : battle.result}</span
                                ></td
                            >
                        </tr>
                        {#if selectedMatch === battle.id}
                            <tr
                                ><td colspan="7"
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
    {:else}
        <div class="panel p-8 text-center">
            <h2 class="font-semibold">Belum Ada Catatan Pertandingan</h2>
            <p class="mt-1 text-sm text-[var(--nexus-text-muted)]">
                Hasil scrim {label.toLowerCase()} akan tampil di sini setelah difinalisasi
                dan sesuai filter.
            </p>
        </div>
    {/if}
    {#if pagination.last > 1 || pagination.page > 1}
        <nav
            class="flex flex-wrap gap-4 text-sm"
            aria-label="Halaman pertandingan"
        >
            {#if pagination.page > 1}<Link
                    class="underline motion-safe:active:scale-[0.98]"
                    href={url(pagination.page - 1)}>Sebelumnya</Link
                >{/if}
            <span>{pagination.page} / {pagination.last}</span>
            {#if pagination.page < pagination.last}<Link
                    class="underline motion-safe:active:scale-[0.98]"
                    href={url(pagination.page + 1)}>Berikutnya</Link
                >{/if}
        </nav>
    {/if}
</div>

<style>
    .panel {
        border: 1px solid var(--nexus-border);
        border-radius: 0.5rem;
        background: var(--nexus-panel);
    }
    dt,
    th {
        color: var(--nexus-text-muted);
        font-size: 11px;
        text-transform: uppercase;
    }
    dd {
        font-size: clamp(1.25rem, 4vw, 1.875rem);
        font-weight: 700;
        overflow-wrap: anywhere;
    }
    .draws {
        font-size: 0.75rem;
        color: var(--nexus-text-muted);
        font-weight: 400;
    }
    th,
    td {
        padding: 0.75rem;
    }
</style>
