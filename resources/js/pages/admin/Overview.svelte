<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import CommandOverview from '@/components/dashboard/CommandOverview.svelte';

    let {
        area,
        pathways = {},
        divisions = [],
        recruitmentOpen = false,
        recent = [],
    }: {
        area: 'management' | 'superadmin';
        pathways?: Record<string, number>;
        divisions?: { id: number; name: string; active_count: number }[];
        recruitmentOpen?: boolean;
        recent?: { id: number; summary: string; created_at: string }[];
    } = $props();
    const role = $derived(page.props.auth.effectiveRole);
</script>

{#if area === 'management'}
    <CommandOverview {pathways} {divisions} {recruitmentOpen} {recent} />
{:else}
    <AppHead title="System Governance" />
    <main
        class="dark w-full flex-1 space-y-6 bg-lx-canvas p-5 text-slate-100 sm:p-8"
    >
        <header class="lx-glass-silk space-y-3 p-5 sm:p-8">
            <p class="font-mono text-xs tracking-widest text-lx-gold">
                LUXURY ELITE / OWNER
            </p>
            <h1 class="text-3xl font-bold">System Governance</h1>
            <p class="text-sm text-slate-300">
                Kelola hak akses, audit dan kesiapan sistem LX.
            </p>
        </header>
        <nav
            aria-label="Operasi admin"
            class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
        >
            <Link href="/superadmin/accounts" class="lx-pill-secondary"
                >Staff & Privilege Governance</Link
            >
            <Link href="/superadmin/logs" class="lx-pill-secondary"
                >Audit log</Link
            >
            <Link href="/superadmin/system" class="lx-pill-secondary"
                >Diagnostik dan feature flags</Link
            >
            <Link href="/superadmin/content" class="underline"
                >Konten publik</Link
            >
            {#if role === 'superadmin'}
                <Link href="/management" class="lx-pill-secondary"
                    >Command Overview</Link
                >
            {/if}
        </nav>
        <div aria-label="View As" class="flex flex-wrap gap-3">
            {#if role === 'superadmin'}
                <Link
                    as="button"
                    method="post"
                    href="/view-as"
                    data={{ role: 'management' }}
                    class="lx-pill-secondary">View As: Management</Link
                >
                <Link
                    as="button"
                    method="post"
                    href="/view-as"
                    data={{ role: 'user' }}
                    class="rounded-lg border px-4 py-2">View As: User</Link
                >
            {/if}
        </div>
    </main>
{/if}
