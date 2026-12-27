<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import Drawer from '@/components/nexus/Drawer.svelte';
    import Avatar from './Avatar.svelte';
    import { divisionTone, slotNames } from './roster';
    import type { Row } from './roster';

    let {
        team,
        slot,
        squads = [],
        onclose,
        saved,
    }: {
        team: {
            id: number;
            name: string;
            division: { slug: string; name: string };
        };
        slot: string;
        squads?: string[];
        onclose: () => void;
        saved: (message: string) => void;
    } = $props();
    const uid = $props.id();
    let players = $state<Row[] | null>(null);
    let search = $state('');
    let squad = $state('');
    let busy = $state(false);
    let errors = $state<string[]>([]);
    let timer: ReturnType<typeof setTimeout>;
    let pending: { cancel: () => void } | undefined;

    onMount(() => {
        load();

        return () => clearTimeout(timer);
    });

    function load() {
        const stop = () => {
            errors = ['Daftar pemain tidak dapat dimuat. Coba lagi.'];

            return false;
        };
        pending?.cancel();
        router.reload({
            only: ['candidates'],
            data: { team: team.id, candidate: search.trim() },
            preserveUrl: true,
            // Only the newest search may answer.
            onCancelToken: (token) => (pending = token),
            onSuccess: ({ props }) => {
                errors = [];
                players = props.candidates as Row[];
            },
            onHttpException: stop,
            onNetworkError: stop,
        });
    }
    function choose(player: Row) {
        if (busy) {
            return;
        }

        router.post(
            `/management/teams/${team.id}/players`,
            { player_id: player.id, slot, squad_code: squad.trim() || null },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => {
                    busy = true;
                    errors = [];
                },
                onFinish: () => (busy = false),
                onError: (messages) => (errors = Object.values(messages)),
                onSuccess: () => saved(`${player.ign} masuk ${team.name}.`),
            },
        );
    }
</script>

<Drawer title="Pilih pemain" {onclose}>
    {#snippet header()}<p
            class="nx-data nx-tone mb-1 font-bold"
            data-tone={divisionTone(team.division.slug)}
        >
            {team.name} · {slotNames[slot]}
        </p>{/snippet}
    {#if errors.length}<div
            role="alert"
            class="nx-raised space-y-1 border-[var(--nexus-red)] p-3 text-sm text-[var(--nexus-red)]"
        >
            {#each errors as error (error)}<p>{error}</p>{/each}
        </div>{/if}
    {#if team.division.slug === 'warfare'}
        <label class="grid gap-1 text-xs"
            ><span class="text-[var(--nexus-text-muted)]"
                >Kode skuad (opsional)</span
            ><input
                class="nx-field"
                maxlength="32"
                list={`${uid}-squads`}
                bind:value={squad}
            /></label
        >
        <datalist id={`${uid}-squads`}
            >{#each squads as code (code)}<option value={code}
                ></option>{/each}</datalist
        >
    {/if}
    <input
        type="search"
        class="nx-field"
        aria-label="Cari IGN"
        placeholder="Cari IGN"
        maxlength="100"
        bind:value={search}
        oninput={() => {
            clearTimeout(timer);
            timer = setTimeout(load, 300);
        }}
    />
    <p class="text-xs text-[var(--nexus-text-muted)]">
        Hanya pemain aktif yang belum punya tim di {team.division.name}. Yang
        belum punya tim sama sekali tampil lebih dulu.
    </p>
    <ul class="space-y-2" aria-busy={busy || !players}>
        {#each players ?? [] as player (player.id)}
            <li>
                <button
                    type="button"
                    disabled={busy}
                    onclick={() => choose(player)}
                    class="nx-raised nx-lift flex min-h-11 w-full items-center gap-2.5 p-2.5 text-left focus-visible:outline-2 focus-visible:outline-[var(--nexus-cyan)]"
                >
                    <Avatar
                        ign={player.ign}
                        url={player.avatarUrl}
                        class="size-8"
                    />
                    <span class="min-w-0 flex-1"
                        ><strong class="block text-sm">{player.ign}</strong
                        ><span
                            class="nx-data block text-[11px] text-[var(--nexus-text-muted)]"
                            >{[
                                player.primary_role,
                                player.pathway,
                                player.placements.length
                                    ? `juga di ${player.placements.map((item) => item.team).join(', ')}`
                                    : 'belum punya tim',
                            ]
                                .filter(Boolean)
                                .join(' · ')}</span
                        ></span
                    >
                    <span
                        class="nx-data shrink-0 text-[11px] text-[var(--nexus-cyan)]"
                        >Pilih →</span
                    >
                </button>
            </li>
        {:else}<li class="text-sm text-[var(--nexus-text-muted)]">
                {players ? 'Tidak ada pemain yang cocok.' : 'Memuat…'}
            </li>{/each}
    </ul>
    {#if players?.length === 30}<p
            class="text-xs text-[var(--nexus-text-muted)]"
        >
            Menampilkan 30 teratas. Cari IGN untuk mempersempit.
        </p>{/if}
</Drawer>
