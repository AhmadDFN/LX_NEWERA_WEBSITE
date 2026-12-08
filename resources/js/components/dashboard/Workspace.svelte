<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import gsap from 'gsap';
    import ArrowLeft from 'lucide-svelte/icons/arrow-left';
    import { onMount } from 'svelte';
    import type { Snippet } from 'svelte';
    import AppHead from '@/components/AppHead.svelte';

    let {
        title,
        description,
        eyebrow,
        backHref,
        backLabel = 'Kembali ke ringkasan',
        manageTitle = true,
        children,
    }: {
        title: string;
        description: string;
        eyebrow: string;
        backHref?: string;
        backLabel?: string;
        manageTitle?: boolean;
        children?: Snippet;
    } = $props();
    let root: HTMLElement;

    onMount(() => {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const context = gsap.context(() => {
            gsap.from('[data-workspace-enter]', {
                y: 10,
                autoAlpha: 0,
                duration: 0.3,
                stagger: 0.05,
                ease: 'power2.out',
                clearProps: 'transform,opacity,visibility',
            });
        }, root);

        return () => context.revert();
    });
</script>

{#if manageTitle}
    <AppHead {title} />
{/if}

<section
    bind:this={root}
    class="lx-workspace min-w-0 flex-1 p-4 pb-24 sm:p-7"
    aria-labelledby="lx-workspace-title"
>
    <div class="mx-auto w-full max-w-7xl space-y-5">
        <header
            class="lx-work-panel relative isolate overflow-hidden p-5 sm:p-8"
            data-workspace-enter
        >
            <img
                src="/images/logo-lx.png"
                alt=""
                class="pointer-events-none absolute right-4 bottom-0 -z-10 size-28 object-contain opacity-10 sm:right-8 sm:size-44"
            />
            {#if backHref}
                <Link
                    href={backHref}
                    class="lx-work-back mb-5 inline-flex items-center gap-2 text-sm"
                >
                    <ArrowLeft class="size-4" />{backLabel}
                </Link>
            {/if}
            <p class="lx-work-eyebrow font-mono text-xs tracking-widest">
                {eyebrow}
            </p>
            <h1
                id="lx-workspace-title"
                class="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl"
            >
                {title}
            </h1>
            <p
                class="mt-2 max-w-2xl text-sm leading-relaxed text-muted-foreground"
            >
                {description}
            </p>
        </header>
        {@render children?.()}
    </div>
</section>
