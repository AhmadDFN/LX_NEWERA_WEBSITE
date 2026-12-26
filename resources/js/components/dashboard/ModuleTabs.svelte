<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { ModuleTab } from '@/lib/workspaceNavigation';

    let { tabs, active }: { tabs: ModuleTab[]; active?: string } = $props();
</script>

{#if tabs.length > 1}
    <nav aria-label="Bagian modul" class="lx-module-tabs mb-5">
        {#each tabs as tab (tab.id)}
            <Link
                href={tab.href}
                aria-current={active === tab.id ? 'page' : undefined}
                class="lx-module-tab">{tab.title}</Link
            >
        {/each}
    </nav>
{/if}
