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
    let { slug, photo }: { slug: string; photo: string | null } = $props();
    let failed = $state('');
    const Icon = $derived(symbols[slug] ?? MapIcon);
</script>

{#if photo && failed !== photo}
    <img
        src={photo}
        alt=""
        loading="lazy"
        class="aspect-video w-full rounded-md object-cover"
        onerror={() => (failed = photo ?? '')}
    />
{:else}
    <Icon size={28} strokeWidth={1.6} aria-hidden="true" />
{/if}
