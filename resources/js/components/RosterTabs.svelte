<script lang="ts">
    import ModuleTabs from '@/components/dashboard/ModuleTabs.svelte';

    let { active }: { active: 'players' | 'teams' | 'import' } = $props();
    const tabs = [
        { id: 'players', title: 'Direktori', href: '/management/roster' },
        {
            id: 'teams',
            title: 'Susunan Tim',
            href: '/management/roster?tab=teams',
        },
        {
            id: 'import',
            title: 'Impor Excel',
            href: '/management/roster/import',
        },
    ];
</script>

<ModuleTabs {tabs} {active} class="" />
