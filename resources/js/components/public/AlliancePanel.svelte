<script lang="ts" module>
    export type AllianceCampaign = {
        id: string;
        partnerName: string;
        title: string;
        mediaKind: 'tiktok' | 'image';
        postId: string | null;
        sourceUrl: string | null;
        mediaUrl: string | null;
        endsAt: string | null;
    };
</script>

<script lang="ts">
    import { Play, X } from 'lucide-svelte';
    import { onMount, tick } from 'svelte';

    let {
        campaign,
        closePanel,
        autoplay = false,
    }: {
        campaign: AllianceCampaign;
        closePanel: () => void;
        autoplay?: boolean;
    } = $props();
    const origin = 'https://www.tiktok.com';
    const playerUrl = $derived(
        campaign.mediaKind === 'tiktok' &&
            campaign.postId &&
            /^[0-9]{1,32}$/.test(campaign.postId)
            ? origin +
                  '/player/v1/' +
                  campaign.postId +
                  (autoplay
                      ? '?autoplay=1&loop=0&rel=0&muted=1'
                      : '?autoplay=0&loop=0&rel=0')
            : null,
    );
    let frame: HTMLIFrameElement | undefined = $state();
    let posterFailed = $state(false);
    let player = $state<
        'idle' | 'loading' | 'waiting' | 'ready' | 'blocked' | 'unavailable'
    >('idle');

    onMount(() => {
        if (autoplay && playerUrl) {
            player = 'loading';
        }
    });

    function playerMessage(event: MessageEvent) {
        if (
            event.origin !== origin ||
            event.source !== frame?.contentWindow ||
            event.data?.['x-tiktok-player'] !== true
        ) {
            return;
        }

        if (
            (event.data.type === 'onPlayerReady' && player !== 'blocked') ||
            (event.data.type === 'onStateChange' && event.data.value === 1)
        ) {
            player = 'ready';
        }

        if (
            event.data.type === 'onPlayerError' ||
            event.data.type === 'onError'
        ) {
            // TikTok's AUTOPLAY_ERROR is recoverable via its native Play control.
            // Keep the same iframe mounted rather than replacing it with a poster.
            player =
                autoplay &&
                event.data.type === 'onPlayerError' &&
                event.data.value?.errorCode === 3002
                    ? 'blocked'
                    : 'unavailable';
        }
    }

    async function loadPlayer() {
        player = 'loading';
        await tick();
        frame?.focus();
    }

    $effect(() => {
        if (player !== 'loading') {
            return;
        }

        const timeout = window.setTimeout(() => {
            player = 'waiting';
        }, 8000);

        return () => window.clearTimeout(timeout);
    });
</script>

<svelte:window onmessage={playerMessage} />

<div class="relative" data-alliance-panel-shell>
    <button
        type="button"
        aria-label="Close Featured Alliance"
        onclick={closePanel}
        data-alliance-close
        class="alliance-panel-close absolute top-2 right-2 z-10 grid size-11 place-items-center rounded-full border border-cyan-200/30 bg-[#020612] text-cyan-100 hover:border-cyan-200 focus-visible:outline-2 focus-visible:outline-cyan-300"
        ><X aria-hidden="true" size={22} /></button
    >

    <section
        aria-labelledby="alliance-heading"
        class="relative grid min-w-0 gap-4 border border-cyan-400/25 bg-[#070e1f] p-4 text-white sm:p-6 lg:grid-cols-[1fr_auto] lg:items-center"
        data-alliance-panel
    >
        <div class="min-w-0 space-y-3 pr-10 lg:pr-0">
            <p
                class="font-mono text-xs tracking-widest text-emerald-300 uppercase"
            >
                Featured Alliance
            </p>
            <p class="text-sm font-semibold text-yellow-300">
                Official Partnership
            </p>
            <h2
                id="alliance-heading"
                class="text-2xl font-black break-words sm:text-3xl"
            >
                {campaign.title}
            </h2>
            <div class="flex flex-wrap gap-3 pt-1">
                {#if campaign.sourceUrl}
                    <a
                        class="lx-pill-primary text-center"
                        href={campaign.sourceUrl}
                        target="_blank"
                        rel="noopener noreferrer">Watch on TikTok</a
                    >
                {/if}
                <button
                    type="button"
                    class="lx-pill-secondary"
                    onclick={closePanel}>Continue to LX</button
                >
            </div>
        </div>

        <div
            class="relative mx-auto aspect-[9/16] w-[min(84vw,calc(64dvh*0.5625))] overflow-hidden rounded-xl border border-cyan-200/25 bg-[#020612] lg:mr-8 lg:w-[min(19vw,13rem,43dvh)]"
            data-alliance-media
        >
            {#if playerUrl && player !== 'idle' && player !== 'unavailable'}
                <iframe
                    bind:this={frame}
                    src={playerUrl}
                    title={'TikTok — ' + campaign.title}
                    allow={autoplay ? 'autoplay; fullscreen' : 'fullscreen'}
                    referrerpolicy="strict-origin-when-cross-origin"
                    class="absolute inset-0 size-full border-0"
                    onerror={() => {
                        player = 'unavailable';
                    }}
                ></iframe>
            {:else}
                {#if campaign.mediaUrl && !posterFailed}
                    <img
                        src={campaign.mediaUrl}
                        alt={campaign.mediaKind === 'image'
                            ? campaign.title
                            : ''}
                        onerror={() => {
                            posterFailed = true;
                        }}
                        class="absolute inset-0 size-full object-contain"
                    />
                {:else if playerUrl}
                    <div
                        aria-hidden="true"
                        class="absolute inset-0 grid place-items-center overflow-hidden bg-[radial-gradient(ellipse_at_50%_30%,rgba(34,211,238,0.13),transparent_48%),linear-gradient(155deg,#0b1830,#020612_70%)]"
                    >
                        <div
                            class="absolute inset-3 rounded-[2rem] border border-cyan-100/10"
                        ></div>
                        <div
                            class="absolute inset-x-0 top-1/2 h-px bg-linear-to-r from-transparent via-[#d4af37]/45 to-transparent"
                        ></div>
                        <div class="relative space-y-2 px-4 text-center">
                            <p
                                class="font-mono text-[10px] tracking-[0.2em] text-cyan-100/60 uppercase"
                            >
                                Featured Alliance
                            </p>
                            <p
                                class="text-lg leading-tight font-black text-white"
                            >
                                {campaign.title}
                            </p>
                            <p
                                class="font-mono text-[10px] tracking-widest text-[#e8cc79] uppercase"
                            >
                                TikTok video
                            </p>
                        </div>
                    </div>
                {/if}
                {#if player === 'unavailable'}
                    <p
                        role="status"
                        class="absolute inset-x-2 bottom-3 rounded-lg bg-[#020612] p-2 text-center text-sm"
                    >
                        Video tidak tersedia. Coba buka di TikTok.
                    </p>
                {:else if playerUrl}
                    <button
                        type="button"
                        onclick={loadPlayer}
                        class="absolute inset-x-2 bottom-3 flex min-h-11 items-center justify-center gap-2 rounded-lg border border-cyan-200/30 bg-[#020612]/95 px-2 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-300"
                    >
                        <Play aria-hidden="true" size={16} /> Muat video TikTok
                    </button>
                {:else if posterFailed || !campaign.mediaUrl}
                    <p
                        role="status"
                        class="absolute inset-x-2 bottom-3 p-2 text-center text-sm"
                    >
                        Media tidak tersedia.
                    </p>
                {/if}
            {/if}
        </div>
        {#if player === 'waiting'}
            <p role="status" class="text-sm text-slate-300 lg:col-span-2">
                Jika pemutar belum tampil, buka video di TikTok.
            </p>
        {:else if player === 'blocked'}
            <p role="status" class="text-sm text-slate-300 lg:col-span-2">
                Tekan Play jika video tidak berjalan otomatis.
            </p>
        {/if}
    </section>
</div>

<style>
    :global(dialog) [data-alliance-close] {
        position: fixed;
        top: max(0.75rem, env(safe-area-inset-top));
        right: max(0.75rem, env(safe-area-inset-right));
    }

    @media (prefers-reduced-motion: no-preference) {
        [data-alliance-panel] {
            animation: alliance-panel-enter 240ms ease-out both;
        }

        @keyframes alliance-panel-enter {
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
            @keyframes alliance-panel-enter {
                from {
                    opacity: 0;
                    transform: translate3d(12px, 0, 0);
                }

                to {
                    opacity: 1;
                    transform: translate3d(0, 0, 0);
                }
            }
        }
    }
</style>
