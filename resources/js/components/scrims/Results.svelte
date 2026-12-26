<script lang="ts">
    import { onMount } from 'svelte';
    type Game = {
        game_number: number;
        status: string;
        winner?: string;
        placement?: number;
        points?: number;
        lx_rounds?: number;
        opponent_rounds?: number;
    };
    type Revision = {
        version: number;
        created_at: string;
        finalized_at: string | null;
        reason: string | null;
        games: Game[];
    };
    type Result = {
        finalized: boolean;
        status: string;
        version: number;
        mode: string;
        series_kind: string | null;
        games: Game[];
        record: { wins: number; losses: number; points: number };
    };
    let {
        matchId,
        changed,
    }: { matchId: number; changed: (status: string) => void } = $props();
    let data = $state<Result>();
    let busy = $state(false);
    let note = $state('');
    let played = $state(1);
    let reason = $state('');
    let dirty = $state(false);
    let history = $state<{ page: number; last: number; data: Revision[] }>();
    async function load(save = false, finalize = false, historyPage = 0) {
        if (busy) {
            return;
        }

        if (
            finalize &&
            (dirty ||
                !window.confirm(
                    'Finalisasi hasil tersimpan untuk statistik anggota? Media tidak ikut dipublikasikan.',
                ))
        ) {
            return;
        }

        if (
            !save &&
            !historyPage &&
            dirty &&
            !window.confirm('Buang perubahan hasil yang belum disimpan?')
        ) {
            return;
        }

        busy = true;
        note = '';

        try {
            const csrf = document.cookie
                .split('; ')
                .find((x) => x.startsWith('XSRF-TOKEN='))
                ?.slice(11);
            const games = data?.games
                .slice(0, played)
                .map(
                    ({
                        game_number,
                        winner,
                        lx_rounds,
                        opponent_rounds,
                        placement,
                        points,
                    }) =>
                        data?.mode === 'warfare'
                            ? { game_number, winner }
                            : data?.mode === 'operation'
                              ? { game_number, placement, points }
                              : { game_number, lx_rounds, opponent_rounds },
                );
            const suffix = historyPage
                ? `/history?page=${historyPage}`
                : finalize
                  ? '/finalize'
                  : '';
            const res = await fetch(
                `/management/scrims/${matchId}/results${suffix}`,
                {
                    method: finalize ? 'POST' : save ? 'PUT' : 'GET',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-XSRF-TOKEN': decodeURIComponent(csrf ?? ''),
                    },
                    body: finalize
                        ? JSON.stringify({ version: data?.version })
                        : save
                          ? JSON.stringify({
                                version: data?.version,
                                games,
                                reason,
                            })
                          : undefined,
                    cache: 'no-store',
                    redirect: 'error',
                },
            );

            if (res.status === 409) {
                note = 'Hasil sudah berubah. Muat ulang sebelum menyunting.';

                return;
            }

            if (!res.ok) {
                note =
                    res.status === 422
                        ? (await res.json()).message
                        : 'Hasil tidak tersedia. Periksa akses Anda.';

                return;
            }

            if (historyPage) {
                history = await res.json();

                return;
            }

            const result: Result = await res.json();
            data = result;
            history = undefined;
            dirty = false;
            reason = '';
            changed(result.status);
            played = Math.max(
                1,
                result.games.filter((g) => g.status === 'completed').length,
            );

            if (save || finalize) {
                note = finalize
                    ? 'Hasil difinalisasi.'
                    : 'Hasil tersimpan. Belum difinalisasi.';
            }
        } catch {
            note = 'Tidak dapat mengakses hasil. Periksa koneksi dan sesi.';
        } finally {
            busy = false;
        }
    }
    onMount(() => {
        void load();
    });
</script>

<section class="space-y-3 rounded-lg border p-4">
    <div class="flex flex-wrap justify-between gap-2">
        <h3 class="font-semibold">Hasil pertandingan</h3>
        <button
            type="button"
            disabled={busy}
            onclick={() => load()}
            class="underline motion-safe:active:scale-[0.98]">Muat ulang</button
        >
    </div>
    {#if data}
        {#if !['CONFIRMED', 'LIVE', 'COMPLETED'].includes(data.status)}<p>
                Hasil hanya tersedia untuk pertandingan terkonfirmasi, berjalan,
                atau selesai.
            </p>
        {:else if !data.series_kind || (data.mode === 'operation' && data.series_kind !== 'fixed')}<p
            >
                Atur format seri di builder terlebih dahulu. Operation
                memerlukan seri tetap.
            </p>
        {:else}
            <p>
                {data.mode === 'operation'
                    ? `${data.record.points} poin`
                    : `LX ${data.record.wins} – ${data.record.losses} Lawan`}
            </p>
            <form
                class="space-y-3"
                oninput={() => (dirty = true)}
                onchange={() => (dirty = true)}
                onsubmit={(event) => {
                    event.preventDefault();
                    void load(true);
                }}
            >
                <label
                    >Jumlah gim yang dimainkan <select
                        class="rounded border bg-background p-2"
                        bind:value={played}
                        >{#each data.games as g (g.game_number)}<option
                                value={g.game_number}>{g.game_number}</option
                            >{/each}</select
                    ></label
                >
                {#each data.games as g, i (g.game_number)}
                    {#if i < played}
                        <fieldset
                            class="grid min-w-0 grid-cols-2 gap-2"
                            disabled={busy}
                        >
                            <legend class="py-2 font-medium"
                                >Gim {g.game_number}</legend
                            >
                            {#if data.mode === 'warfare'}<label
                                    class="col-span-2"
                                    >Pemenang<select
                                        class="block w-full rounded border bg-background p-2"
                                        required
                                        bind:value={g.winner}
                                        ><option value={undefined} disabled
                                            >Pilih pemenang</option
                                        ><option value="lx">LX</option><option
                                            value="opponent">Lawan</option
                                        ></select
                                    ></label
                                >
                            {:else if data.mode === 'operation'}<label
                                    >Peringkat<input
                                        type="number"
                                        min="1"
                                        max="999"
                                        required
                                        bind:value={g.placement}
                                    /></label
                                ><label
                                    >Poin<input
                                        type="number"
                                        min="0"
                                        max="99999"
                                        required
                                        bind:value={g.points}
                                    /></label
                                >
                            {:else}<label
                                    >Ronde LX<input
                                        type="number"
                                        min="0"
                                        max="99999"
                                        required
                                        bind:value={g.lx_rounds}
                                    /></label
                                ><label
                                    >Ronde lawan<input
                                        type="number"
                                        min="0"
                                        max="99999"
                                        required
                                        bind:value={g.opponent_rounds}
                                    /></label
                                >{/if}
                        </fieldset>{/if}{/each}
                {#if data.status === 'COMPLETED'}
                    <label
                        >Alasan koreksi<input
                            required
                            maxlength="500"
                            disabled={busy}
                            bind:value={reason}
                        /></label
                    >
                {/if}
                <button
                    disabled={busy}
                    class="rounded bg-primary px-4 py-3 text-primary-foreground motion-safe:active:scale-[0.98]"
                    >{data.status === 'COMPLETED'
                        ? 'Simpan koreksi'
                        : 'Simpan hasil'}</button
                >
            </form>
            {#if data.status === 'COMPLETED'}
                {#if data.finalized}
                    <p>
                        Hasil sudah final. Simpan dan finalisasi ulang untuk
                        mengganti hasil di statistik.
                    </p>
                {:else}
                    <p>
                        Belum final. Statistik tetap menggunakan hasil final
                        terakhir, jika ada.
                    </p>
                    <button
                        type="button"
                        disabled={busy || dirty}
                        class="rounded border p-3 motion-safe:active:scale-[0.98] disabled:opacity-60"
                        onclick={() => load(false, true)}
                    >
                        {dirty
                            ? 'Simpan koreksi sebelum finalisasi'
                            : 'Finalisasi hasil tersimpan'}
                    </button>
                {/if}
            {/if}
            <button
                type="button"
                disabled={busy}
                class="block underline motion-safe:active:scale-[0.98]"
                onclick={() => load(false, false, 1)}>Riwayat revisi</button
            >
            {#if history}
                <ol class="space-y-3 text-sm wrap-anywhere">
                    {#each history.data as revision (revision.version)}
                        <li>
                            <strong
                                >Versi {revision.version} · {revision.finalized_at
                                    ? 'Final'
                                    : 'Draf'}</strong
                            >
                            · {revision.created_at}
                            {#if revision.reason}<p>
                                    Alasan: {revision.reason}
                                </p>{/if}
                            {#each revision.games as game (game.game_number)}
                                <p>
                                    Gim {game.game_number}: {game.status !==
                                    'completed'
                                        ? game.status === 'pending'
                                            ? 'Menunggu'
                                            : 'Tidak dimainkan'
                                        : game.placement
                                          ? `#${game.placement} · ${game.points} poin`
                                          : game.lx_rounds !== undefined
                                            ? `${game.lx_rounds} : ${game.opponent_rounds}`
                                            : game.winner === 'lx'
                                              ? 'LX'
                                              : 'Lawan'}
                                </p>
                            {/each}
                        </li>
                    {:else}<li>Belum ada revisi.</li>{/each}
                </ol>
                {#if history.page > 1}<button
                        type="button"
                        disabled={busy}
                        class="p-2 underline motion-safe:active:scale-[0.98]"
                        onclick={() =>
                            history && load(false, false, history.page - 1)}
                        >Sebelumnya</button
                    >{/if}
                {#if history.page < history.last}<button
                        type="button"
                        disabled={busy}
                        class="p-2 underline motion-safe:active:scale-[0.98]"
                        onclick={() =>
                            history && load(false, false, history.page + 1)}
                        >Berikutnya</button
                    >{/if}
            {/if}
        {/if}
    {/if}
    <p role="status">{busy ? 'Memproses hasil…' : note}</p>
</section>

<style>
    input {
        display: block;
        width: 100%;
        min-width: 0;
        border: 1px solid var(--border);
        border-radius: 0.4rem;
        background: var(--background);
        padding: 0.5rem;
    }
</style>
