<script lang="ts">
    import X from 'lucide-svelte/icons/x';
    import { capacity, LIMITS } from '@/lib/draft';
    import type { DraftSession } from '@/lib/draftSession.svelte';
    import ConfirmButton from './ConfirmButton.svelte';

    let { session }: { session: DraftSession } = $props();

    function setSlots(id: number, input: HTMLInputElement) {
        const slots = Math.min(
            LIMITS.slots,
            Math.max(1, Math.round(Number(input.value)) || 1),
        );
        input.value = String(slots);
        session.editTeam(id, { slots });
    }
</script>

<section class="nx-card p-4 sm:p-5" aria-labelledby="draft-teams">
    <h2 id="draft-teams" class="text-xl font-bold">Fraksi dan tim</h2>
    <div class="mt-4 flex flex-wrap gap-2">
        <button
            type="button"
            class="nx-btn"
            disabled={session.teams.length < 2}
            onclick={() => session.shuffleTeams()}>Acak posisi tim</button
        >
        <ConfirmButton
            label="Kembali ke 20 lawan 20"
            confirm="Ya, atur ulang tim"
            onconfirm={() => session.resetTeams()}
        />
    </div>
    {#each session.draft.factions as faction, index (faction.id)}
        <fieldset
            class="mt-5 min-w-0 border-l-2 pl-3 {index % 2
                ? 'border-lx-gold'
                : 'border-cyan-400'}"
        >
            <legend class="sr-only">{faction.name}</legend>
            <div class="flex items-end gap-2">
                <label class="min-w-0 grow text-sm text-slate-300">
                    Nama fraksi
                    <input
                        class="nx-field mt-1 font-bold"
                        maxlength={LIMITS.name}
                        value={faction.name}
                        oninput={(event) =>
                            session.renameFaction(
                                faction.id,
                                event.currentTarget.value,
                            )}
                    />
                </label>
                <span class="nx-data shrink-0 pb-3 text-slate-400"
                    >{capacity(faction.teams)} slot</span
                >
            </div>
            <ul class="mt-2 space-y-2">
                {#each faction.teams as team (team.id)}
                    <li class="flex items-center gap-2">
                        <input
                            class="nx-field grow"
                            aria-label="Nama tim"
                            maxlength={LIMITS.name}
                            value={team.name}
                            oninput={(event) =>
                                session.editTeam(team.id, {
                                    name: event.currentTarget.value,
                                })}
                        />
                        <label class="flex items-center gap-2 text-sm">
                            <span class="text-slate-400">Slot</span>
                            <input
                                type="number"
                                inputmode="numeric"
                                min="1"
                                max={LIMITS.slots}
                                class="nx-field w-16!"
                                aria-label="Slot {team.name}"
                                value={team.slots}
                                onchange={(event) =>
                                    setSlots(team.id, event.currentTarget)}
                            />
                        </label>
                        <button
                            type="button"
                            class="grid size-11 shrink-0 place-items-center rounded-lg text-slate-400 hover:text-red-300 focus-visible:outline-2 focus-visible:outline-cyan-300"
                            aria-label="Hapus {team.name}"
                            onclick={() => session.removeTeam(team.id)}
                            ><X class="size-4" aria-hidden="true" /></button
                        >
                    </li>
                {/each}
            </ul>
            <div class="mt-2 flex flex-wrap gap-2">
                <button
                    type="button"
                    class="nx-btn"
                    disabled={faction.teams.length >= LIMITS.teams}
                    onclick={() => session.addTeam(faction.id)}
                    >Tambah tim</button
                >
                {#if session.draft.factions.length > 1}
                    <ConfirmButton
                        label="Hapus fraksi"
                        confirm="Ya, hapus fraksi"
                        onconfirm={() => session.removeFaction(faction.id)}
                    />
                {/if}
            </div>
        </fieldset>
    {/each}
    {#if session.draft.factions.length < LIMITS.factions}
        <button
            type="button"
            class="nx-btn mt-5"
            onclick={() => session.addFaction()}>Tambah fraksi</button
        >
    {/if}
</section>
