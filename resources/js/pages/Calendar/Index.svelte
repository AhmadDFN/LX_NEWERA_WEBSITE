<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import {
        addDays,
        categories,
        dayLabel,
        monthLabel,
        monthShift,
        onDate,
        weekStart,
    } from '@/components/calendar/calendar';
    import type {
        CalendarEvent,
        Division,
        Person,
    } from '@/components/calendar/calendar';
    import EventCard from '@/components/calendar/EventCard.svelte';
    import EventEditor from '@/components/calendar/EventEditor.svelte';
    import { Button } from '@/components/ui/button';

    let {
        available,
        canEdit,
        discordAvailable,
        selectedDate,
        today,
        events,
        divisions,
        people,
    }: {
        available: boolean;
        canEdit: boolean;
        discordAvailable: boolean;
        selectedDate: string;
        today: string;
        events: CalendarEvent[];
        divisions: Division[];
        people: Person[];
    } = $props();

    let view = $state<'month' | 'week' | 'agenda'>('month');
    let category = $state('');
    let division = $state<number | null>(null);
    let team = $state<number | null>(null);
    let selected = $state<CalendarEvent | null>(null);
    let editorOpen = $state(false);
    let duplicate = $state(false);
    let editorKey = $state(0);
    const route = $derived(canEdit ? '/management/calendar' : '/calendar');
    const first = $derived(selectedDate.slice(0, 7) + '-01');
    const start = $derived(weekStart(view === 'week' ? selectedDate : first));
    const days = $derived(
        Array.from({ length: view === 'week' ? 7 : 42 }, (_, i) =>
            addDays(start, i),
        ),
    );
    const filtered = $derived(
        events.filter(
            (event) =>
                (!category || event.category === category) &&
                (!division || event.division_id === division) &&
                (!team || event.team_id === team),
        ),
    );
    const agenda = $derived(
        filtered.filter(
            (event) =>
                event.starts_at < monthShift(first, 1) + 'T00:00' &&
                event.ends_at > first + 'T00:00',
        ),
    );
    const dayEvents = $derived(
        filtered.filter((event) => onDate(event, selectedDate)),
    );

    function navigate(date: string) {
        if (date < '2000-01-01' || date > '2099-12-31') {
            return;
        }

        router.get(
            route,
            { date },
            { preserveState: true, preserveScroll: true },
        );
    }

    function shift(direction: number) {
        navigate(
            view === 'week'
                ? addDays(selectedDate, direction * 7)
                : monthShift(selectedDate, direction),
        );
    }

    function openEditor(event: CalendarEvent | null = null, copy = false) {
        selected = event;
        duplicate = copy;
        editorKey++;
        editorOpen = true;
    }
</script>

<AppHead title="LX Calendar" />

<section class="mx-auto w-full min-w-0 max-w-7xl space-y-5 p-4 sm:p-7">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="font-mono text-xs tracking-widest text-cyan-500">
                LX / OPERATIONS
            </p>
            <h1 class="mt-2 text-3xl font-semibold tracking-tight">
                LX Calendar
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Kalender bersama · WIB (UTC+7)
            </p>
        </div>
        {#if canEdit}
            <Button type="button" onclick={() => openEditor()}
                >+ Buat jadwal</Button
            >
        {/if}
    </header>
    {#if !available}
        <p
            role="status"
            class="rounded-xl border p-5 text-sm text-muted-foreground"
        >
            Kalender belum aktif. Hubungi Superadmin untuk menyelesaikan migrasi
            database.
        </p>
    {:else}
        <div class="flex flex-wrap items-center gap-2">
            <Button
                type="button"
                variant="outline"
                onclick={() => shift(-1)}
                aria-label="Periode sebelumnya">‹</Button
            >
            <h2 class="min-w-0 text-base font-semibold capitalize">
                {monthLabel(selectedDate)}
            </h2>
            <Button
                type="button"
                variant="outline"
                onclick={() => shift(1)}
                aria-label="Periode berikutnya">›</Button
            >
            <Button
                type="button"
                variant="outline"
                onclick={() => navigate(today)}>Hari ini</Button
            >
            {#each ['month', 'week', 'agenda'] as mode (mode)}
                <Button
                    type="button"
                    variant={view === mode ? 'default' : 'outline'}
                    onclick={() => {
                        view = mode as typeof view;
                    }}
                >
                    {mode === 'month'
                        ? 'Bulan'
                        : mode === 'week'
                          ? 'Minggu'
                          : 'Agenda'}
                </Button>
            {/each}
        </div>
        <div class="grid gap-3 rounded-xl border bg-card p-3 sm:grid-cols-3">
            <label class="grid gap-1 text-sm"
                >Kategori
                <select
                    class="min-w-0 rounded-md border bg-background p-2"
                    bind:value={category}
                >
                    <option value="">Semua kategori</option>
                    {#each Object.entries(categories) as [key, label] (key)}<option
                            value={key}>{label}</option
                        >{/each}
                </select>
            </label>
            <label class="grid gap-1 text-sm"
                >Divisi
                <select
                    class="min-w-0 rounded-md border bg-background p-2"
                    bind:value={division}
                    onchange={() => {
                        team = null;
                    }}
                >
                    <option value={null}>Semua divisi</option>
                    {#each divisions as item (item.id)}<option value={item.id}
                            >{item.name}</option
                        >{/each}
                </select>
            </label>
            <label class="grid gap-1 text-sm"
                >Tim
                <select
                    class="min-w-0 rounded-md border bg-background p-2"
                    bind:value={team}
                >
                    <option value={null}>Semua tim</option>
                    {#each divisions.find((item) => item.id === division)?.teams ?? [] as item (item.id)}<option
                            value={item.id}>{item.name}</option
                        >{/each}
                </select>
            </label>
        </div>
        {#if view === 'agenda'}
            <div class="grid gap-3">
                {#each agenda as event (event.id)}
                    <div class="space-y-1">
                        <p class="text-xs text-muted-foreground">
                            {dayLabel(event.starts_at)}
                        </p>
                        <EventCard {event} select={() => openEditor(event)} />
                    </div>
                {:else}
                    <p
                        class="rounded-xl border border-dashed p-8 text-center text-sm text-muted-foreground"
                    >
                        Belum ada jadwal pada bulan ini.
                    </p>
                {/each}
            </div>
        {:else}
            <div class="min-w-0 overflow-hidden rounded-xl border bg-card">
                <div
                    class="grid grid-cols-7 border-b text-center text-xs font-medium text-muted-foreground"
                >
                    {#each ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as weekday (weekday)}
                        <div class="p-2">{weekday}</div>
                    {/each}
                </div>
                <div class="grid grid-cols-7">
                    {#each days as date (date)}
                        {@const entries = filtered.filter((event) =>
                            onDate(event, date),
                        )}
                        <div
                            class="min-h-16 min-w-0 space-y-1 border-r border-b p-1 last:border-r-0 sm:min-h-28 {date ===
                            selectedDate
                                ? 'bg-cyan-500/10'
                                : ''}"
                        >
                            <button
                                type="button"
                                aria-label={dayLabel(date) +
                                    ', ' +
                                    entries.length +
                                    ' jadwal'}
                                aria-pressed={date === selectedDate}
                                onclick={() => navigate(date)}
                                class="w-full rounded-md px-1 text-left text-xs font-semibold hover:bg-muted sm:p-1 sm:text-sm {date ===
                                today
                                    ? 'text-cyan-500'
                                    : date.slice(0, 7) !==
                                        selectedDate.slice(0, 7)
                                      ? 'text-muted-foreground'
                                      : ''}"
                            >
                                {Number(date.slice(8))}
                            </button>
                            {#if entries.length}
                                <span
                                    class="block truncate text-[10px] text-cyan-500 sm:hidden"
                                    >{entries.length} jadwal</span
                                >
                                <div class="hidden space-y-1 sm:block">
                                    {#each entries.slice(0, 2) as event (event.id)}
                                        <EventCard
                                            {event}
                                            compact
                                            select={() => openEditor(event)}
                                        />
                                    {/each}
                                    {#if entries.length > 2}
                                        <button
                                            type="button"
                                            class="text-xs text-muted-foreground underline"
                                            onclick={() => navigate(date)}
                                            >+{entries.length - 2} lainnya</button
                                        >
                                    {/if}
                                </div>
                            {/if}
                        </div>
                    {/each}
                </div>
            </div>
            <section class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-semibold capitalize">
                        {dayLabel(selectedDate)}
                    </h2>
                    {#if canEdit}<Button
                            type="button"
                            variant="outline"
                            onclick={() => openEditor()}
                            >Tambah pada tanggal ini</Button
                        >{/if}
                </div>
                {#each dayEvents as event (event.id)}
                    <EventCard {event} select={() => openEditor(event)} />
                {:else}
                    <p
                        class="rounded-lg border border-dashed p-5 text-sm text-muted-foreground"
                    >
                        Tidak ada jadwal pada tanggal ini.
                    </p>
                {/each}
            </section>
        {/if}
        <p class="text-xs text-muted-foreground">
            Jadwal internal LX. {discordAvailable
                ? 'Discord tersedia untuk publikasi jadwal tersimpan.'
                : 'Sinkronisasi Discord belum diaktifkan.'}
        </p>
    {/if}
</section>

{#if editorOpen}
    {#key editorKey}
        <EventEditor
            event={selected}
            {duplicate}
            date={selectedDate}
            {canEdit}
            {discordAvailable}
            {divisions}
            {people}
            close={() => {
                editorOpen = false;
            }}
            copy={() => openEditor(selected, true)}
        />
    {/key}
{/if}
