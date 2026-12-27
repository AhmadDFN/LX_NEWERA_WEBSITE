<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Avatar from './Avatar.svelte';
    import { divisionTone, pathwayTones, slotNames } from './roster';
    import type { Row } from './roster';

    let { player, open }: { player: Row; open: () => void } = $props();
    const waiting = $derived(
        !player.staff &&
            player.status === 'active' &&
            player.pathway !== 'casual' &&
            !player.placements.length,
    );
    const facts = $derived([
        ['UID', player.uid],
        ['Domisili', [player.city, player.province].filter(Boolean).join(', ')],
        ['Class utama', player.primary_role],
    ]);
    const card =
        'nx-card nx-lift flex h-full w-full min-w-0 flex-col gap-3 p-4 text-left';
</script>

{#snippet body()}
    <span class="flex w-full items-center gap-3">
        <Avatar ign={player.ign} url={player.avatarUrl} />
        <span class="min-w-0 flex-1">
            <strong class="block text-base leading-tight">{player.ign}</strong>
            {#if player.staff}<span
                    class="nx-tone block text-xs"
                    data-tone="gold">{player.title || 'Pengurus'}</span
                >{/if}
        </span>
        {#if player.status !== 'active'}<span class="nx-chip" data-tone="red"
                >Nonaktif</span
            >{/if}
    </span>
    <span class="flex flex-wrap gap-1.5">
        <span class="nx-chip" data-tone={pathwayTones[player.pathway]}
            >{player.pathway}</span
        >
        {#if waiting}<span class="nx-chip" data-tone="amber"
                >Belum ditempatkan</span
            >{/if}
        {#each player.placements as placement (placement.division_id)}
            <span
                class="nx-chip whitespace-normal"
                data-tone={divisionTone(placement.division)}
                >{placement.division} · {placement.team} · {slotNames[
                    placement.slot
                ]}{placement.squad_code
                    ? ` · ${placement.squad_code}`
                    : ''}</span
            >
        {/each}
    </span>
    <span
        class="nx-data mt-auto block w-full space-y-1 border-t border-[var(--nx-hairline)] pt-2.5 text-[11px]"
    >
        {#if player.staff}
            <span class="flex justify-between gap-2"
                ><span class="text-[var(--nexus-text-muted)]">Dikelola di</span
                ><span class="nx-tone" data-tone="gold"
                    >06 Akun & Pengurus →</span
                ></span
            >
        {:else}
            {#each facts as [label, value] (label)}
                <span class="flex justify-between gap-3"
                    ><span class="shrink-0 text-[var(--nexus-text-muted)]"
                        >{label}</span
                    ><span class="text-right">{value || '—'}</span></span
                >
            {/each}
            <span class="flex justify-between gap-3"
                ><span class="text-[var(--nexus-text-muted)]"
                    >Profil publik</span
                ><span
                    class="nx-tone"
                    data-tone={player.publish_consent &&
                    player.status === 'active'
                        ? 'emerald'
                        : ''}
                    >{player.publish_consent && player.status === 'active'
                        ? 'Tampil'
                        : 'Privat'}</span
                ></span
            >
        {/if}
    </span>
{/snippet}

{#if player.staff}
    <Link href="/management/staff" class={card}>{@render body()}</Link>
{:else}
    <button type="button" class={card} onclick={open}>{@render body()}</button>
{/if}
