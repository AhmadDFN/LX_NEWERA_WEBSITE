<script lang="ts">
    import { Form, router } from '@inertiajs/svelte';
    import { onMount, untrack } from 'svelte';
    import { SvelteDate } from 'svelte/reactivity';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import {
        backSection,
        context,
        scrimLink,
    } from '@/components/scrims/navigation';
    import ScrimAdminTabs from '@/components/scrims/ScrimAdminTabs.svelte';

    type Division = { id: number; slug: string; name: string };
    type Team = { id: number; division_id: number; name: string };
    type MapOption = {
        id: number;
        division_id: number;
        slug: string;
        name: string;
    };
    type Game = {
        game_number: number;
        scrim_map_id: number | null;
        side: 'attack' | 'defend';
    };
    type Contact = {
        channel: string;
        label: string;
        value: string;
    };
    type MatchDraft = {
        id: number;
        version: number;
        status: string;
        division_id: number;
        team_id: number | null;
        opponent: string | null;
        series_kind: string;
        series_count: number;
        negotiation_notes: string | null;
        open_room_at: string | null;
        ends_at: string | null;
        games: {
            game_number: number;
            scrim_map_id: number | null;
            side: string | null;
        }[];
        contacts: { channel: string; label: string | null; value: string }[];
    };
    type BuilderProps = {
        startIntervalMinutes: number;
        divisions: Division[];
        teams: Team[];
        maps: MapOption[];
        statuses: string[];
        series: string[];
        match: MatchDraft | null;
        boardUrl: string;
        storeUrl: string;
        updateUrlTemplate: string;
    };

    let { builder }: { builder: BuilderProps } = $props();

    const initial = untrack(() => ({
        draft: builder.match,
        firstDivisionId:
            builder.divisions.find((d) => d.slug === context().get('division'))
                ?.id ??
            builder.divisions[0]?.id ??
            null,
    }));

    let divisionId = $state<number | null>(
        initial.draft?.division_id ?? initial.firstDivisionId,
    );
    let teamId = $state<number | null>(initial.draft?.team_id ?? null);
    let opponent = $state(initial.draft?.opponent ?? '');
    let status = $state(initial.draft?.status ?? 'BID');
    let openRoomAt = $state(initial.draft?.open_room_at ?? '');
    let endsAt = $state(initial.draft?.ends_at ?? '');
    let seriesKind = $state<'fixed' | 'bo'>(
        initial.draft?.series_kind === 'bo' ? 'bo' : 'fixed',
    );
    let seriesCount = $state(
        initial.draft?.series_count ?? initial.draft?.games.length ?? 2,
    );
    let notes = $state(initial.draft?.negotiation_notes ?? '');
    let contacts = $state<Contact[]>(
        (initial.draft?.contacts ?? []).map((contact) => ({
            channel: contact.channel,
            label: contact.label ?? '',
            value: contact.value,
        })),
    );
    let games = $state<Game[]>(
        (initial.draft?.games ?? []).map((game, index) => ({
            game_number: game.game_number,
            scrim_map_id: game.scrim_map_id,
            side:
                game.side === 'attack' || game.side === 'defend'
                    ? game.side
                    : index % 2 === 0
                      ? 'attack'
                      : 'defend',
        })),
    );
    let busy = $state(false);

    const availableTeams = $derived(
        builder.teams.filter((team) => team.division_id === divisionId),
    );
    const availableMaps = $derived(
        builder.maps.filter((map) => map.division_id === divisionId),
    );
    const action = $derived(
        builder.match
            ? builder.updateUrlTemplate.replace(/\/0$/, '/' + builder.match.id)
            : builder.storeUrl,
    );

    // WIB input stays local; only the server converts to UTC.
    const addMinutesWib = (value: string, minutes: number): string => {
        if (!/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/.test(value)) {
            return '';
        }

        const date = new SvelteDate(value + ':00+07:00');

        if (Number.isNaN(date.getTime())) {
            return '';
        }

        date.setTime(date.getTime() + minutes * 60_000);
        const parts = new Intl.DateTimeFormat('en-CA', {
            timeZone: 'Asia/Jakarta',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23',
        }).formatToParts(date);
        const get = (type: string) =>
            parts.find((part) => part.type === type)?.value ?? '';

        return `${get('year')}-${get('month')}-${get('day')}T${get('hour')}:${get('minute')}`;
    };

    const startGameAt = $derived(
        addMinutesWib(openRoomAt, builder.startIntervalMinutes),
    );

    const syncGames = (count: number) => {
        const next: Game[] = [];

        for (let index = 0; index < count; index++) {
            const previous = games[index];
            const sibling = games[index - 1];
            next.push({
                game_number: index + 1,
                scrim_map_id: previous?.scrim_map_id ?? null,
                side:
                    previous?.side ??
                    (sibling === undefined
                        ? 'attack'
                        : sibling.side === 'attack'
                          ? 'defend'
                          : 'attack'),
            });
        }

        games = next;
    };

    const channels = ['whatsapp', 'telegram', 'phone', 'email', 'other'];
    const maxContacts = 6;

    const addContact = () => {
        if (contacts.length >= maxContacts) {
            return;
        }

        contacts = [...contacts, { channel: 'whatsapp', label: '', value: '' }];
    };

    const removeContact = (index: number) => {
        contacts = contacts.filter((_, position) => position !== index);
    };

    const sideLabel = (side: string) =>
        side === 'defend' ? 'LX Defend' : 'LX Attack';

    const statusLabel = (value: string) =>
        ({
            BID: 'Bid',
            NEGOTIABLE: 'Negosiasi',
            PENDING: 'Pending',
            CONFIRMED: 'Confirmed',
        })[value] ?? value;

    let requestDialog = $state<HTMLDialogElement>();
    function dismiss() {
        if (!busy) {
            router.visit(scrimLink(backSection()), {
                replace: true,
                preserveScroll: true,
            });
        }
    }
    onMount(() => {
        requestDialog?.showModal();
    });
</script>

<svelte:head
    >{#if !builder.match}<title>Request Scrim · LX NEXUS</title
        >{/if}</svelte:head
>
{#snippet fields()}
    <Form
        {action}
        method="post"
        errorBag="scrim-builder"
        onStart={() => (busy = true)}
        onFinish={() => (busy = false)}
        class="grid min-w-0 gap-5 xl:grid-cols-[minmax(0,1fr)_300px] [&_*]:min-w-0 [&_input]:max-w-full [&_select]:max-w-full"
    >
        {#snippet children({ errors, processing })}
            {#if builder.match}
                <input type="hidden" name="_method" value="PUT" />
                <input
                    type="hidden"
                    name="version"
                    value={builder.match.version}
                />
            {/if}
            <input type="hidden" name="division_id" value={divisionId ?? ''} />
            <input type="hidden" name="status" value={status} />
            <input type="hidden" name="series_kind" value={seriesKind} />
            <input type="hidden" name="series_count" value={seriesCount} />

            <div class="space-y-5" data-workspace-enter>
                <section
                    class="lx-work-panel space-y-4 p-5"
                    aria-labelledby="builder-step-1"
                >
                    <h2 id="builder-step-1" class="text-lg font-semibold">
                        1 · Lawan, divisi, tim, status
                    </h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="grid gap-1">
                            <span class="text-sm">Divisi</span>
                            <select
                                class="rounded-md border bg-background p-2"
                                bind:value={divisionId}
                                onchange={() => (teamId = null)}
                            >
                                {#each builder.divisions as division (division.id)}
                                    <option value={division.id}
                                        >{division.name}</option
                                    >
                                {/each}
                            </select>
                        </label>
                        <label class="grid gap-1">
                            <span class="text-sm">Tim (opsional)</span>
                            <select
                                class="rounded-md border bg-background p-2"
                                bind:value={teamId}
                            >
                                <option value={null}>Tanpa tim</option>
                                {#each availableTeams as team (team.id)}
                                    <option value={team.id}>{team.name}</option>
                                {/each}
                            </select>
                        </label>
                        <label class="grid gap-1">
                            <span class="text-sm">Opponent</span>
                            <input
                                class="rounded-md border bg-background p-2"
                                name="opponent"
                                maxlength="120"
                                bind:value={opponent}
                            />
                        </label>
                        <label class="grid gap-1">
                            <span class="text-sm">Status</span>
                            <select
                                class="rounded-md border bg-background p-2"
                                bind:value={status}
                            >
                                {#each builder.statuses as option (option)}
                                    <option value={option}
                                        >{statusLabel(option)}</option
                                    >
                                {/each}
                            </select>
                        </label>
                    </div>
                </section>

                <section
                    class="lx-work-panel space-y-4 p-5"
                    aria-labelledby="builder-step-2"
                >
                    <h2 id="builder-step-2" class="text-lg font-semibold">
                        2 · Jadwal (WIB)
                    </h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="grid gap-1">
                            <span class="text-sm">Open Room</span>
                            <input
                                class="rounded-md border bg-background p-2"
                                type="datetime-local"
                                name="open_room_at"
                                bind:value={openRoomAt}
                            />
                        </label>
                        <label class="grid gap-1">
                            <span class="text-sm">Selesai</span>
                            <input
                                class="rounded-md border bg-background p-2"
                                type="datetime-local"
                                name="ends_at"
                                bind:value={endsAt}
                            />
                        </label>
                    </div>
                    <div class="rounded-md border p-3">
                        <span class="text-sm text-muted-foreground"
                            >Start Game (Open Room +{builder.startIntervalMinutes}
                            menit)</span
                        >
                        <p class="font-medium" data-start-game>
                            {startGameAt || '—'}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            Waktu WIB. Setelah terjadwal, pengurus dapat
                            mengubah Start Game di Kalender dengan alasan.
                        </p>
                    </div>
                </section>

                <section
                    class="lx-work-panel space-y-4 p-5"
                    aria-labelledby="builder-step-3"
                >
                    <h2 id="builder-step-3" class="text-lg font-semibold">
                        3 · Series, map, rotasi game
                    </h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="grid gap-1">
                            <span class="text-sm">Jenis series</span>
                            <select
                                class="rounded-md border bg-background p-2"
                                bind:value={seriesKind}
                            >
                                {#each builder.series as option (option)}
                                    <option value={option}>
                                        {option === 'fixed'
                                            ? 'Fixed (semua game dimainkan)'
                                            : 'Best-of (ganjil, mayoritas)'}
                                    </option>
                                {/each}
                            </select>
                        </label>
                        <label class="grid gap-1">
                            <span class="text-sm">Jumlah game</span>
                            <input
                                class="rounded-md border bg-background p-2"
                                type="number"
                                min="1"
                                max="9"
                                step={seriesKind === 'bo' ? 2 : 1}
                                bind:value={seriesCount}
                                onchange={() =>
                                    syncGames(
                                        Math.max(
                                            1,
                                            Math.min(9, Number(seriesCount)),
                                        ),
                                    )}
                            />
                        </label>
                    </div>
                    {#if availableMaps.length === 0}
                        <p
                            class="rounded-md border border-dashed p-3 text-sm text-muted-foreground"
                            data-state="no-maps"
                        >
                            Pool map divisi ini belum tersedia. Pilihan map
                            dinonaktifkan sampai katalog map diaktifkan; game
                            tetap dapat disimpan tanpa map.
                        </p>
                    {/if}
                    {#if games.length > 0}
                        <ul class="space-y-2" aria-label="Rencana game">
                            {#each games as game, index (index)}
                                <li
                                    class="grid gap-2 rounded-md border p-3 sm:grid-cols-3"
                                >
                                    <span class="text-sm"
                                        >Game {game.game_number} · {sideLabel(
                                            game.side,
                                        )}</span
                                    >
                                    <label class="grid gap-1 text-sm">
                                        Map
                                        <select
                                            class="rounded-md border bg-background p-2"
                                            name={`games[${index}][scrim_map_id]`}
                                            bind:value={game.scrim_map_id}
                                            disabled={availableMaps.length ===
                                                0}
                                        >
                                            <option value={null}
                                                >Belum dipilih</option
                                            >
                                            {#each availableMaps as map (map.id)}
                                                <option value={map.id}
                                                    >{map.name}</option
                                                >
                                            {/each}
                                        </select>
                                    </label>
                                    <label class="grid gap-1 text-sm">
                                        Sisi LX
                                        <select
                                            class="rounded-md border bg-background p-2"
                                            name={`games[${index}][side]`}
                                            bind:value={game.side}
                                        >
                                            <option value="attack"
                                                >LX Attack</option
                                            >
                                            <option value="defend"
                                                >LX Defend</option
                                            >
                                        </select>
                                    </label>
                                    <input
                                        type="hidden"
                                        name={`games[${index}][game_number]`}
                                        value={game.game_number}
                                    />
                                </li>
                            {/each}
                        </ul>
                        <p class="text-xs text-muted-foreground">
                            Sisi LX disimpan per game. Pasangan map dan
                            pembalikan sisi tetap mengikuti pool divisi; Start
                            Game masih diturunkan dari Open Room.
                        </p>
                    {/if}
                </section>

                <section
                    class="lx-work-panel space-y-3 p-5"
                    aria-labelledby="builder-step-4"
                    data-state="contacts-ready"
                >
                    <h2 id="builder-step-4" class="text-lg font-semibold">
                        4 · Kontak & catatan privat
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        Management-private: tersimpan terenkripsi, tidak masuk
                        audit log, tidak tampil di papan negosiasi maupun
                        kalender member, dan tidak dikirim ke Discord.
                    </p>
                    {#if contacts.length > 0}
                        <ul class="space-y-2" aria-label="Kontak privat">
                            {#each contacts as contact, index (index)}
                                <li
                                    class="grid gap-2 rounded-md border p-3 md:grid-cols-[120px_140px_minmax(0,1fr)_auto]"
                                >
                                    <label class="grid gap-1 text-sm">
                                        Kanal
                                        <select
                                            class="rounded-md border bg-background p-2"
                                            name={`contacts[${index}][channel]`}
                                            bind:value={contact.channel}
                                        >
                                            {#each channels as channel (channel)}
                                                <option value={channel}
                                                    >{channel}</option
                                                >
                                            {/each}
                                        </select>
                                    </label>
                                    <label class="grid gap-1 text-sm">
                                        Label
                                        <input
                                            class="rounded-md border bg-background p-2"
                                            maxlength="80"
                                            name={`contacts[${index}][label]`}
                                            bind:value={contact.label}
                                        />
                                    </label>
                                    <label class="grid gap-1 text-sm">
                                        Kontak
                                        <input
                                            class="rounded-md border bg-background p-2"
                                            maxlength="120"
                                            autocomplete="off"
                                            name={`contacts[${index}][value]`}
                                            bind:value={contact.value}
                                        />
                                    </label>
                                    <button
                                        type="button"
                                        class="self-end rounded-md border px-3 py-2 text-sm"
                                        onclick={() => removeContact(index)}
                                        >Hapus</button
                                    >
                                </li>
                            {/each}
                        </ul>
                    {/if}
                    <div class="flex flex-wrap items-center gap-3">
                        <button
                            type="button"
                            class="rounded-md border px-3 py-2 text-sm disabled:opacity-50"
                            onclick={addContact}
                            disabled={contacts.length >= maxContacts}
                            >Tambah kontak</button
                        >
                        <span class="text-xs text-muted-foreground"
                            >{contacts.length}/{maxContacts} kontak privat.</span
                        >
                    </div>
                    <label class="grid gap-1 text-sm">
                        Catatan negosiasi
                        <textarea
                            class="min-h-24 rounded-md border bg-background p-2"
                            maxlength="2000"
                            name="negotiation_notes"
                            bind:value={notes}
                        ></textarea>
                    </label>
                </section>

                <section
                    class="lx-work-panel space-y-3 p-5"
                    aria-labelledby="builder-step-5"
                >
                    <h2 id="builder-step-5" class="text-lg font-semibold">
                        5 · Review & simpan
                    </h2>
                    {#if Object.keys(errors).length > 0}
                        <ul
                            class="rounded-md border border-destructive p-3 text-sm text-destructive"
                            role="alert"
                            data-state="errors"
                        >
                            {#each Object.entries(errors) as [field, message] (field)}
                                <li>{field}: {message}</li>
                            {/each}
                        </ul>
                    {/if}
                    <div class="flex flex-wrap items-center gap-3">
                        <button
                            type="submit"
                            class="motion-safe:active:scale-[0.97] rounded-md border border-primary bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                            disabled={processing || busy || divisionId === null}
                        >
                            {['PENDING', 'CONFIRMED'].includes(status)
                                ? 'Simpan dan tinjau jadwal'
                                : 'Simpan'}
                        </button>
                        <a
                            href={scrimLink(backSection())}
                            class="text-sm underline underline-offset-2"
                            >Batal</a
                        >
                        <span class="text-xs text-muted-foreground"
                            >Satu permintaan eksplisit; tanpa auto-send Discord.</span
                        >
                    </div>
                </section>
            </div>

            <aside
                class="lx-work-panel h-fit space-y-3 p-5"
                aria-label="Ringkasan scrim"
                data-review
            >
                <h2 class="text-lg font-semibold">Ringkasan</h2>
                <dl class="space-y-2 text-sm">
                    <div>
                        <dt class="text-muted-foreground">Lawan</dt>
                        <dd>{opponent || 'Opponent'}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Divisi</dt>
                        <dd>
                            {builder.divisions.find((d) => d.id === divisionId)
                                ?.name ?? '—'}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Status</dt>
                        <dd>{statusLabel(status)}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Open Room</dt>
                        <dd>{openRoomAt || 'Belum dijadwalkan'}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Start Game</dt>
                        <dd>{startGameAt || '—'}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Series</dt>
                        <dd>
                            {seriesKind === 'fixed' ? 'Fixed' : 'Best-of'} · {seriesCount}
                            game
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Kontak privat</dt>
                        <dd>{contacts.length} kontak · {games.length} game</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Versi</dt>
                        <dd>{builder.match?.version ?? 1}</dd>
                    </div>
                </dl>
                <p class="text-xs text-muted-foreground">
                    Scrim tersimpan belum masuk kalender. Jadwal ditetapkan
                    lewat kalender LX setelah status memungkinkan.
                </p>
            </aside>
        {/snippet}
    </Form>
{/snippet}
{#if builder.match}
    <Workspace
        title={builder.match ? 'Ubah Scrim' : 'Buat Scrim'}
        description="Susun bid, negosiasi, dan rencana series. Menyimpan di sini tidak membuat agenda kalender dan tidak mengirim notifikasi."
        eyebrow="LX / SCRIM CENTER"
        backHref={scrimLink(backSection())}
        backLabel="Kembali ke Scrim Center"
    >
        <ScrimAdminTabs active="builder" />
        {@render fields()}
    </Workspace>
{:else}
    <dialog
        bind:this={requestDialog}
        aria-labelledby="request-title"
        aria-describedby="request-hint"
        oncancel={(event) => {
            event.preventDefault();
            dismiss();
        }}
        class="m-auto max-h-[94dvh] w-[min(72rem,96vw)] max-w-[96vw] overflow-y-auto overscroll-contain rounded-xl border border-[var(--nexus-border)] bg-[var(--nexus-panel)] text-[var(--nexus-text)] shadow-2xl backdrop:bg-slate-950/75 backdrop:backdrop-blur-sm"
    >
        <header
            class="sticky top-0 z-10 flex flex-wrap items-center justify-between gap-2 border-b border-[var(--nexus-border)] bg-[var(--nexus-panel)] px-4 py-2 sm:px-6"
        >
            <div>
                <p
                    class="font-mono text-xs tracking-widest text-[var(--nexus-cyan)]"
                >
                    SCRIM CENTER · WIB
                </p>
                <h1 id="request-title" class="text-xl font-bold">
                    Request Scrim
                </h1>
            </div>
            <button
                type="button"
                class="min-h-11 rounded-lg border border-[var(--nexus-border)] px-4 hover:border-[var(--nexus-gold)]"
                disabled={busy}
                onclick={dismiss}>Batal</button
            >
        </header>
        <div class="space-y-4 p-4 wrap-anywhere sm:p-6">
            <p id="request-hint" class="text-sm text-[var(--nexus-text-muted)]">
                Pilih divisi dan isi detail lawan. Menyimpan permintaan tidak
                membuat agenda kalender atau mengirim notifikasi.
            </p>
            {@render fields()}
        </div>
    </dialog>
{/if}

<style>
    :global(body:has(dialog[aria-labelledby='request-title'][open])) {
        overflow: hidden;
    }
</style>
