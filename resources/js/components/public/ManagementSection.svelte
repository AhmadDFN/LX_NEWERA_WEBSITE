<script lang="ts" module>
    export type ManagementProfile = {
        nick: string;
        role: string;
        div: string;
        avatarUrl: string | null;
    };
</script>

<script lang="ts">
    import { gsap } from 'gsap';
    import { ScrollTrigger } from 'gsap/ScrollTrigger';
    import { onMount } from 'svelte';

    let {
        leader,
        members,
    }: { leader: ManagementProfile | null; members: ManagementProfile[] } =
        $props();
    let section: HTMLElement;

    onMount(() => {
        gsap.registerPlugin(ScrollTrigger);
        const media = gsap.matchMedia(section);
        const context = gsap.context(() => {
            media.add('(prefers-reduced-motion: no-preference)', (motion) => {
                const cards = section.querySelectorAll(
                    '[data-management-card]',
                );
                ScrollTrigger.batch(cards, {
                    start: 'top 92%',
                    once: true,
                    onEnter: (batch) =>
                        motion.add(() => {
                            gsap.from(batch, {
                                y: 12,
                                opacity: 0,
                                stagger: 0.08,
                                duration: 0.5,
                                ease: 'power2.out',
                                clearProps: 'transform,opacity',
                            });
                        }),
                });
            });
        }, section);

        return () => {
            media.revert();
            context.revert();
        };
    });
</script>

{#snippet portrait(person: ManagementProfile, lead = false)}
    <article
        data-management-card
        class="group relative min-w-0 overflow-hidden transition-all duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] motion-safe:hover:-translate-y-0.5 {lead
            ? 'lx-glass-silk mx-auto w-full max-w-[300px] sm:max-w-sm md:max-w-md hover:border-cyan-400/60 hover:shadow-[0_0_50px_rgba(6,182,212,0.2)]'
            : 'lx-glass hover:border-cyan-400/50 hover:shadow-[0_0_40px_rgba(6,182,212,0.15)]'}"
    >
        <div class="relative aspect-[4/5] overflow-hidden">
            {#if person.avatarUrl}
                <img
                    src={person.avatarUrl}
                    alt=""
                    width="400"
                    height="500"
                    loading="lazy"
                    decoding="async"
                    class="size-full object-cover object-top transition-transform duration-300 ease-out motion-safe:group-hover:scale-[1.02]"
                />
            {:else}
                <div
                    class="grid size-full place-items-center bg-slate-900 text-2xl font-black text-slate-400"
                    aria-hidden="true"
                >
                    {person.nick.slice(0, 2)}
                </div>
            {/if}
            <div
                aria-hidden="true"
                class="absolute inset-0 bg-gradient-to-t from-[#020612] via-[#020612]/20 to-transparent opacity-95"
            ></div>
        </div>
        <div
            class="min-w-0 px-3 md:px-5 {lead
                ? 'pb-5 text-center md:pb-6'
                : 'pb-3 md:pb-5'}"
        >
            <span
                aria-hidden="true"
                class="mb-3 block h-0.5 w-10 bg-cyan-500 transition-all duration-500 ease-out motion-safe:group-hover:w-24 {lead
                    ? 'mx-auto'
                    : ''}"
            ></span>
            <p
                class="mb-2 inline-block max-w-full rounded-full px-2.5 py-1 font-mono text-[10px] leading-snug font-bold tracking-wide text-pretty uppercase {lead
                    ? 'bg-cyan-400 text-slate-950'
                    : 'border border-cyan-500/30 bg-black/60 text-cyan-300'}"
            >
                {person.div}
            </p>
            <p
                class="mb-1 text-[10px] font-medium tracking-wide uppercase text-cyan-400 md:tracking-[0.2em]"
            >
                {person.role}
            </p>
            <h3
                class="wrap-anywhere {lead
                    ? 'text-2xl sm:text-3xl'
                    : 'text-base md:text-xl'} font-black tracking-tight text-white transition-colors duration-300 motion-safe:group-hover:text-cyan-400"
            >
                {person.nick}
            </h3>
        </div>
    </article>
{/snippet}

<section
    id="pengurus"
    bind:this={section}
    class="mx-auto max-w-7xl scroll-mt-28 px-5 py-20 sm:px-8 md:py-28"
>
    <header class="mx-auto mb-10 max-w-2xl text-center">
        <p class="font-mono text-xs tracking-[0.22em] text-cyan-300">
            9 DIVISI • 1 KELUARGA • 1 IDENTITAS
        </p>
        <h2
            class="mt-4 text-4xl leading-none font-black tracking-tighter italic md:text-6xl"
        >
            PENGURUS <span class="outline-stroke">LUXURY ELITE</span>
        </h2>
        <p class="mt-5 text-sm leading-7 text-slate-300 md:text-base">
            Di balik setiap langkah, strategi, dan kemenangan, ada orang-orang
            yang bekerja untuk menjaga LX tetap solid, aktif, dan terus
            berkembang.
        </p>
    </header>
    {#if leader}{@render portrait(leader, true)}{/if}
    {#if members.length}
        <div
            class="mt-6 grid grid-cols-2 gap-3 sm:gap-4 md:mt-8 md:grid-cols-3 lg:grid-cols-4"
        >
            {#each members as member (member.nick)}{@render portrait(
                    member,
                )}{/each}
        </div>
    {/if}
    {#if !leader && !members.length}
        <p
            class="lx-glass mx-auto max-w-lg p-6 text-center text-sm leading-6 text-slate-300"
        >
            Profil pengurus ditampilkan setelah izin publikasi tercatat.
        </p>
    {/if}
</section>
