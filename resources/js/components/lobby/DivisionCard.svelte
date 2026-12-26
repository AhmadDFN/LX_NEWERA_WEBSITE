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
    import Meter from '@/components/nexus/Meter.svelte';
    import { winRate } from '@/lib/battlePerformance';

    let { stats, quota }: { stats: DivisionStats; quota?: string } = $props();

    const seats = $derived(stats.capacity.starter + stats.capacity.substitute);
    const filled = $derived(
        Math.min(stats.starters, stats.capacity.starter) +
            Math.min(stats.substitutes, stats.capacity.substitute),
    );
    const operation = $derived(stats.slug === 'operation');
    const tone = $derived(operation ? 'gold' : 'cyan');
</script>

<Link
    href={`/battle-records?division=${stats.slug}`}
    class="nx-card nx-lift block min-w-0 space-y-3 p-4"
>
    <span class="flex flex-wrap items-center justify-between gap-2">
        <span class="nx-data nx-tone font-bold uppercase" data-tone={tone}
            >{stats.slug}{quota ? ` (${quota})` : ''}</span
        >
        <span class="nx-chip" data-tone={operation ? 'gold' : 'emerald'}
            >{operation
                ? `${stats.played ? stats.points : '—'} poin`
                : `WR ${winRate(stats)}`}</span
        >
    </span>
    <span class="nx-data flex flex-wrap items-baseline justify-between gap-2">
        <span class="text-[var(--nexus-text-muted)]"
            >{#if !stats.played}Belum ada hasil{:else if operation}Terbaik #{stats.best_placement}{:else}{stats.wins}W
                - {stats.losses}L - {stats.draws}D{/if}</span
        >
        <span
            >{#if seats}Roster <strong class="nx-tone" data-tone={tone}
                    >{filled}/{seats}</strong
                >{:else}Belum ada tim{/if}</span
        >
    </span>
    <Meter value={filled} max={seats} />
    <span
        class="nx-data flex items-center justify-between gap-2 text-[11px] text-[var(--nexus-text-muted)]"
    >
        <span>Buka Battle Records →</span>
        <span>{stats.played} match</span>
    </span>
</Link>
