<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import { Play } from 'lucide-svelte';
    import { onMount, tick } from 'svelte';
    import type { Snippet } from 'svelte';
    import { SvelteSet } from 'svelte/reactivity';
    import AlliancePanel from './AlliancePanel.svelte';
    import type { AllianceCampaign } from './AlliancePanel.svelte';

    let { children }: { children: Snippet } = $props();
    let campaign: AllianceCampaign | null = $state(null);
    let opened = $state(false);
    let heroRestoring = $state(false);
    let mobile = $state(false);
    let dialog: HTMLDialogElement | undefined = $state();
    let reopenButton: HTMLButtonElement | undefined = $state();
    let thumbnailFailed = $state(false);
    let refreshing = $state(false);
    let request: AbortController | undefined;
    const seen = new SvelteSet<string>();

    function expiry(item: AllianceCampaign) {
        return item.endsAt ? Date.parse(item.endsAt) : Infinity;
    }

    function alreadySeen(id: string) {
        if (seen.has(id)) {
            return true;
        }

        try {
            const seenAt = sessionStorage.getItem('lx:alliance:' + id);
            const [navigation] = performance.getEntriesByType(
                'navigation',
            ) as PerformanceNavigationTiming[];

            // Only a full reload of the homepage starts a fresh display cycle.
            if (
                navigation?.type === 'reload' &&
                new URL(navigation.name).pathname === '/'
            ) {
                return seenAt === String(performance.timeOrigin);
            }

            return seenAt !== null;
        } catch {
            return false;
        }
    }

    function markSeen(id: string) {
        seen.add(id);

        try {
            sessionStorage.setItem(
                'lx:alliance:' + id,
                String(performance.timeOrigin),
            );
        } catch {
            // In-memory state covers the current page when storage is disabled.
        }
    }

    // Desktop keeps the hero copy visible; the mini card opens the panel.
    function autoOpen() {
        if (
            !mobile ||
            !campaign ||
            alreadySeen(campaign.id) ||
            document.hidden ||
            document.querySelector('#lx-intro:not([hidden])')
        ) {
            return;
        }

        markSeen(campaign.id);
        heroRestoring = false;
        opened = true;
    }

    function restoreHero() {
        heroRestoring = !mobile;
        opened = false;
    }

    async function closePanel() {
        restoreHero();
        await tick();
        (
            reopenButton ??
            document.querySelector<HTMLElement>('.hero-headline')
        )?.focus({ preventScroll: true });
    }

    function trapTab(event: KeyboardEvent) {
        if (event.key !== 'Tab' || !dialog) {
            return;
        }

        const elements = dialog.querySelectorAll<HTMLElement>(
            'button:not([disabled]), a[href], iframe',
        );
        const first = elements[0];
        const last = elements[elements.length - 1];
        const edge = event.shiftKey ? first : last;

        if (edge === document.activeElement) {
            event.preventDefault();
            (event.shiftKey ? last : first)?.focus();
        }
    }

    function applySelection(next: AllianceCampaign | null) {
        const active = next && expiry(next) > Date.now() ? next : null;

        if (campaign?.id !== active?.id) {
            if (
                opened &&
                (mobile ||
                    document.activeElement?.closest('[data-alliance-panel]'))
            ) {
                void closePanel();
            } else {
                restoreHero();
            }
        }

        if (campaign?.mediaUrl !== active?.mediaUrl) {
            thumbnailFailed = false;
        }

        campaign = active;
    }

    async function refresh(explicit = false) {
        request?.abort();
        const pending = new AbortController();
        request = pending;
        refreshing = explicit;

        try {
            const response = await fetch('/alliance/featured', {
                cache: 'no-store',
                signal: pending.signal,
            });

            if (!response.ok) {
                throw new Error('Featured campaign unavailable');
            }

            const result: { campaign: AllianceCampaign | null } =
                await response.json();

            if (pending.signal.aborted) {
                return;
            }

            applySelection(result.campaign);

            if (explicit && campaign) {
                markSeen(campaign.id);
                heroRestoring = false;
                opened = true;

                if (!mobile) {
                    await tick();
                    document
                        .querySelector<HTMLElement>('[data-alliance-close]')
                        ?.focus({ preventScroll: true });
                }
            } else {
                autoOpen();
            }
        } catch {
            if (!pending.signal.aborted) {
                applySelection(null);
            }
        } finally {
            if (!pending.signal.aborted) {
                refreshing = false;
            }
        }
    }

    $effect(() => {
        if (!campaign?.endsAt) {
            return;
        }

        const deadline = expiry(campaign);
        const timeout = window.setTimeout(
            () => {
                if (Date.now() >= deadline) {
                    applySelection(null);
                }

                void refresh();
            },
            Math.min(Math.max(0, deadline - Date.now()), 2_147_483_647),
        );

        return () => window.clearTimeout(timeout);
    });

    $effect(() => {
        if (!dialog || !opened || !mobile) {
            return;
        }

        const modal = dialog;
        const overflow = document.documentElement.style.overflow;
        document.documentElement.style.overflow = 'hidden';
        modal.showModal();
        modal
            .querySelector<HTMLElement>('[data-alliance-close]')
            ?.focus({ preventScroll: true });

        return () => {
            modal.close();
            document.documentElement.style.overflow = overflow;
        };
    });

    onMount(() => {
        const viewport = window.matchMedia('(max-width: 1023px)');
        const size = () => {
            mobile = viewport.matches;
        };
        const revalidate = () => {
            if (!document.hidden) {
                void refresh();
            }
        };
        size();
        viewport.addEventListener('change', size);
        window.addEventListener('lx:intro-done', revalidate);
        window.addEventListener('pageshow', revalidate);
        document.addEventListener('visibilitychange', revalidate);
        const removeNavigate = router.on('navigate', revalidate);
        const interval = window.setInterval(revalidate, 30_000);
        revalidate();

        return () => {
            request?.abort();
            window.clearInterval(interval);
            removeNavigate();
            viewport.removeEventListener('change', size);
            window.removeEventListener('lx:intro-done', revalidate);
            window.removeEventListener('pageshow', revalidate);
            document.removeEventListener('visibilitychange', revalidate);
        };
    });
</script>

<div class="min-w-0">
    <div
        hidden={opened && !mobile}
        class:alliance-hero-restore={heroRestoring}
        onanimationend={() => {
            heroRestoring = false;
        }}
    >
        {@render children()}
        {#if campaign && !opened}
            <button
                type="button"
                disabled={refreshing}
                bind:this={reopenButton}
                onclick={() => {
                    void refresh(true);
                }}
                class="mx-auto mt-5 flex min-h-16 w-full max-w-sm items-center gap-3 rounded-xl border border-cyan-300/35 bg-[#091326] p-2 text-left text-white transition duration-200 motion-reduce:transition-none motion-safe:hover:-translate-y-0.5 hover:border-cyan-200 hover:shadow-lg hover:shadow-cyan-400/10 focus-visible:border-yellow-300 focus-visible:ring-2 focus-visible:ring-cyan-300/40 focus-visible:outline-2 focus-visible:outline-cyan-300 lg:mx-0"
            >
                {#if campaign.mediaUrl && !thumbnailFailed}
                    <img
                        src={campaign.mediaUrl}
                        alt=""
                        class="h-12 w-10 shrink-0 rounded object-cover"
                        onerror={() => {
                            thumbnailFailed = true;
                        }}
                    />
                {/if}
                <span class="min-w-0 flex-1">
                    <span
                        class="block font-mono text-xs tracking-widest text-emerald-300 uppercase"
                        >Featured Alliance</span
                    >
                    <span class="block font-semibold break-words"
                        >{campaign.title}</span
                    >
                </span>
                <Play
                    aria-hidden="true"
                    size={18}
                    class="mr-2 shrink-0 text-cyan-200"
                />
            </button>
        {/if}
    </div>
    {#if opened && campaign}
        {#key JSON.stringify([campaign.id, campaign.postId, campaign.mediaUrl])}
            {#if mobile}
                <dialog
                    bind:this={dialog}
                    aria-labelledby="alliance-heading"
                    data-lenis-prevent
                    onkeydown={trapTab}
                    oncancel={(event) => {
                        event.preventDefault();
                        void closePanel();
                    }}
                    class="fixed inset-0 m-0 h-dvh max-h-none w-full max-w-none overflow-auto overscroll-contain border-0 bg-[#020612] p-[max(1rem,env(safe-area-inset-top))_max(1rem,env(safe-area-inset-right))_max(1rem,env(safe-area-inset-bottom))_max(1rem,env(safe-area-inset-left))]"
                >
                    <AlliancePanel {campaign} {closePanel} />
                </dialog>
            {:else}
                <AlliancePanel {campaign} {closePanel} playOnLoad />
            {/if}
        {/key}
    {/if}
</div>

<style>
    @media (prefers-reduced-motion: no-preference) {
        .alliance-hero-restore {
            animation: alliance-hero-restored 280ms ease-out both;
        }

        @keyframes alliance-hero-restored {
            from {
                opacity: 0;
                transform: translate3d(0, 4px, 0);
            }

            to {
                opacity: 1;
                transform: translate3d(0, 0, 0);
            }
        }

        @media (min-width: 1024px) {
            @keyframes alliance-hero-restored {
                from {
                    opacity: 0;
                    transform: translate3d(10px, 0, 0);
                }

                to {
                    opacity: 1;
                    transform: translate3d(0, 0, 0);
                }
            }
        }
    }
</style>
