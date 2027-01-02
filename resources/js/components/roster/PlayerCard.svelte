<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Avatar from './Avatar.svelte';
    import type { Row } from './roster';

    let { player, open }: { player: Row; open: () => void } = $props();
    const row =
        'nx-card nx-lift flex min-h-14 w-full items-center gap-3 px-4 py-3 text-left';
</script>

{#snippet body()}
    <Avatar ign={player.ign} url={player.avatarUrl} />
    <span class="min-w-0 flex-1">
        <strong>{player.ign}</strong>
        <span class="block text-sm text-muted-foreground">
            {player.staff ? player.title || 'Pengurus' : player.pathway}
            {#each player.placements as placement (placement.division_id)}
                · {placement.division} / {placement.team}
            {/each}
            {#if player.status !== 'active'}
                · Nonaktif{/if}
        </span>
    </span>
    <span class="nx-data shrink-0 text-[var(--nexus-cyan)]">Detail →</span>
{/snippet}

{#if player.staff}
    <Link href={`/management/staff?profile=${player.id}`} class={row}
        >{@render body()}</Link
    >
{:else}
    <button type="button" class={row} onclick={open}>{@render body()}</button>
{/if}
