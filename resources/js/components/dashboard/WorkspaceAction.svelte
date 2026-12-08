<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import ArrowUpRight from 'lucide-svelte/icons/arrow-up-right';

    let {
        title,
        description,
        href,
    }: { title: string; description: string; href: string } = $props();
</script>

<Link
    {href}
    class="lx-work-panel lx-work-action group flex min-h-36 min-w-0 flex-col justify-between gap-4 p-5"
    data-workspace-enter
>
    <div class="flex min-w-0 items-start justify-between gap-3">
        <h2 class="text-lg font-semibold">{title}</h2>
        <ArrowUpRight
            aria-hidden="true"
            class="size-5 shrink-0 text-muted-foreground group-hover:text-lx-cyan"
        />
    </div>
    <p class="text-sm leading-relaxed text-muted-foreground">{description}</p>
</Link>
