<script lang="ts">
    import { gsap } from 'gsap';
    import { ScrollTrigger } from 'gsap/ScrollTrigger';
    import { onMount } from 'svelte';
    const compactLabels = ['COMP', 'TRIAL', 'CASL'];
    const pathways = [
        {
            label: 'Competitive',
            description:
                'Jalur untuk anggota yang menjalani roster kompetitif.',
        },
        {
            label: 'Trial',
            description: 'Masa pengenalan sebelum penetapan jalur anggota.',
        },
        {
            label: 'Casual',
            description: 'Ruang untuk bermain bersama komunitas.',
        },
    ];

    let selected = $state(0);
    const briefing = $derived(pathways[selected]);
    let drift: (() => void) | undefined;
    $effect(() => {
        void selected;
        drift?.();
    });
    onMount(() => {
        const media = gsap.matchMedia();
        const context = gsap.context(() => {
            media.add('(prefers-reduced-motion: no-preference)', () => {
                gsap.registerPlugin(ScrollTrigger);
                gsap.from('#community [data-pathway], #pathway-briefing', {
                    y: 18,
                    opacity: 0,
                    duration: 0.85,
                    stagger: 0.08,
                    ease: 'power3.out',
                    clearProps: 'transform,opacity',
                    scrollTrigger: {
                        trigger: '#community',
                        start: 'top 84%',
                        once: true,
                    },
                });
                const change = gsap.fromTo(
                    '#pathway-briefing > *',
                    { y: 6, opacity: 0 },
                    {
                        y: 0,
                        opacity: 1,
                        paused: true,
                        immediateRender: false,
                        duration: 0.38,
                        stagger: 0.04,
                        ease: 'power3.out',
                        clearProps: 'transform,opacity',
                    },
                );
                drift = () => {
                    change.restart();
                };

                return () => {
                    drift = undefined;
                };
            });
        });

        return () => {
            media.revert();
            context.revert();
        };
    });
</script>

<section
    id="community"
    class="mx-auto max-w-7xl scroll-mt-40 px-5 py-24 sm:px-8 md:py-32"
>
    <header class="mb-10">
        <p class="font-mono text-xs tracking-widest text-cyan-300">
            LX // COMMUNITY PATHWAYS
        </p>
        <h2 class="mt-3 text-3xl font-black tracking-tight sm:text-5xl">
            Tactical Mode Selector
        </h2>
    </header>
    <div class="grid gap-3.5 lg:grid-cols-[2fr_3fr] lg:gap-4">
        <div
            role="group"
            aria-label="Jalur komunitas"
            class="grid grid-cols-3 gap-1.5 rounded-xl border border-white/12 bg-white/[0.03] p-1.5 lg:grid-cols-1 lg:gap-2 lg:border-0 lg:bg-transparent lg:p-0"
        >
            {#each pathways as pathway, index (pathway.label)}
                <button
                    data-pathway
                    type="button"
                    aria-pressed={selected === index}
                    aria-controls="pathway-briefing"
                    onclick={() => (selected = index)}
                    class="lx-glass min-h-12 min-w-0 px-1 py-2 text-center font-mono text-[10px] font-bold lg:min-h-14 lg:px-5 lg:py-4 lg:text-left lg:text-xs lg:tracking-widest focus-visible:outline-2 focus-visible:-outline-offset-4 motion-safe:active:scale-[0.97] focus-visible:outline-cyan-300 {selected ===
                    index
                        ? '!border-l-2 !border-l-cyan-300 bg-white/[0.05] text-cyan-200'
                        : 'text-slate-300 hover:text-white'}"
                >
                    <span
                        aria-hidden="true"
                        class="mr-2 hidden text-yellow-400 lg:inline"
                        >{selected === index ? '▪' : '▫'}</span
                    >0{index + 1} //
                    <span class="lg:hidden">{compactLabels[index]}</span><span
                        class="hidden lg:inline"
                        >{pathway.label.toUpperCase()}</span
                    >
                </button>
            {/each}
        </div>
        <article
            id="pathway-briefing"
            aria-live="polite"
            class="lx-glass-silk p-5 sm:p-8 md:p-11"
        >
            <p class="font-mono text-xs tracking-widest text-yellow-400">
                TACTICAL BRIEFING
            </p>
            <h3 class="mt-4 text-3xl font-black">{briefing.label}</h3>
            <p class="mt-3 leading-relaxed text-slate-300">
                {briefing.description}
            </p>
        </article>
    </div>
</section>
