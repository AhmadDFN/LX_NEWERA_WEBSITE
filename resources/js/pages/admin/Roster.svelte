<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import AppHead from '@/components/AppHead.svelte';
    import PageHead from '@/components/nexus/PageHead.svelte';
    import CapacityCards from '@/components/roster/CapacityCards.svelte';
    import PlayerCard from '@/components/roster/PlayerCard.svelte';
    import PlayerPanel from '@/components/roster/PlayerPanel.svelte';
    import type { Capacities, Division, Row } from '@/components/roster/roster';
    import SlotPicker from '@/components/roster/SlotPicker.svelte';
    import TeamBoard from '@/components/roster/TeamBoard.svelte';
    import TeamForm from '@/components/roster/TeamForm.svelte';
    import RosterTabs from '@/components/RosterTabs.svelte';

    type Filters = {
        category: string;
        q: string;
        pathway: string;
        status: string;
        consent: string;
    };
    let {
        activeTab,
        base,
        capacities,
        divisions,
        filters,
        classes,
        vehicles,
        profiles,
        counts = {},
        team = null,
        lineup = [],
        unplaced = { total: 0, players: [] },
    }: {
        activeTab: 'players' | 'teams';
        base: string;
        capacities: Capacities;
        divisions: Division[];
        filters: Filters;
        classes: string[];
        vehicles: string[];
        profiles?: {
            data: Row[];
            total: number;
            current_page: number;
            last_page: number;
        };
        counts?: Record<string, number>;
        team?: {
            id: number;
            name: string;
            division: Omit<Division, 'teams'>;
        } | null;
        lineup?: Row[];
        unplaced?: { total: number; players: Row[] };
    } = $props();

    let panel = $state<{ player: Row | null } | null>(null);
    let slot = $state<string | null>(null);
    let teamForm = $state<'create' | 'rename' | null>(null);
    let notice = $state('');
    // The typed text belongs to the reader; the server only answers it.
    // svelte-ignore state_referenced_locally
    let search = $state(filters.q);
    // svelte-ignore state_referenced_locally
    let more = $state(
        Boolean(filters.pathway || filters.status || filters.consent),
    );
    let timer: ReturnType<typeof setTimeout>;

    const categories = [
        ['all', 'Semua'],
        ['management', 'Management'],
        ['warfare', 'Warfare'],
        ['detonation', 'Detonation'],
        ['operation', 'Operation'],
        ['casual', 'Casual'],
        ['unplaced', 'Belum ditempatkan'],
    ];
    const extras: [keyof Filters, string, [string, string][]][] = [
        [
            'pathway',
            'Jalur',
            [
                ['competitive', 'Competitive'],
                ['trial', 'Trial'],
                ['casual', 'Casual'],
            ],
        ],
        [
            'status',
            'Status',
            [
                ['active', 'Aktif'],
                ['inactive', 'Nonaktif'],
            ],
        ],
        [
            'consent',
            'Publikasi',
            [
                ['yes', 'Sudah setuju'],
                ['no', 'Belum setuju'],
            ],
        ],
    ];
    // Kept apart from the server's answer, so a second quick choice adds to the first.
    let wanted = $derived({ ...filters });
    const extraCount = $derived(
        extras.filter(([key]) => filters[key] !== '').length,
    );
    const squads = $derived([
        ...new Set(
            lineup.flatMap((player) =>
                player.placements
                    .filter((item) => item.team_id === team?.id)
                    .flatMap((item) => item.squad_code ?? []),
            ),
        ),
    ]);

    onMount(() => () => clearTimeout(timer));

    function visit(changes: Partial<Filters> & { page?: number }) {
        clearTimeout(timer);
        const { page, ...choice } = changes;
        wanted = { ...wanted, q: search.trim(), ...choice };
        const next = { ...wanted, page };
        router.get(
            base,
            Object.fromEntries(
                Object.entries(next).filter(
                    ([key, value]) =>
                        value && !(key === 'category' && value === 'all'),
                ),
            ),
            {
                only: ['profiles', 'counts', 'filters'],
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }
    function reset() {
        search = '';
        visit({ category: '', q: '', pathway: '', status: '', consent: '' });
    }
    function teamHref(slug: string) {
        const first = divisions.find((item) => item.slug === slug)?.teams[0];

        return `${base}?tab=teams${first ? `&team=${first.id}` : ''}`;
    }
    function done(message: string) {
        notice = message;
        panel = null;
        slot = null;
        teamForm = null;

        // The last card of the last page just left the list.
        if (profiles && profiles.current_page > profiles.last_page) {
            visit({ page: profiles.last_page });
        }
    }
</script>

<AppHead title={activeTab === 'teams' ? 'Susunan Tim' : 'Roster & Tim'} />

<section class="min-w-0 space-y-5 [overflow-wrap:anywhere]">
    <PageHead
        code="05"
        eyebrow="Roster & Tim"
        title={activeTab === 'teams'
            ? 'Susunan Tim'
            : 'Kuota Divisi & Direktori Anggota'}
    >
        {#snippet actions()}
            {#if activeTab === 'teams'}<button
                    type="button"
                    class="nx-btn nx-btn-gold"
                    onclick={() => (teamForm = 'create')}>+ Buat Tim</button
                >{:else}<button
                    type="button"
                    class="nx-btn nx-btn-gold"
                    onclick={() => (panel = { player: null })}
                    >+ Tambah Pemain</button
                >{/if}
        {/snippet}
    </PageHead>
    <RosterTabs active={activeTab} />
    <p
        role="status"
        class={notice
            ? 'nx-raised border-emerald-500/40 px-4 py-2.5 text-sm [overflow-wrap:anywhere]'
            : 'sr-only'}
    >
        {notice}
    </p>

    {#if activeTab === 'teams'}
        {#if team}
            {#key team.id}<TeamBoard
                    {divisions}
                    {capacities}
                    {team}
                    {lineup}
                    {unplaced}
                    open={(player) => (panel = { player })}
                    fill={(name) => (slot = name)}
                    rename={() => (teamForm = 'rename')}
                    notify={done}
                />{/key}
        {:else}
            <div class="nx-card space-y-2 p-8 text-center">
                <p class="font-bold">Belum ada tim</p>
                <p class="text-sm text-[var(--nexus-text-muted)]">
                    Buat tim pertama, lalu isi slotnya dari daftar pemain.
                </p>
            </div>
        {/if}
    {:else if profiles}
        <CapacityCards {divisions} {capacities} href={teamHref} />
        <div class="nx-raised flex flex-col gap-3 p-3">
            <div
                class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between"
            >
                <div
                    role="group"
                    aria-label="Kategori"
                    class="flex gap-1.5 overflow-x-auto pb-1 xl:flex-wrap xl:pb-0"
                >
                    {#each categories as [key, label] (key)}<button
                            type="button"
                            class="nx-pill shrink-0"
                            aria-pressed={filters.category === key}
                            onclick={() => visit({ category: key })}
                            >{label} {counts[key] ?? 0}</button
                        >{/each}
                </div>
                <div class="flex shrink-0 gap-2">
                    <input
                        type="search"
                        class="nx-field min-w-0 flex-1 xl:w-56"
                        aria-label="Cari IGN"
                        placeholder="Cari IGN"
                        maxlength="100"
                        bind:value={search}
                        oninput={() => {
                            clearTimeout(timer);
                            timer = setTimeout(() => visit({}), 300);
                        }}
                    />
                    <button
                        type="button"
                        class="nx-btn shrink-0"
                        aria-expanded={more}
                        aria-controls="roster-filters"
                        onclick={() => (more = !more)}
                        >Filter lain{extraCount
                            ? ` (${extraCount})`
                            : ''}</button
                    >
                </div>
            </div>
            <div
                id="roster-filters"
                hidden={!more}
                class="grid gap-3 border-t border-[var(--nx-hairline)] pt-3 sm:grid-cols-3"
            >
                {#each extras as [key, label, options] (key)}
                    <label class="grid gap-1 text-xs"
                        ><span class="text-[var(--nexus-text-muted)]"
                            >{label}</span
                        ><select
                            class="nx-field"
                            value={filters[key]}
                            onchange={(event) =>
                                visit({ [key]: event.currentTarget.value })}
                            ><option value="">Semua</option
                            >{#each options as [value, text] (value)}<option
                                    {value}>{text}</option
                                >{/each}</select
                        ></label
                    >
                {/each}
            </div>
        </div>
        <div
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 [overflow-wrap:anywhere]"
        >
            {#each profiles.data as player (player.id)}
                <PlayerCard {player} open={() => (panel = { player })} />
            {:else}
                <div class="nx-card col-span-full space-y-3 p-8 text-center">
                    <p class="font-bold">
                        {counts.all === 0 && !filters.q && !extraCount
                            ? 'Belum ada pemain'
                            : 'Tidak ada pemain yang cocok'}
                    </p>
                    <button type="button" class="nx-btn" onclick={reset}
                        >Tampilkan semua</button
                    >
                </div>
            {/each}
        </div>
        <nav
            aria-label="Halaman direktori"
            class="nx-data flex flex-wrap items-center justify-between gap-2 text-xs text-[var(--nexus-text-muted)]"
        >
            <span aria-live="polite">{profiles.total} pemain</span>
            {#if profiles.last_page > 1}<div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="nx-btn"
                        disabled={profiles.current_page === 1}
                        onclick={() =>
                            visit({ page: profiles.current_page - 1 })}
                        >Sebelumnya</button
                    ><span
                        >Halaman {profiles.current_page} dari {profiles.last_page}</span
                    ><button
                        type="button"
                        class="nx-btn"
                        disabled={profiles.current_page === profiles.last_page}
                        onclick={() =>
                            visit({ page: profiles.current_page + 1 })}
                        >Berikutnya</button
                    >
                </div>{/if}
        </nav>
    {/if}
</section>

{#if panel}
    <PlayerPanel
        playerId={panel.player?.id ?? null}
        avatarUrl={panel.player?.avatarUrl}
        {base}
        {divisions}
        {capacities}
        {classes}
        {vehicles}
        onclose={() => (panel = null)}
        saved={done}
    />
{/if}
{#if slot && team}
    <SlotPicker
        {team}
        {slot}
        {squads}
        onclose={() => (slot = null)}
        saved={done}
    />
{/if}
{#if teamForm}
    <TeamForm
        {divisions}
        team={teamForm === 'rename' ? team : null}
        division={team?.division.id}
        onclose={() => (teamForm = null)}
        saved={(message, id) => {
            done(message);

            if (id) {
                router.visit(`${base}?tab=teams&team=${id}`, {
                    preserveState: true,
                });
            }
        }}
    />
{/if}
