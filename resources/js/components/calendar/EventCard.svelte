<script lang="ts">
    import {
        categories,
        colors,
        statuses,
        type CalendarEvent,
    } from './calendar';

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
    class="w-full min-w-0 rounded-md border p-2 text-left transition hover:border-cyan-400 focus-visible:outline-2 focus-visible:outline-cyan-400 {colors[
        event.category
    ] ?? ''} {event.status === 'cancelled' ? 'opacity-60' : ''}"
>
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
        <span class="mt-1 block text-xs text-muted-foreground">
            {categories[event.category]} · {statuses[event.status]}
            {#if event.division}· {event.division}{/if}
            {#if event.team}· {event.team}{/if}
        </span>
    {/if}
</button>
