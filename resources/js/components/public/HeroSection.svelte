<script lang="ts">
    import { onMount } from 'svelte';
    import { gsap } from 'gsap';

    let { recruitmentOpen, recruitmentUrl }: { recruitmentOpen: boolean; recruitmentUrl: string | null } = $props();
    const joinUrl = $derived(recruitmentOpen ? recruitmentUrl : null);

    function driftDust(canvas: HTMLCanvasElement, count: number) {
        const ctx = canvas.getContext('2d');
        if (!ctx) return;
        let w = 0, h = 0, frame = 0, elapsed = 0, previous = 0;
        const dust = Array.from({ length: count }, (_, i) => ({ x: Math.random(), y: Math.random(), speed: 1 + Math.random() * 3, color: ['#fde047', '#d4af37', '#67e8f9'][i % 3] }));
        function resize() {
            const dpr = Math.min(devicePixelRatio, 2);
            w = canvas.clientWidth; h = canvas.clientHeight;
            canvas.width = Math.round(w * dpr); canvas.height = Math.round(h * dpr);
            ctx!.setTransform(dpr, 0, 0, dpr, 0, 0);
        }
        function draw(now: number) {
            if (!ctx || document.hidden) return;
            elapsed += previous ? Math.min(now - previous, 100) / 1000 : 0; previous = now;
            ctx.clearRect(0, 0, w, h);
            dust.forEach((star, i) => {
                const y = ((star.y * h - elapsed * star.speed) % (h + 12) + h + 12) % (h + 12);
                ctx.fillStyle = star.color; ctx.globalAlpha = .35 + .18 * Math.sin(elapsed * .6 + i);
                ctx.fillRect(star.x * w, y, 1.5, 1.5);
            });
            ctx.globalAlpha = 1; frame = requestAnimationFrame(draw);
        }
        function visibility() {
            cancelAnimationFrame(frame); previous = 0;
            if (!document.hidden) frame = requestAnimationFrame(draw);
        }
        const observer = new ResizeObserver(resize);
        resize(); observer.observe(canvas); visibility();
        document.addEventListener('visibilitychange', visibility);
        return () => {
            cancelAnimationFrame(frame); observer.disconnect();
            document.removeEventListener('visibilitychange', visibility); ctx.clearRect(0, 0, w, h);
        };
    }

    onMount(() => {
        const hero = document.getElementById('hero')!;
        const mark = hero.querySelector<HTMLElement>('.hero-mark')!;
        const media = gsap.matchMedia();
        let settled = false;
        const context = gsap.context(() => {
            media.add('(prefers-reduced-motion: no-preference)', () => {
                settled = false;
                const tl = gsap.timeline({ paused: true });
                tl.fromTo(mark, { opacity: 0, y: 16, scale: .94 }, { opacity: 1, y: 0, scale: 1, duration: 1, ease: 'power3.out', onComplete: () => { settled = true; } })
                    .fromTo('.hero-eyebrow', { autoAlpha: 0, y: 12 }, { autoAlpha: 1, y: 0, duration: .45, ease: 'power3.out' }, '-=0.65')
                    .fromTo('.hero-headline', { autoAlpha: 0, y: 20 }, { autoAlpha: 1, y: 0, duration: .65, ease: 'power3.out' }, '<+=0.20')
                    .fromTo('.hero-subline', { autoAlpha: 0, y: 16 }, { autoAlpha: 1, y: 0, duration: .55, ease: 'power3.out' }, '-=0.35')
                    .fromTo('.hero-manifesto-rail', { scaleY: 0, transformOrigin: 'top center' }, { scaleY: 1, duration: .5, ease: 'power2.out' }, '-=0.3')
                    .fromTo('.hero-manifesto-text', { autoAlpha: 0, y: 12 }, { autoAlpha: 1, y: 0, duration: .55, ease: 'power2.out' }, '-=0.35')
                    .fromTo('.hero-actions > *', { autoAlpha: 0, y: 14 }, { autoAlpha: 1, y: 0, duration: .45, stagger: .1, ease: 'power3.out' }, '-=0.3')
                    .set('.hero-eyebrow, .hero-headline, .hero-subline, .hero-manifesto-rail, .hero-manifesto-text, .hero-actions > *', { clearProps: 'transform,opacity,visibility' });
                gsap.to('.hero-orbit-outer', { rotation: 360, svgOrigin: '150 150', duration: 95, repeat: -1, ease: 'none' });
                gsap.to('.hero-orbit-inner', { rotation: -360, svgOrigin: '150 150', duration: 70, repeat: -1, ease: 'none' });
                const play = () => { clearTimeout(timer); tl.play(); };
                const timer = window.setTimeout(play, 2000);
                window.addEventListener('lx:intro-handoff', play); window.addEventListener('lx:intro-done', play);
                if (!document.querySelector('#lx-intro:not([hidden])')) play();
                return () => { clearTimeout(timer); window.removeEventListener('lx:intro-handoff', play); window.removeEventListener('lx:intro-done', play); };
            }, hero);
            media.add('(min-width: 768px) and (prefers-reduced-motion: no-preference)', () => driftDust(hero.querySelector('canvas')!, 24));
            media.add('(max-width: 767px) and (prefers-reduced-motion: no-preference)', () => {
                const stopDust = driftDust(hero.querySelector('canvas')!, 12);
                const pulse = gsap.fromTo(mark, { scale: 1 }, { scale: .976, duration: .12, repeat: 1, yoyo: true, paused: true, immediateRender: false });
                const tap = () => { if (settled) pulse.restart(); };
                mark.addEventListener('pointerdown', tap);
                return () => { stopDust?.(); mark.removeEventListener('pointerdown', tap); };
            });
            media.add('(min-width: 768px) and (hover: hover) and (prefers-reduced-motion: no-preference)', () => {
                const quick = (prop: string) => gsap.quickTo(mark, prop, { duration: .42, ease: 'power3.out' });
                const x = quick('x'), y = quick('y'), rx = quick('rotationX'), ry = quick('rotationY');
                gsap.set(mark, { transformPerspective: 900 });
                function move(e: PointerEvent) {
                    if (!settled || e.pointerType === 'touch') return;
                    const r = hero.getBoundingClientRect();
                    const nx = gsap.utils.clamp(-1, 1, 2 * (e.clientX - r.left) / r.width - 1);
                    const ny = gsap.utils.clamp(-1, 1, 2 * (e.clientY - r.top) / r.height - 1);
                    x(6 * nx); y(6 * ny); rx(-3.5 * ny); ry(4.5 * nx);
                }
                function reset() { if (settled) { x(0); y(0); rx(0); ry(0); } }
                hero.addEventListener('pointermove', move); hero.addEventListener('pointerleave', reset);
                return () => { hero.removeEventListener('pointermove', move); hero.removeEventListener('pointerleave', reset); };
            });
        }, hero);
        return () => { media.revert(); context.revert(); };
    });
</script>

<section id="hero" class="relative isolate grid min-h-svh items-center overflow-hidden pt-28 pb-16 md:pt-44 lg:pt-32">
    <canvas class="hero-particles pointer-events-none absolute inset-0 -z-10 size-full" aria-hidden="true"></canvas>
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
        <div class="absolute top-0 left-[-5%] h-full w-[55%] skew-x-[-24deg] bg-linear-to-br from-blue-950/40 to-transparent"></div>
        <div class="absolute top-[-10%] right-[-5%] size-[min(85vw,600px)] rounded-full bg-cyan-600/15 blur-[120px]"></div>
    </div>
    <div class="mx-auto grid w-full max-w-7xl items-center gap-4 px-5 md:gap-9 sm:px-8 md:grid-cols-[4fr_6fr] lg:gap-10 lg:px-12">
        <figure class="hero-mark relative mx-auto size-48 max-w-xl md:h-auto md:w-full">
            <div class="hero-mark-breath lx-logo-breathing relative isolate grid size-full place-items-center">
            <img src="/images/logo-lx.png" alt="" aria-hidden="true" width="676" height="369" class="pointer-events-none absolute top-1/2 -z-10 mx-auto w-[90%] -translate-y-1/2 scale-110 opacity-10 blur-[8px]" />
            <svg viewBox="0 0 300 300" aria-hidden="true" class="pointer-events-none absolute top-1/2 left-1/2 -z-10 w-48 md:w-[82%] -translate-x-1/2 -translate-y-1/2 text-cyan-300/30" fill="none" stroke="currentColor">
                <g class="hero-orbit-outer" stroke="#d4af37">
                    <circle cx="150" cy="150" r="138" stroke-width="0.7" opacity="0.35" />
                    <circle cx="150" cy="150" r="133" stroke-width="3.5" stroke-dasharray="0.8 7.5" opacity="0.45" />
                </g>
                <g class="hero-orbit-inner" stroke="#67e8f9">
                    <circle cx="150" cy="150" r="110" stroke-width="0.6" opacity="0.35" />
                    <path d="M150 36v8M150 256v8M36 150h8M256 150h8" stroke-width="1.2" opacity="0.6" />
                </g>
            </svg>
            <img src="/images/logo-lx.png" alt="Emblem Luxury Elite" width="676" height="369" fetchpriority="high" class="size-32 object-contain md:h-auto md:w-full drop-shadow-[0_0_50px_rgba(6,182,212,0.3)]" />
            </div>
        </figure>
        <div class="hero-copy space-y-3 text-center md:space-y-6 md:text-left">
            <p class="hero-eyebrow inline-flex items-center justify-center gap-2 font-mono text-xs font-bold tracking-[0.22em] text-cyan-400 sm:tracking-[0.4em] md:justify-start">
                <span class="inline-block size-1.5 rounded-full bg-cyan-400 shadow-[0_0_10px_#22d3ee] motion-safe:animate-pulse" aria-hidden="true"></span>
                <span>DELTA FORCE <span aria-hidden="true">•</span> LUXURY ELITE</span>
            </p>
            <h1 class="hero-headline text-3xl leading-[1.08] font-black tracking-tight italic sm:text-5xl md:text-[clamp(1.8rem,3.9vw,3.7rem)] md:whitespace-nowrap">
                <span class="gold-shimmer">Precision is Our Luxury.</span>
            </h1>
            <p class="hero-subline text-lg font-medium tracking-wide sm:text-xl">
                <span class="cyan-silver-shimmer">With Luxury Elite, We Rise.</span>
            </p>
            <blockquote class="hero-manifesto relative max-w-xl text-sm leading-7 text-slate-300 sm:text-base md:pl-5">
                <span aria-hidden="true" class="hero-manifesto-rail lx-manifesto-rail absolute top-1 bottom-1 left-0 hidden w-[2px] overflow-hidden rounded-full bg-cyan-500/25 md:block"></span>
                <span class="hero-manifesto-text block">Di medan pertempuran, kemenangan bukan hanya tentang siapa yang paling kuat. Tetapi tentang siapa yang mampu bergerak sebagai satu kesatuan.</span>
            </blockquote>
            <div class="hero-actions flex flex-wrap gap-3 pt-2">
                <a href="#pengurus" class="lx-pill-primary group motion-safe:active:scale-[0.97] w-full sm:w-auto">
                    <span aria-hidden="true" class="pointer-events-none absolute inset-0 -translate-x-full bg-linear-to-r from-transparent via-white/35 to-transparent transition-transform duration-700 ease-out group-hover:translate-x-full motion-reduce:hidden"></span>
                    <span class="relative">MEET THE MANAGEMENT</span>
                </a>
                {#if joinUrl}
                    <a href={joinUrl} class="lx-pill-secondary w-full sm:w-auto">JOIN SQUAD</a>
                {:else}
                    <button type="button" disabled class="lx-pill-secondary w-full sm:w-auto cursor-not-allowed opacity-80">JOIN SQUAD: COMING SOON</button>
                {/if}
            </div>
        </div>
    </div>
    <ul aria-label="Telemetri lobi" class="mx-auto mt-10 flex w-full max-w-7xl flex-wrap items-center justify-between gap-x-5 gap-y-3 self-end border-t border-cyan-300/20 px-5 pt-5 font-mono text-[10px] tracking-widest text-cyan-100/80 md:px-12">
        <li><span class="text-yellow-400">ERA REFORM //</span> 9 DIVISIONS</li>
        <li>COMPETITIVE • TRIAL • CASUAL</li>
        <li>PRECISION IS OUR LUXURY</li>
    </ul>
</section>
