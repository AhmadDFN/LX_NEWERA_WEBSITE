<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import AppHead from '@/components/AppHead.svelte';
    import {
        addDays,
        categories,
        civilDate,
        dayLabel,
        divisionDot,
        monthLabel,
        monthShift,
        onDate,
        statuses,
        weekStart,
    } from '@/components/calendar/calendar';
    import type {
        CalendarEvent,
        Division,
        Person,
    } from '@/components/calendar/calendar';
    import EventCard from '@/components/calendar/EventCard.svelte';
    import EventEditor from '@/components/calendar/EventEditor.svelte';
    import ScrimEventDrawer from '@/components/calendar/ScrimEventDrawer.svelte';
    import { Button } from '@/components/ui/button';

    let {
        available,
        canEdit,
        selectedDate,
        selectedEventId,
        today,
        events,
        divisions,
        people,
    }: {
        available: boolean;
        canEdit: boolean;
        selectedDate: string;
        selectedEventId: number | null;
        today: string;
        events: CalendarEvent[];
        divisions: Division[];
        people: Person[];
    } = $props();

    let view = $state<'month' | 'week' | 'agenda'>('month');
    let category = $state('');
    let status = $state('');
    let division = $state<number | null>(null);
    let team = $state<number | null>(null);
    let selected = $state<CalendarEvent | null>(null);
    let selectedScrim = $state<CalendarEvent | null>(null);
    let editorOpen = $state(false);
    let scrimDrawerOpen = $state(false);
    let duplicate = $state(false);
    let editorKey = $state(0);
    let detailOnly = $state(false);
    onMount(() => {
        const target = events.find((event) => event.id === selectedEventId);

        if (target) {
            selectEvent(target, true);
        }
    });
    const first = $derived(selectedDate.slice(0, 7) + '-01');
    const start = $derived(weekStart(view === 'week' ? selectedDate : first));
    const days = $derived(
        Array.from({ length: view === 'week' ? 7 : 42 }, (_, i) =>
            addDays(start, i),
        ),
    );
    const periodDate = new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        timeZone: 'UTC',
    });
    const periodLabel = $derived(
        view === 'week'
            ? `${periodDate.format(civilDate(start))} – ${periodDate.format(civilDate(addDays(start, 6)))} WIB`
            : monthLabel(selectedDate),
    );
    const teamOptions = $derived(
        divisions.find((item) => item.id === division)?.teams ?? [],
    );
    const hasFilters = $derived(
        Boolean(category || status || division !== null || team !== null),
    );
    const filtered = $derived(
        events.filter(
            (event) =>
                (!category || event.category === category) &&
                (!status || event.status === status) &&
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
    const periodEvents = $derived(
        filtered.filter((event) => days.some((date) => onDate(event, date))),
    );

    function navigate(date: string) {
        if (date < '2000-01-01' || date > '2099-12-31') {
            return;
        }

        router.get(
            '/calendar',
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
        detailOnly = false;
        selected = event;
        scrimDrawerOpen = false;
        duplicate = copy;
        editorKey++;
        editorOpen = true;
    }

    function selectEvent(event: CalendarEvent, preview = false) {
        if (canEdit && event.scrim) {
            selectedScrim = event;
            scrimDrawerOpen = true;
            editorOpen = false;

            return;
        }

        openEditor(event);
        detailOnly = preview;
    }

    function resetFilters() {
        category = '';
        status = '';
        division = null;
        team = null;
    }
</script>

{#snippet scheduleRow(event: CalendarEvent)}
    <button
        type="button"
        aria-label={`${event.division ?? categories[event.category]}, ${event.title}, ${statuses[event.status]}, ${event.starts_at.slice(11, 16)} WIB`}
        onclick={() => selectEvent(event)}
        class="lx-work-panel flex w-full flex-wrap items-center justify-between gap-3 p-4 text-left [overflow-wrap:anywhere] hover:outline hover:outline-lx-cyan focus-visible:outline-2 focus-visible:outline-lx-cyan motion-safe:active:scale-[0.98]"
    >
        <span class="min-w-0 flex-1 basis-56 space-y-1">
            <span
                class="block font-mono text-xs text-yellow-800 dark:text-lx-gold"
                >{dayLabel(event.starts_at)} · {event.starts_at.slice(11, 16)} – {#if event.ends_at.slice(0, 10) !== event.starts_at.slice(0, 10)}{dayLabel(
                        event.ends_at,
                    )} ·
                {/if}{event.ends_at.slice(11, 16)} WIB</span
            >
            {#if event.start_game_wib || event.scrim?.start_game_at}
                <span class="block text-xs tabular-nums"
                    >Start Game: {(
                        event.start_game_wib ?? event.scrim?.start_game_at
                    )?.replace('T', ' ')} WIB</span
                >
            {/if}
            <span
                class="block font-bold"
                class:line-through={event.status === 'cancelled'}
                >{event.title}</span
            >
            <span class="block text-sm text-muted-foreground"
                >{[
                    categories[event.category] ?? event.category,
                    event.division,
                    event.team,
                    event.format,
                ]
                    .filter(Boolean)
                    .join(' · ')}</span
            >
        </span>
        <span
            class="rounded-md border bg-muted px-3 py-1.5 font-mono text-xs dark:bg-lx-elevated"
            >{statuses[event.status] ?? event.status}</span
        >
    </button>
{/snippet}

<AppHead title="Jadwal LX" />

<section
    class="mx-auto w-full min-w-0 max-w-7xl tabular-nums space-y-5 py-4 sm:p-7"
>
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p
                class="font-mono text-xs tracking-widest text-cyan-800 dark:text-lx-cyan"
            >
                MODULE 02 · /calendar
            </p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight">LX Calendar</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Jadwal LX · WIB (UTC+7) · {canEdit
                    ? 'Kelola jadwal'
                    : 'Hanya baca'}
            </p>
        </div>
        {#if canEdit}
            <div class="flex flex-wrap gap-2">
                <Button
                    type="button"
                    class="min-h-11 bg-lx-gold font-mono text-xs font-bold text-lx-canvas hover:bg-lx-gold/90"
                    onclick={() =>
                        router.get('/management/scrims/builder', {
                            date: selectedDate,
                        })}>Ajukan Scrim</Button
                >
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-11"
                    onclick={() => openEditor()}>Jadwal internal lain</Button
                >
            </div>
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
        <div
            class="grid min-w-0 gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center"
        >
            <div class="flex min-w-0 items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-11 w-11 shrink-0 px-0"
                    onclick={() => shift(-1)}
                    aria-label="Periode sebelumnya">‹</Button
                >
                <h2
                    class="min-w-0 flex-1 text-center text-sm font-semibold capitalize sm:text-base"
                    aria-live="polite"
                >
                    {periodLabel}
                </h2>
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-11 w-11 shrink-0 px-0"
                    onclick={() => shift(1)}
                    aria-label="Periode berikutnya">›</Button
                >
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-11 shrink-0 px-3"
                    onclick={() => navigate(today)}>Hari ini</Button
                >
            </div>
            <div
                class="grid grid-cols-3 gap-1 rounded-lg border bg-muted/40 p-1"
                role="group"
                aria-label="Tampilan kalender"
            >
                {#each ['month', 'week', 'agenda'] as mode (mode)}
                    <Button
                        type="button"
                        variant={view === mode ? 'default' : 'ghost'}
                        class="min-h-11 px-2 aria-pressed:bg-lx-cyan aria-pressed:text-lx-canvas aria-pressed:font-bold"
                        aria-pressed={view === mode}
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
        </div>
        <div class="lx-work-panel grid gap-3 p-3 sm:grid-cols-2 lg:grid-cols-4">
            <label class="grid min-w-0 gap-1 text-sm"
                >Kategori
                <select
                    class="min-h-11 min-w-0 rounded-md border bg-background px-3"
                    bind:value={category}
                >
                    <option value="">Semua kategori</option>
                    {#each Object.entries(categories) as [key, label] (key)}
                        <option value={key}>{label}</option>
                    {/each}
                </select>
            </label>
            <label class="grid min-w-0 gap-1 text-sm"
                >Status
                <select
                    class="min-h-11 min-w-0 rounded-md border bg-background px-3"
                    bind:value={status}
                >
                    <option value="">Semua status</option>
                    {#each Object.entries(statuses) as [key, label] (key)}
                        <option value={key}>{label}</option>
                    {/each}
                </select>
            </label>
            <label class="grid min-w-0 gap-1 text-sm"
                >Divisi
                <select
                    class="min-h-11 min-w-0 rounded-md border bg-background px-3"
                    bind:value={division}
                    onchange={() => {
                        team = null;
                    }}
                >
                    <option value={null}>Semua divisi</option>
                    {#each divisions as item (item.id)}
                        <option value={item.id}>{item.name}</option>
                    {/each}
                </select>
            </label>
            <label class="grid min-w-0 gap-1 text-sm"
                >Tim
                <select
                    class="min-h-11 min-w-0 rounded-md border bg-background px-3 disabled:cursor-not-allowed disabled:opacity-60"
                    bind:value={team}
                    disabled={division === null}
                >
                    <option value={null}
                        >{division === null
                            ? 'Pilih divisi terlebih dahulu'
                            : 'Semua tim'}</option
                    >
                    {#each teamOptions as item (item.id)}
                        <option value={item.id}>{item.name}</option>
                    {/each}
                </select>
            </label>
            {#if hasFilters}
                <div
                    class="flex min-w-0 flex-wrap items-center justify-between gap-2 sm:col-span-2 lg:col-span-4"
                >
                    <p role="status" class="text-xs text-muted-foreground">
                        {filtered.length} jadwal sesuai filter
                    </p>
                    <Button
                        type="button"
                        variant="ghost"
                        class="min-h-11"
                        onclick={resetFilters}>Reset filter</Button
                    >
                </div>
            {/if}
        </div>
        {#if view === 'agenda'}
            {#if agenda.length}
                <div class="grid min-w-0 gap-3">
                    {#each agenda as event (event.id)}
                        {@render scheduleRow(event)}
                    {/each}
                </div>
            {:else}
                <div
                    role="status"
                    class="rounded-xl border border-dashed p-6 text-center sm:p-8"
                >
                    <p class="font-medium">
                        Tidak ada jadwal yang cocok dengan filter kalender ini.
                    </p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {hasFilters
                            ? 'Atur ulang filter di atas untuk melihat jadwal lain.'
                            : 'Belum ada jadwal pada bulan ini.'}
                    </p>
                </div>
            {/if}
        {:else}
            {#if periodEvents.length === 0 && hasFilters}
                <p
                    role="status"
                    class="rounded-lg border border-dashed p-4 text-sm text-muted-foreground"
                >
                    Tidak ada jadwal yang cocok dengan filter kalender ini.
                </p>
            {/if}
            <div class="lx-work-panel overflow-hidden max-[400px]:-mx-2">
                <div
                    class="grid grid-cols-7 border-b text-center text-xs font-medium text-muted-foreground"
                >
                    {#each ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as weekday (weekday)}
                        <div class="py-2">{weekday}</div>
                    {/each}
                </div>
                <div class="grid grid-cols-7">
                    {#each days as date (date)}
                        {@const entries = filtered.filter((event) =>
                            onDate(event, date),
                        )}
                        <div
                            class="min-h-16 min-w-0 space-y-1 border-b shadow-[inset_-1px_0_var(--border)] sm:min-h-28 sm:p-1 {date ===
                            selectedDate
                                ? 'bg-lx-cyan/10 ring-1 ring-inset ring-cyan-700 dark:ring-lx-cyan'
                                : ''}"
                        >
                            <button
                                type="button"
                                aria-label={dayLabel(date) +
                                    ', ' +
                                    entries.length +
                                    ' jadwal'}
                                aria-current={date === today
                                    ? 'date'
                                    : undefined}
                                aria-pressed={date === selectedDate}
                                onclick={() => navigate(date)}
                                class="min-h-11 w-full rounded-md px-1 aria-current:underline underline-offset-4 focus-visible:outline-offset-[-3px] text-center motion-safe:active:scale-[0.97] sm:text-left text-xs font-semibold hover:bg-muted sm:p-1 sm:text-sm {date ===
                                today
                                    ? 'text-cyan-800 dark:text-lx-cyan'
                                    : date.slice(0, 7) !==
                                        selectedDate.slice(0, 7)
                                      ? 'text-muted-foreground'
                                      : ''}"
                            >
                                {Number(date.slice(8))}
                            </button>
                            {#if entries.length}
                                <span
                                    aria-hidden="true"
                                    class="flex justify-center gap-0.5 sm:hidden"
                                >
                                    {#each entries.slice(0, 3) as event (event.id)}
                                        <span
                                            class="size-1.5 rounded-full {divisionDot(
                                                event,
                                            )}"
                                        ></span>
                                    {/each}
                                </span>
                                <span
                                    aria-hidden="true"
                                    class="block text-center text-xs text-cyan-800 dark:text-lx-cyan sm:hidden"
                                    >{entries.length}</span
                                >
                                <div class="hidden space-y-1 sm:block">
                                    {#each entries.slice(0, 2) as event (event.id)}
                                        <EventCard
                                            {event}
                                            compact
                                            select={() => selectEvent(event)}
                                        />
                                    {/each}
                                    {#if entries.length > 2}
                                        <button
                                            type="button"
                                            class="min-h-11 w-full text-xs text-muted-foreground underline motion-safe:active:scale-[0.97]"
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
                    <h2
                        class="font-semibold capitalize text-cyan-800 dark:text-lx-cyan"
                    >
                        {dayLabel(selectedDate)}
                    </h2>
                    {#if canEdit}<Button
                            type="button"
                            variant="outline"
                            class="min-h-11"
                            onclick={() =>
                                router.get('/management/scrims/builder', {
                                    date: selectedDate,
                                })}>Ajukan Scrim pada tanggal ini</Button
                        >{/if}
                </div>
                {#each dayEvents as event (event.id)}
                    {@render scheduleRow(event)}
                {:else}
                    <p
                        class="rounded-lg border border-dashed p-5 text-sm text-muted-foreground"
                    >
                        {hasFilters
                            ? 'Tidak ada jadwal yang cocok dengan filter kalender ini.'
                            : 'Tidak ada jadwal pada tanggal ini.'}
                    </p>
                {/each}
            </section>
        {/if}
    {/if}
</section>

{#if editorOpen}
    {#key editorKey}
        <EventEditor
            event={events.find((event) => event.id === selected?.id) ??
                selected}
            {duplicate}
            date={selectedDate}
            canEdit={canEdit && !detailOnly}
            edit={canEdit && detailOnly
                ? () => openEditor(selected)
                : undefined}
            {divisions}
            {people}
            close={() => {
                editorOpen = false;
            }}
            copy={() => openEditor(selected, true)}
        />
    {/key}
{/if}

{#if scrimDrawerOpen && selectedScrim}
    <ScrimEventDrawer
        event={events.find((event) => event.id === selectedScrim?.id) ??
            selectedScrim}
        close={() => {
            scrimDrawerOpen = false;
            selectedScrim = null;
        }}
    />
{/if}
