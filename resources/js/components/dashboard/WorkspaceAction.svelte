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
    class="lx-nexus-panel lx-work-action group flex min-h-32 min-w-0 flex-col justify-between gap-3 p-5 transition-colors hover:border-[var(--nexus-cyan)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.98]"
    data-workspace-enter
>
    <div class="flex min-w-0 items-start justify-between gap-3">
        <h2 class="text-base font-semibold sm:text-lg">{title}</h2>
        <ArrowUpRight
            aria-hidden="true"
            class="size-5 shrink-0 text-[var(--nexus-text-muted)] transition-colors group-hover:text-[var(--nexus-cyan)]"
        />
    </div>
    <p class="text-sm leading-relaxed text-[var(--nexus-text-secondary)]">
        {description}
    </p>
</Link>
