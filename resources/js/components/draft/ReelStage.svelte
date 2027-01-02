<script lang="ts">
    import { gsap } from 'gsap';
    import { onMount, tick } from 'svelte';
    import { randomIndex } from '@/lib/draft';
    import type { Pick } from '@/lib/draft';
    import type { DraftSound } from '@/lib/drop/sound';

    const ROWS = 22;

    let {
        idle,
        highlight,
        sound,
    }: { idle: string; highlight: boolean; sound: DraftSound } = $props();
    let root: HTMLElement;
    let strip = $state<HTMLElement>();
    let reel = $state.raw<string[]>([]);
    let context: gsap.Context;
    let tween: gsap.core.Tween | undefined;
    let done: (() => void) | undefined;

    /** Resolves when the reel stops, is skipped, or leaves the page. */
    export async function play([pick]: Pick[], { fast }: { fast: boolean }) {
        reel = Array.from({ length: ROWS }, (_, index) =>
            index === ROWS - 2
                ? pick.player.name
                : pick.candidates[randomIndex(pick.candidates.length)].name,
        );
        await tick();

        if (!strip) {
            return;
        }

        const row = strip.scrollHeight / ROWS;
        let passed = 0;
        await new Promise<void>((resolve) => {
            done = resolve;
            context.add(() => {
                tween = gsap.fromTo(
                    strip!,
                    { y: 0 },
                    {
                        y: -row * (ROWS - 3),
                        duration: fast ? 0.45 : 1.8,
                        ease: 'power3.out',
                        onUpdate() {
                            const at = Math.round(this.ratio * (ROWS - 3));

                            if (at !== passed) {
                                passed = at;
                                sound.play('tick');
                            }
                        },
                        onComplete: resolve,
                    },
                );
            });
        });
        sound.play('lock');
        reel = [];
    }

    export function finish() {
        tween?.progress(1);
    }

    onMount(() => {
        context = gsap.context(() => {}, root);

        return () => {
            context.revert();
            done?.();
        };
    });
</script>

<div
    bind:this={root}
    class="relative h-42 overflow-hidden rounded-lg border border-lx-gold/30 bg-lx-canvas"
>
    <div
        class="pointer-events-none absolute inset-x-0 top-14 z-10 h-14 border-y border-yellow-300/70 bg-yellow-300/10"
    ></div>
    {#if reel.length}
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
                class="max-w-full truncate text-2xl font-black {highlight
                    ? 'text-yellow-200'
                    : 'text-slate-300'}"
            >
                {idle}
            </p>
        </div>
    {/if}
</div>
