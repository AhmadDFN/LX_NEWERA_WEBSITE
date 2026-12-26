<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import PageHead from '@/components/nexus/PageHead.svelte';

    let { step }: { step: 'email' | 'two-factor' | 'sign-in' } = $props();

    const guide = $derived(
        {
            email: {
                title: 'Verifikasi email lebih dulu',
                text: 'Akun pengurus perlu email terverifikasi sebelum membuka Battle Records.',
                href: '/settings/profile',
                action: 'Buka Pengaturan Profil',
            },
            'two-factor': {
                title: 'Aktifkan autentikasi dua langkah',
                text: 'Akun pengurus perlu autentikasi dua langkah (2FA) sebelum membuka Battle Records. Aktifkan dan konfirmasi kodenya di Pengaturan Keamanan.',
                href: '/settings/security',
                action: 'Buka Pengaturan Keamanan',
            },
            'sign-in': {
                title: 'Masuk ulang dengan kode 2FA',
                text: 'Autentikasi dua langkah sudah aktif, tetapi sesi ini belum membuktikannya. Keluar, lalu masuk lagi dengan kata sandi dan kode 2FA.',
                href: '/logout',
                action: 'Keluar dan masuk ulang',
            },
        }[step],
    );
</script>

<AppHead title="Keamanan akun — LX NEXUS" />

<div class="min-w-0 space-y-6">
    <PageHead
        code="04"
        eyebrow="Battle Records & Win Rate"
        title={guide.title}
        tone="emerald"
    />
    <section class="nx-card max-w-2xl space-y-4 p-5 sm:p-6">
        <p class="text-sm leading-relaxed">{guide.text}</p>
        {#if step === 'sign-in'}
            <Link
                href={guide.href}
                method="post"
                as="button"
                class="nx-btn nx-btn-cyan">{guide.action}</Link
            >
        {:else}
            <Link href={guide.href} class="nx-btn nx-btn-cyan"
                >{guide.action}</Link
            >
        {/if}
    </section>
</div>
