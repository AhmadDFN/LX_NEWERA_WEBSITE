<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Meter from '@/components/nexus/Meter.svelte';
    import { divisionTone, quotaLabel } from './roster';
    import type { Capacities, Team } from './roster';

    let {
        divisions,
        capacities,
        href,
        note,
        detail = false,
    }: {
        divisions: { slug: string; name: string; teams: Team[] }[];
        capacities: Capacities;
        href?: (slug: string) => string;
        note?: string;
        /** Lists every team, for readers who have no lineup page. */
        detail?: boolean;
    } = $props();
    const cards = $derived(
        divisions
            .filter(({ slug }) => capacities[slug])
            .map((division) => {
                const quota = capacities[division.slug];
                const over = division.teams.some(
                    (team) =>
                        team.starters > quota.starter ||
                        team.substitutes > quota.substitute,
                );

                return {
                    ...division,
                    quota,
                    over,
                    used: division.teams.reduce(
                        (total, team) =>
                            total + team.starters + team.substitutes,
                        0,
                    ),
                    max:
                        division.teams.length *
                        (quota.starter + quota.substitute),
                };
            }),
    );
</script>

{#snippet body(card: (typeof cards)[number])}
    <span class="nx-data flex items-center justify-between gap-2"
        ><strong class="nx-tone uppercase" data-tone={divisionTone(card.slug)}
            >{card.slug} ({quotaLabel(capacities, card.slug)})</strong
        ><span>{card.used}/{card.max}</span></span
    >
    <Meter value={card.used} max={card.max} />
    <span
        class="nx-data flex flex-wrap items-center justify-between gap-2 text-[11px] text-[var(--nexus-text-muted)]"
        ><span>{card.teams.length} tim</span>{#if card.over}<span
                class="nx-chip"
                data-tone="red">Over Capacity</span
            >{/if}{#if href}<span class="text-[var(--nexus-cyan)]"
                >Buka Susunan Tim →</span
            >{:else if note}<span>{note}</span>{/if}</span
    >
{/snippet}

<div
    role="group"
    aria-label="Kapasitas divisi"
    class="grid gap-4 md:grid-cols-3"
>
    {#each cards as card (card.slug)}
        {#if href}
            {#key href(card.slug)}<Link
                    href={href(card.slug)}
                    class="nx-card nx-lift block min-w-0 space-y-2.5 p-4"
                    >{@render body(card)}</Link
                >{/key}
        {:else}
            <article class="nx-card min-w-0 space-y-2.5 p-4">
                {@render body(card)}
                {#if detail}
                    <ul
                        class="space-y-2 border-t border-[var(--nx-hairline)] pt-2.5 text-xs"
                    >
                        {#each card.teams as team (team.id)}
                            <li>
                                <span class="font-semibold">{team.name}</span>
                                <span
                                    class="nx-data block text-[11px] text-[var(--nexus-text-muted)]"
                                    >Starter {team.starters}/{card.quota
                                        .starter} · Cadangan {team.substitutes}/{card
                                        .quota
                                        .substitute}{#if team.squads?.length}
                                        · Skuad {team.squads.join(
                                            ', ',
                                        )}{/if}</span
                                >
                            </li>
                        {:else}<li class="text-[var(--nexus-text-muted)]">
                                Belum ada tim.
                            </li>{/each}
                    </ul>
                {/if}
            </article>
        {/if}
    {/each}
</div>
