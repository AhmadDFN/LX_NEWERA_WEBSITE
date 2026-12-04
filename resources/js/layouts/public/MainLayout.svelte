<script lang="ts">
    import { onMount } from 'svelte';
    import { Link, page } from '@inertiajs/svelte';
    import { gsap } from 'gsap';
    import { ScrollTrigger } from 'gsap/ScrollTrigger';
    import Lenis from 'lenis';
    import SfxToggle from '@/components/public/SfxToggle.svelte';
    gsap.registerPlugin(ScrollTrigger);

    let { children } = $props();
    let lenis: Lenis;
    let frame = 0;
    const tick = (time: number) => lenis?.raf(time * 1000);

    onMount(() => {
        const context = gsap.context(() => {});
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        lenis = new Lenis({ lerp: 0.09, smoothWheel: true, ...(reduced ? { smoothWheel: false, syncTouch: false } : {}) });
        lenis.on('scroll', ScrollTrigger.update);
        gsap.ticker.add(tick);
        gsap.ticker.lagSmoothing(0);
        return () => {
            gsap.ticker.remove(tick);
            lenis.off('scroll', ScrollTrigger.update);
            lenis.destroy();
            context.revert();
        };
    });
</script>
<div class="min-h-screen bg-lx-canvas text-slate-100">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:bg-cyan-300 focus:px-4 focus:py-2 focus:text-slate-950">Lewati ke konten</a>
    <header class="sticky top-0 z-40 border-b border-white/10 bg-lx-canvas/90 backdrop-blur">
        <nav aria-label="Navigasi utama" class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-5 py-3">
            <Link href="/" class="flex items-center gap-3 font-bold tracking-wide"><img src="/images/logo-lx.png" alt="" class="h-9 w-auto" />Luxury Elite</Link>
            <div class="flex items-center gap-3 text-sm"><Link aria-current={page.url === '/' ? 'page' : undefined} class="hover:text-cyan-300" href="/">Home</Link><Link aria-current={page.url.startsWith('/roster') ? 'page' : undefined} class="hover:text-cyan-300" href="/roster">Roster</Link><SfxToggle /></div>
        </nav>
    </header>
    <div id="main-content">{@render children()}</div>
    <footer class="border-t border-white/10 px-6 py-10 text-center text-sm text-slate-400">Luxury Elite · Delta Force</footer>
</div>
