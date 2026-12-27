<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import Meter from '@/components/nexus/Meter.svelte';
    import Avatar from './Avatar.svelte';
    import { divisionTone, quotaLabel, slotNames } from './roster';
    import type { Capacities, Division, Row } from './roster';

    let {
        divisions,
        capacities,
        team,
        lineup,
        unplaced,
        open,
        fill,
        rename,
        notify,
    }: {
        divisions: Division[];
        capacities: Capacities;
        team: { id: number; name: string; division: Omit<Division, 'teams'> };
        lineup: Row[];
        unplaced: { total: number; players: Row[] };
        open: (player: Row) => void;
        fill: (slot: string) => void;
        rename: () => void;
        notify: (message: string) => void;
    } = $props();
    let busy = $state(false);
    let errors = $state<string[]>([]);

    const quota = $derived(
        capacities[team.division.slug] ?? { starter: 0, substitute: 0 },
    );
    const placement = (player: Row) =>
        player.placements.find((item) => item.team_id === team.id);
    const inSlot = (slot: string) =>
        lineup.filter((player) => placement(player)?.slot === slot);
    const slots = $derived(
        (['starter', 'substitute'] as const).map((key) => {
            const players = inSlot(key);

            return {
                key,
                players,
                max: quota[key],
                free: Math.max(0, quota[key] - players.length),
                over: players.length > quota[key],
            };
        }),
    );
    // Warfare plays in squads, so its starters are read per squad code.
    const squads = $derived(
        [
            ...new Set(
                inSlot('starter').map(
                    (player) => placement(player)?.squad_code ?? '',
                ),
            ),
        ].sort((a, b) => (a ? (b ? a.localeCompare(b) : -1) : 1)),
    );
    const grid = 'grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-4';
    const tile =
        'nx-raised nx-lift flex min-h-14 w-full min-w-0 items-center gap-2.5 p-2.5 text-left focus-visible:outline-2 focus-visible:outline-[var(--nexus-cyan)]';

    function remove() {
        if (busy || !window.confirm(`Hapus tim "${team.name}"?`)) {
            return;
        }

        const { name } = team;
        router.delete(`/management/teams/${team.id}`, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => {
                busy = true;
                errors = [];
            },
            onFinish: () => (busy = false),
            onError: (messages) => (errors = Object.values(messages)),
            onSuccess: () => notify(`${name} dihapus.`),
        });
    }
</script>

{#snippet person(player: Row, note: string, action = '')}
    <Avatar ign={player.ign} url={player.avatarUrl} class="size-8" />
    <span class="min-w-0 flex-1"
        ><strong class="block text-sm leading-tight">{player.ign}</strong><span
            class="nx-data block text-[11px] text-[var(--nexus-text-muted)]"
            >{note}</span
        ></span
    >
    {#if action}<span
            class="nx-data shrink-0 text-[11px] text-[var(--nexus-cyan)]"
            >{action}</span
        >{/if}
{/snippet}
{#snippet member(player: Row)}
    {@const note = [
        player.staff ? 'Pengurus' : player.primary_role,
        // Starters already stand under their squad.
        placement(player)?.slot === 'substitute' &&
        placement(player)?.squad_code
            ? `Skuad ${placement(player)?.squad_code}`
            : null,
        player.pathway === 'competitive' ? null : player.pathway,
        player.status === 'active' ? null : 'nonaktif',
    ]
        .filter(Boolean)
        .join(' · ')}
    {#if player.staff}<Link href="/management/staff" class={tile}
            >{@render person(player, note)}</Link
        >{:else}<button type="button" class={tile} onclick={() => open(player)}
            >{@render person(player, note)}</button
        >{/if}
{/snippet}
{#snippet empty(slot: string, count: number)}
    {#each { length: count }, index (index)}<button
            type="button"
            onclick={() => fill(slot)}
            class="nx-data min-h-14 w-full rounded-lg border border-dashed border-[var(--nx-hairline)] p-2.5 text-left text-xs text-[var(--nexus-text-muted)] hover:border-[#d4af37] hover:text-[var(--nexus-text)] focus-visible:outline-2 focus-visible:outline-[var(--nexus-cyan)]"
            >+ Isi slot {slotNames[slot].toLowerCase()}</button
        >{/each}
{/snippet}

<nav aria-label="Pilih tim" class="flex gap-1.5 overflow-x-auto pb-1">
    {#each divisions as division (division.id)}
        {#each division.teams as item (item.id)}
            <Link
                href={`/management/roster?tab=teams&team=${item.id}`}
                aria-current={item.id === team.id ? 'page' : undefined}
                preserveScroll
                class="nx-pill shrink-0"
                >{item.name}
                <span
                    class="nx-tone uppercase"
                    data-tone={divisionTone(division.slug)}
                    >{division.slug}</span
                >
                {item.starters + item.substitutes}/{(capacities[division.slug]
                    ?.starter ?? 0) +
                    (capacities[division.slug]?.substitute ?? 0)}</Link
            >
        {/each}
    {/each}
</nav>

<section
    aria-labelledby="team-name"
    class="nx-card nx-hero space-y-4 p-5 [overflow-wrap:anywhere]"
>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <span
                class="nx-chip mb-1.5"
                data-tone={divisionTone(team.division.slug)}
                >{team.division.slug} ({quotaLabel(
                    capacities,
                    team.division.slug,
                )})</span
            >
            <h2 id="team-name" class="text-xl font-bold">{team.name}</h2>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" class="nx-btn" onclick={rename}
                >Ubah nama</button
            >
            <button
                type="button"
                class="nx-btn nx-btn-danger"
                disabled={busy || lineup.length > 0}
                aria-describedby={lineup.length ? 'delete-hint' : undefined}
                onclick={remove}>Hapus tim</button
            >
        </div>
    </div>
    {#if errors.length}<div
            role="alert"
            class="text-sm text-[var(--nexus-red)]"
        >
            {#each errors as error (error)}<p>{error}</p>{/each}
        </div>{/if}
    <div class="grid gap-4 sm:grid-cols-2">
        {#each slots as slot (slot.key)}
            <div class="space-y-1.5">
                <div class="nx-data flex justify-between gap-2 text-xs">
                    <span class="text-[var(--nexus-text-muted)]"
                        >{slotNames[slot.key]}</span
                    ><strong
                        >{slot.players.length}/{slot.max}{#if slot.over}<span
                                class="nx-chip ml-2"
                                data-tone="red">Over Capacity</span
                            >{:else if !slot.free}&nbsp;· Penuh{/if}</strong
                    >
                </div>
                <Meter value={slot.players.length} max={slot.max} />
            </div>
        {/each}
    </div>
    <div class="space-y-1 text-xs text-[var(--nexus-text-muted)]">
        {#if slots.some((slot) => slot.over)}<p>
                Pemain tetap dipertahankan. Pindahkan pemain sebelum menambah
                anggota.
            </p>{/if}
        <p>
            Kapasitas roster, bukan kehadiran match. Kehadiran dijawab lewat
            RSVP di Scrim Center.
        </p>
        {#if lineup.length}<p id="delete-hint">
                Tim dapat dihapus setelah semua pemainnya dipindahkan.
            </p>{/if}
    </div>
</section>

<div class="grid items-start gap-5 lg:grid-cols-4">
    <div class="min-w-0 space-y-5 lg:col-span-3 [overflow-wrap:anywhere]">
        {#each slots as slot (slot.key)}
            {#if slot.key === 'starter' && team.division.slug === 'warfare'}
                {#each squads as code (code)}
                    {@const players = slot.players.filter(
                        (player) =>
                            (placement(player)?.squad_code ?? '') === code,
                    )}
                    <section class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="nx-label">
                                {code ? `Skuad ${code}` : 'Tanpa kode'}
                            </h3>
                            <span
                                class="nx-data nx-tone text-[11px]"
                                data-tone="gold">{players.length} starter</span
                            >
                        </div>
                        <div class={grid}>
                            {#each players as player (player.id)}{@render member(
                                    player,
                                )}{/each}
                        </div>
                    </section>
                {/each}
                {#if slot.free}<section class="space-y-2.5">
                        <h3 class="nx-label">
                            Slot starter kosong ({slot.free})
                        </h3>
                        <div class={grid}>
                            {@render empty(slot.key, slot.free)}
                        </div>
                    </section>{/if}
            {:else}
                <section class="space-y-2.5">
                    <h3 class="nx-label">{slotNames[slot.key]}</h3>
                    <div class={grid}>
                        {#each slot.players as player (player.id)}{@render member(
                                player,
                            )}{/each}
                        {@render empty(slot.key, slot.free)}
                    </div>
                </section>
            {/if}
        {/each}
    </div>
    <aside
        aria-labelledby="unplaced-title"
        class="nx-card min-w-0 space-y-3 p-4 [overflow-wrap:anywhere]"
    >
        <div class="flex items-center justify-between gap-2">
            <h3 id="unplaced-title" class="nx-label">Belum ditempatkan</h3>
            <span
                class="nx-data nx-tone text-xl leading-none font-bold"
                data-tone="gold">{unplaced.total}</span
            >
        </div>
        <p class="text-xs text-[var(--nexus-text-muted)]">
            Pemain aktif jalur Competitive dan Trial yang belum punya tim di
            divisi mana pun.
        </p>
        <ul class="space-y-2">
            {#each unplaced.players as player (player.id)}
                <li>
                    <button
                        type="button"
                        class={tile}
                        onclick={() => open(player)}
                        >{@render person(
                            player,
                            [player.primary_role, player.pathway]
                                .filter(Boolean)
                                .join(' · '),
                            'Tempatkan →',
                        )}</button
                    >
                </li>
            {:else}<li class="text-xs text-[var(--nexus-text-muted)]">
                    Semua sudah punya tim.
                </li>{/each}
        </ul>
        {#if unplaced.total > unplaced.players.length}<Link
                href="/management/roster?category=unplaced"
                class="nx-btn w-full">Lihat semua {unplaced.total}</Link
            >{/if}
    </aside>
</div>
