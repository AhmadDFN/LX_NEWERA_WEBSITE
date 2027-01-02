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
    let { matchId, changed }: { matchId: number; changed: () => void } =
        $props();
    let data = $state<Result>();
    let busy = $state(false);
    let note = $state('');
    let played = $state(1);
    let reason = $state('');
    let dirty = $state(false);
    let history = $state<{ page: number; last: number; data: Revision[] }>();
    const finalizable = $derived(
        data?.status === 'COMPLETED' && !data.finalized,
    );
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

            if (result.series_kind === 'zenaf') {
                while (result.games.length < 9) {
                    result.games.push({
                        game_number: result.games.length + 1,
                        status: 'pending',
                    });
                }
            }

            data = result;
            history = undefined;
            dirty = false;
            reason = '';
            played = Math.max(
                1,
                result.games.filter((g) => g.status === 'completed').length,
            );

            if (save || finalize) {
                changed();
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

<section class="min-w-0 space-y-4" aria-label="Hasil pertandingan">
    {#if data}
        {#if !data.series_kind || (data.mode === 'operation' && !['fixed', 'zenaf'].includes(data.series_kind))}
            <p class="text-sm text-[var(--nexus-text-muted)]">
                Format seri belum diatur di langkah Kesepakatan.
            </p>
        {:else}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="font-mono text-2xl font-bold">
                    {data.mode === 'operation'
                        ? `${data.record.points} poin`
                        : `LX ${data.record.wins} – ${data.record.losses} Lawan`}
                </p>
                <span
                    class="nx-chip"
                    data-tone={data.finalized ? 'emerald' : 'amber'}
                    >{data.finalized ? 'Final' : 'Belum final'}</span
                >
            </div>
            {#if data.series_kind === 'zenaf'}
                <p class="text-sm">
                    Zenaf · 6 tim · target 40 poin. Setelah room selesai, catat
                    semua gim yang dimainkan (maksimal 9), peringkat dan poin
                    LX. Tim lain bisa mencapai target lebih dulu.
                </p>
            {/if}
            <form
                class="space-y-4"
                oninput={() => (dirty = true)}
                onchange={() => (dirty = true)}
                onsubmit={(event) => {
                    event.preventDefault();
                    void load(true);
                }}
            >
                <label class="flex flex-wrap items-center gap-3"
                    ><span class="nx-label"
                        >{data.series_kind === 'zenaf'
                            ? 'BO aktual · jumlah gim'
                            : 'Gim yang dimainkan'}</span
                    ><select class="nx-field w-20" bind:value={played}
                        >{#each data.games as g (g.game_number)}<option
                                value={g.game_number}
                                >{data.series_kind === 'zenaf'
                                    ? 'BO'
                                    : ''}{g.game_number}</option
                            >{/each}</select
                    ></label
                >
                {#each data.games as g, i (g.game_number)}
                    {#if i < played}
                        <fieldset
                            class="nx-raised flex min-w-0 flex-wrap items-center justify-between gap-3 p-3"
                            disabled={busy}
                        >
                            <legend class="sr-only">Gim {g.game_number}</legend>
                            <span class="nx-data font-bold" aria-hidden="true"
                                >GIM {g.game_number}</span
                            >
                            <div class="flex flex-wrap items-center gap-1.5">
                                {#if data.mode === 'warfare'}
                                    {#each [['lx', 'LX menang', 'emerald'], ['opponent', 'Lawan menang', 'red']] as [value, label, tone] (value)}
                                        <label
                                            class="nx-pill nx-choice relative cursor-pointer uppercase"
                                            data-tone={tone}
                                            ><input
                                                type="radio"
                                                class="absolute inset-0 size-full cursor-pointer opacity-0"
                                                name={`winner-${g.game_number}`}
                                                {value}
                                                required
                                                bind:group={g.winner}
                                            />{label}</label
                                        >
                                    {/each}
                                {:else if data.mode === 'operation'}
                                    <label class="flex items-center gap-2"
                                        ><span class="nx-label">Peringkat</span
                                        ><input
                                            class="nx-field w-20 text-center font-mono"
                                            type="number"
                                            min="1"
                                            max={data.series_kind === 'zenaf'
                                                ? 6
                                                : 999}
                                            required
                                            bind:value={g.placement}
                                        /></label
                                    ><label class="flex items-center gap-2"
                                        ><span class="nx-label">Poin</span
                                        ><input
                                            class="nx-field w-24 text-center font-mono"
                                            type="number"
                                            min="0"
                                            max="99999"
                                            required
                                            bind:value={g.points}
                                        /></label
                                    >
                                {:else}
                                    <label class="flex items-center gap-2"
                                        ><span class="nx-label">Ronde LX</span
                                        ><input
                                            class="nx-field w-14 px-1 sm:w-20 text-center font-mono"
                                            type="number"
                                            min="0"
                                            max="99999"
                                            required
                                            bind:value={g.lx_rounds}
                                        /></label
                                    ><span aria-hidden="true">:</span><label
                                        class="flex items-center gap-2"
                                        ><input
                                            class="nx-field w-14 px-1 text-center font-mono sm:w-20"
                                            type="number"
                                            min="0"
                                            max="99999"
                                            required
                                            bind:value={g.opponent_rounds}
                                        /><span class="nx-label">Lawan</span
                                        ></label
                                    >
                                {/if}
                            </div>
                        </fieldset>
                    {/if}
                {/each}
                {#if data.status === 'COMPLETED'}
                    <label class="block"
                        ><span class="nx-label">Alasan koreksi</span><input
                            class="nx-field mt-1"
                            required
                            maxlength="500"
                            disabled={busy}
                            bind:value={reason}
                        /></label
                    >
                {/if}
                <div
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-[var(--nx-hairline)] pt-4"
                >
                    <p
                        class="min-w-0 flex-1 basis-60 text-sm text-[var(--nexus-text-muted)]"
                    >
                        {data.finalized
                            ? 'Hasil sudah final. Koreksi perlu difinalisasi lagi sebelum mengubah statistik.'
                            : data.mode === 'operation'
                              ? 'Poin masuk statistik setelah hasil difinalisasi.'
                              : 'Win rate berubah setelah hasil difinalisasi.'}
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            disabled={busy}
                            class={['nx-btn', !finalizable && 'nx-btn-cyan']}
                            >{data.status === 'COMPLETED'
                                ? 'Simpan koreksi'
                                : 'Simpan hasil'}</button
                        >
                        {#if finalizable}
                            <button
                                type="button"
                                disabled={busy || dirty}
                                title={dirty
                                    ? 'Simpan koreksi sebelum finalisasi'
                                    : undefined}
                                class="nx-btn nx-btn-cyan"
                                onclick={() => load(false, true)}
                                >Finalisasi</button
                            >
                        {/if}
                    </div>
                </div>
            </form>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    disabled={busy}
                    class="nx-btn"
                    onclick={() => load(false, false, 1)}>Riwayat revisi</button
                >
                <button
                    type="button"
                    disabled={busy}
                    class="nx-btn"
                    onclick={() => load()}>Muat ulang</button
                >
            </div>
            {#if history}
                <ol class="space-y-3 text-sm wrap-anywhere">
                    {#each history.data as revision (revision.version)}
                        <li class="nx-raised p-3">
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
                        class="nx-btn"
                        onclick={() =>
                            history && load(false, false, history.page - 1)}
                        >Sebelumnya</button
                    >{/if}
                {#if history.page < history.last}<button
                        type="button"
                        disabled={busy}
                        class="nx-btn"
                        onclick={() =>
                            history && load(false, false, history.page + 1)}
                        >Berikutnya</button
                    >{/if}
            {/if}
        {/if}
    {:else if note}
        <button
            type="button"
            disabled={busy}
            class="nx-btn"
            onclick={() => load()}>Muat ulang</button
        >
    {/if}
    <p role="status" class="text-sm">{busy ? 'Memproses hasil…' : note}</p>
</section>
