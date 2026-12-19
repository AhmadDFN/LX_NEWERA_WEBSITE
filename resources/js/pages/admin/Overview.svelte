<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import CommandOverview from '@/components/dashboard/CommandOverview.svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import WorkspaceAction from '@/components/dashboard/WorkspaceAction.svelte';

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
    <Workspace
        title="System Governance"
        description="Kendalikan hak akses, keamanan, audit dan konten resmi LX dari satu ruang kerja."
        eyebrow="LX / OWNER WORKSPACE"
    >
        <div class="grid gap-4 lg:grid-cols-3">
            <article
                class="lx-nexus-gold-frame space-y-4 p-6 lg:col-span-2"
                data-workspace-enter
            >
                <p
                    class="font-mono text-xs tracking-widest text-[var(--nexus-gold)] uppercase"
                >
                    SYSTEM GOVERNANCE
                </p>
                <h2 class="text-2xl font-semibold">Kendali organisasi LX</h2>
                <p class="text-sm text-[var(--nexus-text-secondary)]">
                    Kelola akun dan profil resmi. Perubahan privilege tetap
                    dibatasi oleh aturan akses server.
                </p>
                <Link
                    href="/superadmin/accounts"
                    class="inline-flex min-h-11 items-center rounded-lg bg-[var(--nexus-gold)] px-5 py-2.5 text-sm font-semibold text-slate-950 transition-opacity hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.97]"
                    >Kelola akun dan pengurus</Link
                >
            </article>
            <article class="lx-nexus-panel space-y-4 p-6" data-workspace-enter>
                <p
                    class="font-mono text-xs tracking-widest text-[var(--nexus-cyan)] uppercase"
                >
                    AKSES EFEKTIF
                </p>
                <h2 class="text-2xl font-semibold">
                    {role === 'superadmin' ? 'Superadmin' : 'Pratinjau'}
                </h2>
                <p class="text-sm text-[var(--nexus-text-secondary)]">
                    Lihat kondisi layanan dan status feature flags dari
                    pemeriksaan sistem aktual.
                </p>
                <Link
                    href="/superadmin/system"
                    class="inline-flex min-h-11 items-center text-sm font-medium text-[var(--nexus-cyan)] hover:underline"
                    >Buka diagnostik</Link
                >
            </article>
        </div>
        <nav
            aria-label="Operasi governance"
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
        >
            <WorkspaceAction
                title="Akun dan hak akses"
                description="Buat akun, tautkan profil resmi dan kelola akses login."
                href="/superadmin/accounts"
            />
            <WorkspaceAction
                title="Diagnostik sistem"
                description="Periksa database, WebP, private storage dan kontrol fitur."
                href="/superadmin/system"
            />
            <WorkspaceAction
                title="Discord Center"
                description="Periksa kesiapan iZuna dan sinkronisasi jadwal."
                href="/superadmin/discord"
            />
            <WorkspaceAction
                title="Kelola jadwal"
                description="Buka kalender operasional untuk mengelola agenda LX."
                href="/management/calendar"
            />
            <WorkspaceAction
                title="Konten publik"
                description="Kelola riwayat, prestasi dan sponsor dari database."
                href="/superadmin/content"
            />
            <WorkspaceAction
                title="Audit governance"
                description="Telusuri log perubahan dan detail sebelum serta sesudah."
                href="/superadmin/logs"
            />
            {#if role === 'superadmin'}
                <WorkspaceAction
                    title="Command Center"
                    description="Buka ringkasan operasional dan roster LX."
                    href="/management"
                />
            {/if}
        </nav>
    </Workspace>
{/if}
