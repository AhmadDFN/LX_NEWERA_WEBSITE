<script module lang="ts">
    export type DivisionStats = {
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
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { winRate } from '@/lib/battlePerformance';

    let { stats }: { stats: DivisionStats } = $props();

    const seats = $derived(stats.capacity.starter + stats.capacity.substitute);
    const filled = $derived(
        Math.min(stats.starters, stats.capacity.starter) +
            Math.min(stats.substitutes, stats.capacity.substitute),
    );
    const operation = $derived(stats.slug === 'operation');
</script>

<Link
    href={`/battle-records?division=${stats.slug}`}
    class="lx-nexus-panel block min-w-0 p-5 transition-colors hover:bg-[var(--nexus-raised)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.99]"
>
    <span class="flex items-baseline justify-between gap-3">
        <span class="font-medium">{stats.name}</span>
        <span class="shrink-0 text-sm text-[var(--nexus-text-secondary)]"
            >{stats.capacity.teams} tim</span
        >
    </span>
    <span class="mt-4 flex items-baseline justify-between gap-3">
        <span class="text-3xl font-medium tabular-nums">
            {operation ? (stats.played ? stats.points : '—') : winRate(stats)}
            <span class="text-sm text-[var(--nexus-text-secondary)]"
                >{operation ? 'poin' : 'win rate'}</span
            >
        </span>
        <span
            class="text-right text-sm text-[var(--nexus-text-secondary)] tabular-nums"
            >{#if !stats.played}Belum ada hasil{:else if operation}Terbaik #{stats.best_placement}{:else}{stats.wins}W
                {stats.losses}L {stats.draws}D{/if}</span
        >
    </span>
    <span
        class="mt-5 flex justify-between gap-3 text-sm text-[var(--nexus-text-secondary)] tabular-nums"
    >
        {#if seats}
            <span>Roster terisi</span>
            <span
                >{stats.starters}/{stats.capacity.starter} starter, {stats.substitutes}/{stats
                    .capacity.substitute} cadangan</span
            >
        {:else}<span>Belum ada tim</span>{/if}
    </span>
    <span
        class="mt-2 block h-1 overflow-hidden rounded-full bg-[var(--nx-hairline)]"
        aria-hidden="true"
    >
        <span
            class="block h-full bg-[var(--nexus-text-secondary)]"
            style:width={`${seats ? (100 * filled) / seats : 0}%`}
        ></span>
    </span>
</Link>
