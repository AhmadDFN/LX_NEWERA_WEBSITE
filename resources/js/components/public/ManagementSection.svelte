<script lang="ts" module>
    export type ManagementProfile = { nick: string; role: string; div: string; avatarUrl: string };
</script>

<script lang="ts">
    import { onMount } from 'svelte';
    import { gsap } from 'gsap';
    import { ScrollTrigger } from 'gsap/ScrollTrigger';

    let { leader, members }: { leader: ManagementProfile | null; members: ManagementProfile[] } = $props();
    let section: HTMLElement;

    onMount(() => {
        gsap.registerPlugin(ScrollTrigger);
        const media = gsap.matchMedia(section);
        const context = gsap.context(() => {
            media.add('(prefers-reduced-motion: no-preference)', motion => {
                const cards = section.querySelectorAll('[data-management-card]');
                ScrollTrigger.batch(cards, {
                    start: 'top 92%', once: true,
                    onEnter: batch => motion.add(() => {
                        gsap.from(batch, { y: 12, opacity: 0, stagger: .08, duration: .5, ease: 'power2.out', clearProps: 'transform,opacity' });
                    }),
                });
            });
        }, section);
        return () => { media.revert(); context.revert(); };
    });
</script>

{#snippet portrait(person: ManagementProfile, lead = false)}
    <article data-management-card class="group relative min-w-0 overflow-hidden transition-all duration-500 ease-[cubic-bezier(0.16,1,0.3,1)] motion-safe:hover:-translate-y-0.5 {lead ? 'lx-glass-silk mx-auto grid max-w-sm grid-cols-[2fr_3fr] items-center md:block md:max-w-md hover:border-cyan-400/60 hover:shadow-[0_0_50px_rgba(6,182,212,0.2)]' : 'lx-glass hover:border-cyan-400/50 hover:shadow-[0_0_40px_rgba(6,182,212,0.15)]'}">
        <div class="relative aspect-[4/5] overflow-hidden">
            <img src={person.avatarUrl} alt="" width="400" height="500" loading="lazy" decoding="async" class="size-full object-cover object-top transition-transform duration-300 ease-out motion-safe:group-hover:scale-[1.02]" />
            <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-[#020612] via-[#020612]/20 to-transparent opacity-95"></div>
            <div class="absolute inset-x-2 top-2 text-right md:inset-x-4 md:top-4">
                <span class="inline-block {lead ? 'bg-cyan-500/90 text-black shadow-[0_0_15px_rgba(6,182,212,0.5)]' : 'bg-black/80 backdrop-blur-sm text-cyan-400 border border-cyan-500/30'} rounded-full px-2 py-1 text-[9px] font-bold uppercase tracking-wide md:px-3 md:tracking-[0.2em]">{person.div}</span>
            </div>
        </div>
        <div class="relative min-w-0 p-3 md:p-5 {lead ? 'md:p-6' : ''}">
            <span aria-hidden="true" class="absolute top-0 left-3 {lead ? 'md:left-6' : 'md:left-5'} h-0.5 w-10 bg-cyan-500 transition-all duration-500 ease-out motion-safe:group-hover:w-24"></span>
            <p class="mb-1 text-[10px] font-medium tracking-wide uppercase text-cyan-400 md:tracking-[0.2em]">{person.role}</p>
            <h3 class="text-base wrap-anywhere {lead ? 'sm:text-2xl md:text-3xl' : 'md:text-xl'} font-black tracking-tight text-white transition-colors duration-300 motion-safe:group-hover:text-cyan-400">{person.nick}</h3>
        </div>
    </article>
{/snippet}

<section id="pengurus" bind:this={section} class="mx-auto max-w-7xl scroll-mt-28 px-5 py-20 sm:px-8 md:py-28">
    <header class="mx-auto mb-10 max-w-2xl text-center">
        <p class="font-mono text-xs tracking-[0.22em] text-cyan-300">9 DIVISI • 1 KELUARGA • 1 IDENTITAS</p>
        <h2 class="mt-4 text-4xl leading-none font-black tracking-tighter italic md:text-6xl">PENGURUS <span class="outline-stroke">LUXURY ELITE</span></h2>
        <p class="mt-5 text-sm leading-7 text-slate-300 md:text-base">Di balik setiap langkah, strategi, dan kemenangan, ada orang-orang yang bekerja untuk menjaga LX tetap solid, aktif, dan terus berkembang.</p>
    </header>
    {#if leader}{@render portrait(leader, true)}{/if}
    {#if members.length}
        <div class="mt-6 grid grid-cols-2 gap-2.5 md:mt-8 md:grid-cols-3 md:gap-5 lg:grid-cols-4">
            {#each members as member (member.nick)}{@render portrait(member)}{/each}
        </div>
    {/if}
    {#if !leader && !members.length}
        <p class="lx-glass mx-auto max-w-lg p-6 text-center text-sm leading-6 text-slate-300">Profil pengurus ditampilkan setelah izin publikasi tercatat.</p>
    {/if}
</section>
