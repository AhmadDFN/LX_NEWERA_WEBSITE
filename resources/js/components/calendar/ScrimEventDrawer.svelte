<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import { onDestroy, onMount, untrack } from 'svelte';
    import { Button } from '@/components/ui/button';
    import { discordPublicationEnabled } from '@/lib/workspace-policy';
    import { dayLabel, scrimStatuses, whatsappLabels } from './calendar';
    import type { CalendarEvent } from './calendar';

    let { event, close }: { event: CalendarEvent; close: () => void } =
        $props();

    let openRoom = $state(untrack(() => event.scrim?.open_room_at ?? ''));
    let scheduledEnds = $state(
        untrack(() => event.scrim?.scheduled_ends_at ?? ''),
    );
    let manual = $state(
        untrack(() => event.scrim?.start_game_overridden ?? false),
    );
    let startGame = $state(untrack(() => event.scrim?.start_game_at ?? ''));
    let reason = $state('');
    let errors = $state<Record<string, string>>({});
    let busy = $state(false);
    let dialog: HTMLDialogElement;

    const match = $derived(event.scrim);
    const canReschedule = $derived(
        match !== undefined &&
            ['BOOKING', 'PENDING', 'CONFIRMED'].includes(match.status),
    );
    const canCancel = $derived(
        match !== undefined &&
            ['BOOKING', 'PENDING', 'CONFIRMED', 'LIVE'].includes(match.status),
    );
    const inputClass =
        'min-h-11 w-full rounded-md border bg-background px-3 text-sm';

    onMount(() => dialog.showModal());
    onDestroy(() => {
        if (dialog?.open) {
            dialog.close();
        }
    });

    function dismiss() {
        if (!busy) {
            dialog.close();
        }
    }

    function reschedule(eventSubmit: SubmitEvent) {
        eventSubmit.preventDefault();

        if (busy || !match || !canReschedule) {
            return;
        }

        router.put(
            `/management/scrims/${match.match_id}/schedule`,
            {
                version: match.version,
                timezone: 'Asia/Jakarta',
                open_room_at: openRoom,
                ends_at: scheduledEnds,
                start_game_at: manual ? startGame : null,
                override_reason: reason,
            },
            {
                preserveScroll: true,
                onStart: () => {
                    busy = true;
                    errors = {};
                },
                onFinish: () => (busy = false),
                onError: (messages: Record<string, string>) => {
                    errors = messages;
                },
                onSuccess: () => dialog.close(),
            },
        );
    }

    let extensionReason = $state('');

    function extendDeadline(submit: SubmitEvent) {
        submit.preventDefault();

        if (busy || !match?.can_extend) {
            return;
        }

        router.put(
            `/management/scrims/${match.match_id}/rsvp-deadline`,
            { version: match.version, reason: extensionReason },
            {
                preserveScroll: true,
                onStart: () => {
                    busy = true;
                    errors = {};
                },
                onFinish: () => (busy = false),
                onError: (messages) => {
                    errors = messages;
                },
                onSuccess: () => dialog.close(),
            },
        );
    }

    function cancelScrim() {
        if (busy || !match || !canCancel) {
            return;
        }

        if (
            !window.confirm(
                'Batalkan Scrim ini? Event tetap tercatat di kalender dengan status dibatalkan.',
            )
        ) {
            return;
        }

        router.post(
            `/management/scrims/${match.match_id}/cancel`,
            { version: match.version },
            {
                preserveScroll: true,
                onStart: () => {
                    busy = true;
                    errors = {};
                },
                onFinish: () => (busy = false),
                onError: (messages: Record<string, string>) => {
                    errors = messages;
                },
                onSuccess: () => dialog.close(),
            },
        );
    }

    function reloadSchedule() {
        if (busy) {
            return;
        }

        router.reload({
            only: ['events'],
            onStart: () => (busy = true),
            onFinish: () => (busy = false),
            onSuccess: () => dialog.close(),
        });
    }

    const canPublishWhatsapp = $derived(
        event.status === 'confirmed' &&
            (event.whatsapp_status ?? 'unpublished') === 'unpublished',
    );

    function publishWhatsapp() {
        if (
            busy ||
            !canPublishWhatsapp ||
            !window.confirm(
                'Publikasikan jadwal tersimpan ke grup WhatsApp yang dikonfigurasi?',
            )
        ) {
            return;
        }

        router.post(
            `/management/calendar/${event.id}/whatsapp`,
            { version: event.version },
            {
                preserveScroll: true,
                onStart: () => {
                    busy = true;
                    errors = {};
                },
                onFinish: () => (busy = false),
                onError: (messages) => (errors = messages),
                onSuccess: () => dialog.close(),
            },
        );
    }

    function publishDiscord() {
        if (busy || !match || !event.discord_publishable) {
            return;
        }

        if (
            !window.confirm(
                'Kirim jadwal yang tersimpan ke channel Discord LX? Catatan dan PIC tidak ikut dikirim.',
            )
        ) {
            return;
        }

        router.post(
            `/management/calendar/${event.id}/discord`,
            { version: event.version },
            {
                preserveScroll: true,
                onStart: () => {
                    busy = true;
                    errors = {};
                },
                onFinish: () => (busy = false),
                onError: (messages: Record<string, string>) => {
                    errors = messages;
                },
                onSuccess: () => dialog.close(),
            },
        );
    }

    const statusLabel = $derived(
        match ? (scrimStatuses[match.status] ?? match.status) : '—',
    );
</script>

<dialog
    bind:this={dialog}
    aria-label="Detail Scrim"
    onclose={close}
    oncancel={(event) => {
        if (busy) {
            event.preventDefault();
        }
    }}
    class="fixed inset-0 m-auto max-h-[94dvh] w-[min(94vw,42rem)] overflow-y-auto rounded-xl border bg-background p-5 text-foreground shadow-xl backdrop:bg-black/70 sm:p-6"
>
    <header class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="font-mono text-xs tracking-widest text-cyan-500">
                LX / SCRIM CENTER
            </p>
            <h2 class="mt-2 text-xl font-semibold">Detail Scrim</h2>
            <p class="mt-1 text-xs text-muted-foreground">
                Jadwal ditampilkan dalam WIB (UTC+7).
            </p>
        </div>
        <Button
            type="button"
            variant="ghost"
            class="min-h-11 shrink-0"
            disabled={busy}
            onclick={dismiss}>Tutup</Button
        >
    </header>

    <section class="mt-5 space-y-3 rounded-lg border p-4">
        <h3 class="break-words text-lg font-semibold">
            {event.opponent ?? event.title}
        </h3>
        <p class="text-sm">
            {event.division ?? 'Divisi tidak tersedia'} · {event.team ??
                'Tim —'}
            {#if event.format}
                · {event.format}{/if}
        </p>
        <p class="text-sm" role="status">Status: {statusLabel}</p>
        {#if match}
            <Link
                href={`/management/scrims/${match.match_id}`}
                class="inline-flex min-h-11 items-center rounded-md border px-3 text-sm font-medium hover:border-[var(--nexus-cyan)] focus-visible:outline-2 focus-visible:outline-[var(--nexus-cyan)]"
                >Buka halaman scrim</Link
            >
        {/if}
        {#if match?.open_room_at}
            <p class="text-sm">
                {match.zenaf ? 'Mulai' : 'Open Room'}: {dayLabel(
                    match.open_room_at,
                )}, {match.open_room_at.slice(11, 16)} WIB
            </p>
        {/if}
        {#if match?.start_game_at && !match.zenaf}
            <p class="text-sm">
                Start Game: {dayLabel(match.start_game_at)}, {match.start_game_at.slice(
                    11,
                    16,
                )} WIB
            </p>
        {/if}
        {#if match?.scheduled_ends_at}
            <p class="text-sm">
                Selesai terjadwal: {dayLabel(match.scheduled_ends_at)}, {match.scheduled_ends_at.slice(
                    11,
                    16,
                )} WIB
            </p>
        {/if}
    </section>

    {#if match?.deadline}
        <p class="text-sm">
            Batas RSVP: {match.deadline.replace('T', ' ')} WIB
        </p>
    {/if}
    {#if match?.can_extend}
        <form onsubmit={extendDeadline} class="mt-3 space-y-2">
            <label class="grid gap-1 text-sm"
                >Alasan perpanjangan RSVP (tercatat di log)
                <input
                    class={inputClass}
                    bind:value={extensionReason}
                    required
                    maxlength="200"
                />
            </label>
            <Button
                type="submit"
                variant="outline"
                disabled={busy}
                class="min-h-11 motion-safe:active:scale-[0.98]"
                >Perpanjang hingga Start Game</Button
            >
        </form>
    {/if}
    {#if canReschedule}
        <form onsubmit={reschedule} class="mt-5 space-y-4">
            <h3 class="font-semibold">Jadwalkan / ubah jadwal</h3>
            <label class="grid gap-1 text-sm">
                {match?.zenaf ? 'Mulai' : 'Open Room'} (WIB)
                <input
                    class={inputClass}
                    type="datetime-local"
                    bind:value={openRoom}
                    required
                    aria-describedby="scrim-time-help"
                />
            </label>
            <label class="grid gap-1 text-sm">
                Selesai terjadwal (WIB)
                <input
                    class={inputClass}
                    type="datetime-local"
                    bind:value={scheduledEnds}
                    required
                    aria-describedby="scrim-time-help"
                />
            </label>
            {#if !match?.zenaf}<label
                    class="flex min-h-11 items-center gap-2 text-sm"
                >
                    <input type="checkbox" bind:checked={manual} /> Atur Start Game
                    secara manual
                </label>
                {#if manual}
                    <label class="grid gap-1 text-sm"
                        >Start Game (WIB)
                        <input
                            class={inputClass}
                            type="datetime-local"
                            bind:value={startGame}
                            min={openRoom}
                            required
                        />
                    </label>
                {/if}
                {#if manual !== Boolean(match?.start_game_overridden) || (manual && startGame !== match?.start_game_at)}
                    <label class="grid gap-1 text-sm"
                        >Alasan perubahan (tercatat di log, tanpa data pribadi)
                        <input
                            class={inputClass}
                            bind:value={reason}
                            maxlength="200"
                            required
                        />
                    </label>
                {/if}
                <p id="scrim-time-help" class="text-xs text-muted-foreground">
                    Tanpa pengaturan manual, Start Game dihitung {match?.interval_minutes}
                    menit setelah Open Room dan dapat berpindah ke tanggal berikutnya.
                </p>
            {:else}<p id="scrim-time-help" class="text-sm">
                    Jadwal OPS mengikuti Zenaf.
                </p>{/if}
            {#if Object.keys(errors).length}
                <div
                    id="scrim-errors"
                    role="alert"
                    class="space-y-1 text-sm text-destructive"
                >
                    {#each Object.entries(errors) as [field, message] (field)}
                        <p>{field}: {message}</p>
                    {/each}
                    <p class="text-muted-foreground">
                        Draft waktu tetap tersimpan di formulir. Periksa jadwal
                        terbaru sebelum mencoba lagi.
                    </p>
                    {#if errors.version}
                        <Button
                            type="button"
                            variant="outline"
                            class="min-h-11"
                            disabled={busy}
                            onclick={reloadSchedule}>Muat ulang jadwal</Button
                        >
                    {/if}
                </div>
            {/if}
            <div class="flex flex-wrap justify-end gap-2">
                {#if canCancel}
                    <Button
                        type="button"
                        variant="outline"
                        class="min-h-11"
                        disabled={busy}
                        onclick={cancelScrim}>Batalkan Scrim</Button
                    >
                {/if}
                <Button type="submit" class="min-h-11" disabled={busy}>
                    {busy ? 'Menyimpan...' : 'Simpan jadwal'}
                </Button>
            </div>
        </form>
    {:else if canCancel}
        <div class="mt-5 flex justify-end">
            <Button
                type="button"
                variant="outline"
                class="min-h-11"
                disabled={busy}
                onclick={cancelScrim}>Batalkan Scrim</Button
            >
        </div>
    {/if}

    <section class="mt-5 space-y-2 rounded-lg border p-4">
        <h3 class="font-semibold">WhatsApp · Fonnte</h3>
        <p role="status" class="text-sm">
            {whatsappLabels[event.whatsapp_status ?? 'unpublished']}
        </p>
        <Button
            type="button"
            variant="outline"
            class="min-h-11"
            disabled={busy || !canPublishWhatsapp}
            onclick={publishWhatsapp}>Publikasikan ke WhatsApp</Button
        >
        {#if event.status !== 'confirmed'}
            <p class="text-xs text-muted-foreground">
                Konfirmasi jadwal untuk mempublikasikan.
            </p>
        {/if}
    </section>

    {#if discordPublicationEnabled && event.discord_destination}
        <section class="mt-5 space-y-2 rounded-lg border p-4">
            <h3 class="font-semibold">Publikasi Discord</h3>
            <p class="text-sm">
                Tujuan: {event.discord_destination.label}
            </p>
            <p class="text-xs text-muted-foreground">
                Publikasi tetap manual dan memakai versi kalender tersimpan.
                Catatan dan PIC tidak ikut dikirim.
            </p>
            <Button
                type="button"
                variant="outline"
                class="min-h-11"
                disabled={busy || !event.discord_publishable}
                onclick={publishDiscord}
            >
                {event.discord_status === 'review'
                    ? 'Tertahan untuk pemeriksaan'
                    : event.discord_status === 'unpublished'
                      ? 'Kirim ke Discord'
                      : 'Sinkronkan Discord'}
            </Button>
            {#if event.discord_publish_reason}
                <p role="status" class="text-xs text-muted-foreground">
                    {event.discord_publish_reason}
                </p>
            {/if}
        </section>
    {/if}
</dialog>
