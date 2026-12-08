<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import { Button } from '@/components/ui/button';
    import { addDays, categories, dayLabel, statuses } from './calendar';
    import type { CalendarEvent, Division, Person } from './calendar';

    let {
        event = null,
        duplicate = false,
        date,
        canEdit,
        discordAvailable,
        divisions,
        people,
        close,
        copy,
    }: {
        event?: CalendarEvent | null;
        duplicate?: boolean;
        date: string;
        canEdit: boolean;
        discordAvailable: boolean;
        divisions: Division[];
        people: Person[];
        close: () => void;
        copy: () => void;
    } = $props();

    function initial() {
        const source = event;
        const start = source?.starts_at ?? date + 'T20:00';
        const end = source?.ends_at ?? date + 'T22:00';
        const days = Math.round(
            (Date.parse(end.slice(0, 10)) - Date.parse(start.slice(0, 10))) /
                86400000,
        );

        return {
            title: source?.title ?? '',
            category: source?.category ?? 'scrim',
            division_id: source?.division_id ?? null,
            team_id: source?.team_id ?? null,
            pic_user_id: source?.pic_user_id ?? null,
            opponent: source?.opponent ?? '',
            format: source?.format ?? '',
            starts_at: duplicate ? date + start.slice(10) : start,
            ends_at: duplicate ? addDays(date, days) + end.slice(10) : end,
            status: duplicate ? 'tentative' : (source?.status ?? 'tentative'),
            notes: source?.notes ?? '',
        };
    }

    let fields = $state(initial());
    let repeat = $state(1);
    let errors = $state<Record<string, string>>({});
    let busy = $state(false);
    let dialog: HTMLDialogElement;
    const editing = $derived(Boolean(event && !duplicate));
    const teams = $derived(
        divisions.find((item) => item.id === fields.division_id)?.teams ?? [],
    );
    const inputClass =
        'w-full min-w-0 rounded-md border bg-background p-2 text-sm';

    onMount(() => {
        dialog.showModal();
    });

    function publishDiscord() {
        if (!event || busy || !discordAvailable || !editing) {
            return;
        }

        if (
            !window.confirm(
                'Kirim jadwal yang sudah tersimpan ke channel Discord LX? Catatan dan PIC tidak ikut dikirim.',
            )
        ) {
            return;
        }

        router.post(
            '/management/calendar/' + event.id + '/discord',
            { version: event.version },
            {
                preserveScroll: true,
                onStart: () => {
                    busy = true;
                    errors = {};
                },
                onFinish: () => {
                    busy = false;
                },
                onError: (messages: Record<string, string>) => {
                    errors = messages;
                },
                onSuccess: () => {
                    dialog.close();
                },
            },
        );
    }

    function submit(e: SubmitEvent) {
        e.preventDefault();

        if (busy || !canEdit) {
            return;
        }

        const data = {
            ...fields,
            ...(event && editing
                ? { version: event.version }
                : { repeat_weeks: repeat }),
        };
        const options = {
            preserveScroll: true,
            onStart: () => {
                busy = true;
                errors = {};
            },
            onFinish: () => {
                busy = false;
            },
            onError: (messages: Record<string, string>) => {
                errors = messages;
            },
            onSuccess: () => {
                dialog.close();
            },
        };

        if (editing && event) {
            router.patch('/management/calendar/' + event.id, data, options);
        } else {
            router.post('/management/calendar', data, options);
        }
    }
</script>

<dialog
    bind:this={dialog}
    aria-label={canEdit ? 'Editor jadwal' : 'Detail jadwal'}
    onclose={close}
    oncancel={(e) => {
        if (busy) {
            e.preventDefault();
        }
    }}
    class="fixed inset-0 m-auto max-h-[94dvh] w-[min(94vw,42rem)] overflow-y-auto rounded-xl border bg-background p-5 text-foreground shadow-xl backdrop:bg-black/70 sm:p-6"
>
    <header class="flex items-start justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold">
                {canEdit
                    ? editing
                        ? 'Edit jadwal'
                        : duplicate
                          ? 'Duplikasi jadwal'
                          : 'Buat jadwal'
                    : 'Detail jadwal'}
            </h2>
            <p class="mt-1 text-xs text-muted-foreground">
                Zona waktu WIB (UTC+7)
            </p>
        </div>
        <Button
            type="button"
            variant="ghost"
            disabled={busy}
            onclick={() => dialog.close()}>Tutup</Button
        >
    </header>
    {#if canEdit}
        <form onsubmit={submit} class="mt-5 space-y-4">
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="grid gap-1 text-sm sm:col-span-2">
                    Nama kegiatan<input
                        class={inputClass}
                        bind:value={fields.title}
                        maxlength="120"
                        required
                    />
                </label>
                <label class="grid gap-1 text-sm">
                    Kategori<select
                        class={inputClass}
                        bind:value={fields.category}
                    >
                        {#each Object.entries(categories) as [key, label] (key)}
                            <option value={key}>{label}</option>
                        {/each}
                    </select>
                </label>
                <label class="grid gap-1 text-sm">
                    Status<select class={inputClass} bind:value={fields.status}>
                        {#each Object.entries(statuses) as [key, label] (key)}
                            <option value={key}>{label}</option>
                        {/each}
                    </select>
                </label>
                <label class="grid gap-1 text-sm">
                    Divisi<select
                        class={inputClass}
                        bind:value={fields.division_id}
                        onchange={() => {
                            fields.team_id = null;
                        }}
                    >
                        <option value={null}>Seluruh LX</option>
                        {#each divisions as division (division.id)}
                            <option value={division.id}>{division.name}</option>
                        {/each}
                    </select>
                </label>
                <label class="grid gap-1 text-sm">
                    Tim<select class={inputClass} bind:value={fields.team_id}>
                        <option value={null}>Tidak dipilih</option>
                        {#each teams as team (team.id)}
                            <option value={team.id}>{team.name}</option>
                        {/each}
                    </select>
                </label>
                <label class="grid gap-1 text-sm">
                    Lawan<input
                        class={inputClass}
                        bind:value={fields.opponent}
                        maxlength="120"
                    />
                </label>
                <label class="grid gap-1 text-sm">
                    Format<input
                        class={inputClass}
                        bind:value={fields.format}
                        maxlength="60"
                        placeholder="20v20 / BO3"
                    />
                </label>
                <label class="grid gap-1 text-sm">
                    Mulai<input
                        type="datetime-local"
                        class={inputClass}
                        bind:value={fields.starts_at}
                        required
                    />
                </label>
                <label class="grid gap-1 text-sm">
                    Selesai<input
                        type="datetime-local"
                        class={inputClass}
                        bind:value={fields.ends_at}
                        required
                    />
                </label>
                <label class="grid gap-1 text-sm">
                    PIC<select
                        class={inputClass}
                        bind:value={fields.pic_user_id}
                    >
                        <option value={null}>Tidak dipilih</option>
                        {#if event?.pic_user_id && !people.some((person) => person.id === event?.pic_user_id)}
                            <option value={event.pic_user_id}
                                >{event.pic ?? 'PIC sebelumnya'} (nonaktif)</option
                            >
                        {/if}
                        {#each people as person (person.id)}
                            <option value={person.id}>{person.label}</option>
                        {/each}
                    </select>
                </label>
                {#if !editing}
                    <label class="grid gap-1 text-sm">
                        Ulang mingguan (jumlah jadwal)<input
                            type="number"
                            min="1"
                            max="12"
                            class={inputClass}
                            bind:value={repeat}
                            required
                        />
                    </label>
                {/if}
                <label class="grid gap-1 text-sm sm:col-span-2">
                    Catatan bersama<textarea
                        class={inputClass}
                        rows="3"
                        bind:value={fields.notes}
                        maxlength="2000"
                    ></textarea>
                    <span class="text-xs text-muted-foreground"
                        >Dapat dibaca seluruh member. Jangan masukkan password
                        atau informasi pribadi.</span
                    >
                </label>
            </div>
            {#if event?.series_key && editing}
                <p class="text-xs text-muted-foreground">
                    Perubahan hanya untuk tanggal ini, bukan seluruh rangkaian.
                </p>
            {/if}
            {#if editing && event}
                <div class="space-y-2 rounded-lg border p-3">
                    <p class="text-sm font-semibold">Discord</p>
                    <p class="text-xs text-muted-foreground">
                        {event.discord_status === 'unpublished'
                            ? 'Belum dipublikasikan'
                            : event.discord_status === 'synced'
                              ? 'Tersinkron'
                              : event.discord_status === 'review'
                                ? 'Perlu pemeriksaan Superadmin'
                                : 'Menunggu sinkronisasi'}
                    </p>
                    {#if discordAvailable && event.discord_status !== 'review'}
                        <Button
                            type="button"
                            variant="outline"
                            disabled={busy}
                            onclick={publishDiscord}
                        >
                            {event.discord_status === 'unpublished'
                                ? 'Kirim ke Discord'
                                : 'Sinkronkan Discord'}
                        </Button>
                    {:else if !discordAvailable}
                        <p class="text-xs text-muted-foreground">
                            Integrasi belum diaktifkan.
                        </p>
                    {/if}
                    <p class="text-xs text-muted-foreground">
                        Simpan perubahan jadwal sebelum mengirim. Catatan dan
                        PIC tidak ikut dikirim.
                    </p>
                </div>
            {/if}
            {#each Object.entries(errors) as [field, message] (field)}
                <p role="alert" class="text-sm text-destructive">
                    {field}: {message}
                </p>
            {/each}
            <div class="flex flex-wrap justify-end gap-2">
                {#if editing}
                    <Button
                        type="button"
                        variant="outline"
                        disabled={busy}
                        onclick={copy}>Duplikasi</Button
                    >
                {/if}
                <Button
                    type="button"
                    variant="outline"
                    disabled={busy}
                    onclick={() => dialog.close()}>Batal</Button
                >
                <Button type="submit" disabled={busy}
                    >{busy ? 'Menyimpan...' : 'Simpan jadwal'}</Button
                >
            </div>
        </form>
    {:else if event}
        <div class="mt-5 space-y-3">
            <h3 class="text-lg font-semibold break-words">{event.title}</h3>
            <p class="text-sm">
                {categories[event.category]} · {statuses[event.status]}
            </p>
            <p class="text-sm">
                {dayLabel(event.starts_at)}, {event.starts_at.slice(11, 16)} WIB
            </p>
            <p class="text-sm">
                Selesai: {dayLabel(event.ends_at)}, {event.ends_at.slice(
                    11,
                    16,
                )} WIB
            </p>
            <p class="text-sm">
                Divisi: {event.division ?? 'Seluruh LX'} · Tim: {event.team ??
                    '—'}
            </p>
            {#if event.opponent}<p class="text-sm break-words">
                    Lawan: {event.opponent}
                </p>{/if}
            {#if event.format}<p class="text-sm break-words">
                    Format: {event.format}
                </p>{/if}
            {#if event.pic}<p class="text-sm break-words">
                    PIC: {event.pic}
                </p>{/if}
            {#if event.notes}<p class="text-sm break-words whitespace-pre-wrap">
                    {event.notes}
                </p>{/if}
        </div>
    {/if}
</dialog>
