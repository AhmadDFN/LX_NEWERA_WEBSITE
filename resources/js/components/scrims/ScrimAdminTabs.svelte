<script lang="ts">
    import { Link } from '@inertiajs/svelte';

    let {
        active,
    }: {
        active: 'negotiation' | 'records' | 'builder';
    } = $props();

    const tabs: {
        id: 'overview' | 'negotiation' | 'records' | 'builder';
        label: string;
        href: string;
    }[] = [
        { id: 'overview', label: 'Overview', href: '/scrims' },
        {
            id: 'negotiation',
            label: 'Negosiasi',
            href: '/management/scrims',
        },
        {
            id: 'records',
            label: 'Hasil & Media',
            href: '/management/scrims/records',
        },
        {
            id: 'builder',
            label: 'Builder',
            href: '/management/scrims/builder',
        },
    ];
</script>

<nav
    aria-label="Navigasi Scrim Admin"
    class="flex flex-wrap gap-2 border-b border-[var(--nexus-border)] pb-3"
>
    {#each tabs as tab (tab.id)}
        <Link
            href={tab.href}
            aria-current={active === tab.id ? 'page' : undefined}
            class={`inline-flex min-h-10 items-center rounded-md px-3.5 py-2 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] ${
                active === tab.id
                    ? 'border border-[var(--nexus-gold)] bg-[var(--nexus-gold)]/15 text-[var(--nexus-gold)]'
                    : 'border border-[var(--nexus-border)] text-[var(--nexus-text-secondary)] hover:border-[var(--nexus-cyan)] hover:text-[var(--nexus-text)]'
            }`}
        >
            {tab.label}
        </Link>
    {/each}
</nav>
