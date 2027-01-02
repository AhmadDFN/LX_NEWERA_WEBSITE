<script lang="ts">
    import { onMount, untrack } from 'svelte';
    import type { Draft, Pick } from '@/lib/draft';
    import type { DropFilm, Playing } from '@/lib/drop/film';
    import type { DraftSound } from '@/lib/drop/sound';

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
    let box: HTMLElement;
    let canvas: HTMLCanvasElement;
    let film = $state.raw<DropFilm | null>(null);
    let phase = $state('');
    let gone = false;
    let skipped = false;
    let ready: Promise<void>;

    /** Resolves when the film ends, or at once when 3D can't be shown. */
    export async function play(picks: Pick[], playing: Playing) {
        skipped = false;
        await ready;

        if (!skipped) {
            await film?.play(picks, playing);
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
                onphase: (text) => (phase = text),
                onsound: (cue, seconds) => sound.play(cue, seconds),
                onslow,
                onlost: onfail,
            });
            film.resize(box.clientWidth, box.clientHeight);
        } catch {
            // No WebGL, or the file did not arrive: the 2D reel takes over.
            onfail();
        }
    }

    onMount(() => {
        ready = load();
        const size = new ResizeObserver(() =>
            film?.resize(box.clientWidth, box.clientHeight),
        );
        const sight = new IntersectionObserver(([entry]) => {
            if (film) {
                film.visible = entry.isIntersecting;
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
    <p
        class="nx-data pointer-events-none absolute inset-x-0 bottom-0 truncate bg-linear-to-t from-lx-canvas to-transparent px-4 pt-8 pb-3 text-center text-sm text-cyan-100"
    >
        {film ? phase || idle : 'Menyiapkan arena 3D'}
    </p>
</div>
