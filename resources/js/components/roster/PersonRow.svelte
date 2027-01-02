<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import { untrack } from 'svelte';
    import Drawer from '@/components/nexus/Drawer.svelte';

    let {
        title,
        subtitle,
        initial = false,
        children,
    }: {
        title: string;
        subtitle: string;
        initial?: boolean;
        children: Snippet;
    } = $props();
    let open = $state(untrack(() => initial));
    let dirty = $state(false);
    $effect(() => {
        if (open) {
            return router.on('success', () => {
                dirty = false;
            });
        }
    });
</script>

<button
    type="button"
    class="nx-card nx-lift flex min-h-14 w-full items-center justify-between gap-3 px-4 py-3 text-left"
    onclick={() => (open = true)}
>
    <span class="min-w-0 break-words"
        ><strong>{title}</strong>
        <span class="block text-sm text-muted-foreground">{subtitle}</span>
    </span>
    <span class="nx-data shrink-0 text-[var(--nexus-cyan)]">Detail →</span>
</button>
{#if open}
    <Drawer
        {title}
        {dirty}
        onclose={() => {
            open = false;
            dirty = false;
        }}
    >
        <p class="text-sm text-muted-foreground">{subtitle}</p>
        <div oninput={() => (dirty = true)}>
            {@render children()}
        </div>
    </Drawer>
{/if}
