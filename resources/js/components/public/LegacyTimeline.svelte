<script lang="ts">
    import { gsap } from 'gsap';
    import { ScrollTrigger } from 'gsap/ScrollTrigger';
    import { onMount, tick } from 'svelte';

    let {
        legacy,
        achievements,
    }: {
        legacy: { id: number; phase: string; title: string; body: string }[];
        achievements: { title: string; source?: string }[];
    } = $props();

    // --- sumber modal (certificates / external links) ---
    let openItem = $state<{ title: string; source: string } | null>(null);
    let dialogEl = $state<HTMLElement | null>(null);
    let imgWidth = $state(0);
    let imgHeight = $state(0);
    let lastTrigger: HTMLElement | null = null;

    const isImageSource = (src: string) =>
        /\.(png|jpe?g|webp|gif|avif)(\?.*)?$/i.test(src);

    function openModal(
        item: { title: string; source?: string },
        trigger: EventTarget | null,
    ) {
        if (!item.source) {
            return;
        }

        lastTrigger = trigger instanceof HTMLElement ? trigger : null;
        imgWidth = 0;
        imgHeight = 0;
        openItem = { title: item.title, source: item.source };
    }

    async function closeModal() {
        if (!openItem) {
            return;
        }

        openItem = null;
        await tick();
        lastTrigger?.focus();
        lastTrigger = null;
    }

    function onWindowKeydown(e: KeyboardEvent) {
        if (!openItem) {
            return;
        }

        if (e.key === 'Escape') {
            e.preventDefault();
            closeModal();

            return;
        }

        if (e.key !== 'Tab' || !dialogEl) {
            return;
        }

        const focusables =
            dialogEl.querySelectorAll<HTMLElement>('button, a[href]');

        if (!focusables.length) {
            return;
        }

        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        const active = document.activeElement;

        if (e.shiftKey && (active === first || !dialogEl.contains(active))) {
            e.preventDefault();
            last.focus();
        } else if (
            !e.shiftKey &&
            (active === last || !dialogEl.contains(active))
        ) {
            e.preventDefault();
            first.focus();
        }
    }

    $effect(() => {
        if (openItem && dialogEl) {
            dialogEl.querySelector<HTMLElement>('[data-modal-close]')?.focus();
        }
    });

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

<svelte:window onkeydown={onWindowKeydown} />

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
            {#each achievements as item, index (item.title)}
                <article
                    class="rounded-xl border border-white/10 border-t-2 border-t-[#d4af37] bg-linear-to-b from-[#0d1220]/70 to-[#060914]/85 p-4 transition-shadow duration-300 ease-[cubic-bezier(0.16,1,0.3,1)] hover:shadow-[0_0_32px_rgba(212,175,55,0.09)] motion-reduce:transition-none sm:p-5"
                >
                    <div class="flex items-start gap-3">
                        <span
                            aria-hidden="true"
                            class="font-mono text-[10px] leading-6 tracking-[0.22em] text-yellow-400/80"
                            >{String(index + 1).padStart(2, '0')}</span
                        >
                        <div>
                            <h4
                                class="text-[15px] leading-snug font-bold text-white sm:text-base"
                            >
                                {item.title}
                            </h4>
                            {#if item.source && isImageSource(item.source)}
                                <button
                                    type="button"
                                    onclick={(e) =>
                                        openModal(item, e.currentTarget)}
                                    class="mt-3 inline-flex min-h-10 items-center rounded-lg border border-cyan-400/40 bg-cyan-400/5 px-3.5 py-1.5 font-mono text-[11px] font-bold tracking-[0.16em] text-cyan-300 transition-colors duration-200 ease-[cubic-bezier(0.16,1,0.3,1)] hover:border-cyan-300 hover:bg-cyan-400/10 hover:text-cyan-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-300 motion-safe:active:scale-[0.97] motion-reduce:transition-none"
                                >
                                    LIHAT SUMBER
                                </button>
                            {:else if item.source}
                                <a
                                    href={item.source}
                                    target="_blank"
                                    rel="noreferrer"
                                    class="mt-3 inline-flex min-h-10 items-center rounded-lg border border-cyan-400/40 bg-cyan-400/5 px-3.5 py-1.5 font-mono text-[11px] font-bold tracking-[0.16em] text-cyan-300 transition-colors duration-200 ease-[cubic-bezier(0.16,1,0.3,1)] hover:border-cyan-300 hover:bg-cyan-400/10 hover:text-cyan-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-300 motion-safe:active:scale-[0.97] motion-reduce:transition-none"
                                >
                                    LIHAT SUMBER
                                </a>
                            {/if}
                        </div>
                    </div>
                </article>
            {:else}
                <p class="text-sm leading-6 text-slate-300">
                    Belum ada rekam jejak terverifikasi untuk ditampilkan.
                </p>
            {/each}
        </aside>
    </div>
</section>

{#if openItem}
    <div
        class="modal-backdrop fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-[#020612]/85 p-4 backdrop-blur-md"
        role="presentation"
        onclick={(e) => {
            if (e.target === e.currentTarget) {
                closeModal();
            }
        }}
    >
        <div
            bind:this={dialogEl}
            role="dialog"
            aria-modal="true"
            aria-labelledby="achievement-modal-title"
            class="modal-panel lx-glass-silk w-full max-w-2xl p-6 sm:p-8"
        >
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p
                        class="font-mono text-[10px] tracking-[0.22em] text-yellow-400"
                    >
                        ARSIP // SUMBER
                    </p>
                    <h3
                        id="achievement-modal-title"
                        class="mt-2 text-lg leading-snug font-bold text-white"
                    >
                        {openItem.title}
                    </h3>
                </div>
                <button
                    type="button"
                    data-modal-close
                    aria-label="Tutup"
                    onclick={closeModal}
                    class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg border border-white/15 text-slate-300 transition-colors duration-200 ease-[cubic-bezier(0.16,1,0.3,1)] hover:border-cyan-300/60 hover:text-cyan-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-300 motion-safe:active:scale-[0.97] motion-reduce:transition-none"
                >
                    <svg
                        aria-hidden="true"
                        viewBox="0 0 24 24"
                        class="size-4"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                    >
                        <path d="M6 6l12 12M18 6L6 18" />
                    </svg>
                </button>
            </div>
            <div class="mt-5">
                {#if isImageSource(openItem.source)}
                    <img
                        src={openItem.source}
                        alt={`Sertifikat: ${openItem.title}`}
                        bind:naturalWidth={imgWidth}
                        bind:naturalHeight={imgHeight}
                        class="mx-auto h-auto max-w-full rounded-lg border border-white/10"
                    />
                    {#if imgWidth}
                        <p
                            class="mt-3 text-center font-mono text-[10px] tracking-widest text-slate-400"
                        >
                            RESOLUSI ASLI {imgWidth}×{imgHeight} PX
                        </p>
                    {/if}
                {:else}
                    <p class="text-sm leading-6 text-slate-300">
                        Sumber eksternal terkait rekam jejak ini:
                    </p>
                    <p
                        class="mt-2 overflow-hidden font-mono text-xs text-cyan-300 text-ellipsis"
                    >
                        {openItem.source}
                    </p>
                    <a
                        href={openItem.source}
                        target="_blank"
                        rel="noreferrer"
                        class="mt-4 inline-flex min-h-10 items-center rounded-lg border border-cyan-400/40 bg-cyan-400/5 px-4 py-2 font-mono text-[11px] font-bold tracking-[0.16em] text-cyan-300 transition-colors duration-200 ease-[cubic-bezier(0.16,1,0.3,1)] hover:border-cyan-300 hover:bg-cyan-400/10 hover:text-cyan-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-300 motion-safe:active:scale-[0.97] motion-reduce:transition-none"
                    >
                        BUKA SUMBER DI TAB BARU
                    </a>
                {/if}
            </div>
        </div>
    </div>
{/if}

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

    @media (prefers-reduced-motion: no-preference) {
        .modal-backdrop {
            animation: lxModalFade 220ms cubic-bezier(0.16, 1, 0.3, 1);
        }
        .modal-panel {
            animation: lxModalIn 260ms cubic-bezier(0.16, 1, 0.3, 1);
        }
    }

    @keyframes lxModalFade {
        from {
            opacity: 0;
        }
    }

    @keyframes lxModalIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
    }
</style>
