<script lang="ts">
    import type { Snippet } from 'svelte';

    let {
        code,
        eyebrow,
        title,
        tone = 'cyan',
        actions,
    }: {
        code: string;
        eyebrow: string;
        title: string;
        tone?: 'cyan' | 'gold' | 'emerald';
        actions?: Snippet;
    } = $props();
</script>

<header
    class="flex min-w-0 flex-col justify-between gap-3 sm:flex-row sm:items-end"
>
    <div class="min-w-0 [overflow-wrap:anywhere]">
        <p class="nx-eyebrow mb-1" data-tone={tone}>[{code}] // {eyebrow}</p>
        <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">{title}</h1>
    </div>
    {@render actions?.()}
</header>
