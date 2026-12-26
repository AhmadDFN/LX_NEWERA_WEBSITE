<script lang="ts">
    import type { Snippet } from 'svelte';

    let {
        title,
        meta,
        actions,
    }: { title: string; meta?: string; actions?: Snippet } = $props();
</script>

<header class="flex flex-wrap items-center justify-between gap-4">
    <div class="min-w-0">
        <h1 class="text-2xl font-semibold sm:text-3xl">{title}</h1>
        {#if meta}<p class="mt-1 text-sm text-[var(--nexus-text-secondary)]">
                {meta}
            </p>{/if}
    </div>
    {@render actions?.()}
</header>
