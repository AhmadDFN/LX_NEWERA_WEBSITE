<script lang="ts">
    import { gsap } from 'gsap';
    import { ScrollTrigger } from 'gsap/ScrollTrigger';
    import { onMount } from 'svelte';

    let {
        rosterPreview,
        upcomingEvents,
        sponsors,
    }: {
        rosterPreview: { ign: string; avatarUrl: string | null }[];
        upcomingEvents: { title: string; date: string }[];
        sponsors: {
            name: string;
            logoUrl?: string;
            description?: string | null;
        }[];
    } = $props();

    const taglines: Record<string, string> = {
        'ELITE E-SPORT': 'Official Partner — aktif sejak rebranding LX.',
        DEFAULT: 'Official Partner',
    };

    onMount(() => {
        const media = gsap.matchMedia();
        const context = gsap.context(() => {
            media.add('(prefers-reduced-motion: no-preference)', (motion) => {
                gsap.registerPlugin(ScrollTrigger);
                gsap.set('[data-lobby-module]', { y: 18, opacity: 0 });
                ScrollTrigger.batch('[data-lobby-module]', {
                    start: 'top 86%',
                    once: true,
                    onEnter: (batch) =>
                        motion.add(() => {
                            gsap.to(batch, {
                                y: 0,
                                opacity: 1,
                                duration: 0.8,
                                stagger: 0.12,
                                ease: 'power3.out',
                                clearProps: 'transform,opacity',
                            });
                        }),
                });
            });
        });

        return () => {
            media.revert();
            context.revert();
        };
    });
</script>

{#snippet standby(status: string, message: string)}
    <div
        class="lx-glass relative flex min-h-28 items-center gap-4 overflow-hidden px-5 py-5 sm:px-7"
    >
        <div class="relative">
            <p
                class="mb-2 font-mono text-[10px] tracking-widest text-yellow-400"
            >
                <span
                    aria-hidden="true"
                    class="mr-2 inline-block size-1.5 bg-amber-400"
                ></span>STANDBY CHANNEL
            </p>
            <p class="font-mono text-xs font-bold tracking-wider text-cyan-300">
                {status}
            </p>
            <p class="mt-2 text-sm leading-6 text-slate-300">{message}</p>
        </div>
    </div>
{/snippet}

<section
    id="roster-preview"
    data-lobby-module
    class="mx-auto max-w-7xl scroll-mt-32 px-5 py-16 sm:px-8 md:py-24"
>
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="font-mono text-xs tracking-widest text-cyan-400">
                PERSONNEL // PUBLIC ROSTER
            </p>
            <h2 class="mt-3 text-3xl font-black tracking-tight sm:text-5xl">
                Roster <span class="outline-stroke">Preview</span>
            </h2>
        </div>
        <a
            href="/roster"
            class="inline-flex min-h-11 items-center border-b border-cyan-400 motion-safe:active:scale-[0.97] text-xs font-bold tracking-widest text-cyan-200 hover:text-white focus-visible:outline-2 focus-visible:outline-cyan-300"
            >BUKA ROSTER</a
        >
    </div>
    {#if rosterPreview.length}
        <div
            class="grid grid-cols-2 gap-2.5 md:grid-cols-3 md:gap-5 lg:grid-cols-4"
        >
            {#each rosterPreview as member (member.ign)}
                <article
                    class="group relative aspect-[4/5] overflow-hidden lx-glass"
                >
                    <img
                        src={member.avatarUrl ?? '/images/logo-lx.png'}
                        alt=""
                        width="240"
                        height="300"
                        loading="lazy"
                        decoding="async"
                        class="size-full object-center {member.avatarUrl
                            ? 'object-cover'
                            : 'object-contain object-center'}"
                    />
                    <div
                        class="absolute inset-x-0 bottom-0 bg-linear-to-t from-lx-canvas from-50% to-transparent px-3 pt-10 pb-3 md:px-5 md:pb-5"
                    >
                        <div
                            class="mb-3 h-0.5 w-8 bg-cyan-400 transition-[width] group-hover:w-16 motion-reduce:transition-none"
                        ></div>
                        <h3
                            class="text-base font-black wrap-anywhere md:text-xl"
                        >
                            {member.ign}
                        </h3>
                    </div>
                </article>
            {/each}
        </div>
    {:else}
        <ul
            aria-label="Ringkasan divisi"
            class="grid grid-cols-2 gap-2.5 lg:grid-cols-4"
        >
            {#each ['Havoc Warfare 20v20', 'Detonation 5v5', 'Hazard Operations 3v3', 'Casual Community'] as division (division)}
                <li
                    class="lx-glass p-3.5 text-sm font-bold md:p-5 md:text-base"
                >
                    {division}
                </li>
            {/each}
        </ul>
        <p class="mt-4 text-sm text-slate-300">
            Profil aktif tampil setelah izin publikasi tersedia.
        </p>
    {/if}
</section>

<div
    class="mx-auto grid max-w-7xl gap-10 px-5 pt-6 pb-20 sm:px-8 md:grid-cols-2 md:pb-28"
>
    <section id="events" data-lobby-module class="scroll-mt-32">
        <h2 class="mb-5 text-2xl font-black tracking-tight sm:text-3xl">
            Upcoming Operations
        </h2>
        {#if upcomingEvents.length}
            <ul class="lx-glass divide-y divide-white/10 px-5">
                {#each upcomingEvents as event (event)}
                    <li
                        class="flex flex-wrap items-center justify-between gap-2 py-4"
                    >
                        <span class="font-bold">{event.title}</span><span
                            class="font-mono text-xs text-cyan-300"
                            >{event.date}</span
                        >
                    </li>
                {/each}
            </ul>
        {:else}
            {@render standby(
                'OPERATIONS // STANDBY',
                'Aktivitas rutin: Weekly Internal 20v20 Draft & Clan Scrim. Jadwal turnamen resmi akan diperbarui oleh manajemen.',
            )}
        {/if}
    </section>
    <section id="sponsors" data-lobby-module class="scroll-mt-32">
        <h2 class="mb-5 text-2xl font-black tracking-tight sm:text-3xl">
            Partnership
        </h2>
        {#if sponsors.length}
            <ul class="grid gap-4 sm:grid-cols-2">
                {#each sponsors as sponsor (sponsor)}
                    <li
                        class="lx-glass-silk flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:gap-4"
                    >
                        {#if sponsor.logoUrl}<img
                                src={sponsor.logoUrl}
                                alt={sponsor.name}
                                width="180"
                                height="72"
                                loading="lazy"
                                class="max-h-16 w-auto shrink-0 object-contain"
                            />{:else}<span
                                class="grid size-16 shrink-0 place-items-center rounded-lg border border-[#d4af37]/30 bg-[#d4af37]/10 font-black text-yellow-400"
                                >{sponsor.name.slice(0, 2).toUpperCase()}</span
                            >{/if}
                        <div class="min-w-0">
                            <p class="truncate font-bold">{sponsor.name}</p>
                            <p class="mt-0.5 text-xs leading-5 text-slate-400">
                                {sponsor.description?.trim() ||
                                    taglines[sponsor.name] ||
                                    'Official Partner'}
                            </p>
                        </div>
                    </li>
                {/each}
            </ul>
        {:else}
            <p class="lx-glass-silk p-6 text-sm text-slate-300">
                Belum ada sponsor aktif yang dipublikasikan.
            </p>
        {/if}
        <a
            href="https://www.tiktok.com/@lxe_team"
            target="_blank"
            rel="noreferrer"
            class="lx-glass group mt-4 flex flex-wrap items-center justify-between gap-4 p-5 hover:border-yellow-400/40"
        >
            <div>
                <p
                    class="font-mono text-[10px] tracking-[0.24em] text-cyan-300"
                >
                    OPEN FOR COLLABORATION
                </p>
                <p class="mt-1.5 font-black tracking-tight">
                    Ready for Sponsorship
                </p>
                <p class="mt-1 text-xs leading-5 text-slate-400">
                    Luxury Elite terbuka untuk sponsorship dan partnership —
                    mari tumbuh bersama.
                </p>
            </div>
            <span
                class="inline-flex min-h-10 items-center rounded-lg border border-[#d4af37]/45 bg-[#d4af37]/10 px-4 font-mono text-[11px] font-bold tracking-[0.16em] text-yellow-400 transition-colors group-hover:bg-yellow-400 group-hover:text-black"
            >
                HUBUNGI KAMI VIA TIKTOK →
            </span>
        </a>
    </section>
</div>
