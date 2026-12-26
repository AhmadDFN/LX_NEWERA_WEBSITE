<script module lang="ts">
    export type TeamQuota = {
        id: number;
        name: string;
        division: string;
        starters: number;
        substitutes: number;
        squads: string[];
    };
    export type Capacities = Record<
        string,
        { starter: number; substitute: number }
    >;
</script>

<script lang="ts">
    import { page } from '@inertiajs/svelte';
    const capacities = $derived((page.props.capacities ?? {}) as Capacities);
    let {
        categories,
        selected,
        choose,
        teamQuotas,
        counts,
    }: {
        categories: { key: string; label: string }[];
        selected: string;
        choose: (key: string) => void;
        teamQuotas: TeamQuota[];
        counts?: Record<string, unknown[]>;
    } = $props();
    const divisions = $derived(
        categories.filter(
            ({ key }) =>
                capacities[key] && (selected === 'all' || selected === key),
        ),
    );
</script>

<div class="space-y-4 min-w-0">
    <div
        role="group"
        aria-label="Kategori roster"
        class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-6"
    >
        {#each categories as category (category.key)}
            <button
                type="button"
                aria-pressed={selected === category.key}
                onclick={() => choose(category.key)}
                class="min-h-11 rounded-lg border px-1 text-sm tabular-nums hover:border-cyan-400 focus-visible:outline-2 focus-visible:outline-cyan-400 aria-pressed:border-cyan-400 aria-pressed:bg-cyan-400/10 aria-pressed:font-bold aria-pressed:underline underline-offset-4 motion-safe:active:scale-[0.97]"
                >{category.label}{#if counts}
                    ({counts[category.key]?.length ?? 0}){/if}</button
            >
        {/each}
    </div>
    {#if divisions.length}
        <section aria-label="Kuota per tim" class="space-y-2">
            <p class="text-sm">
                Kuota per tim · Hanya pemain dengan profil publik yang dihitung.
            </p>
            <div class="grid gap-3 lg:grid-cols-3">
                {#each divisions as division (division.key)}
                    {@const { starter: main, substitute: reserve } =
                        capacities[division.key]}
                    <article
                        class="min-w-0 rounded-xl border border-current/20 p-4 text-sm tabular-nums [overflow-wrap:anywhere]"
                    >
                        <h2
                            class="flex flex-wrap justify-between gap-2 font-bold"
                        >
                            {division.label}<span class="font-mono"
                                >{main}+{reserve}</span
                            >
                        </h2>
                        {#each teamQuotas.filter((team) => team.division === division.key) as team (team.id)}
                            <div
                                class="mt-3 space-y-1 border-t border-current/15 pt-3"
                            >
                                <h3 class="font-semibold">{team.name}</h3>
                                {#each [{ label: 'Starter', used: team.starters, max: main }, { label: 'Cadangan', used: team.substitutes, max: reserve }] as slot (slot.label)}
                                    <div
                                        class="flex flex-wrap justify-between gap-1"
                                    >
                                        {slot.label}<span class="font-mono"
                                            >{slot.used}/{slot.max}{slot.used >
                                            slot.max
                                                ? ' · Over Capacity'
                                                : ''}</span
                                        >
                                    </div>
                                    <div
                                        aria-hidden="true"
                                        class="h-1 overflow-hidden rounded-full bg-current/15"
                                    >
                                        <div
                                            class="h-full bg-cyan-400"
                                            style:width={`${slot.max ? Math.min(100, (slot.used / slot.max) * 100) : 0}%`}
                                        ></div>
                                    </div>
                                {/each}
                                {#if division.key === 'warfare'}<p class="pt-2">
                                        Kode skuad: <span class="font-mono"
                                            >{team.squads.join(' · ') ||
                                                '—'}</span
                                        >
                                    </p>{/if}
                            </div>
                        {:else}<p class="mt-2">
                                Belum ada tim yang ditampilkan.
                            </p>{/each}
                    </article>
                {/each}
            </div>
        </section>
    {/if}
</div>
