<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import { gsap } from 'gsap';
    import { ScrollTrigger } from 'gsap/ScrollTrigger';
    import Lenis from 'lenis';
    import { onMount } from 'svelte';
    import IntroOverlay from '@/components/public/IntroOverlay.svelte';
    import SfxToggle from '@/components/public/SfxToggle.svelte';
    import ViewAsBanner from '@/components/ViewAsBanner.svelte';
    gsap.registerPlugin(ScrollTrigger);

    let { children } = $props();
    let lenis: Lenis;
    let navbarLogo = $state<HTMLImageElement>();
    let scrolled = $state(false);
    let waypointHidden = $state(false);
    const isHome = $derived(page.url.split(/[?#]/, 1)[0] === '/');
    const tick = (time: number) => lenis?.raf(time * 1000);
    let track: (() => () => void) | undefined = $state();
    $effect(() => {
        if (isHome && track) {
            return track();
        }
    });
    const waypoints = [
        ['hero', '01 • HOME'],
        ['community', '02 • COMMUNITY'],
        ['pengurus', '03 • PENGURUS'],
        ['legacy', '04 • LEGACY'],
        ['roster-preview', '05 • ROSTER'],
    ];
    let drawerOpen = $state(false);
    let menu: HTMLButtonElement;
    let active = $state('hero');
    const activeLabel = $derived(
        waypoints.find(([id]) => id === active)?.[1] ?? waypoints[0][1],
    );
    function closeOnEscape(event: KeyboardEvent) {
        if (event.key === 'Escape' && drawerOpen) {
            drawerOpen = false;
            menu?.focus();
        }
    }
    const sectionHref = (section: string) =>
        (isHome ? '' : '/') + `#${section}`;

    $effect(() => {
        if (!isHome) {
            return;
        }

        const bars = document.querySelectorAll<HTMLElement>(
            '[data-waypoint] .waypoint-bar',
        );
        bars.forEach((bar) => {
            const current = bar.parentElement?.dataset.waypoint === active;
            bar.style.width = current ? '26px' : '';
            bar.style.backgroundColor = current ? '#fde047' : '';
            bar.style.boxShadow = current ? '0 0 10px rgba(253,224,71,.6)' : '';
        });
    });
    let isProgrammaticScroll = false;
    let unlockTimer: number;
    let jumpUntil = 0;
    function scrollToSection(sectionId: string) {
        const el = document.getElementById(sectionId);

        if (!el) {
            return;
        }

        const headerOffset =
            (navbarLogo?.closest('nav')?.offsetHeight ?? 64) + 12;
        const targetY = Math.max(
            0,
            el.getBoundingClientRect().top + window.scrollY - headerOffset,
        );
        drawerOpen = false;

        if (waypoints.some(([id]) => id === sectionId)) {
            active = sectionId;
        }

        clearTimeout(unlockTimer);
        isProgrammaticScroll = true;
        // Lenis settles within this window; keep the bar during its own jumps.
        jumpUntil = performance.now() + 1600;
        waypointHidden = false;
        const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (lenis) {
            lenis.scrollTo(targetY, { immediate: reduced });
        } else {
            el.scrollIntoView({ behavior: reduced ? 'instant' : 'smooth' });
        }

        unlockTimer = window.setTimeout(
            () => {
                isProgrammaticScroll = false;
            },
            reduced ? 0 : 650,
        );
    }

    onMount(() => {
        track = () => {
            const triggers = gsap.context(() => {
                active = 'hero';

                for (const [id] of waypoints) {
                    if (!document.getElementById(id)) {
                        continue;
                    }

                    ScrollTrigger.create({
                        trigger: '#' + id,
                        start: 'top 45%',
                        end: 'bottom 45%',
                        onToggle: (self) => {
                            if (self.isActive && !isProgrammaticScroll) {
                                active = id;
                            }
                        },
                    });
                }
            });

            return () => {
                triggers.revert();
                clearTimeout(unlockTimer);
                isProgrammaticScroll = false;
            };
        };
        function anchor(event: MouseEvent) {
            if (
                event.defaultPrevented ||
                event.button !== 0 ||
                event.metaKey ||
                event.ctrlKey ||
                event.shiftKey ||
                event.altKey
            ) {
                return;
            }

            const link =
                event.target instanceof Element
                    ? event.target.closest<HTMLAnchorElement>('a[href^="#"]')
                    : null;

            if (
                !link ||
                !link.hash ||
                !document.getElementById(link.hash.slice(1))
            ) {
                return;
            }

            event.preventDefault();

            if (location.hash !== link.hash) {
                history.pushState(history.state, '', link.hash);
            }

            scrollToSection(link.hash.slice(1));

            if (link.hash === '#main-content') {
                document
                    .getElementById('main-content')
                    ?.focus({ preventScroll: true });
            }
        }
        let lastY = window.scrollY;
        const updateHeader = () => {
            const y = Math.max(0, window.scrollY);
            scrolled = y > 16;

            if (!scrolled || performance.now() < jumpUntil) {
                waypointHidden = false;
                lastY = y;
            } else if (Math.abs(y - lastY) > 8) {
                waypointHidden = y > lastY;
                lastY = y;
            }
        };
        updateHeader();
        window.addEventListener('scroll', updateHeader, { passive: true });
        document.addEventListener('click', anchor);
        const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
        lenis = new Lenis({
            lerp: 0.09,
            smoothWheel: !reduced,
            ...(reduced ? { syncTouch: false } : {}),
        });
        lenis.on('scroll', ScrollTrigger.update);
        gsap.ticker.add(tick);
        gsap.ticker.lagSmoothing(0);

        return () => {
            clearTimeout(unlockTimer);
            gsap.ticker.remove(tick);
            lenis.off('scroll', ScrollTrigger.update);
            lenis.destroy();
            window.removeEventListener('scroll', updateHeader);
            document.removeEventListener('click', anchor);
        };
    });
</script>

<svelte:window onkeydown={closeOnEscape} />
<div
    class="relative isolate min-h-screen overflow-x-clip bg-lx-canvas text-slate-100"
>
    <div
        aria-hidden="true"
        class="pointer-events-none fixed inset-0 -z-10 overflow-hidden"
    >
        <div
            class="absolute -top-40 -left-28 size-[min(70vw,42rem)] rounded-full bg-cyan-500/[0.07] blur-[140px]"
        ></div>
        <div
            class="absolute -right-24 -bottom-32 size-[min(70vw,44rem)] rounded-full bg-amber-400/[0.05] blur-[150px]"
        ></div>
    </div>
    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:bg-cyan-300 focus:px-4 focus:py-2 focus:text-slate-950"
        >Lewati ke konten</a
    >
    <header
        class="fixed inset-x-0 top-0 z-50 {!scrolled
            ? 'bg-linear-to-b from-[#020612]/85 to-transparent'
            : 'bg-[#020612]/80 shadow-[inset_0_-1px_rgba(255,255,255,0.06)] backdrop-blur-xl'}"
    >
        <nav
            aria-label="Navigasi utama"
            class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-2 px-4 lg:h-auto lg:gap-4 lg:px-12 lg:py-5"
        >
            <Link
                href="/"
                aria-label="Luxury Elite, Home"
                class="flex min-h-11 shrink-0 items-center gap-2 md:gap-3"
            >
                <img
                    src="/images/logo-lx.png"
                    alt=""
                    width="82"
                    height="45"
                    id="lx-navbar-logo"
                    bind:this={navbarLogo}
                    class="size-11 object-contain lg:h-20 lg:w-auto"
                />
                <span
                    class="text-[10px] font-light tracking-[0.18em] text-slate-200 sm:text-sm sm:tracking-[0.3em]"
                >
                    LUXURY <strong class="font-bold text-yellow-400"
                        >ELITE</strong
                    >
                    <span
                        class="mt-1 block font-mono text-[8px] tracking-wide text-cyan-300"
                        >● DELTA FORCE</span
                    >
                </span>
            </Link>
            <div
                class="hidden items-center gap-4 text-[10px] font-bold tracking-widest lg:flex xl:gap-7"
            >
                <Link
                    aria-current={isHome ? 'page' : undefined}
                    data-active={isHome && active === 'hero'}
                    class="nav-link"
                    href="/">HOME</Link
                >
                {#each ['community', 'pengurus', 'legacy'] as id (id)}
                    {@const current = isHome && active === id}
                    <a
                        class="nav-link uppercase"
                        aria-current={current ? 'location' : undefined}
                        data-active={current}
                        href={sectionHref(id)}>{id}</a
                    >
                {/each}
                <Link
                    aria-current={page.url.startsWith('/roster')
                        ? 'page'
                        : undefined}
                    data-active={page.url.startsWith('/roster') ||
                        (isHome && active === 'roster-preview')}
                    class="nav-link"
                    href="/roster">ROSTER</Link
                >
                <Link
                    aria-current={page.url.startsWith('/draft')
                        ? 'page'
                        : undefined}
                    data-active={page.url.startsWith('/draft')}
                    class="nav-link whitespace-nowrap"
                    href="/draft">LX DRAFT</Link
                >
            </div>
            <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                <SfxToggle />
                <a
                    href={page.props.auth.user ? '/dashboard' : '/login'}
                    class="inline-flex min-h-8 items-center rounded-lg border border-[#d4af37]/45 bg-[#d4af37]/10 px-2.5 py-1.5 font-mono text-[10px] font-bold tracking-[0.16em] text-yellow-500 transition-colors hover:bg-yellow-500 hover:text-black focus-visible:outline-2 focus-visible:outline-cyan-300 motion-safe:active:scale-[0.97] lg:min-h-11 lg:px-4 lg:text-[11px]"
                    >{page.props.auth.user ? 'DASHBOARD' : 'LOGIN'}</a
                >
                <button
                    bind:this={menu}
                    type="button"
                    aria-label={drawerOpen ? 'Tutup navigasi' : 'Buka navigasi'}
                    aria-expanded={drawerOpen}
                    aria-controls="mobile-navigation"
                    onclick={() => (drawerOpen = !drawerOpen)}
                    class="grid size-8 place-items-center rounded-lg border border-white/15 text-cyan-100 focus-visible:outline-2 focus-visible:outline-cyan-300 motion-safe:active:scale-[0.97] lg:hidden"
                    ><span aria-hidden="true">{drawerOpen ? '✕' : '☰'}</span
                    ></button
                >
            </div>
        </nav>
        <nav
            id="mobile-navigation"
            aria-label="Navigasi mobile"
            hidden={!drawerOpen}
            class="absolute inset-x-0 top-full max-h-[calc(100dvh-4rem)] overflow-y-auto border-b border-white/12 bg-[#060914]/95 p-3.5 backdrop-blur-xl lg:!hidden"
        >
            <p class="px-4 pt-2 text-xs font-semibold text-slate-400">
                Halaman
            </p>
            <div
                class="mb-2 grid grid-cols-3 gap-2 border-b border-white/10 py-2"
            >
                <Link
                    href="/"
                    onclick={() => (drawerOpen = false)}
                    class="nav-link justify-center">HOME</Link
                >
                <Link
                    href="/roster"
                    onclick={() => (drawerOpen = false)}
                    class="nav-link justify-center">ROSTER</Link
                >
                <Link
                    href="/draft"
                    onclick={() => (drawerOpen = false)}
                    class="nav-link justify-center">LX DRAFT</Link
                >
            </div>
            <p class="px-4 py-2 text-xs font-semibold text-slate-400">
                Seksi Home
            </p>
            {#each waypoints as [id, label] (id)}
                <a
                    href={sectionHref(id)}
                    onclick={() => {
                        active = id;
                        drawerOpen = false;
                        menu.focus();
                    }}
                    class="block rounded-lg px-4 py-3 font-mono text-xs focus-visible:outline-2 focus-visible:outline-cyan-300 {active ===
                    id
                        ? 'bg-white/[0.06] text-yellow-200'
                        : 'text-slate-100 hover:bg-white/5'}"
                >
                    <span
                        aria-hidden="true"
                        class="mr-2 {active === id
                            ? 'text-yellow-400'
                            : 'text-slate-500'}"
                        >{active === id ? '▪' : '▫'}</span
                    >{label.replace(' • ', ' // ')}
                </a>
            {/each}
        </nav>
    </header>
    {#if isHome}
        <nav
            aria-label="Section Waypoints"
            class="fixed right-7 top-1/2 z-40 hidden -translate-y-1/2 flex-col items-end gap-4 xl:flex"
        >
            {#each waypoints as [id, label] (id)}
                <a
                    href={'#' + id}
                    data-waypoint={id}
                    class="group relative flex size-7 items-center justify-center rounded-full text-[#f6e3a8] focus-visible:outline-2 focus-visible:outline-cyan-300"
                >
                    <span
                        class="pointer-events-none absolute right-full mr-2 whitespace-nowrap rounded-full bg-lx-canvas/90 px-3 py-1 font-mono text-[10px] tracking-widest opacity-0 group-hover:opacity-100 group-focus-visible:opacity-100"
                        >{label}</span
                    >
                    <span
                        aria-hidden="true"
                        class="waypoint-bar h-[2px] w-3.5 bg-current transition-all duration-300 motion-reduce:transition-none"
                    ></span>
                </a>
            {/each}
        </nav>
        <nav
            aria-label="Waypoint mobile"
            class="fixed bottom-[max(1rem,env(safe-area-inset-bottom))] left-1/2 z-40 flex w-[min(350px,calc(100vw-24px))] -translate-x-1/2 items-center justify-between gap-2 rounded-xl shadow-[0_14px_34px_rgba(2,6,23,0.85)] border border-white/14 bg-[#060914]/90 px-3.5 backdrop-blur-xl transition-[translate,opacity] duration-200 has-focus-visible:translate-y-0 has-focus-visible:opacity-100 motion-reduce:transition-none xl:hidden {waypointHidden
                ? 'pointer-events-none translate-y-[200%] opacity-0 has-focus-visible:pointer-events-auto'
                : ''}"
        >
            <span
                class="font-mono text-[10px] font-bold tracking-widest text-yellow-200"
                ><span aria-hidden="true" class="mr-1.5 text-yellow-400">▪</span
                >{activeLabel}</span
            >
            <div class="flex items-center">
                {#each waypoints as [id, label] (id)}
                    <a
                        href={'#' + id}
                        aria-label={label}
                        aria-current={active === id ? 'location' : undefined}
                        onclick={() => (active = id)}
                        class="grid h-11 w-8 place-items-center rounded focus-visible:outline-2 focus-visible:outline-cyan-300 motion-safe:active:scale-[0.97]"
                    >
                        <span
                            aria-hidden="true"
                            class="h-0.5 {active === id
                                ? 'w-7 bg-[#fde047]'
                                : 'w-3.5 bg-white/45'}"
                        ></span>
                    </a>
                {/each}
            </div>
        </nav>
    {/if}
    <div id="main-content" tabindex="-1" class={isHome ? '' : 'pt-20 lg:pt-32'}>
        {@render children()}
    </div>
    <footer
        class="border-t border-lx-gold/20 bg-lx-surface px-6 pt-9 pb-24 xl:pb-9"
    >
        <div
            class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-5 sm:flex-row"
        >
            <a
                href="/"
                class="flex min-h-11 items-center gap-3"
                aria-label="Luxury Elite, Home"
            >
                <img
                    src="/images/logo-lx.png"
                    alt=""
                    width="64"
                    height="35"
                    class="h-7 w-auto"
                />
                <span class="text-xs font-bold tracking-[0.2em] text-lx-gold"
                    >LUXURY ELITE</span
                >
            </a>
            <nav
                aria-label="Navigasi footer"
                class="flex flex-wrap justify-center gap-x-6 gap-y-2 font-mono text-[10px] tracking-[0.14em] text-slate-400"
            >
                <a
                    class="hover:text-cyan-300 focus-visible:outline-2 focus-visible:outline-cyan-300"
                    href="/">HOME</a
                >
                <a
                    class="hover:text-cyan-300 focus-visible:outline-2 focus-visible:outline-cyan-300"
                    href="/roster">ROSTER</a
                >
                <a
                    class="hover:text-cyan-300 focus-visible:outline-2 focus-visible:outline-cyan-300"
                    href="/draft">LX DRAFT</a
                >
                <a
                    class="hover:text-cyan-300 focus-visible:outline-2 focus-visible:outline-cyan-300"
                    href={sectionHref('pengurus')}>PENGURUS</a
                >
                <a
                    class="hover:text-cyan-300 focus-visible:outline-2 focus-visible:outline-cyan-300"
                    href={sectionHref('legacy')}>LEGACY</a
                >
                <a
                    class="hover:text-cyan-300 focus-visible:outline-2 focus-visible:outline-cyan-300"
                    href={sectionHref('community')}>COMMUNITY</a
                >
            </nav>
            <!-- ponytail: social links hardcoded for landing; move to site_settings when admin UI exists -->
            <div
                class="flex items-center gap-4 font-mono text-[10px] tracking-[0.14em] text-slate-400"
            >
                <a
                    class="hover:text-cyan-300 focus-visible:outline-2 focus-visible:outline-cyan-300"
                    href="https://www.tiktok.com/@lxe_team"
                    target="_blank"
                    rel="noreferrer">TIKTOK</a
                >
                <a
                    class="hover:text-cyan-300 focus-visible:outline-2 focus-visible:outline-cyan-300"
                    href="mailto:irzell@luxuryelite.web.id">EMAIL</a
                >
            </div>
            <p
                class="text-center font-mono text-[10px] tracking-[0.12em] text-slate-500"
            >
                DELTA FORCE COMMUNITY
            </p>
        </div>
        <div
            class="mx-auto mt-6 max-w-7xl border-t border-white/5 pt-3 text-center"
        >
            <details class="text-xs text-slate-400">
                <summary
                    class="inline-flex cursor-pointer items-center gap-1 rounded-sm px-2 py-2 text-[11px] tracking-wide hover:text-slate-200 focus-visible:outline-2 focus-visible:outline-cyan-300"
                >
                    &copy; {new Date().getFullYear()} Luxury Elite &middot; Website
                    by iRzell
                </summary>
                <div
                    class="mt-2 flex flex-wrap items-center justify-center gap-x-4 gap-y-2"
                >
                    <span>iRzell &middot; Website Developer</span>
                    <a
                        href="https://www.tiktok.com/@irzella"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-11 items-center rounded-sm hover:text-cyan-300 focus-visible:outline-2 focus-visible:outline-cyan-300"
                        >TikTok</a
                    >
                    <a
                        href="https://www.instagram.com/ahmadDFN/"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-11 items-center rounded-sm hover:text-cyan-300 focus-visible:outline-2 focus-visible:outline-cyan-300"
                        >Instagram</a
                    >
                    <a
                        href="https://github.com/ahmadDFN"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-11 items-center rounded-sm hover:text-cyan-300 focus-visible:outline-2 focus-visible:outline-cyan-300"
                        >GitHub</a
                    >
                </div>
            </details>
        </div>
    </footer>
</div>

{#if isHome}
    <IntroOverlay {navbarLogo} />
{/if}

<ViewAsBanner />

<style>
    .nav-link {
        position: relative;
        display: inline-flex;
        min-height: 44px;
        align-items: center;
        color: rgb(203 213 225);
        transition: color 160ms ease;
    }

    .nav-link:hover,
    :global(.nav-link[data-active='true']) {
        color: rgb(103 232 249);
    }

    .nav-link::after {
        position: absolute;
        right: 0;
        bottom: 7px;
        left: 0;
        height: 1px;
        background: #22d3ee;
        content: '';
        transform: scaleX(0);
        transform-origin: left;
        transition: transform 180ms ease;
    }

    .nav-link:hover::after,
    :global(.nav-link[data-active='true']::after) {
        transform: scaleX(1);
    }

    .nav-link:focus-visible {
        outline: 2px solid #67e8f9;
        outline-offset: 2px;
    }

    @media (prefers-reduced-motion: reduce) {
        .nav-link,
        .nav-link::after {
            transition-duration: 0.01ms;
        }
    }
</style>
