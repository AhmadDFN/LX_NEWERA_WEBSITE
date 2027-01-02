<script lang="ts">
    import ArrowLeftRight from 'lucide-svelte/icons/arrow-left-right';
    import Crown from 'lucide-svelte/icons/crown';
    import X from 'lucide-svelte/icons/x';
    import { draftText, seated, swapSeats } from '@/lib/draft';
    import type { Player } from '@/lib/draft';
    import { download, resultsCsv } from '@/lib/draftFiles';
    import type { DraftSession } from '@/lib/draftSession.svelte';

    let { session }: { session: DraftSession } = $props();
    let showPro = $state(true);
    let swapping = $state.raw<Player | null>(null);
    let manualText = $state('');
    const action =
        'grid size-11 shrink-0 place-items-center rounded-lg text-slate-400 hover:text-cyan-200 focus-visible:outline-2 focus-visible:outline-cyan-300 aria-pressed:text-yellow-300';

    function swap(player: Player) {
        if (!swapping) {
            swapping = player;
            session.notice = `Pilih pemain yang ditukar dengan ${player.name}.`;

            return;
        }

        if (swapping.id !== player.id) {
            session.update(swapSeats(session.draft, swapping.id, player.id));
            session.notice = `${swapping.name} ditukar dengan ${player.name}.`;
        } else {
            session.notice = 'Penukaran dibatalkan.';
        }

        swapping = null;
    }

    function fill(teamId: number, select: HTMLSelectElement) {
        const player = session.reserves.find(
            (item) => item.id === Number(select.value),
        );
        const team = session.teams.find((item) => item.id === teamId);
        select.value = '';

        if (player && team) {
            session.seat([{ player, team, candidates: [] }]);
        }
    }

    let exporting = $state(false);
    async function png() {
        exporting = true;
        const draft = session.draft;
        const withPro = showPro;

        try {
            const { renderPng } = await import('@/lib/draftPng');
            download(
                'LX-Draft.png',
                await renderPng(draft, withPro, session.summary),
            );
        } catch {
            session.notice =
                'PNG gagal dibuat. Coba unduh CSV atau salin hasil.';
        } finally {
            exporting = false;
        }
    }

    async function copy() {
        const text = [
            ...session.summary,
            draftText(
                session.draft,
                showPro,
                new Date().toLocaleDateString('id-ID', { dateStyle: 'long' }),
            ),
        ].join('\n');

        try {
            await navigator.clipboard.writeText(text);
            manualText = '';
            session.notice = 'Hasil disalin. Tempel di WhatsApp atau Discord.';
        } catch {
            manualText = text;
            session.notice =
                'Browser menolak menyalin. Salin teks di bawah secara manual.';
        }
    }
</script>

{#snippet row(player: Player, teamId: number | null)}
    {@const leader =
        teamId !== null && session.draft.leaders[teamId] === player.id}
    <li
        class="flex items-center border-t border-white/8 pl-3 {leader
            ? 'bg-yellow-300/12'
            : ''} {swapping?.id === player.id
            ? 'outline-2 -outline-offset-2 outline-cyan-300'
            : ''}"
    >
        <span class="min-w-0 grow py-1 text-sm wrap-anywhere">
            <span class={leader ? 'font-bold text-yellow-200' : ''}
                >{player.name}</span
            >
            {#if showPro && player.pro}<span class="nx-chip" data-tone="gold"
                    >Pro</span
                >{/if}
            {#if leader}<span class="nx-chip" data-tone="cyan">Leader</span
                >{/if}
        </span>
        {#if teamId !== null}
            {@const team = session.teams.find((item) => item.id === teamId)}
            <button
                type="button"
                class={action}
                aria-pressed={leader}
                aria-label="Jadikan {player.name} leader"
                title="Leader"
                onclick={() => team && session.toggleLeader(team, player)}
                ><Crown class="size-4" aria-hidden="true" /></button
            >
        {/if}
        <button
            type="button"
            class={action}
            aria-pressed={swapping?.id === player.id}
            aria-label="Tukar {player.name}"
            title="Tukar"
            onclick={() => swap(player)}
            ><ArrowLeftRight class="size-4" aria-hidden="true" /></button
        >
        {#if teamId !== null}
            <button
                type="button"
                class={action}
                aria-label="Keluarkan {player.name} dari tim"
                title="Keluarkan"
                onclick={() => session.unseat(player.id)}
                ><X class="size-4" aria-hidden="true" /></button
            >
        {/if}
    </li>
{/snippet}

<section aria-labelledby="draft-result">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 id="draft-result" class="text-xl font-bold">Hasil</h2>
        <div class="flex flex-wrap items-center gap-3">
            <label class="flex min-h-11 items-center gap-2 text-sm">
                <input
                    type="checkbox"
                    bind:checked={showPro}
                    class="size-5 accent-cyan-400"
                />
                Tampilkan tanda Pro
            </label>
            <button
                type="button"
                class="nx-btn nx-btn-gold"
                disabled={!session.draft.players.length}
                onclick={copy}>Salin untuk WA/Discord</button
            >
        </div>
    </div>
    {#if session.summary.length}
        <div class="nx-card my-4 p-4">
            <h3 class="font-bold text-cyan-200">{session.summary[0]}</h3>
            <ol class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                {#each session.summary.slice(1) as line (line)}<li
                        class="rounded-lg bg-white/5 p-3"
                    >
                        {line}
                    </li>{/each}
            </ol>
        </div>
    {/if}
    <div class="mt-3 flex flex-wrap gap-2">
        <button
            type="button"
            class="nx-btn"
            disabled={!session.draft.players.length}
            onclick={() =>
                download(
                    'LX-Draft.csv',
                    resultsCsv(session.draft, showPro, session.summary),
                )}>Unduh CSV</button
        >
        <button
            type="button"
            class="nx-btn nx-btn-cyan"
            disabled={exporting || !session.draft.players.length}
            onclick={png}>{exporting ? 'Menyiapkan…' : 'Unduh PNG'}</button
        >
    </div>
    {#if manualText}
        <textarea
            readonly
            rows="8"
            class="nx-field mt-3"
            aria-label="Teks hasil"
            value={manualText}
            onfocus={(event) => event.currentTarget.select()}
        ></textarea>
    {/if}
    <p class="mt-2 text-sm text-slate-400">
        Ketuk mahkota untuk memilih leader. Ketuk ikon tukar pada dua pemain
        untuk menukar tempat.
    </p>

    {#each session.draft.factions as faction, index (faction.id)}
        {@const members = faction.teams.flatMap((team) =>
            seated(session.draft, team.id),
        )}
        <div
            class="mt-6 flex items-baseline justify-between gap-3 border-b pb-2 {index %
            2
                ? 'border-lx-gold/50'
                : 'border-cyan-400/50'}"
        >
            <h3
                class="min-w-0 text-lg font-bold wrap-anywhere {index % 2
                    ? 'text-lx-gold'
                    : 'text-cyan-300'}"
            >
                {faction.name}
            </h3>
            <span class="nx-data shrink-0 text-slate-300"
                >{members.length} pemain, {members.filter((p) => p.pro).length} Pro</span
            >
        </div>
        <div
            class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
        >
            {#each faction.teams as team (team.id)}
                {@const players = seated(session.draft, team.id)}
                <article class="nx-tile min-w-0 self-start overflow-hidden">
                    <div class="flex justify-between gap-2 p-3">
                        <h4 class="min-w-0 font-bold wrap-anywhere">
                            {team.name}
                        </h4>
                        <span class="nx-data shrink-0"
                            >{players.length}/{team.slots}</span
                        >
                    </div>
                    <ul>
                        {#each players as player (player.id)}
                            {@render row(player, team.id)}
                        {/each}
                    </ul>
                    {#if players.length < team.slots}
                        <div class="border-t border-white/8 p-2">
                            {#if session.reserves.length}
                                <select
                                    class="nx-field"
                                    aria-label="Isi manual {team.name}"
                                    onchange={(event) =>
                                        fill(team.id, event.currentTarget)}
                                >
                                    <option value="">Isi manual</option>
                                    {#each session.reserves as player (player.id)}
                                        <option value={player.id}
                                            >{player.name}</option
                                        >
                                    {/each}
                                </select>
                            {:else}
                                <p class="px-1 py-2 text-sm text-slate-400">
                                    {team.slots - players.length} slot kosong
                                </p>
                            {/if}
                        </div>
                    {/if}
                </article>
            {/each}
        </div>
    {/each}

    {#if session.reserves.length}
        <div class="nx-tile mt-6 overflow-hidden">
            <h3 class="p-3 font-bold">
                Cadangan ({session.reserves.length})
            </h3>
            <ul class="sm:grid sm:grid-cols-2 lg:grid-cols-3">
                {#each session.reserves as player (player.id)}
                    {@render row(player, null)}
                {/each}
            </ul>
        </div>
    {/if}
</section>
