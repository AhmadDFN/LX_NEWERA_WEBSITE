<script module lang="ts">
    import { dashboard } from '@/routes';

    export const layout = {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    };
</script>

<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import WorkspaceAction from '@/components/dashboard/WorkspaceAction.svelte';

    const role = $derived(page.props.auth.effectiveRole);
    const name = $derived(
        page.props.auth.viewAs ? null : page.props.auth.user?.name,
    );
</script>

<Workspace
    title="Member Center"
    description="Ruang personal Luxury Elite untuk menjelajahi komunitas dan mengelola akun."
    eyebrow="LX / MEMBER WORKSPACE"
>
    <div class="grid gap-4 lg:grid-cols-3">
        <article
            class="lx-work-panel space-y-4 p-6 sm:p-8 lg:col-span-2"
            data-workspace-enter
        >
            <p class="lx-work-eyebrow font-mono text-xs tracking-widest">
                WITH LUXURY ELITE, WE RISE
            </p>
            <h2 class="text-3xl font-semibold">
                {name ? `Selamat datang, ${name}.` : 'Selamat datang di LX.'}
            </h2>
            <p class="max-w-xl text-sm text-muted-foreground">
                Cek agenda LX, lihat roster yang telah dipublikasikan, dan
                kelola akun dari satu ruang kerja.
            </p>
            <Link href="/calendar" class="lx-pill-primary"
                >Buka jadwal LX</Link
            >
        </article>
        <article class="lx-work-panel space-y-3 p-6" data-workspace-enter>
            <p class="lx-work-eyebrow font-mono text-xs tracking-widest">
                AKSES EFEKTIF
            </p>
            <h2 class="text-2xl font-semibold">
                {role === 'superadmin'
                    ? 'Superadmin'
                    : role === 'management'
                      ? 'Management'
                      : 'Member'}
            </h2>
            <p class="text-sm text-muted-foreground">
                Menu mengikuti hak akses sesi yang sedang digunakan.
            </p>
            <Link href="/settings/profile" class="text-sm underline"
                >Pengaturan akun</Link
            >
        </article>
    </div>
    <nav
        aria-label="Menu anggota"
        class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
    >
        <WorkspaceAction
            title="Jadwal LX"
            description="Lihat agenda latihan, scrim, dan kegiatan LX dalam kalender."
            href="/calendar"
        />
        <WorkspaceAction
            title="Roster LX"
            description="Jelajahi anggota dan divisi yang dipublikasikan."
            href="/roster"
        />
        <WorkspaceAction
            title="Portal komunitas"
            description="Lihat identitas, sejarah dan konten resmi Luxury Elite."
            href="/"
        />
        <WorkspaceAction
            title="Profil akun"
            description="Kelola informasi dasar akun login."
            href="/settings/profile"
        />
        <WorkspaceAction
            title="Keamanan akun"
            description="Kelola password dan opsi keamanan yang tersedia."
            href="/settings/security"
        />
        <WorkspaceAction
            title="Tampilan"
            description="Sesuaikan preferensi tampilan akun."
            href="/settings/appearance"
        />
        {#if role === 'management' || role === 'superadmin'}
            <WorkspaceAction
                title="Command Center"
                description="Buka workspace operasional sesuai hak akses."
                href="/management"
            />
        {/if}
        {#if role === 'superadmin'}
            <WorkspaceAction
                title="System Governance"
                description="Buka pengelolaan sistem khusus owner."
                href="/superadmin"
            />
        {/if}
    </nav>
</Workspace>
