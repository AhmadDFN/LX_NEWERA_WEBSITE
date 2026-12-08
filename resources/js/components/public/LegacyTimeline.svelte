<script lang="ts">
    import { gsap } from 'gsap';
    import { ScrollTrigger } from 'gsap/ScrollTrigger';
    import { onMount } from 'svelte';

    let {
        legacy,
        achievements,
    }: {
        legacy: { id: number; phase: string; title: string; body: string }[];
        achievements: { title: string; source?: string }[];
    } = $props();

    onMount(() => {
        const media = gsap.matchMedia();
        const context = gsap.context(() => {
            media.add('(prefers-reduced-motion: no-preference)', () => {
                gsap.registerPlugin(ScrollTrigger);
                const tl = gsap.timeline({
                    scrollTrigger: {
                        trigger: '#legacy',
                        start: 'top 80%',
                        once: true,
                    },
                });
                tl.from('#legacy .timeline-progress', {
                    scaleY: 0,
                    transformOrigin: 'top center',
                    duration: 1.1,
                    ease: 'power2.out',
                })
                    .from(
                        '#legacy .timeline-node',
                        {
                            scale: 0.4,
                            opacity: 0,
                            duration: 0.55,
                            stagger: 0.18,
                            ease: 'power3.out',
                        },
                        0.1,
                    )
                    .from(
                        '#legacy ol > li:not([aria-hidden]), #legacy aside',
                        {
                            y: 14,
                            opacity: 0,
                            duration: 0.75,
                            stagger: 0.12,
                            ease: 'power3.out',
                            immediateRender: false,
                        },
                        0.1,
                    );
            });
        });

        return () => {
            media.revert();
            context.revert();
        };
    });
</script>

<section
    id="legacy"
    class="mx-auto max-w-7xl scroll-mt-32 px-5 py-20 sm:px-8 md:py-28"
>
    <header class="mb-12 text-center">
        <p class="font-mono text-xs tracking-[0.28em] text-cyan-400">
            LINIMASA KOMUNITAS
        </p>
        <h2
            class="mt-4 text-4xl leading-none font-black tracking-tighter italic md:text-7xl"
        >
            DARI TBX <span class="outline-stroke">KE LX</span>
        </h2>
    </header>
    <div class="grid items-start gap-10 md:grid-cols-2 md:gap-16">
        <ol class="relative space-y-9 pl-7">
            <li
                aria-hidden="true"
                class="timeline-progress absolute inset-y-2 left-1.5 w-[1.5px] bg-linear-to-b from-cyan-300/70 via-[#d4af37]/60 to-transparent"
            ></li>
            {#each legacy as item, index (item.id)}
                <li class="relative">
                    <span
                        aria-hidden="true"
                        class="timeline-node rounded-full transition-transform motion-safe:hover:scale-125 {[
                            'bg-cyan-400',
                            'bg-yellow-500',
                            'bg-white',
                        ][index] ?? 'bg-cyan-400'}"
                    ></span>
                    <p
                        class="mb-1 font-mono text-xs tracking-widest text-cyan-300"
                    >
                        {item.phase}
                    </p>
                    <h3 class="text-xl font-black">{item.title}</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-300">
                        {item.body}
                    </p>
                </li>
            {:else}
                <li class="text-sm text-slate-300">
                    Belum ada riwayat terverifikasi yang dipublikasikan.
                </li>
            {/each}
        </ol>
        <aside
            class="lx-glass-silk space-y-4 p-6 sm:p-8"
            aria-label="Arsip prestasi"
        >
            <h3
                class="font-mono text-xs font-bold tracking-widest text-yellow-400"
            >
                ARSIP // REKAM JEJAK
            </h3>
            {#each achievements as item (item)}
                <article class="border-t border-white/10 pt-4">
                    <h4 class="font-bold">{item.title}</h4>
                    {#if item.source}<a
                            href={item.source}
                            class="mt-2 inline-block text-sm text-cyan-300 underline underline-offset-4"
                            target="_blank"
                            rel="noreferrer">Lihat sumber</a
                        >{/if}
                </article>
            {:else}
                <p class="text-sm leading-6 text-slate-300">
                    Belum ada rekam jejak terverifikasi untuk ditampilkan.
                </p>
            {/each}
        </aside>
    </div>
</section>

<style>
    .timeline-node {
        position: absolute;
        top: 0.5rem;
        left: calc(0.375rem + 0.75px - 1.75rem - 0.3rem);
        width: 0.6rem;
        height: 0.6rem;
        box-shadow:
            0 0 0 4px rgb(212 175 55 / 0.08),
            0 0 16px rgb(34 211 238 / 0.45);
    }
</style>
