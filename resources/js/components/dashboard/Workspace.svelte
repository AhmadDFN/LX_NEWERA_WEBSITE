<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import gsap from 'gsap';
    import ArrowLeft from 'lucide-svelte/icons/arrow-left';
    import { onMount } from 'svelte';
    import type { Snippet } from 'svelte';
    import AppHead from '@/components/AppHead.svelte';
    import { workspaceNavigation } from '@/lib/workspaceNavigation';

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
    const module = $derived(
        workspaceNavigation(page.props.auth.effectiveRole, page.url).module,
    );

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
    class="lx-workspace min-w-0 flex-1"
    aria-labelledby="lx-workspace-title"
>
    <div class="w-full space-y-5">
        <header data-workspace-enter>
            {#if backHref}
                <Link
                    href={backHref}
                    class="lx-work-back mb-3 inline-flex min-h-11 items-center gap-2 text-sm text-[var(--nexus-cyan)] hover:underline"
                >
                    <ArrowLeft class="size-4" />{backLabel}
                </Link>
            {/if}
            <p class="nx-eyebrow" data-tone="cyan">
                {module
                    ? `[${module.code}] // ${module.title.replace(/ \(.*/, '')}`
                    : eyebrow}
            </p>
            <h1
                id="lx-workspace-title"
                class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl"
            >
                {title}
            </h1>
            <p
                class="mt-1.5 max-w-2xl text-sm leading-relaxed text-[var(--nexus-text-secondary)]"
            >
                {description}
            </p>
        </header>
        {@render children?.()}
    </div>
</section>
