<script lang="ts">
    import {
        categories,
        colors,
        divisionDot,
        statuses,
        statusColors,
    } from './calendar';
    import type { CalendarEvent } from './calendar';

    let {
        event,
        select,
        compact = false,
    }: {
        event: CalendarEvent;
        select: () => void;
        compact?: boolean;
    } = $props();
</script>

<button
    type="button"
    onclick={select}
    aria-label={`${event.division ?? categories[event.category]}, ${event.title}, ${statuses[event.status]}, ${event.starts_at.slice(11, 16)} WIB`}
    class="motion-safe:active:scale-[0.98] min-h-11 w-full min-w-0 rounded-md border p-2 text-left transition hover:border-cyan-400 focus-visible:outline-2 focus-visible:outline-cyan-400 {colors[
        event.category
    ] ?? ''} {event.status === 'confirmed'
        ? 'ring-1 ring-yellow-500/40'
        : ''} {event.status === 'cancelled' ? 'opacity-60' : ''}"
>
    <span class="block truncate text-xs">
        <span
            aria-hidden="true"
            class="inline-block size-2 rounded-full {divisionDot(event)}"
        ></span>
        {event.division ?? categories[event.category]}
    </span>
    <span class="block text-xs text-muted-foreground">
        {event.starts_at.slice(11, 16)} WIB
        {#if !compact}– {event.ends_at.slice(11, 16)}{/if}
    </span>
    <span
        class="block truncate text-xs font-semibold sm:text-sm {event.status ===
        'cancelled'
            ? 'line-through'
            : ''}">{event.title}</span
    >
    {#if !compact}
        <span
            class="mt-2 flex min-w-0 flex-wrap items-center gap-1 text-[10px] sm:text-xs"
        >
            <span
                class="rounded-full border px-1.5 py-0.5 font-medium {statusColors[
                    event.status
                ] ?? 'border-border text-muted-foreground'}"
            >
                {statuses[event.status] ?? event.status}
            </span>
            <span class="min-w-0 text-muted-foreground">
                {categories[event.category] ?? event.category}
                {#if event.division}· {event.division}{/if}
                {#if event.team}· {event.team}{/if}
            </span>
        </span>
    {:else}
        <span class="sr-only">{statuses[event.status] ?? event.status}</span>
    {/if}
</button>
