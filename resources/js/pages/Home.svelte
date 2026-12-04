<script lang="ts">
    import { onMount } from 'svelte';
    import { gsap } from 'gsap';
    import TiltCard from '@/components/public/TiltCard.svelte';

    type Member = { ign: string; avatarUrl: string | null };
    type Props = {
        recruitmentOpen: boolean;
        recruitmentUrl: string | null;
        rosterPreview: Member[];
        legacy: { title: string; body: string }[];
        achievements: { title: string; source?: string }[];
        upcomingEvents: { title: string; date: string }[];
        sponsors: { name: string; logoUrl?: string }[];
    };

    let { recruitmentOpen, recruitmentUrl, rosterPreview, legacy, achievements, upcomingEvents, sponsors }: Props = $props();
    let hero: HTMLElement;

    onMount(() => {
        const context = gsap.context(() => {
            if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                gsap.fromTo('.hero-mark', { y: 44, scale: 0.82, opacity: 0 }, { y: 0, scale: 1, opacity: 1, duration: 0.85, ease: 'back.out(1.4)' });
            }
        }, hero);
        return () => context.revert();
    });
</script>

<svelte:head><title>Luxury Elite — New Era</title><meta name="description" content="Luxury Elite — Delta Force community." /></svelte:head>

    <main>
        <section id="hero" bind:this={hero} class="mx-auto grid min-h-[82svh] max-w-7xl items-center gap-10 px-6 py-20 md:grid-cols-2">
            <div class="flex justify-center"><img class="hero-mark w-full max-w-md" src="/images/logo-lx.png" alt="Emblem Luxury Elite" width="676" height="369" /></div>
            <div class="space-y-6">
                <p class="font-mono text-sm uppercase tracking-[0.25em] text-cyan-400">Delta Force • Indonesia</p>
                <h1 class="text-5xl font-black tracking-tight sm:text-7xl">LUXURY <span class="text-yellow-400">ELITE</span></h1>
                <p class="max-w-xl text-lg text-slate-300">Komunitas yang tumbuh bersama, bertanding dengan disiplin, dan membangun era baru.</p>
                {#if recruitmentOpen && recruitmentUrl}<a class="inline-flex rounded-sm bg-cyan-400 px-6 py-3 font-bold text-slate-950 hover:bg-cyan-300" href={recruitmentUrl}>Rekrutmen</a>{:else}<span aria-disabled="true" class="inline-flex cursor-not-allowed rounded-sm border border-white/20 px-6 py-3 text-slate-400">Coming Soon</span>{/if}
            </div>
        </section>
        <section id="community" class="mx-auto max-w-7xl px-6 py-20"><h2 class="mb-8 text-3xl font-bold">Jalur Komunitas</h2><div class="grid gap-4 md:grid-cols-3">{#each ['Competitive', 'Trial', 'Casual'] as path}<TiltCard><article class="rounded-lg border border-white/10 bg-lx-surface p-6"><h3 class="text-xl font-bold text-cyan-300">{path}</h3><p class="mt-3 text-slate-400">Informasi jalur {path} akan dijelaskan sesuai aturan komunitas.</p></article></TiltCard>{/each}</div></section>
        <section id="roster-preview" class="mx-auto max-w-7xl px-6 py-20"><h2 class="text-3xl font-bold">Roster Aktif</h2>{#if rosterPreview.length}<div class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-4">{#each rosterPreview as member (member.ign)}<article class="rounded-lg border border-white/10 bg-lx-surface p-4"><img class="aspect-square w-full rounded object-cover" src={member.avatarUrl ?? '/images/logo-lx.png'} alt="Foto {member.ign}" /><h3 class="mt-3">{member.ign}</h3></article>{/each}</div>{:else}<p class="mt-4 text-slate-400">Roster publik akan ditampilkan setelah data dan izin publikasi tersedia.</p>{/if}</section>
        <section id="legacy" class="mx-auto max-w-7xl px-6 py-20"><h2 class="text-3xl font-bold">Legacy & Prestasi</h2>{#if legacy.length || achievements.length}<div class="mt-8 grid gap-4 md:grid-cols-2">{#each legacy as item}<article class="rounded-lg border border-white/10 p-6"><h3 class="font-bold">{item.title}</h3><p class="mt-2 text-slate-400">{item.body}</p></article>{/each}{#each achievements as item}<article class="rounded-lg border border-yellow-500/20 p-6"><h3 class="font-bold text-yellow-400">{item.title}</h3>{#if item.source}<a class="mt-2 inline-block text-cyan-300 underline" href={item.source}>Sumber</a>{/if}</article>{/each}</div>{:else}<p class="mt-4 text-slate-400">Catatan legacy dan prestasi terverifikasi akan ditambahkan setelah data siap.</p>{/if}</section>
        <section id="events" class="mx-auto max-w-7xl px-6 py-20"><h2 class="text-3xl font-bold">Upcoming Event</h2>{#if upcomingEvents.length}<ul class="mt-6 grid gap-4 md:grid-cols-2">{#each upcomingEvents as event}<li class="rounded-lg border border-white/10 p-5">{event.title} <span class="text-slate-400">{event.date}</span></li>{/each}</ul>{:else}<p class="mt-4 text-slate-400">Belum ada jadwal event aktif.</p>{/if}</section>
        <section id="sponsors" class="mx-auto max-w-7xl px-6 py-20"><h2 class="text-3xl font-bold">Partners</h2>{#if sponsors.length}<div class="mt-6 flex flex-wrap gap-6">{#each sponsors as sponsor}<div>{#if sponsor.logoUrl}<img src={sponsor.logoUrl} alt={sponsor.name} class="h-16" />{:else}<span>{sponsor.name}</span>{/if}</div>{/each}</div>{:else}<p class="mt-4 text-slate-400">Informasi partner akan ditampilkan setelah kerja sama terverifikasi.</p>{/if}</section>
    </main>
