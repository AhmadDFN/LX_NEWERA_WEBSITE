<script lang="ts">
    import { seated } from '@/lib/draft';
    import type { DraftSession } from '@/lib/draftSession.svelte';

    let { session }: { session: DraftSession } = $props();
</script>

<section aria-label="Isi tim" class="space-y-5">
    {#each session.draft.factions as faction, index (faction.id)}
        {@const players = faction.teams.flatMap((team) =>
            seated(session.draft, team.id),
        )}
        <div>
            <div class="flex items-baseline justify-between gap-3">
                <h3
                    class="min-w-0 font-bold wrap-anywhere {index % 2
                        ? 'text-lx-gold'
                        : 'text-cyan-300'}"
                >
                    {faction.name}
                </h3>
                <span class="nx-data shrink-0 text-slate-400"
                    >{players.length} pemain, {players.filter((p) => p.pro)
                        .length} Pro</span
                >
            </div>
            <ul
                class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2"
            >
                {#each faction.teams as team (team.id)}
                    {@const members = seated(session.draft, team.id)}
                    <li
                        class="nx-raised p-3 {session.last.some(
                            (pick) => pick.team.id === team.id,
                        )
                            ? 'border-yellow-300!'
                            : ''}"
                    >
                        <div class="flex justify-between gap-2 text-sm">
                            <strong class="min-w-0 wrap-anywhere"
                                >{team.name}</strong
                            >
                            <span class="nx-data shrink-0"
                                >{members.length}/{team.slots}</span
                            >
                        </div>
                        <span class="nx-meter mt-2" aria-hidden="true"
                            ><span
                                style:width="{(members.length / team.slots) *
                                    100}%"
                            ></span></span
                        >
                        <p class="mt-2 text-xs text-slate-300 wrap-anywhere">
                            {members.map((player) => player.name).join(', ') ||
                                'Masih kosong'}
                        </p>
                    </li>
                {/each}
            </ul>
        </div>
    {/each}
</section>
