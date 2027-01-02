<script lang="ts">
    import {
        MountainSnow,
        LandPlot,
        DoorOpen,
        Route,
        TrainFront,
        Tornado,
        Split,
        Activity,
        Anchor,
        Building2,
        Landmark,
        Pyramid,
        Sword,
        Pickaxe,
        Zap,
        Castle,
        TrainTrack,
        Map as MapIcon,
    } from 'lucide-svelte';
    // Decorative identifiers only. No terrain, spawn, or objective locations are implied.
    const symbols: Record<string, typeof MapIcon> = {
        ascension: MountainSnow,
        cracked: LandPlot,
        threshold: DoorOpen,
        'trench-lines': Route,
        trainwreck: TrainFront,
        cyclone: Tornado,
        fault: Split,
        aftershock: Activity,
        'zenith-port': Anchor,
        'the-mog': Building2,
        coliseum: Landmark,
        monument: Pyramid,
        'knife-edge': Sword,
        shafted: Pickaxe,
        'power-station': Zap,
        'shariq-manor': Castle,
        transit: TrainTrack,
    };
    let {
        maps,
        warfare,
        games,
        choose,
    }: {
        maps: { id: number; slug: string; name: string }[];
        warfare: boolean;
        choose: (index: number, id: number) => void;
        games: { game_number: number; scrim_map_id: number | null }[];
    } = $props();
    let round = $state(1);
    const selected = $derived(Math.min(round, games.length));
    const active = $derived(games[selected - 1]);
</script>

<details class="nx-raised p-3">
    <summary class="min-h-11 cursor-pointer py-2 font-semibold"
        >{warfare ? 'WF · Victory Unite' : 'Detonation'} · {maps.length} map</summary
    >
    {#if active}
        <label class="my-2 flex items-center gap-3 text-sm"
            >Pilih map untuk
            <select
                class="nx-field w-28"
                value={selected}
                onchange={(e) => (round = Number(e.currentTarget.value))}
            >
                {#each games as game (game.game_number)}
                    <option value={game.game_number}
                        >Gim {game.game_number}</option
                    >
                {/each}
            </select>
        </label>
    {:else}
        <p class="mb-3 text-sm text-muted-foreground">
            Tekan Atur per gim untuk memilih map.
        </p>
    {/if}
    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4">
        {#each maps as map (map.id)}
            {@const Icon = symbols[map.slug] ?? MapIcon}
            <button
                type="button"
                class="tile"
                class:warfare
                disabled={!active}
                aria-pressed={active?.scrim_map_id === map.id}
                onclick={() => {
                    if (active) {
                        choose(selected - 1, map.id);
                    }
                }}
            >
                <Icon size={28} strokeWidth={1.6} aria-hidden="true" />
                <span>{map.name}</span>
                {#if active?.scrim_map_id === map.id}<b aria-hidden="true">✓</b
                    >{/if}
            </button>
        {/each}
    </div>
</details>

<style>
    .tile {
        --accent: #ffbe77;
        position: relative;
        display: grid;
        align-content: space-between;
        gap: 12px;
        padding: 12px;
        color: var(--accent);
        background:
            repeating-linear-gradient(
                125deg,
                #ffffff08 0 1px,
                transparent 1px 11px
            ),
            linear-gradient(135deg, #342822, #101521);
        border: 1px solid #ffffff24;
        border-radius: 9px;
        text-align: left;
    }
    .warfare {
        --accent: #67e8f9;
        background:
            repeating-linear-gradient(
                125deg,
                #ffffff08 0 1px,
                transparent 1px 11px
            ),
            linear-gradient(135deg, #123847, #101521);
    }
    .tile span {
        color: #fff;
        font-size: 14px;
        font-weight: 600;
        overflow-wrap: anywhere;
    }
    .tile b {
        position: absolute;
        right: 10px;
        top: 8px;
    }
    .tile:enabled:hover,
    .tile[aria-pressed='true'] {
        border-color: var(--accent);
        box-shadow: inset 0 0 0 1px var(--accent);
    }
</style>
