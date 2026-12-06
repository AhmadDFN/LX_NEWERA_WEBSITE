<script module lang="ts">
    import { dashboard } from '@/routes';

    export const layout = {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import { edit } from '@/routes/profile';
    import { index } from '@/routes/roster';
</script>

<AppHead title="Dashboard" />

<div class="flex flex-1 flex-col gap-6 bg-lx-canvas p-4 text-slate-100 md:p-8">
    <section
        class="rounded-xl border border-lx-gold/30 bg-lx-elevated p-6 md:p-8"
    >
        <p class="font-mono text-xs tracking-widest text-lx-gold">
            LUXURY ELITE / MEMBER CENTER
        </p>
        <h1 class="mt-3 text-3xl font-semibold">Dashboard</h1>
        <p class="mt-2 text-sm text-slate-300">
            Selamat datang di pusat anggota LX. Akses roster komunitas dan kelola
            akun kamu dari sini.
        </p>
    </section>
    <nav aria-label="Menu anggota" class="grid gap-4 sm:grid-cols-2">
        <Link
            href={index()}
            class="rounded-xl border border-lx-cyan/30 bg-lx-surface p-5 focus-visible:outline-2 focus-visible:outline-lx-cyan"
        >
            <span class="block font-semibold text-lx-cyan">Lihat roster</span>
            <span class="mt-2 block text-sm text-slate-300">
                Jelajahi anggota dan divisi yang dipublikasikan.
            </span>
        </Link>
        <Link
            href={edit()}
            class="rounded-xl border border-lx-gold/30 bg-lx-surface p-5 focus-visible:outline-2 focus-visible:outline-lx-cyan"
        >
            <span class="block font-semibold text-lx-gold">Pengaturan akun</span>
            <span class="mt-2 block text-sm text-slate-300">
                Kelola informasi dan pengaturan keamanan akun kamu.
            </span>
        </Link>
    </nav>
</div>
