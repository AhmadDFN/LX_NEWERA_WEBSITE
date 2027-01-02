<script lang="ts">
    import { onMount, untrack } from 'svelte';
    import type { Draft, Pick } from '@/lib/draft';
    import type { DropFilm, Playing } from '@/lib/drop/film';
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
    let radar = $state(false);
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
            radar = playing.style === 'radar';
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
        const sight = new IntersectionObserver(([entry]) => {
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
        <div class="overlay" class:telemetry={radar} aria-hidden="true">
            {#if radar}
                <div class="tag">
                    <strong>LX</strong> / {shot === 'scan'
                        ? 'RADAR'
                        : shot === 'flight'
                          ? 'AIRLIFT'
                          : shot === 'jump'
                            ? 'DROP'
                            : 'LANDED'}
                </div>
                {#if shot === 'flight'}
                    <div class="sweep"></div>
                {/if}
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
        class="nx-data pointer-events-none absolute inset-x-0 bottom-0 truncate bg-linear-to-t from-lx-canvas to-transparent px-4 pt-8 pb-3 text-center text-sm text-cyan-100"
    >
        {film ? phase || idle : 'Menyiapkan arena 3D'}
    </p>
</div>

<style>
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
        overflow: hidden;
        white-space: nowrap;
        text-overflow: ellipsis;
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
    .solo .entry strong,
    .solo .entry span {
        white-space: normal;
        overflow-wrap: anywhere;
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
