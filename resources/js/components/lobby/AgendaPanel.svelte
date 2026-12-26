<script module lang="ts">
    export type AgendaItem = {
        id: number;
        title: string;
        category: string;
        when_wib: string;
        calendar_date: string;
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';

    let { upcoming, recent }: { upcoming: AgendaItem[]; recent: AgendaItem[] } =
        $props();

    const tabs = $derived([
        {
            id: 'upcoming',
            label: 'Mendatang',
            items: upcoming,
            empty: 'Belum ada agenda mendatang',
        },
        {
            id: 'recent',
            label: '7 hari terakhir',
            items: recent,
            empty: 'Tidak ada agenda dalam 7 hari terakhir',
        },
    ]);
    let selected = $state(0);
    const current = $derived(tabs[selected]);
    let buttons: HTMLButtonElement[] = $state([]);

    function move(event: KeyboardEvent) {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') {
            return;
        }

        event.preventDefault();
        selected = 1 - selected;
        buttons[selected]?.focus();
    }
</script>

<section class="nx-card min-w-0 p-4" aria-labelledby="agenda-heading">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 id="agenda-heading" class="nx-label">Agenda</h2>
        <div role="tablist" aria-label="Rentang agenda" class="flex gap-1.5">
            {#each tabs as tab, index (tab.id)}
                <button
                    bind:this={buttons[index]}
                    type="button"
                    role="tab"
                    id={`agenda-tab-${tab.id}`}
                    aria-selected={selected === index}
                    aria-controls="agenda-list"
                    tabindex={selected === index ? 0 : -1}
                    onclick={() => (selected = index)}
                    onkeydown={move}
                    class="nx-pill">{tab.label}</button
                >
            {/each}
        </div>
    </div>
    <div
        id="agenda-list"
        role="tabpanel"
        aria-labelledby={`agenda-tab-${current.id}`}
        class="mt-3"
    >
        {#if current.items.length}
            <ul class="divide-y divide-[var(--nx-hairline)] text-sm">
                {#each current.items as event (event.id)}
                    <li>
                        <Link
                            href={`/calendar?date=${event.calendar_date}&event=${event.id}`}
                            class="flex min-h-11 flex-wrap items-center justify-between gap-2 py-2 hover:text-[var(--nexus-cyan)] focus-visible:outline-2 focus-visible:outline-[var(--nexus-cyan)]"
                        >
                            <span class="min-w-0 font-semibold"
                                >{event.title}</span
                            >
                            <span class="nx-data text-[var(--nexus-text-muted)]"
                                >{event.when_wib} WIB</span
                            >
                        </Link>
                    </li>
                {/each}
            </ul>
        {:else}<p class="py-3 text-sm text-[var(--nexus-text-secondary)]">
                {current.empty}
            </p>{/if}
    </div>
</section>
