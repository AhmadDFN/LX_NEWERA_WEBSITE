<script lang="ts">
    import { onMount, tick } from 'svelte';
    import ArenaStep from '@/components/draft/ArenaStep.svelte';
    import PlayerStep from '@/components/draft/PlayerStep.svelte';
    import ResultStep from '@/components/draft/ResultStep.svelte';
    import TeamSetup from '@/components/draft/TeamSetup.svelte';
    import { capacity } from '@/lib/draft';
    import { DraftSession } from '@/lib/draftSession.svelte';

    const steps = ['Pemain', 'Arena', 'Hasil'];
    const session = new DraftSession();
    let step = $state(0);
    let top: HTMLElement;
    const filled = $derived(
        session.draft.players.length - session.reserves.length,
    );

    async function open(index: number) {
        step = index;
        session.notice = '';
        await tick();
        top.scrollIntoView({ block: 'start' });
    }

    onMount(() => session.load());
</script>

<svelte:head>
    <title>LX Draft | Luxury Elite</title>
    <meta
        name="description"
        content="Acak pemain ke dalam tim secara adil bersama Luxury Elite."
    />
</svelte:head>

<main class="dark">
    <div class="lx-nexus-shell">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-8 lg:px-12">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="nx-label" data-tone="cyan">Pengacak tim</p>
                    <h1 class="text-4xl font-black tracking-tight sm:text-5xl">
                        LX Draft
                    </h1>
                </div>
                <p class="nx-data text-slate-300">
                    {session.draft.players.length} pemain, {session.pros} Pro, {filled}/{capacity(
                        session.teams,
                    )} slot terisi
                </p>
            </div>
            <nav
                bind:this={top}
                aria-label="Langkah draft"
                class="mt-6 grid scroll-mt-24 grid-cols-3 gap-2 lg:scroll-mt-36"
            >
                {#each steps as name, index (name)}
                    <button
                        type="button"
                        class="nx-step min-h-11 text-left text-sm font-bold focus-visible:outline-2 focus-visible:outline-cyan-300"
                        aria-current={step === index ? 'step' : undefined}
                        onclick={() => open(index)}
                        ><span class="text-slate-400">{index + 1}.</span>
                        {name}</button
                    >
                {/each}
            </nav>
            <p
                role="status"
                class="my-3 min-h-6 text-sm text-cyan-200 wrap-anywhere"
            >
                {session.notice}
            </p>

            {#if step === 0}
                <div class="grid items-start gap-5 lg:grid-cols-[1.25fr_1fr]">
                    <PlayerStep {session} />
                    <TeamSetup {session} />
                </div>
                <button
                    type="button"
                    class="nx-btn nx-btn-gold mt-5 w-full sm:w-auto"
                    disabled={!session.draft.players.length ||
                        !session.teams.length}
                    onclick={() => open(1)}>Lanjut ke Arena</button
                >
            {:else if step === 1}
                <ArenaStep {session} ondone={() => open(2)} />
            {:else}
                <ResultStep {session} />
            {/if}

            <p class="mt-10 max-w-3xl text-sm text-slate-400">
                {session.saved
                    ? 'Nama pemain hanya tersimpan di perangkat ini dan tidak dikirim ke server.'
                    : 'Browser ini tidak mengizinkan penyimpanan, jadi daftar akan hilang saat halaman ditutup. Nama tidak dikirim ke server.'}
                Hasil ditentukan oleh pengacak bawaan browser sebelum animasi berjalan.
            </p>
        </div>
    </div>
</main>
