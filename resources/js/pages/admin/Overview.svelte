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
                class="lx-work-panel space-y-4 p-6 lg:col-span-2"
                data-workspace-enter
            >
                <p class="lx-work-eyebrow font-mono text-xs tracking-widest">
                    SYSTEM GOVERNANCE
                </p>
                <h2 class="text-2xl font-semibold">Kendali organisasi LX</h2>
                <p class="text-sm text-muted-foreground">
                    Kelola akun dan profil resmi. Perubahan privilege tetap
                    dibatasi oleh aturan akses server.
                </p>
                <Link href="/superadmin/accounts" class="lx-pill-primary"
                    >Kelola akun dan pengurus</Link
                >
            </article>
            <article class="lx-work-panel space-y-4 p-6" data-workspace-enter>
                <p class="lx-work-eyebrow font-mono text-xs tracking-widest">
                    AKSES EFEKTIF
                </p>
                <h2 class="text-2xl font-semibold">
                    {role === 'superadmin' ? 'Superadmin' : 'Pratinjau'}
                </h2>
                <p class="text-sm text-muted-foreground">
                    Lihat kondisi layanan dan status feature flags dari
                    pemeriksaan sistem aktual.
                </p>
                <Link
                    href="/superadmin/system"
                    class="lx-work-back text-sm underline">Buka diagnostik</Link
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
                title="Audit governance"
                description="Telusuri log perubahan dan detail sebelum serta sesudah."
                href="/superadmin/logs"
            />
            <WorkspaceAction
                title="Diagnostik sistem"
                description="Periksa database, WebP, private storage dan kontrol fitur."
                href="/superadmin/system"
            />
            <WorkspaceAction
                title="Konten publik"
                description="Kelola riwayat, prestasi dan sponsor dari database."
                href="/superadmin/content"
            />
            {#if role === 'superadmin'}
                <WorkspaceAction
                    title="Command Center"
                    description="Buka ringkasan operasional dan roster LX."
                    href="/management"
                />
            {/if}
        </nav>
        {#if role === 'superadmin'}
            <section
                class="lx-work-panel space-y-4 p-5"
                data-workspace-enter
                aria-label="View As"
            >
                <h2 class="text-lg font-semibold">
                    Pratinjau pengalaman pengguna
                </h2>
                <p class="text-sm text-muted-foreground">
                    Lihat antarmuka dengan akses yang lebih rendah tanpa
                    mengubah role akun asli.
                </p>
                <div class="flex flex-wrap gap-3">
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
                </div>
            </section>
        {/if}
    </Workspace>
{/if}
