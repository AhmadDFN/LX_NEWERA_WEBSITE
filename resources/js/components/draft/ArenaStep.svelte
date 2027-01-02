<script lang="ts">
    import { gsap } from 'gsap';
    import { onDestroy, tick } from 'svelte';
    import {
        allTeams,
        drawAll,
        nextPick,
        randomIndex,
        seated,
    } from '@/lib/draft';
    import type { Pick } from '@/lib/draft';
    import type { DraftSession } from '@/lib/draftSession.svelte';
    import ConfirmButton from './ConfirmButton.svelte';
    import TeamProgress from './TeamProgress.svelte';

    const ROWS = 22;

    let { session, ondone }: { session: DraftSession; ondone: () => void } =
        $props();
    let strip = $state<HTMLElement>();
    let reel = $state.raw<string[]>([]);
    let running = $state(false);
    let auto = $state(false);
    let fast = $state(false);
    let target = $state('');
    let tween: gsap.core.Tween | undefined;
    let pause: gsap.core.Tween | undefined;
    let pending: Pick | null = null;

    const targetId = $derived(target === '' ? null : Number(target));
    const openTeams = $derived(
        session.teams.filter(
            (team) => seated(session.draft, team.id).length < team.slots,
        ),
    );
    const canDraw = $derived(
        session.reserves.length > 0 &&
            openTeams.some((team) => targetId === null || team.id === targetId),
    );
    const factionOf = (teamId: number) =>
        session.draft.factions.find((faction) =>
            faction.teams.some((team) => team.id === teamId),
        )?.name;

    async function spin() {
        // The result is fixed here; the reel below only shows it.
        pending = nextPick(session.draft, session.mode, targetId);

        if (!pending) {
            auto = false;

            return;
        }

        running = true;
        session.last = null;

        if (matchMedia('(prefers-reduced-motion: reduce)').matches) {
            settle();

            return;
        }

        const { candidates, player } = pending;
        reel = Array.from({ length: ROWS }, (_, index) =>
            index === ROWS - 2
                ? player.name
                : candidates[randomIndex(candidates.length)].name,
        );
        await tick();

        if (!strip) {
            return;
        }

        const row = strip.scrollHeight / ROWS;
        tween = gsap.fromTo(
            strip,
            { y: 0 },
            {
                y: -row * (ROWS - 3),
                duration: fast ? 0.45 : 1.8,
                ease: 'power3.out',
                onComplete: settle,
            },
        );
    }

    function settle() {
        tween?.kill();
        running = false;

        if (!pending) {
            return;
        }

        session.seat(pending.player, pending.team);
        pending = null;

        if (auto && canDraw) {
            pause = gsap.delayedCall(fast ? 0.15 : 0.6, spin);
        } else {
            auto = false;
        }
    }

    function spinAll() {
        auto = true;
        void spin();
    }

    function stop() {
        auto = false;
        pause?.kill();
    }

    function skip() {
        stop();

        if (pending) {
            settle();
        }

        session.update(drawAll(session.draft, session.mode, targetId));
        session.last = null;
        reel = [];
    }

    onDestroy(() => {
        tween?.kill();
        pause?.kill();
    });
</script>

<div class="grid items-start gap-5 lg:grid-cols-[1.25fr_1fr]">
    <section class="nx-card min-w-0 p-4 sm:p-5" aria-labelledby="draft-arena">
        <div class="flex items-baseline justify-between gap-3">
            <h2 id="draft-arena" class="text-xl font-bold">Arena</h2>
            <span class="nx-data">Sisa {session.reserves.length} pemain</span>
        </div>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <fieldset disabled={running || auto}>
                <legend class="text-sm text-slate-300">Cara mengacak</legend>
                <div class="mt-1 flex gap-2">
                    <button
                        type="button"
                        class="nx-pill grow"
                        aria-pressed={session.mode === 'balanced'}
                        onclick={() => (session.mode = 'balanced')}
                        >Seimbang</button
                    >
                    <button
                        type="button"
                        class="nx-pill grow"
                        aria-pressed={session.mode === 'random'}
                        onclick={() => (session.mode = 'random')}
                        >Acak penuh</button
                    >
                </div>
            </fieldset>
            <label class="text-sm text-slate-300">
                Tim tujuan
                <select
                    bind:value={target}
                    class="nx-field mt-1"
                    disabled={running || auto}
                >
                    <option value="">Otomatis, isi merata</option>
                    {#each allTeams(session.draft) as team (team.id)}
                        <option value={String(team.id)}
                            >{team.name} ({seated(session.draft, team.id)
                                .length}/{team.slots})</option
                        >
                    {/each}
                </select>
            </label>
        </div>
        <p class="mt-2 text-sm text-slate-400">
            {session.mode === 'balanced'
                ? 'Pemain Pro dibagi lebih dulu supaya rata di setiap fraksi dan tim.'
                : 'Setiap nama yang tersisa punya peluang yang sama.'}
        </p>

        <div
            class="relative mt-5 h-42 overflow-hidden rounded-lg border border-lx-gold/30 bg-lx-canvas"
        >
            <div
                class="pointer-events-none absolute inset-x-0 top-14 z-10 h-14 border-y border-yellow-300/70 bg-yellow-300/10"
            ></div>
            {#if running}
                <div bind:this={strip} aria-hidden="true">
                    {#each reel as name, index (index)}
                        <p
                            class="flex h-14 items-center justify-center truncate px-4 text-xl font-bold text-slate-200"
                        >
                            {name}
                        </p>
                    {/each}
                </div>
            {:else}
                <div class="grid h-full place-items-center px-4 text-center">
                    <p
                        class="truncate max-w-full text-2xl font-black {session.last
                            ? 'text-yellow-200'
                            : 'text-slate-300'}"
                    >
                        {session.last?.player.name ??
                            (session.draft.players.length === 0
                                ? 'Belum ada pemain'
                                : session.reserves.length === 0
                                  ? 'Semua sudah masuk tim'
                                  : canDraw
                                    ? 'Siap diputar'
                                    : 'Slot sudah penuh')}
                    </p>
                </div>
            {/if}
        </div>
        <p
            aria-live="polite"
            class="mt-3 min-h-6 text-sm wrap-anywhere {session.last
                ? 'text-slate-100'
                : 'text-slate-400'}"
        >
            {#if session.last}
                <strong class="text-yellow-200"
                    >{session.last.player.name}</strong
                >
                masuk {session.last.team.name}, {factionOf(
                    session.last.team.id,
                )}.
            {/if}
        </p>

        <div class="mt-3 grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
            <button
                type="button"
                class="nx-btn nx-btn-cyan col-span-2 sm:min-w-32"
                disabled={!canDraw || running || auto}
                onclick={spin}>Putar</button
            >
            {#if auto}
                <button
                    type="button"
                    class="nx-btn nx-btn-danger"
                    onclick={stop}>Berhenti</button
                >
            {:else}
                <button
                    type="button"
                    class="nx-btn"
                    disabled={!canDraw || running}
                    onclick={spinAll}>Putar semua</button
                >
            {/if}
            <button
                type="button"
                class="nx-btn"
                disabled={!canDraw && !running}
                onclick={skip}>Langsung hasil</button
            >
            <button
                type="button"
                class="nx-pill"
                aria-pressed={fast}
                onclick={() => (fast = !fast)}>Cepat</button
            >
            <ConfirmButton
                label="Ulang dari awal"
                confirm="Ya, kosongkan tim"
                disabled={running ||
                    auto ||
                    session.reserves.length === session.draft.players.length}
                onconfirm={() => session.clearSeats()}
            />
        </div>
        {#if !running && !auto && session.draft.players.length && !canDraw && targetId === null}
            <button
                type="button"
                class="nx-btn nx-btn-gold mt-5 w-full sm:w-auto"
                onclick={ondone}>Lihat hasil</button
            >
        {/if}
    </section>
    <TeamProgress {session} />
</div>
