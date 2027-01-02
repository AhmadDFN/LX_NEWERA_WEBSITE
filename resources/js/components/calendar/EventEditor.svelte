<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import { Button } from '@/components/ui/button';
    import { discordPublicationEnabled } from '@/lib/workspace-policy';
    import {
        addDays,
        categories,
        dayLabel,
        statuses,
        whatsappLabels,
    } from './calendar';
    import type { CalendarEvent, Division, Person } from './calendar';

    let {
        event = null,
        duplicate = false,
        date,
        canEdit,
        divisions,
        people,
        close,
        copy,
        edit,
    }: {
        event?: CalendarEvent | null;
        duplicate?: boolean;
        date: string;
        canEdit: boolean;
        divisions: Division[];
        people: Person[];
        close: () => void;
        copy: () => void;
        edit?: () => void;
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
            category: source?.category ?? 'internal',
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

    const savedFields = initial();
    let fields = $state(savedFields);
    let repeat = $state(1);
    let errors = $state<Record<string, string>>({});
    let busy = $state(false);
    let whatsappBusy = $state(false);
    let dialog: HTMLDialogElement;
    const editing = $derived(Boolean(event && !duplicate));
    const fieldsDirty = $derived(
        JSON.stringify(fields) !== JSON.stringify(savedFields),
    );
    const isScrim = $derived(fields.category === 'scrim');
    const teams = $derived(
        divisions.find((item) => item.id === fields.division_id)?.teams ?? [],
    );
    const divisionOptions = $derived(
        isScrim
            ? divisions.filter(
                  (item) =>
                      item.supports_scrim || item.id === fields.division_id,
              )
            : divisions,
    );
    const inputClass =
        'min-h-11 w-full min-w-0 rounded-md border bg-background px-3 text-sm';

    onMount(() => {
        dialog.showModal();
    });

    function publishDiscord() {
        if (
            !event ||
            busy ||
            !event.discord_publishable ||
            fieldsDirty ||
            !editing
        ) {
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

    function publishWhatsapp() {
        if (
            !event ||
            busy ||
            whatsappBusy ||
            fieldsDirty ||
            !editing ||
            (event.whatsapp_status ?? 'unpublished') !== 'unpublished' ||
            fields.category !== 'scrim' ||
            fields.status !== 'confirmed'
        ) {
            return;
        }

        if (
            !window.confirm(
                'Kirim format agenda scrim ini ke grup WhatsApp terkonfigurasi? Tindakan ini hanya dapat dilakukan sekali.',
            )
        ) {
            return;
        }

        router.post(
            '/management/calendar/' + event.id + '/whatsapp',
            { version: event.version },
            {
                preserveScroll: true,
                onStart: () => {
                    whatsappBusy = true;
                    errors = {};
                },
                onFinish: () => {
                    whatsappBusy = false;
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

    function categoryChanged() {
        const selectedDivision = divisions.find(
            (item) => item.id === fields.division_id,
        );

        if (fields.category === 'scrim' && !selectedDivision?.supports_scrim) {
            fields.division_id = null;
            fields.team_id = null;
        }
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
            class="min-h-11"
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
                        onchange={categoryChanged}
                    >
                        {#each Object.entries(categories).filter(([key]) => key !== 'scrim' || event?.category === 'scrim') as [key, label] (key)}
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
                    Divisi{#if isScrim}<span
                            class="text-xs text-muted-foreground"
                            >Wajib untuk scrim</span
                        >{/if}<select
                        class={inputClass}
                        bind:value={fields.division_id}
                        required={isScrim}
                        aria-describedby={isScrim
                            ? 'scrim-division-help'
                            : undefined}
                        onchange={() => {
                            fields.team_id = null;
                        }}
                    >
                        <option value={null}
                            >{isScrim
                                ? 'Pilih divisi scrim'
                                : 'Seluruh LX'}</option
                        >
                        {#each divisionOptions as division (division.id)}
                            <option value={division.id}>
                                {division.name}{isScrim &&
                                !division.supports_scrim
                                    ? ' (tidak didukung)'
                                    : ''}
                            </option>
                        {/each}
                    </select>
                    {#if isScrim}
                        <span
                            id="scrim-division-help"
                            class="text-xs text-muted-foreground"
                        >
                            Pilih Detonation, Warfare, atau Operation. Scrim
                            tanpa destinasi tidak akan dialihkan ke kalender
                            umum.
                        </span>
                    {/if}
                </label>
                <label class="grid gap-1 text-sm">
                    Tim<select
                        class={inputClass}
                        bind:value={fields.team_id}
                        disabled={!fields.division_id}
                    >
                        <option value={null}
                            >{fields.division_id
                                ? 'Tidak dipilih'
                                : 'Pilih divisi terlebih dahulu'}</option
                        >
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
            {#if editing && event && fields.category === 'scrim'}
                <div class="space-y-2 rounded-lg border p-3">
                    <p class="text-sm font-semibold">WhatsApp · Fonnte</p>
                    <p role="status" class="text-sm">
                        {whatsappLabels[event.whatsapp_status ?? 'unpublished']}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Publikasi memakai jadwal tersimpan dan dikirim ke grup
                        yang dikonfigurasi.
                    </p>
                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11 motion-safe:active:scale-[0.97]"
                        disabled={busy ||
                            whatsappBusy ||
                            fieldsDirty ||
                            (event.whatsapp_status ?? 'unpublished') !==
                                'unpublished' ||
                            fields.status !== 'confirmed'}
                        onclick={publishWhatsapp}
                        >{whatsappBusy
                            ? 'Memproses…'
                            : 'Publikasikan ke WhatsApp'}</Button
                    >
                    {#if fields.status !== 'confirmed'}<p
                            class="text-xs text-muted-foreground"
                        >
                            Ubah status ke terkonfirmasi dan simpan terlebih
                            dahulu.
                        </p>{/if}
                </div>
            {/if}
            {#if discordPublicationEnabled && editing && event}
                <div class="space-y-2 rounded-lg border p-3">
                    <p class="text-sm font-semibold">Discord</p>
                    <p class="text-sm">
                        Tujuan: {event.discord_destination?.label ??
                            'Tidak tersedia'}
                    </p>
                    <p
                        role="status"
                        class="text-xs {event.discord_destination?.ready
                            ? 'text-emerald-600 dark:text-emerald-400'
                            : 'text-amber-700 dark:text-amber-300'}"
                    >
                        {event.discord_status === 'unpublished'
                            ? 'Belum dipublikasikan'
                            : event.discord_status === 'synced'
                              ? 'Tersinkron'
                              : event.discord_status === 'review'
                                ? 'Perlu pemeriksaan Superadmin'
                                : 'Menunggu sinkronisasi'}
                    </p>
                    {#if event.discord_status !== 'unpublished'}
                        <p class="text-xs text-muted-foreground">
                            Destinasi terikat pada kategori dan divisi saat
                            publikasi pertama. Rute tidak dapat diubah di
                            tempat; jangan duplikasi atau kirim ulang untuk
                            memindahkan pengumuman. Minta pemeriksaan Superadmin
                            bila rute perlu ditinjau.
                        </p>
                    {/if}
                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11"
                        disabled={busy ||
                            !event.discord_publishable ||
                            fieldsDirty ||
                            event.discord_status === 'review'}
                        onclick={publishDiscord}
                    >
                        {event.discord_status === 'review'
                            ? 'Tertahan untuk pemeriksaan'
                            : event.discord_status === 'unpublished'
                              ? 'Kirim ke Discord'
                              : 'Sinkronkan Discord'}
                    </Button>
                    {#if fieldsDirty}
                        <p
                            role="status"
                            class="text-xs text-amber-700 dark:text-amber-300"
                        >
                            Simpan atau batalkan perubahan sebelum
                            mempublikasikan.
                        </p>
                    {:else if event.discord_publish_reason}
                        <p role="status" class="text-xs text-muted-foreground">
                            {event.discord_publish_reason}
                        </p>
                    {/if}
                    <p class="text-xs text-muted-foreground">
                        Publikasi hanya menggunakan versi tersimpan. Catatan dan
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
                {#if editing && event?.category !== 'scrim'}
                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11"
                        disabled={busy}
                        onclick={copy}>Duplikasi</Button
                    >
                {/if}
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-11"
                    disabled={busy}
                    onclick={() => dialog.close()}>Batal</Button
                >
                <Button type="submit" class="min-h-11" disabled={busy}
                    >{busy ? 'Menyimpan...' : 'Simpan jadwal'}</Button
                >
            </div>
        </form>
    {:else if event}
        <div class="mt-5 space-y-3 wrap-anywhere">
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
            {#if edit}<Button
                    type="button"
                    class="min-h-11 w-full motion-safe:active:scale-[0.97] sm:w-auto"
                    onclick={edit}>Edit jadwal</Button
                >{/if}
        </div>
    {/if}
</dialog>
