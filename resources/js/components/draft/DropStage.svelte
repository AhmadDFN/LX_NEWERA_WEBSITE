<script lang="ts">
    import { onMount, untrack } from 'svelte';
    import type { Draft, Pick } from '@/lib/draft';
    import type { DropFilm, Playing } from '@/lib/drop/film';
    import { STYLES } from '@/lib/drop/layout';
    import type { DraftSound } from '@/lib/drop/sound';
    import type { RadarShot } from '@/lib/drop/stage';

    let {
        draft,
        lite,
        idle,
        full,
        sound,
        onslow,
        onfail,
    }: {
        draft: Draft;
        lite: boolean;
        idle: string;
        full: boolean;
        sound: DraftSound;
        onslow: (lite: boolean) => void;
        onfail: () => void;
    } = $props();

    let shot = $state<RadarShot>(null);
    let mode = $state('');
    const titles = {
        init: 'Misi dimulai',
        scan: 'Pemilihan',
        identified: 'Terkunci',
        flight: 'Pesawat mendekat',
        bay: 'Palka dibuka',
        jump: 'Terjun',
        impact: 'Mendarat',
        land: 'Masuk tim',
        complete: 'Skuad lengkap',
    };
    let manifest = $state.raw<Pick[]>([]);
    let box: HTMLElement;
    let canvas: HTMLCanvasElement;
    let film = $state.raw<DropFilm | null>(null);
    let phase = $state('');
    let visible = true;
    let gone = false;
    let skipped = false;
    let ready: Promise<void>;

    /** Resolves when the film ends, or at once when 3D can't be shown. */
    export async function play(picks: Pick[], playing: Playing) {
        skipped = false;
        await ready;

        if (!skipped && !gone) {
            mode = STYLES[playing.style];
            manifest = picks;
            await film?.play(picks, playing);
            manifest = [];
            shot = null;
        }

        phase = '';
    }

    export function finish() {
        skipped = true;
        film?.finish();
    }

    async function load() {
        try {
            const { DropFilm } = await import('@/lib/drop/film');

            if (!lite) {
                const { preloadOperator } = await import('@/lib/drop/world');
                await preloadOperator();
            }

            await document.fonts.ready;

            if (gone) {
                return;
            }

            film = new DropFilm(canvas, draft, {
                lite,
                aspect: box.clientWidth / box.clientHeight,
                onshot: (value) => (shot = value),
                onphase: (text) => (phase = text),
                onsound: (cue, seconds) => sound.play(cue, seconds),
                onslow,
                onlost: onfail,
            });
            film.visible = visible;
            film.resize(box.clientWidth, box.clientHeight);
        } catch {
            // No WebGL, or the file did not arrive: the 2D reel takes over.
            if (!gone) {
                onfail();
            }
        }
    }

    onMount(() => {
        ready = load();
        const size = new ResizeObserver(() =>
            film?.resize(box.clientWidth, box.clientHeight),
        );
        const sight = new IntersectionObserver((entries) => {
            // A slow device reports several changes at once; the last one holds.
            const entry = entries[entries.length - 1];
            visible = entry.isIntersecting;

            if (film) {
                film.visible = visible;
            }
        });
        size.observe(box);
        sight.observe(box);

        return () => {
            gone = true;
            size.disconnect();
            sight.disconnect();
            film?.dispose();
        };
    });

    $effect(() => {
        const now = draft;
        film?.seats(now);
    });
    $effect(() => {
        const light = lite;
        untrack(() => film)?.setLite(light);

        // Full 3D chosen later still needs the operator.
        if (!light && untrack(() => film)) {
            void import('@/lib/drop/world').then(({ preloadOperator }) =>
                preloadOperator(),
            );
        }
    });
</script>

<div
    bind:this={box}
    data-film={film ? (phase ? 'playing' : 'ready') : 'loading'}
    class="relative w-full overflow-hidden bg-lx-canvas {full
        ? 'h-full'
        : 'aspect-4/5 max-h-[68svh] rounded-lg border border-lx-gold/30 sm:aspect-16/10'}"
>
    <canvas bind:this={canvas} class="block size-full" aria-hidden="true"
    ></canvas>
    {#if shot}
        <div class="overlay" data-shot={shot} aria-hidden="true">
            <div class="tag">
                <strong>LX</strong> / {shot === 'scan' ? mode : titles[shot]}
            </div>
            {#if shot === 'init' || shot === 'complete'}
                <div class="mission">
                    <small>LUXURY ELITE &nbsp; / &nbsp; NEW ERA</small>
                    <b>{shot === 'init' ? 'MISI DIMULAI' : 'SKUAD LENGKAP'}</b>
                    <i></i>
                </div>
            {:else if shot === 'identified' && manifest.length > 1}
                <div class="identity" class:deck={mode === STYLES.cards}>
                    <small>{mode} &nbsp; / &nbsp; TERKUNCI</small>
                    {#if manifest.length <= 10}
                        <div class:wave={manifest.length > 1}>
                            {#each manifest as pick (pick.player.id)}
                                <b>{pick.player.name}</b>
                            {/each}
                        </div>
                    {:else}
                        <b>{manifest.length} pemain terpilih</b>
                    {/if}
                </div>
            {:else if shot === 'flight'}
                <div class="sweep"></div>
            {:else if shot === 'bay'}
                <div class="signal">SIAGA</div>
            {:else if shot === 'impact'}
                <div class="impact"></div>
            {/if}
            {#if shot === 'jump' && manifest.length === 1}
                <div class="callsign">{manifest[0].player.name}</div>
            {:else if shot === 'land' && manifest.length <= 10}
                <div class="roster" class:solo={manifest.length === 1}>
                    {#each manifest as pick (pick.player.id)}
                        <div class="entry">
                            <strong>{pick.player.name}</strong><span
                                >{pick.team.name}</span
                            >
                        </div>
                    {/each}
                </div>
            {/if}
        </div>
    {/if}
    <p
        class:locked={shot === 'identified' && manifest.length === 1}
        class="nx-data pointer-events-none absolute inset-x-0 bottom-0 truncate bg-linear-to-t from-lx-canvas to-transparent px-4 pt-8 pb-3 text-center text-sm text-cyan-100"
    >
        {film ? phase || idle : 'Menyiapkan arena 3D'}
    </p>
</div>

<style>
    .locked {
        font-weight: 800;
        color: #ffdf8d;
        font-size: clamp(14px, 1.4vw, 20px);
        white-space: normal;
        overflow-wrap: anywhere;
        background: linear-gradient(transparent, #030d19 46%);
        text-shadow: 0 2px 5px black;
    }
    .overlay[data-shot='identified'] .tag {
        color: #ffdf8d;
    }

    .overlay[data-shot='flight']::after,
    .overlay[data-shot='bay']::after,
    .overlay[data-shot='jump']::after {
        content: '';
        position: absolute;
        inset: 0;
        pointer-events: none;
        border-block: min(2.1cqh, 14px) solid #010612;
        background: radial-gradient(
            ellipse at 50% 52%,
            transparent 50%,
            #03091650
        );
    }

    .tag,
    .signal,
    small {
        text-transform: uppercase;
    }
    .mission,
    .identity,
    .signal {
        position: absolute;
        left: 50%;
        top: 50%;
        transform: translate(-50%, -50%);
        text-align: center;
        width: min(90%, 600px);
        background: linear-gradient(110deg, #03111fef, #0b2541f5);
        padding: clamp(8px, 3cqh, 22px);
        border-block: 1px solid #f7d281;
        box-shadow: 0 12px 45px #0007;
        animation: lock 0.18s ease-out both;
    }
    .mission {
        top: 46%;
    }
    /* The film leaves this strip above the board free. */
    .overlay[data-shot='complete'] .mission {
        top: max(22px, 3cqh);
        transform: translateX(-50%);
        max-width: min(54%, 100% - 240px);
        padding: 1cqh;
        animation: none;
    }
    .overlay[data-shot='complete'] .mission b {
        font-size: clamp(12px, min(4cqw, 5cqh), 28px);
        margin: 0.35cqh 0;
    }
    .overlay[data-shot='complete'] .mission small {
        font-size: clamp(8px, 1.5cqw, 11px);
    }
    .overlay[data-shot='complete'] .tag {
        display: none;
    }
    .overlay[data-shot='complete'] .mission i {
        height: 1px;
        background: #ffcf65;
    }
    .overlay[data-shot='complete'] .mission small {
        display: none;
    }
    @container (max-width: 480px) {
        .overlay[data-shot='complete'] .mission {
            left: 4%;
            transform: none;
        }
    }
    .mission i {
        display: block;
        height: 2px;
        background: #68dcff;
        transform-origin: left;
        animation: load 0.5s ease-out both;
    }
    .overlay small {
        font: 700 clamp(9px, 2.1cqw, 13px) monospace;
        letter-spacing: 0.18em;
        color: #83eaff;
    }
    .overlay b {
        display: block;
        font-weight: 900;
        font-size: clamp(15px, min(5cqw, 7cqh), 34px);
        letter-spacing: 0.03em;
        color: #ffe2a1;
        overflow-wrap: anywhere;
        margin: 1cqh 0;
    }
    /* Large cards already show their names. */
    @container (min-width: 700px) {
        .deck {
            display: none;
        }
    }
    .wave {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0 8px;
    }
    .wave b {
        align-self: center;
        margin: 0.5cqh 0;
        font-size: clamp(10px, min(3cqw, 3.6cqh), 18px);
        line-height: 1.1;
    }
    .signal {
        top: 76%;
        width: auto;
        color: #ffae94;
        border-color: #ff7756;
        padding: 5px 14px;
        letter-spacing: 0.15em;
    }
    .impact {
        position: absolute;
        inset: 0;
        box-shadow: inset 0 0 10cqh #ffcc78aa;
        animation: fade 0.4s ease-out both;
    }
    @keyframes fade {
        to {
            opacity: 0;
        }
    }
    @keyframes load {
        from {
            transform: scaleX(0);
        }
    }
    @keyframes lock {
        from {
            opacity: 0;
            transform: translate(-50%, -50%) scale(0.94);
        }
    }

    .overlay {
        position: absolute;
        inset: 0;
        pointer-events: none;
        container-type: size;
        background: radial-gradient(
            ellipse at center,
            transparent 51%,
            #02101f70
        );
        font:
            600 12px/1.15 system-ui,
            sans-serif;
        color: #effaff;
    }
    .tag {
        position: absolute;
        left: 4%;
        top: 22px;
        /* Clear of the sound and full screen buttons. */
        max-width: calc(96% - 124px);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        letter-spacing: 0.14em;
        font: bold clamp(9px, 2.6cqw, 12px) monospace;
        text-shadow: 0 1px 3px #020617;
    }
    .tag strong {
        color: #ffda81;
        border-bottom: 2px solid;
        padding-bottom: 3px;
    }
    .sweep {
        position: absolute;
        inset: 0;
        background: linear-gradient(
            175deg,
            transparent 35%,
            #43ddea80 47%,
            #fff3be 50%,
            transparent 51%
        );
        animation: pass 0.34s ease-out both;
    }
    .callsign,
    .roster {
        position: absolute;
        left: 50%;
        transform: translateX(-50%);
        width: min(90%, 100% - 32px);
        text-align: center;
    }
    .callsign {
        top: max(56px, 16%);
        color: #ffe19b;
        font-size: clamp(14px, 4cqw, 25px);
        overflow-wrap: anywhere;
        text-shadow:
            0 2px 4px #000,
            0 0 12px #000;
    }
    .roster {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 4px;
        top: 50%;
        transform: translate(-50%, -50%);
        max-width: 660px;
    }
    .entry {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        padding: clamp(1px, 1cqh, 9px) 7px;
        background: linear-gradient(100deg, #061525f5, #0b2439ef);
        border-left: 2px solid #54e4f8;
        text-align: left;
        font-size: clamp(10px, min(3.4cqw, 3.8cqh), 18px);
        animation: reveal 0.22s ease-out both;
    }
    .entry strong,
    .entry span {
        overflow-wrap: anywhere;
    }
    .entry span {
        color: #7ce9ff;
        font-size: 0.86em;
        letter-spacing: 0.05em;
    }
    .solo {
        display: block;
        top: auto;
        bottom: max(42px, 14%);
        transform: translateX(-50%);
        max-width: 420px;
    }
    .solo .entry {
        padding: 8px 12px;
        border: 0;
        border-bottom: 2px solid #ffcf65;
        text-align: center;
        font-size: clamp(14px, 4cqw, 23px);
        background: linear-gradient(
            90deg,
            transparent,
            #041222f7 15% 85%,
            transparent
        );
    }
    .solo .entry span {
        color: #ffdc86;
    }
    @container (min-aspect-ratio: 3/2) {
        .roster:not(.solo) {
            grid-template-columns: repeat(5, minmax(0, 1fr));
            max-width: 1000px;
        }
    }
    @container (max-height: 320px) {
        .tag {
            top: 8px;
        }
        .roster:not(.solo) {
            top: 46%;
            gap: 2px;
        }
        .solo .entry {
            font-size: 14px;
        }
    }
    @keyframes pass {
        from {
            transform: translateY(-60%);
        }
        to {
            transform: translateY(60%);
        }
    }
    @keyframes reveal {
        from {
            opacity: 0;
            transform: translateY(8px);
        }
        to {
            opacity: 1;
            transform: none;
        }
    }
</style>
