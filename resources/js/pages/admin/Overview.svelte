<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    let { area }: { area: 'management' | 'superadmin' } = $props();
    const role = $derived((page.props.auth as { effectiveRole?: string }).effectiveRole);
</script>

<main class="mx-auto w-full max-w-4xl space-y-6 p-5 sm:p-8">
    <h1 class="text-2xl font-bold">{area === 'superadmin' ? 'System Governance' : 'Command Overview'}</h1>
    <nav aria-label="Operasi admin" class="flex flex-wrap gap-4">
        <Link href={`/${area}/accounts`} class="underline">{area === 'superadmin' ? 'Staff & Privilege Governance' : 'Akun member'}</Link>
        <Link href={`/${area}/logs`} class="underline">Audit log</Link>
        {#if role === 'superadmin'}
            <Link href="/management" class="underline">Command Overview</Link>
        {/if}
    </nav>
    <div aria-label="View As" class="flex flex-wrap gap-3">
        {#if role === 'superadmin'}
            <Link as="button" method="post" href="/view-as" data={{ role: 'management' }} class="rounded-lg border px-4 py-2">View As: Management</Link>
        {/if}
        {#if role === 'superadmin' || role === 'management'}
            <Link as="button" method="post" href="/view-as" data={{ role: 'user' }} class="rounded-lg border px-4 py-2">View As: User</Link>
        {/if}
    </div>
</main>
