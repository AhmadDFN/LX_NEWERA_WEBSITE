<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import MediaVault from '@/components/scrims/MediaVault.svelte';
    import { backSection, scrimLink } from '@/components/scrims/navigation';
    import Results from '@/components/scrims/Results.svelte';
    import Schedule from '@/components/scrims/Schedule.svelte';
    import ScrimAdminTabs from '@/components/scrims/ScrimAdminTabs.svelte';

    let statuses = $state<Record<number, string>>({});
    type Match = {
        id: number;
        opponent: string | null;
        status: string;
        version: number;
        scheduled: boolean;
        open_room_at: string | null;
        ends_at: string | null;
        division: { name: string } | null;
    };
    let {
        tab,
        division,
        match: selected,
        records,
        query,
    }: {
        tab: 'matches' | 'records';
        division: string | null;
        match: number | null;
        records: {
            data: Match[];
            next_page_url: string | null;
            prev_page_url: string | null;
        };
        query: string;
    } = $props();
    let active = $derived(selected);
</script>

<Workspace
    title={tab === 'matches' ? 'Pertandingan' : 'Hasil & Media'}
    description={tab === 'matches'
        ? 'Kelola jadwal resmi di kalender LX.'
        : 'Cari lawan untuk mengelola hasil dan bukti pertandingan.'}
    eyebrow="LX / SCRIM CENTER"
    backHref={scrimLink(selected ? backSection() : 'overview')}
    backLabel="Kembali ke Scrim Center"
>
    <ScrimAdminTabs active={tab} />
    <section
        class="lx-work-panel min-w-0 space-y-4 p-4 sm:p-6"
        data-workspace-enter
    >
        <form
            class="flex gap-2"
            method="get"
            action="/management/scrims/records"
        >
            <input type="hidden" name="tab" value={tab} />{#if division}<input
                    type="hidden"
                    name="division"
                    value={division}
                />{/if}
            <input
                type="search"
                aria-label="Nama lawan"
                maxlength="100"
                placeholder="Nama lawan"
                name="q"
                value={query}
                class="min-w-0 flex-1 rounded-md border bg-background px-3"
            />
            <button
                class="rounded-md bg-primary px-5 py-3 font-medium text-primary-foreground motion-safe:active:scale-[0.98]"
                >Cari</button
            >
        </form>
        {#if selected}<Link
                href={scrimLink(tab)}
                class="inline-flex min-h-11 items-center text-sm text-[var(--nexus-cyan)] underline motion-safe:active:scale-[0.97]"
                >Semua pertandingan</Link
            >{/if}
        {#each records.data as match (match.id)}
            <article class="min-w-0 border-t pt-3">
                <button
                    type="button"
                    aria-expanded={active === match.id}
                    onclick={() =>
                        (active = active === match.id ? null : match.id)}
                    class="flex w-full flex-wrap items-center justify-between gap-3 rounded-md p-2 text-left hover:bg-muted motion-safe:active:scale-[0.98]"
                >
                    <span class="min-w-0"
                        ><span
                            class="block font-semibold [overflow-wrap:anywhere]"
                            >{match.opponent || 'Lawan belum ditentukan'}</span
                        ><span class="text-sm text-muted-foreground"
                            >#{match.id} · {match.division?.name ??
                                'Tanpa divisi'} · {statuses[match.id] ??
                                match.status}</span
                        ></span
                    >
                    <span class="text-sm text-primary"
                        >{active === match.id ? 'Tutup' : 'Buka detail'}</span
                    >
                </button>
                {#if active === match.id}
                    <div class="min-w-0 space-y-5 py-4">
                        {#if tab === 'matches'}{#key match.version}<Schedule
                                    {match}
                                />{/key}{:else}<Results
                                matchId={match.id}
                                changed={(status) =>
                                    (statuses[match.id] = status)}
                            />
                            <MediaVault matchId={match.id} />{/if}
                    </div>
                {/if}
            </article>
        {:else}
            <p class="py-6 text-muted-foreground">
                {query
                    ? 'Tidak ada lawan yang cocok.'
                    : 'Belum ada pertandingan.'}
            </p>
        {/each}
        <nav
            aria-label="Halaman pertandingan"
            class="flex justify-between gap-3 text-sm underline underline-offset-4"
        >
            {#if records.prev_page_url}<Link href={records.prev_page_url}
                    >Sebelumnya</Link
                >{/if}
            {#if records.next_page_url}<Link href={records.next_page_url}
                    >Berikutnya</Link
                >{/if}
        </nav>
    </section>
</Workspace>
