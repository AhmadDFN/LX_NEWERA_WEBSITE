<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { scrimLink } from '@/components/scrims/navigation';
    import type { Section } from '@/components/scrims/navigation';
    let { active }: { active: Section } = $props();
    const tabs = [
        { id: 'overview', label: 'Ringkasan' },
        { id: 'negotiation', label: 'Negosiasi' },
        { id: 'matches', label: 'Pertandingan' },
        { id: 'records', label: 'Hasil Media & VOD' },
    ] as const;
</script>

<div
    class="flex flex-wrap items-center gap-3 border-b border-[var(--nexus-border)] pb-3"
>
    <nav
        aria-label="Scrim Center"
        class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto sm:flex-wrap"
    >
        {#each tabs as tab (tab.id)}
            <Link
                href={scrimLink(tab.id)}
                aria-current={active === tab.id ? 'page' : undefined}
                class={`inline-flex motion-safe:active:scale-[0.97] min-h-11 justify-center items-center rounded-md min-w-0 text-center px-2 py-2 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] ${
                    active === tab.id
                        ? 'border border-[var(--nexus-gold)] bg-[var(--nexus-gold)]/15 text-[var(--nexus-gold)]'
                        : 'border border-[var(--nexus-border)] text-[var(--nexus-text-secondary)] hover:border-[var(--nexus-cyan)] hover:text-[var(--nexus-text)]'
                }`}
            >
                {tab.label}
            </Link>
        {/each}
    </nav>
    {#if active !== 'builder'}<Link
            href={scrimLink('builder', undefined, active)}
            class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-[var(--nexus-gold)] px-4 text-sm font-semibold text-slate-950 motion-safe:active:scale-[0.97] sm:ml-auto sm:w-auto"
            >Request Scrim</Link
        >{/if}
</div>
