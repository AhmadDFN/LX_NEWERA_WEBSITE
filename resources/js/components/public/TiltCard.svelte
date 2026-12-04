<script lang="ts">
    import { onMount } from 'svelte';
    import { gsap } from 'gsap';
    let card: HTMLElement;
    let toX: ((value: number) => void) | undefined;
    let toY: ((value: number) => void) | undefined;
    let reduced = false;
    let context: gsap.Context;
    onMount(() => {
        context = gsap.context(() => {
            reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (!reduced) {
                toX = gsap.quickTo(card, 'rotationY', { duration: 0.25, ease: 'power2.out' });
                toY = gsap.quickTo(card, 'rotationX', { duration: 0.25, ease: 'power2.out' });
            }
        }, card);
        return () => context.revert();
    });
    function tilt(event: PointerEvent) {
        if (reduced) return;
        const bounds = card.getBoundingClientRect();
        toX?.(((event.clientY - bounds.top) / bounds.height - 0.5) * -7);
        toY?.(((event.clientX - bounds.left) / bounds.width - 0.5) * 7);
    }
    function reset() { toX?.(0); toY?.(0); }
</script>
<div role="presentation" bind:this={card} class="[transform-style:preserve-3d]" onpointermove={tilt} onpointerleave={reset}><slot /></div>
