<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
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

<main
    class="dark w-full flex-1 space-y-6 bg-lx-canvas p-5 text-slate-100 sm:p-8"
>
    <header class="lx-glass-silk space-y-3 p-5 sm:p-8">
        <p class="font-mono text-xs tracking-widest text-lx-gold">
            LUXURY ELITE / {area === 'superadmin' ? 'OWNER' : 'MANAGEMENT'}
        </p>
        <h1 class="text-3xl font-bold">
            {area === 'superadmin' ? 'System Governance' : 'Command Overview'}
        </h1>
        <p class="text-sm text-slate-300">
            {area === 'superadmin'
                ? 'Kelola hak akses, audit dan kesiapan sistem LX.'
                : 'Kelola roster, tim, rekrutmen dan aktivitas operasional LX.'}
        </p>
    </header>
    <nav
        aria-label="Operasi admin"
        class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3"
    >
        <Link href={`/${area}/accounts`} class="lx-pill-secondary"
            >{area === 'superadmin'
                ? 'Staff & Privilege Governance'
                : 'Akun member'}</Link
        >
        <Link href={`/${area}/logs`} class="lx-pill-secondary">Audit log</Link>
        {#if area === 'management'}
            <Link href="/management/staff" class="lx-pill-secondary"
                >Pengurus LX</Link
            >
            <Link href="/management/players" class="lx-pill-secondary"
                >Roster dan tim</Link
            >
            <Link href="/management/roster/import" class="lx-pill-secondary"
                >Impor Excel</Link
            >
            <Link href="/management/settings" class="lx-pill-secondary"
                >Rekrutmen</Link
            >
        {:else}
            <Link href="/superadmin/system" class="lx-pill-secondary"
                >Diagnostik dan feature flags</Link
            >
            <Link href="/superadmin/content" class="underline"
                >Konten publik</Link
            >
        {/if}
        {#if role === 'superadmin' && area === 'superadmin'}
            <Link href="/management" class="lx-pill-secondary"
                >Command Overview</Link
            >
        {/if}
    </nav>
    {#if area === 'management'}
        <section
            class="space-y-4 rounded-xl border border-white/12 bg-lx-surface p-5"
        >
            <h2 class="font-semibold">Roster aktif</h2>
            <dl class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-3">
                {#each ['competitive', 'trial', 'casual'] as pathway (pathway)}<div
                        class="rounded-lg border border-white/12 bg-lx-elevated p-3"
                    >
                        <dt class="capitalize">{pathway}</dt>
                        <dd class="text-2xl font-semibold text-lx-cyan">
                            {pathways[pathway] ?? 0}
                        </dd>
                    </div>{/each}
                {#each divisions as division (division.id)}<div
                        class="rounded-lg border border-white/12 bg-lx-elevated p-3"
                    >
                        <dt>{division.name}</dt>
                        <dd class="text-2xl font-semibold text-lx-cyan">
                            {division.active_count}
                        </dd>
                    </div>{/each}
            </dl>
            <p class="text-sm text-slate-300">
                Rekrutmen:
                <strong
                    class={recruitmentOpen ? 'text-lx-win' : 'text-lx-defeat'}
                >
                    {recruitmentOpen ? 'Buka' : 'Tutup'}
                </strong>
            </p>
        </section>
        <section
            class="space-y-3 rounded-xl border border-white/12 bg-lx-surface p-5"
        >
            <h2 class="font-semibold">Aktivitas operasional terbaru</h2>
            {#each recent as entry (entry.id)}<Link
                    class="block rounded-lg border border-white/12 p-3 text-lx-cyan underline"
                    href={`/management/logs/${entry.id}`}>{entry.summary}</Link
                >{:else}<p class="text-muted-foreground">
                    Belum ada aktivitas tercatat.
                </p>{/each}
        </section>
    {/if}
    <div aria-label="View As" class="flex flex-wrap gap-3">
        {#if role === 'superadmin'}
            <Link
                as="button"
                method="post"
                href="/view-as"
                data={{ role: 'management' }}
                class="lx-pill-secondary">View As: Management</Link
            >
        {/if}
        {#if role === 'superadmin' || role === 'management'}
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
