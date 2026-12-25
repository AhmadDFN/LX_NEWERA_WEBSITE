<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    let { active }: { active: string } = $props();
    const tabs = [
        ['players', 'Pemain', '/management/players'],
        ['teams', 'Tim', '/management/players?tab=teams'],
        ['placement', 'Penempatan', '/management/players?tab=placement'],
        ['import', 'Impor', '/management/roster/import'],
    ];
</script>

<nav aria-label="Kelola roster" class="grid grid-cols-2 gap-2 sm:grid-cols-4">
    {#each tabs as [key, label, href] (key)}
        <Link
            {href}
            aria-current={active === key ? 'page' : undefined}
            class="flex min-h-11 items-center justify-center rounded-lg border px-2 text-sm font-semibold motion-safe:active:scale-[0.97] {active ===
            key
                ? 'border-cyan-400 bg-cyan-400/10 text-cyan-300'
                : 'hover:border-cyan-400'}">{label}</Link
        >
    {/each}
</nav>
