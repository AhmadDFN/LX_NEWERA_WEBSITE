<script lang="ts">
    import ModuleTabs from '@/components/dashboard/ModuleTabs.svelte';

    let {
        active,
        division,
        reviewCount,
    }: {
        active: 'results' | 'media';
        division?: string;
        reviewCount: number | null;
    } = $props();
    const suffix = $derived(division ? `?division=${division}` : '');
    const tabs = $derived([
        { id: 'results', title: 'Hasil', href: `/battle-records${suffix}` },
        {
            id: 'media',
            title: reviewCount
                ? `Media & VOD · ${reviewCount} perlu ditinjau`
                : 'Media & VOD',
            href: `/battle-records/media${suffix}`,
        },
    ]);
</script>

{#key suffix}<ModuleTabs {tabs} {active} class="" />{/key}
