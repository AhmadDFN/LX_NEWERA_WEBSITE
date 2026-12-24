<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import { untrack } from 'svelte';
    import { SvelteDate } from 'svelte/reactivity';
    import Workspace from '@/components/dashboard/Workspace.svelte';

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
        side: string;
    };
    type MatchDraft = {
        id: number;
        version: number;
        status: string;
        division_id: number;
        team_id: number | null;
        opponent: string | null;
        open_room_at: string | null;
        ends_at: string | null;
        games: { game_number: number; scrim_map_id: number | null }[];
    };
    type BuilderProps = {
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
        firstDivisionId: builder.divisions[0]?.id ?? null,
    }));

    let divisionId = $state<number | null>(
        initial.draft?.division_id ?? initial.firstDivisionId,
    );
    let teamId = $state<number | null>(initial.draft?.team_id ?? null);
    let opponent = $state(initial.draft?.opponent ?? '');
    let status = $state(initial.draft?.status ?? 'BID');
    let openRoomAt = $state(initial.draft?.open_room_at ?? '');
    let endsAt = $state(initial.draft?.ends_at ?? '');
    let seriesKind = $state<'fixed' | 'bo'>('fixed');
    let seriesCount = $state(initial.draft?.games.length || 2);
    let games = $state<Game[]>(
        (initial.draft?.games ?? []).map((game, index) => ({
            ...game,
            side: index % 2 === 0 ? 'LX Attack' : 'LX Defend',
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
            hour12: false,
        }).formatToParts(date);
        const get = (type: string) =>
            parts.find((part) => part.type === type)?.value ?? '';

        return `${get('year')}-${get('month')}-${get('day')}T${get('hour')}:${get('minute')}`;
    };

    const startGameAt = $derived(addMinutesWib(openRoomAt, 15));

    const syncGames = (count: number) => {
        const next: Game[] = [];

        for (let index = 0; index < count; index++) {
            const previous = games[index];
            next.push({
                game_number: index + 1,
                scrim_map_id: previous?.scrim_map_id ?? null,
                side: index % 2 === 0 ? 'LX Attack' : 'LX Defend',
            });
        }

        games = next;
    };

    const statusLabel = (value: string) =>
        ({
            BID: 'Bid',
            NEGOTIABLE: 'Negosiasi',
            PENDING: 'Pending',
            CONFIRMED: 'Confirmed',
        })[value] ?? value;
</script>

<Workspace
    title="SCRIM BUILDER"
    description="Susun bid, negosiasi, dan rencana series. Menyimpan di sini tidak membuat agenda kalender dan tidak mengirim notifikasi."
    eyebrow="LX / SCRIM CENTER"
    backHref={builder.boardUrl}
>
    <Form
        {action}
        method="post"
        errorBag="scrim-builder"
        onStart={() => (busy = true)}
        onFinish={() => (busy = false)}
        class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_320px]"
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
                            >Start Game (Open Room +15 menit)</span
                        >
                        <p class="font-medium" data-start-game>
                            {startGameAt || '—'}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            Read-only, termasuk lewat tengah malam. Override
                            belum tersedia.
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
                                        >Game {game.game_number} · {game.side}</span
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
                                    <input
                                        type="hidden"
                                        name={`games[${index}][game_number]`}
                                        value={game.game_number}
                                    />
                                </li>
                            {/each}
                        </ul>
                        <p class="text-xs text-muted-foreground">
                            Label sisi hanya tampilan (DEMO); belum disimpan
                            sampai subfase results disetujui.
                        </p>
                    {/if}
                </section>

                <section
                    class="lx-work-panel space-y-3 p-5"
                    aria-labelledby="builder-step-4"
                >
                    <h2 id="builder-step-4" class="text-lg font-semibold">
                        4 · Kontak & catatan privat
                    </h2>
                    <p
                        class="text-sm text-muted-foreground"
                        data-state="contacts-unavailable"
                    >
                        Belum tersedia: kolom kontak PIC/notes bersifat
                        management-private dan membutuhkan subfase lanjutan.
                        Tidak ada nilai yang dikirim atau disimpan.
                    </p>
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
                            class="rounded-md border border-primary bg-primary px-4 py-2 text-sm font-medium text-primary-foreground disabled:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                            disabled={processing || busy || divisionId === null}
                        >
                            Simpan
                        </button>
                        <a
                            href={builder.boardUrl}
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
</Workspace>
