<script lang="ts">
    import { gsap } from 'gsap';
    import { onMount } from 'svelte';

    let overlay: HTMLDivElement;
    let skip: HTMLButtonElement;
    let { navbarLogo }: { navbarLogo: HTMLImageElement | undefined } = $props();
    let dismiss = () => {};

    onMount(() => {
        const logo = navbarLogo ?? document.getElementById('lx-navbar-logo');
        const shell = logo?.closest('header')?.parentElement;
        const inert = shell?.inert ?? false;

        if (shell) {
            shell.inert = true;
        }

        skip.focus({ preventScroll: true });
        function release() {
            overlay.hidden = true;

            if (shell) {
                shell.inert = inert;
            }
        }
        const mark = overlay.querySelector<HTMLElement>('#lx-intro-mark');
        const media = gsap.matchMedia();
        let ended = false;
        let flight: gsap.core.Timeline | undefined;
        dismiss = () => {
            if (ended) {
                return;
            }

            ended = true;
            flight?.revert();
            release();
            logo?.closest('a')?.focus({ preventScroll: true });
            window.dispatchEvent(new CustomEvent('lx:intro-done'));
        };
        const context = gsap.context(() => {
            media.add(
                {
                    reduce: '(prefers-reduced-motion: reduce)',
                    motion: '(prefers-reduced-motion: no-preference)',
                },
                ({ conditions }) => {
                    if (ended) {
                        return;
                    }

                    if (conditions?.reduce || !logo || !mark) {
                        return dismiss();
                    }

                    let x = 0,
                        y = 0,
                        scale = 1;
                    const tl = gsap.timeline({ onComplete: dismiss });
                    flight = tl;
                    tl.set(logo, { autoAlpha: 0 })
                        .to(mark, {
                            scale: 1.03,
                            duration: 0.88,
                            ease: 'sine.inOut',
                        })
                        .call(() => {
                            const from = mark.getBoundingClientRect(),
                                to = logo.getBoundingClientRect();
                            x =
                                to.left -
                                from.left +
                                (to.width - from.width) / 2;
                            y =
                                to.top -
                                from.top +
                                (to.height - from.height) / 2;
                            scale =
                                1.03 *
                                Math.min(
                                    to.width / from.width,
                                    to.height / from.height,
                                );
                            window.dispatchEvent(
                                new CustomEvent('lx:intro-handoff'),
                            );
                        })
                        .to(
                            mark,
                            {
                                x: () => x,
                                y: () => y,
                                scale: () => scale,
                                duration: 0.85,
                                ease: 'power4.out',
                            },
                            0.88,
                        )
                        .to('.veil', { opacity: 0, duration: 0.85 }, 0.88)
                        .to(skip, { opacity: 0, duration: 0.25 }, 0.88)
                        .to(
                            logo,
                            { autoAlpha: 1, duration: 0.23, ease: 'none' },
                            1.5,
                        )
                        .to(
                            mark,
                            { opacity: 0, duration: 0.23, ease: 'none' },
                            1.5,
                        );
                },
            );
        }, overlay);
        function key(event: KeyboardEvent) {
            if (overlay.hidden) {
                return;
            }

            if (event.key === 'Escape') {
                dismiss();
            }

            if (event.key === 'Tab') {
                event.preventDefault();
                skip.focus();
            }
        }
        window.addEventListener('keydown', key);

        return () => {
            ended = true;
            media.revert();
            context.revert();
            window.removeEventListener('keydown', key);
            release();
        };
    });
</script>

<div
    id="lx-intro"
    bind:this={overlay}
    role="dialog"
    aria-modal="true"
    aria-label="Intro Luxury Elite"
    class="intro"
>
    <div class="veil" aria-hidden="true"></div>
    <div id="lx-intro-mark" class="mark" aria-hidden="true">
        <img src="/images/logo-lx.png" alt="" width="676" height="369" />
    </div>
    <button
        bind:this={skip}
        type="button"
        onclick={() => dismiss()}
        class="absolute bottom-6 right-6 min-h-11 rounded-lg border border-[#c9a24b]/60 px-5 font-mono text-xs uppercase tracking-widest text-[#f6e3a8] hover:bg-white/10 motion-safe:active:scale-[0.97] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#f6e3a8]"
        >Skip intro</button
    >
</div>

<style>
    .intro {
        position: fixed;
        inset: 0;
        z-index: 100;
        display: grid;
        place-items: center;
    }
    .intro:global([hidden]) {
        display: none;
    }
    .veil {
        position: absolute;
        inset: 0;
        background: radial-gradient(ellipse, #17110e, #020203 70%);
    }
    :global(html:has(#lx-intro:not([hidden]))) {
        overflow: hidden;
    }
    .mark {
        position: relative;
        width: min(78vw, 600px);
        filter: drop-shadow(0 0 30px #c9a24b66);
    }
    .mark::after {
        position: absolute;
        inset: 0;
        pointer-events: none;
        content: '';
        background-image:
            radial-gradient(circle, #fff1bb 0 1px, transparent 1.8px),
            radial-gradient(circle, #c9a24b 0 1.3px, transparent 2px),
            radial-gradient(circle, #f6e3a8 0 1px, transparent 1.8px);
        background-size:
            23px 27px,
            37px 31px,
            47px 43px;
        mask: url('/images/logo-lx.png') center / contain no-repeat;
        opacity: 0.35;
    }
    @media (prefers-reduced-motion: no-preference) {
        .mark::after {
            animation: sparkle 1.2s ease-out both;
        }
    }
    @keyframes sparkle {
        0% {
            opacity: 0;
            background-position:
                0 36px,
                18px -28px,
                39px 22px;
        }
        35% {
            opacity: 1;
        }
        100% {
            opacity: 0;
            background-position:
                18px 0,
                3px 4px,
                21px 8px;
        }
    }
</style>
