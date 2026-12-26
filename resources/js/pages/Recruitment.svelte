<script module lang="ts">
    import PublicLayout from '@/layouts/public/MainLayout.svelte';

    export const layout = PublicLayout;
</script>

<script lang="ts">
    let {
        recruitmentOpen,
        recruitmentUrl,
    }: { recruitmentOpen: boolean; recruitmentUrl: string | null } = $props();
</script>

<svelte:head><title>Rekrutmen | Luxury Elite</title></svelte:head>

<section class="mx-auto min-h-svh max-w-3xl px-6 py-32 text-white">
    <p class="font-mono text-sm tracking-widest text-cyan-300">
        LUXURY ELITE / 18+
    </p>
    <h1 class="mt-4 text-4xl font-black tracking-tight sm:text-6xl">
        Rekrutmen {recruitmentOpen && recruitmentUrl ? 'dibuka' : 'ditutup'}
    </h1>
    {#if recruitmentOpen && recruitmentUrl}
        <p class="mt-6 leading-relaxed text-zinc-200">
            Pendaftaran untuk usia 18 tahun ke atas melalui formulir eksternal.
            Publikasi IGN dan foto memerlukan persetujuan terpisah.
        </p>
        <a
            class="mt-8 inline-flex rounded-lg bg-cyan-300 px-5 py-3 font-bold text-slate-950 hover:bg-cyan-200 focus-visible:outline-2 focus-visible:outline-offset-4 motion-safe:active:scale-[0.97]"
            href={recruitmentUrl}
            rel="noreferrer">Buka formulir pendaftaran</a
        >
    {:else}
        <p class="mt-6 text-zinc-200">
            Saat ini Luxury Elite belum menerima pendaftaran. Periksa kembali
            halaman ini untuk mengetahui jadwal pembukaan.
        </p>
    {/if}
    <div class="mt-10">
        <a
            class="inline-block py-3 text-cyan-300 underline underline-offset-4 motion-safe:active:scale-[0.97]"
            href="/">Kembali ke beranda</a
        >
    </div>
</section>
