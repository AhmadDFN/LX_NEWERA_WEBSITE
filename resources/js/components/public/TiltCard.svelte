<script lang="ts">
    import { gsap } from 'gsap';
    import { onMount } from 'svelte';
    import type { Snippet } from 'svelte';
    let { children }: { children?: Snippet } = $props();
    let card: HTMLElement;
    let toX: ((value: number) => void) | undefined;
    let toY: ((value: number) => void) | undefined;
    onMount(() => {
        const media = gsap.matchMedia();
        const context = gsap.context(() => {
            media.add(
                '(min-width: 768px) and (hover: hover) and (prefers-reduced-motion: no-preference)',
                () => {
                    toX = gsap.quickTo(card, 'rotationY', {
                        duration: 0.25,
                        ease: 'power2.out',
                    });
                    toY = gsap.quickTo(card, 'rotationX', {
                        duration: 0.25,
                        ease: 'power2.out',
                    });

                    return () => {
                        toX = toY = undefined;
                    };
                },
            );
        }, card);

        return () => {
            media.revert();
            context.revert();
        };
    });
    function tilt(event: PointerEvent) {
        if (!toX || !toY || event.pointerType === 'touch') {
            return;
        }

        const bounds = card.getBoundingClientRect();
        toX?.(((event.clientY - bounds.top) / bounds.height - 0.5) * -7);
        toY?.(((event.clientX - bounds.left) / bounds.width - 0.5) * 7);
    }
    function reset() {
        toX?.(0);
        toY?.(0);
    }
</script>

<div
    role="presentation"
    bind:this={card}
    class="[transform-style:preserve-3d]"
    onpointermove={tilt}
    onpointerleave={reset}
>
    {@render children?.()}
</div>
