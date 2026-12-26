<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    let { active }: { active: string } = $props();
    const tabs = [
        ['players', 'Pemain', '/management/roster'],
        ['teams', 'Tim', '/management/roster?tab=teams'],
        ['placement', 'Penempatan', '/management/roster?tab=placement'],
        ['import', 'Impor', '/management/roster/import'],
        ['public', 'Profil publik', '/roster'],
    ];
</script>

<nav aria-label="Kelola roster" class="grid grid-cols-2 gap-2 sm:grid-cols-5">
    {#each tabs as [key, label, href] (key)}
        <Link
            {href}
            aria-current={active === key ? 'page' : undefined}
            class="flex min-h-11 items-center justify-center rounded-lg border px-2 focus-visible:outline-2 focus-visible:outline-cyan-400 text-sm font-semibold motion-safe:active:scale-[0.97] {active ===
            key
                ? 'border-cyan-400 bg-cyan-400/10 underline underline-offset-4'
                : 'hover:border-cyan-400'}">{label}</Link
        >
    {/each}
</nav>
