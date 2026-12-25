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
    type Result = {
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
    async function load(save = false) {
        if (busy) {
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
            const res = await fetch(`/management/scrims/${matchId}/results`, {
                method: save ? 'PUT' : 'GET',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': decodeURIComponent(csrf ?? ''),
                },
                body: save
                    ? JSON.stringify({ version: data?.version, games })
                    : undefined,
                cache: 'no-store',
                redirect: 'error',
            });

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

            const result: Result = await res.json();
            data = result;
            changed(result.status);
            played = Math.max(
                1,
                result.games.filter((g) => g.status === 'completed').length,
            );

            if (save) {
                note = 'Hasil tersimpan.';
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
                <button
                    disabled={busy}
                    class="rounded bg-primary px-4 py-3 text-primary-foreground motion-safe:active:scale-[0.98]"
                    >{data.status === 'COMPLETED'
                        ? 'Simpan koreksi'
                        : 'Simpan hasil'}</button
                >
            </form>{/if}{/if}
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
