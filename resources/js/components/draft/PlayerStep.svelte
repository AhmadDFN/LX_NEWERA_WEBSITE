<script lang="ts">
    import X from 'lucide-svelte/icons/x';
    import { LIMITS, nameKey } from '@/lib/draft';
    import type { DraftSession } from '@/lib/draftSession.svelte';
    import ConfirmButton from './ConfirmButton.svelte';
    import CsvImport from './CsvImport.svelte';

    let { session }: { session: DraftSession } = $props();
    let text = $state('');
    let search = $state('');
    const players = $derived(session.draft.players);
    const shown = $derived(
        players.filter((player) =>
            nameKey(player.name).includes(nameKey(search.trim())),
        ),
    );
    const teamName = $derived(
        Object.fromEntries(session.teams.map((team) => [team.id, team.name])),
    );

    function add(pro: boolean) {
        session.addText(text, pro);
        text = '';
    }

    function demo() {
        session.addText(
            Array.from(
                { length: 40 },
                (_, index) =>
                    `Contoh ${String(index + 1).padStart(2, '0')}${index < 10 ? ', Pro' : ''}`,
            ).join('\n'),
        );
    }
</script>

<section class="nx-card p-4 sm:p-5" aria-labelledby="draft-players">
    <h2 id="draft-players" class="text-xl font-bold">Pemain</h2>
    <label for="draft-names" class="mt-4 block text-sm text-slate-300">
        Tulis satu nama per baris. Tambahkan “, Pro” di belakang nama pemain
        Pro.
    </label>
    <textarea
        id="draft-names"
        bind:value={text}
        rows="6"
        class="nx-field mt-2 text-base"
        placeholder="Nama satu, Pro&#10;Nama dua"
    ></textarea>
    <div class="mt-3 flex flex-wrap gap-2">
        <button
            type="button"
            class="nx-btn nx-btn-cyan"
            disabled={!text.trim()}
            onclick={() => add(false)}>Tambah</button
        >
        <button
            type="button"
            class="nx-btn"
            disabled={!text.trim()}
            onclick={() => add(true)}>Tambah sebagai Pro</button
        >
        {#if !players.length}
            <button type="button" class="nx-btn" onclick={demo}
                >Isi 40 contoh</button
            >
        {/if}
    </div>
    <CsvImport {session} />
    {#if session.duplicates.length}
        <div
            role="status"
            class="mt-4 rounded-lg border border-amber-400/40 bg-amber-400/10 p-3 text-sm"
        >
            <p class="wrap-anywhere">
                Sudah ada dan belum ditambahkan:
                {session.duplicates.map((entry) => entry.name).join(', ')}
            </p>
            <div class="mt-3 flex flex-wrap gap-2">
                <button
                    type="button"
                    class="nx-btn"
                    onclick={() => session.addDuplicates()}
                    >Tambahkan juga</button
                >
                <button
                    type="button"
                    class="nx-btn"
                    onclick={() => (session.duplicates = [])}>Lewati</button
                >
            </div>
        </div>
    {/if}

    {#if players.length}
        <div
            class="mt-6 flex flex-wrap items-end justify-between gap-3 border-t border-white/10 pt-5"
        >
            <label class="grow text-sm text-slate-300 sm:max-w-60">
                Cari nama
                <input
                    bind:value={search}
                    type="search"
                    class="nx-field mt-1"
                />
            </label>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    class="nx-btn"
                    onclick={() => session.shufflePlayers()}
                    >Kocok urutan</button
                >
                <ConfirmButton
                    label="Hapus semua"
                    confirm={session.maps.picks.length
                        ? 'Ya, hapus pemain, hasil dan riwayat map'
                        : 'Ya, hapus semua'}
                    onconfirm={() => session.clearPlayers()}
                />
            </div>
        </div>
        <p class="mt-3 text-sm text-slate-400">
            {players.length} dari maksimal {LIMITS.players} pemain. Ketuk Pro atau
            Normal untuk mengubahnya.
        </p>
        <ul
            class="mt-3 grid max-h-[28rem] gap-2 overflow-y-auto sm:grid-cols-2"
            data-lenis-prevent
        >
            {#each shown as player (player.id)}
                <li class="nx-raised flex items-center gap-2 py-1 pr-1 pl-3">
                    <span
                        class="min-w-0 grow text-sm font-semibold wrap-anywhere"
                        >{player.name}
                        {#if session.draft.seats[player.id]}
                            <span
                                class="block text-xs font-normal text-slate-400"
                                >{teamName[
                                    session.draft.seats[player.id]
                                ]}</span
                            >
                        {/if}</span
                    >
                    <button
                        type="button"
                        class="nx-pill"
                        aria-pressed={player.pro}
                        aria-label="{player.name}: {player.pro
                            ? 'Pro'
                            : 'Normal'}"
                        onclick={() => session.togglePro(player.id)}
                        >{player.pro ? 'Pro' : 'Normal'}</button
                    >
                    <button
                        type="button"
                        class="grid size-11 shrink-0 place-items-center rounded-lg text-slate-400 hover:text-red-300 focus-visible:outline-2 focus-visible:outline-cyan-300"
                        aria-label="Hapus {player.name}"
                        onclick={() => session.removePlayer(player.id)}
                        ><X class="size-4" aria-hidden="true" /></button
                    >
                </li>
            {:else}
                <li class="text-sm text-slate-400">Nama tidak ditemukan.</li>
            {/each}
        </ul>
    {/if}
</section>
