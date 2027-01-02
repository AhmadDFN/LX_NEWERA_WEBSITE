<script module lang="ts">
    type Division = { id: number; slug: string; name: string };
    type Team = { id: number; division_id: number; name: string };
    type MapOption = {
        photo: string | null;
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
        scheduled: boolean;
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
    export type BuilderProps = {
        startIntervalMinutes: number;
        divisions: Division[];
        teams: Team[];
        maps: MapOption[];
        statuses: string[];
        series: string[];
        match: MatchDraft | null;
        storeUrl: string;
        updateUrlTemplate: string;
    };
</script>

<script lang="ts">
    import { Form, page } from '@inertiajs/svelte';
    import { untrack } from 'svelte';
    import { SvelteDate } from 'svelte/reactivity';
    import { statusLabels } from '@/components/nexus/StatusChip.svelte';
    import MapPicker from './MapPicker.svelte';

    let {
        builder,
        editable = true,
        saved,
    }: {
        builder: BuilderProps;
        editable?: boolean;
        saved: () => void;
    } = $props();

    const initial = untrack(() => ({
        draft: builder.match,
        firstDivisionId:
            builder.divisions.find(
                (d) =>
                    d.slug ===
                    new URLSearchParams(page.url.split('?')[1]).get('division'),
            )?.id ??
            builder.divisions[0]?.id ??
            null,
    }));

    let divisionId = $state<number | null>(
        initial.draft?.division_id ?? initial.firstDivisionId,
    );
    let teamId = $state<number | null>(initial.draft?.team_id ?? null);
    let opponent = $state(initial.draft?.opponent ?? '');
    let status = $state(
        ['BID', 'NEGOTIABLE'].includes(initial.draft?.status ?? '')
            ? 'BOOKING'
            : (initial.draft?.status ?? 'PENDING'),
    );
    const selectedDay = untrack(() =>
        new URLSearchParams(page.url.split('?')[1]).get('date'),
    );
    let openRoomAt = $state(
        initial.draft?.open_room_at ??
            (selectedDay ? selectedDay + 'T20:00' : ''),
    );
    let endsAt = $state(
        initial.draft?.ends_at ?? (selectedDay ? selectedDay + 'T22:00' : ''),
    );
    let seriesKind = $state<'fixed' | 'bo'>(
        initial.draft?.series_kind === 'bo' ? 'bo' : 'fixed',
    );
    let seriesCount = $state(
        initial.draft?.series_count ?? initial.draft?.games.length ?? 2,
    );
    let notes = $state(initial.draft?.negotiation_notes ?? '');
    const zenaf = $derived(
        builder.divisions.find((d) => d.id === divisionId)?.slug ===
            'operation',
    );
    const statusOptions = $derived(
        builder.statuses.includes(status)
            ? builder.statuses.slice(
                  Math.max(
                      0,
                      builder.statuses.indexOf(initial.draft?.status ?? ''),
                  ),
              )
            : [status],
    );
    const requiredPics = ['PIC LX', 'PIC Lawan'];
    const existingContacts = initial.draft?.contacts ?? [];
    let contacts = $state<Contact[]>([
        ...requiredPics.map((label) => {
            const pic = existingContacts.find(
                (contact) => contact.label === label,
            );

            return {
                label,
                channel: pic?.channel ?? 'other',
                value: pic?.value ?? '',
            };
        }),
        ...existingContacts
            .filter(
                (contact, index) =>
                    !requiredPics.includes(contact.label ?? '') ||
                    existingContacts.findIndex(
                        (item) => item.label === contact.label,
                    ) !== index,
            )
            .map((contact) => ({ ...contact, label: contact.label ?? '' })),
    ]);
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
            const sibling = next[index - 1];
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

    const gameCount = () => Math.max(1, Math.min(9, Number(seriesCount) || 1));
</script>

{#snippet field(label: string)}<span class="nx-label mb-1 block">{label}</span
    >{/snippet}

<Form
    {action}
    method="post"
    errorBag="scrim-builder"
    onStart={() => (busy = true)}
    onFinish={() => (busy = false)}
    onSuccess={() => saved()}
    class="min-w-0"
>
    {#snippet children({ errors, processing })}
        {#if builder.match}
            <input type="hidden" name="_method" value="PUT" />
            <input
                type="hidden"
                name="version"
                value={initial.draft?.version}
            />
        {/if}
        <input type="hidden" name="division_id" value={divisionId ?? ''} />
        <input type="hidden" name="team_id" value={teamId ?? ''} />
        <input type="hidden" name="status" value={status} />
        <input type="hidden" name="series_kind" value={seriesKind} />
        <input type="hidden" name="series_count" value={seriesCount} />

        <fieldset disabled={!editable} class="min-w-0 space-y-6">
            <legend class="sr-only">Kesepakatan match</legend>
            <div class="grid min-w-0 gap-4 sm:grid-cols-2">
                <label class="min-w-0"
                    >{@render field(zenaf ? 'Lawan (opsional)' : 'Lawan')}<input
                        class="nx-field"
                        name="opponent"
                        required={!zenaf}
                        maxlength="120"
                        bind:value={opponent}
                    /></label
                >
                <label class="min-w-0"
                    >{@render field('Status')}<select
                        class="nx-field"
                        bind:value={status}
                    >
                        {#each statusOptions as option (option)}
                            <option value={option}
                                >{statusLabels[option] ?? option}</option
                            >
                        {/each}
                    </select></label
                >
                <label class="min-w-0"
                    >{@render field('Divisi')}<select
                        class="nx-field"
                        disabled={initial.draft?.scheduled}
                        bind:value={divisionId}
                        onchange={() => {
                            teamId = null;
                            games = games.map((game) => ({
                                ...game,
                                scrim_map_id: null,
                            }));
                        }}
                    >
                        {#each builder.divisions as division (division.id)}
                            <option value={division.id}>{division.name}</option>
                        {/each}
                    </select></label
                >
                {#if !zenaf}
                    <label class="min-w-0"
                        >{@render field('Tim LX (opsional)')}<select
                            class="nx-field"
                            disabled={initial.draft?.scheduled}
                            bind:value={teamId}
                        >
                            <option value={null}>Tanpa tim</option>
                            {#each availableTeams as team (team.id)}
                                <option value={team.id}>{team.name}</option>
                            {/each}
                        </select></label
                    >
                    <label class="min-w-0"
                        >{@render field('Format seri')}<select
                            class="nx-field"
                            bind:value={seriesKind}
                        >
                            {#each builder.series as option (option)}
                                <option value={option}
                                    >{option === 'fixed'
                                        ? 'Fixed (semua gim dimainkan)'
                                        : 'Best-of (ganjil, mayoritas)'}</option
                                >
                            {/each}
                        </select></label
                    >
                    <label class="min-w-0"
                        >{@render field('Jumlah gim')}<input
                            class="nx-field"
                            type="number"
                            min="1"
                            max="9"
                            step={seriesKind === 'bo' ? 2 : 1}
                            bind:value={seriesCount}
                            onchange={() => {
                                if (games.length) {
                                    syncGames(gameCount());
                                }
                            }}
                        /></label
                    >
                {:else}<p class="text-sm">
                        OPS Zenaf · 6 tim per room. Isi jumlah gim (BO) di Hasil
                        setelah room selesai.
                    </p>{/if}
            </div>

            {#if !zenaf}<section
                    class="min-w-0 space-y-3 border-t border-[var(--nx-hairline)] pt-5"
                    aria-labelledby="agreement-maps"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <h3 id="agreement-maps" class="font-semibold">
                            Map & sisi per gim
                        </h3>
                        {#if editable && !games.length}
                            <button
                                type="button"
                                class="nx-btn"
                                onclick={() => syncGames(gameCount())}
                                >Atur per gim</button
                            >
                        {/if}
                    </div>
                    {#if availableMaps.length}
                        <MapPicker
                            maps={availableMaps}
                            warfare={builder.divisions.find(
                                (d) => d.id === divisionId,
                            )?.slug === 'warfare'}
                            {games}
                            choose={(index, id) =>
                                (games[index].scrim_map_id = id)}
                        />
                    {/if}
                    {#if availableMaps.length === 0}
                        <p
                            class="text-sm text-[var(--nexus-text-muted)]"
                            data-state="no-maps"
                        >
                            Pool map divisi ini belum tersedia. Match tetap
                            dapat disimpan tanpa map.
                        </p>
                    {/if}
                    {#if games.length > 0}
                        <ul class="space-y-2" aria-label="Rencana gim">
                            {#each games as game, index (index)}
                                <li
                                    class="nx-raised grid gap-3 p-3 sm:grid-cols-[5rem_1fr_1fr] sm:items-end"
                                >
                                    <span class="nx-data font-bold sm:pb-2.5"
                                        >GIM {game.game_number}</span
                                    >
                                    <label class="min-w-0"
                                        >{@render field('Map')}<select
                                            class="nx-field"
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
                                        </select></label
                                    >
                                    <label class="min-w-0"
                                        >{@render field('Sisi LX')}<select
                                            class="nx-field"
                                            name={`games[${index}][side]`}
                                            bind:value={game.side}
                                        >
                                            <option value="attack"
                                                >LX Attack</option
                                            >
                                            <option value="defend"
                                                >LX Defend</option
                                            >
                                        </select></label
                                    >
                                    <input
                                        type="hidden"
                                        name={`games[${index}][game_number]`}
                                        value={game.game_number}
                                    />
                                </li>
                            {/each}
                        </ul>
                    {/if}
                </section>{/if}

            <section
                class="min-w-0 space-y-3 border-t border-[var(--nx-hairline)] pt-5"
                aria-labelledby="agreement-time"
            >
                <h3 id="agreement-time" class="font-semibold">Jadwal (WIB)</h3>
                <div class="grid min-w-0 gap-4 sm:grid-cols-3">
                    <label class="min-w-0"
                        >{@render field(zenaf ? 'Mulai' : 'Open Room')}<input
                            class="nx-field"
                            type="datetime-local"
                            required
                            name="open_room_at"
                            bind:value={openRoomAt}
                        /></label
                    >
                    <label class="min-w-0"
                        >{@render field('Selesai')}<input
                            class="nx-field"
                            type="datetime-local"
                            required
                            name="ends_at"
                            bind:value={endsAt}
                        /></label
                    >
                    {#if !zenaf}
                        <div class="min-w-0">
                            {@render field(
                                `Start Game (+${builder.startIntervalMinutes} menit)`,
                            )}
                            <p class="nx-data py-2.5" data-start-game>
                                {startGameAt.replace('T', ' ') || '—'}
                            </p>
                        </div>{/if}
                </div>
            </section>

            <section
                class="min-w-0 space-y-3 border-t border-[var(--nx-hairline)] pt-5"
                aria-labelledby="agreement-private"
            >
                <div>
                    <h3 id="agreement-private" class="font-semibold">
                        Kontak PIC & catatan
                    </h3>
                    <p class="text-sm text-[var(--nexus-text-muted)]">
                        PIC adalah kontak koordinasi. Semua pengurus bisa
                        memperbarui scrim ini. Kontak dan catatan disimpan
                        terenkripsi dan hanya terlihat oleh pengurus.
                    </p>
                </div>
                {#if contacts.length > 0}
                    <ul class="space-y-2" aria-label="Kontak privat">
                        {#each zenaf ? contacts.slice(0, 1) : contacts as contact, index (index)}
                            <li
                                class={[
                                    'nx-raised grid gap-3 p-3 md:items-end',
                                    index < 2
                                        ? 'md:grid-cols-[9rem_minmax(0,1fr)]'
                                        : 'md:grid-cols-[9rem_10rem_minmax(0,1fr)_auto]',
                                ]}
                            >
                                <label class="min-w-0"
                                    >{@render field('Kanal')}<select
                                        class="nx-field"
                                        name={`contacts[${index}][channel]`}
                                        bind:value={contact.channel}
                                    >
                                        {#each channels as channel (channel)}
                                            <option value={channel}
                                                >{channel}</option
                                            >
                                        {/each}
                                    </select></label
                                >
                                {#if index < 2}
                                    <input
                                        type="hidden"
                                        name={`contacts[${index}][label]`}
                                        value={contact.label}
                                    />
                                {:else}
                                    <label class="min-w-0"
                                        >{@render field('Label')}<input
                                            class="nx-field"
                                            maxlength="80"
                                            name={`contacts[${index}][label]`}
                                            bind:value={contact.label}
                                        /></label
                                    >
                                {/if}
                                <label class="min-w-0"
                                    >{@render field(
                                        index < 2 ? contact.label : 'Kontak',
                                    )}<input
                                        class="nx-field"
                                        maxlength="120"
                                        autocomplete="off"
                                        required
                                        name={`contacts[${index}][value]`}
                                        bind:value={contact.value}
                                    /></label
                                >
                                {#if editable && index >= 2}<button
                                        type="button"
                                        class="nx-btn"
                                        onclick={() => removeContact(index)}
                                        >Hapus<span class="sr-only">
                                            kontak {index + 1}</span
                                        ></button
                                    >{/if}
                            </li>
                        {/each}
                    </ul>
                {/if}
                {#if editable && !zenaf}
                    <button
                        type="button"
                        class="nx-btn"
                        onclick={addContact}
                        disabled={contacts.length >= maxContacts}
                        >Tambah kontak ({contacts.length}/{maxContacts})</button
                    >
                {/if}
                <label class="block min-w-0"
                    >{@render field('Catatan privat')}<textarea
                        class="nx-field min-h-24"
                        maxlength="2000"
                        name="negotiation_notes"
                        bind:value={notes}
                    ></textarea></label
                >
            </section>

            {#if Object.keys(errors).length > 0}
                <ul
                    class="rounded-lg border border-[var(--nexus-red)] p-3 text-sm text-[var(--nexus-red)]"
                    role="alert"
                    data-state="errors"
                >
                    {#each Object.entries(errors) as [name, message] (name)}
                        <li>{message}</li>
                    {/each}
                </ul>
            {/if}
            {#if editable}
                <div
                    class="flex justify-end border-t border-[var(--nx-hairline)] pt-4"
                >
                    <button
                        type="submit"
                        class="nx-btn nx-btn-cyan"
                        disabled={processing || busy || divisionId === null}
                    >
                        {builder.match
                            ? 'Simpan perubahan'
                            : status === 'BOOKING'
                              ? 'Simpan booking'
                              : status === 'PENDING'
                                ? 'Ajukan Scrim'
                                : 'Simpan jadwal'}
                    </button>
                </div>
            {/if}
        </fieldset>
    {/snippet}
</Form>
