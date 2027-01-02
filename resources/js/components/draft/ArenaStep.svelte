<script lang="ts">
    import { gsap } from 'gsap';
    import { onDestroy, tick } from 'svelte';
    import { prefersReducedMotion } from 'svelte/motion';
    import {
        allTeams,
        drawAll,
        nextPick,
        nextWave,
        randomIndex,
        seated,
        seatPicks,
    } from '@/lib/draft';
    import type { Pick } from '@/lib/draft';
    import type { DraftSession } from '@/lib/draftSession.svelte';
    import { STYLES } from '@/lib/drop/layout';
    import type { Style } from '@/lib/drop/layout';
    import ConfirmButton from './ConfirmButton.svelte';
    import DropStage from './DropStage.svelte';
    import ReelStage from './ReelStage.svelte';
    import TeamProgress from './TeamProgress.svelte';

    const VIEW_KEY = 'lx-draft-view';
    const STYLE_KEY = 'lx-draft-style';
    const styles = { mix: 'Campur', ...STYLES };
    const views = { full: '3D penuh', lite: '3D ringan', flat: 'Tanpa 3D' };
    type View = keyof typeof views;

    let { session, ondone }: { session: DraftSession; ondone: () => void } =
        $props();
    let stage = $state<DropStage | ReelStage>();
    let frame: HTMLElement;
    let view = $state<View>(saved(VIEW_KEY, views, 'full'));
    let style = $state<Style | 'mix'>(saved(STYLE_KEY, styles, 'mix'));
    let shown: Style | undefined;
    let running = $state(false);
    let auto = $state(false);
    let fast = $state(false);
    let target = $state('');
    let pause: gsap.core.Tween | undefined;
    let gone = false;
    /** The draw on stage, so nothing else changes the seats before it ends. */
    let current: Promise<void> = Promise.resolve();

    const still = $derived(prefersReducedMotion.current);
    const last = $derived(session.last.at(0));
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
    const idle = $derived(
        session.last.length === 1
            ? last!.player.name
            : session.draft.players.length === 0
              ? 'Belum ada pemain'
              : session.reserves.length === 0
                ? 'Semua sudah masuk tim'
                : canDraw
                  ? 'Siap diputar'
                  : 'Slot sudah penuh',
    );
    const factionOf = (teamId: number) =>
        session.draft.factions.find((faction) =>
            faction.teams.some((team) => team.id === teamId),
        )?.name;

    function saved<T extends string>(
        key: string,
        options: Record<T, string>,
        fallback: T,
    ): T {
        try {
            const value = localStorage.getItem(key);

            return value && value in options ? (value as T) : fallback;
        } catch {
            return fallback;
        }
    }

    function remember(key: string, value: string) {
        try {
            localStorage.setItem(key, value);
        } catch {
            // The choice then lasts until the page closes.
        }
    }

    /** Campur never shows the same animation twice in a row. */
    function nextStyle() {
        if (style !== 'mix') {
            return style;
        }

        const rest = (Object.keys(STYLES) as Style[]).filter(
            (item) => item !== shown,
        );

        return rest[randomIndex(rest.length)];
    }

    function choose(next: View) {
        view = next;
        session.notice = '';
        remember(VIEW_KEY, next);
    }

    /** The stage steps down by itself; the draw goes on either way. */
    function stepDown(next: View, reason: string) {
        view = next;
        session.notice = reason;
    }

    async function spin() {
        // The result is fixed here; the stage below only shows it.
        const wave = auto && view !== 'flat' && !still;
        const pick = wave
            ? null
            : nextPick(session.draft, session.mode, targetId);
        const picks: Pick[] = wave
            ? nextWave(session.draft, session.mode, targetId)
            : pick
              ? [pick]
              : [];

        if (!picks.length) {
            auto = false;

            return;
        }

        running = true;
        session.last = [];
        await tick();

        if (!still) {
            shown = nextStyle();
            const after = seatPicks(session.draft, picks);
            await stage?.play(picks, {
                fast,
                style: shown,
                last: !nextPick(after, session.mode),
            });
        }

        if (gone) {
            return;
        }

        running = false;
        session.seat(picks);

        if (auto && canDraw) {
            pause = gsap.delayedCall(fast ? 0.15 : 0.6, start);
        } else {
            auto = false;
        }
    }

    function start() {
        current = spin();
    }

    /** On a phone the buttons can push the stage half out of view. */
    function press(all: boolean) {
        auto = all;
        frame.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        start();
    }

    function stop() {
        auto = false;
        pause?.kill();
    }

    async function skipToResult() {
        stop();

        stage?.finish();
        await current;

        session.update(drawAll(session.draft, session.mode, targetId));
        session.last = [];
    }

    onDestroy(() => {
        gone = true;
        pause?.kill();
    });
</script>

<div class="grid items-start gap-5 lg:grid-cols-[1.6fr_1fr]">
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

        <div bind:this={frame} class="mt-4 scroll-mt-20 lg:scroll-mt-32">
            {#if still || view === 'flat'}
                <ReelStage
                    bind:this={stage}
                    {idle}
                    highlight={session.last.length === 1}
                />
            {:else}
                <DropStage
                    bind:this={stage}
                    draft={session.draft}
                    lite={view === 'lite'}
                    {idle}
                    onslow={(lite) =>
                        lite
                            ? stepDown(
                                  'flat',
                                  'Gerakan masih tersendat, jadi Arena memakai tampilan tanpa 3D.',
                              )
                            : stepDown(
                                  'lite',
                                  'Gerakan tersendat, jadi Arena memakai 3D ringan.',
                              )}
                    onfail={() =>
                        stepDown(
                            'flat',
                            'Perangkat ini belum bisa menampilkan 3D, jadi Arena memakai tampilan tanpa 3D.',
                        )}
                />
            {/if}
        </div>
        <p
            aria-live="polite"
            class="mt-3 min-h-6 text-sm wrap-anywhere {last
                ? 'text-slate-100'
                : 'text-slate-400'}"
        >
            {#if session.last.length > 1}
                <strong class="text-yellow-200"
                    >{session.last.length} pemain</strong
                >
                masuk ke timnya masing-masing.
            {:else if last}
                <strong class="text-yellow-200">{last.player.name}</strong>
                masuk {last.team.name}, {factionOf(last.team.id)}.
            {/if}
        </p>

        <div class="mt-3 grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
            {#if running}
                <button
                    type="button"
                    class="nx-btn nx-btn-cyan col-span-2 sm:min-w-32"
                    onclick={() => stage?.finish()}>Lewati</button
                >
            {:else}
                <button
                    type="button"
                    class="nx-btn nx-btn-cyan col-span-2 sm:min-w-32"
                    disabled={!canDraw || auto}
                    onclick={() => press(false)}>Putar</button
                >
            {/if}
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
                    onclick={() => press(true)}>Putar semua</button
                >
            {/if}
            <button
                type="button"
                class="nx-btn"
                disabled={!canDraw && !running}
                onclick={skipToResult}>Langsung hasil</button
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
        {#if !still}
            {#if view !== 'flat'}
                <fieldset class="mt-4" disabled={running || auto}>
                    <legend class="text-sm text-slate-300"
                        >Animasi pemilihan</legend
                    >
                    <div class="mt-1 flex flex-wrap gap-2">
                        {#each Object.entries(styles) as [key, name] (key)}
                            <button
                                type="button"
                                class="nx-pill grow sm:grow-0"
                                aria-pressed={style === key}
                                onclick={() => {
                                    style = key as Style | 'mix';
                                    remember(STYLE_KEY, key);
                                }}>{name}</button
                            >
                        {/each}
                    </div>
                </fieldset>
            {/if}
            <fieldset class="mt-4" disabled={running || auto}>
                <legend class="text-sm text-slate-300">Tampilan</legend>
                <div class="mt-1 flex flex-wrap gap-2">
                    {#each Object.entries(views) as [key, name] (key)}
                        <button
                            type="button"
                            class="nx-pill grow sm:grow-0"
                            aria-pressed={view === key}
                            onclick={() => choose(key as View)}>{name}</button
                        >
                    {/each}
                </div>
            </fieldset>
        {/if}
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
