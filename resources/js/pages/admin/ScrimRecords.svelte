<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import Film from 'lucide-svelte/icons/film';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import MediaVault from '@/components/scrims/MediaVault.svelte';
    import { backSection, scrimLink } from '@/components/scrims/navigation';
    import Results from '@/components/scrims/Results.svelte';
    import Schedule from '@/components/scrims/Schedule.svelte';
    import ScrimAdminTabs from '@/components/scrims/ScrimAdminTabs.svelte';

    type Match = {
        id: number;
        opponent: string | null;
        status: string;
        version: number;
        finalized?: boolean | null;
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
    // Prop reloads re-notify `selected` even when unchanged; go through a derived
    // so only a different match resets the detail the user opened.
    const selectedId = $derived(selected);
    let active = $derived(selectedId);
</script>

<Workspace
    title={tab === 'matches' ? 'Pertandingan' : 'Hasil & Media'}
    description={tab === 'matches'
        ? 'Kelola jadwal resmi di kalender LX.'
        : 'Buka detail untuk mencatat dan memfinalisasi hasil, meninjau revisi, atau mengelola bukti dan VOD.'}
    eyebrow={tab === 'matches'
        ? 'Module 03 · Scrim Center'
        : 'Module 05 · Hasil Media & VOD'}
    backHref={scrimLink(selected ? backSection() : 'overview')}
    backLabel="Kembali ke Scrim Center"
>
    <ScrimAdminTabs active={tab} />
    <section
        class="lx-work-panel min-w-0 space-y-4 p-4 sm:p-6"
        data-workspace-enter
    >
        {#if tab === 'records'}
            <h2 class="text-xl font-bold">Arsip VOD &amp; Evaluasi Taktikal</h2>
        {/if}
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
        <div
            class={tab === 'records'
                ? 'grid min-w-0 grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3'
                : 'space-y-4'}
        >
            {#each records.data as match (match.id)}
                <article
                    class="min-w-0 [overflow-wrap:anywhere] {tab === 'records'
                        ? 'rounded-lg border border-[var(--nexus-border)] bg-[var(--nexus-raised)] p-3'
                        : 'border-t pt-3'}"
                    class:col-span-full={active === match.id}
                >
                    <button
                        type="button"
                        aria-expanded={active === match.id}
                        onclick={() =>
                            (active = active === match.id ? null : match.id)}
                        class="flex w-full flex-wrap focus-visible:outline-2 focus-visible:outline-ring {tab ===
                            'records' && active !== match.id
                            ? 'h-full content-between'
                            : ''} items-center justify-between gap-3 rounded-md p-2 text-left hover:bg-muted motion-safe:active:scale-[0.98]"
                    >
                        {#if tab === 'records' && active !== match.id}
                            <span
                                class="flex min-h-24 w-full flex-wrap items-center justify-center gap-2 rounded-md border border-[var(--nexus-border)] bg-[var(--nexus-panel)] p-3 font-mono text-xs text-[var(--nexus-cyan)] uppercase"
                            >
                                <Film size={18} aria-hidden="true" /> Hasil &amp;
                                VOD
                            </span>
                        {/if}
                        <span class="min-w-0"
                            ><span
                                class="block font-semibold [overflow-wrap:anywhere]"
                                >{match.opponent ||
                                    'Lawan belum ditentukan'}</span
                            ><span
                                class="font-mono text-xs text-[var(--nexus-gold)] tabular-nums"
                                >#{match.id} · {match.division?.name ??
                                    'Tanpa divisi'} · {match.status}</span
                            >
                            {#if tab === 'records'}
                                <span
                                    class="mt-1 block text-sm font-medium text-[var(--nexus-cyan)]"
                                    aria-live="polite"
                                >
                                    {match.finalized == null
                                        ? 'Belum ada hasil'
                                        : match.finalized
                                          ? 'Hasil final'
                                          : 'Revisi terbaru belum final'}
                                </span>
                            {:else}
                                <span
                                    class="mt-1 block text-sm tabular-nums text-muted-foreground"
                                >
                                    {match.scheduled && match.open_room_at
                                        ? `Open room ${match.open_room_at.replace('T', ' ')} WIB`
                                        : match.scheduled
                                          ? 'Terjadwal'
                                          : 'Belum dijadwalkan'}
                                </span>
                            {/if}
                        </span>
                        <span
                            class="text-sm font-semibold text-[var(--nexus-cyan)]"
                            >{active === match.id
                                ? 'Tutup'
                                : 'Buka detail'}</span
                        >
                    </button>
                    {#if active === match.id}
                        <div class="min-w-0 space-y-5 overflow-x-auto py-4">
                            {#if tab === 'matches'}{#key match.version}<Schedule
                                        {match}
                                    />{/key}{:else}<Results
                                    matchId={match.id}
                                    changed={() =>
                                        router.reload({ only: ['records'] })}
                                />
                                <MediaVault matchId={match.id} />{/if}
                        </div>
                    {/if}
                </article>
            {:else}
                <p
                    data-state="empty"
                    class="col-span-full rounded-lg border border-dashed p-6 text-muted-foreground"
                >
                    {selected
                        ? 'Pertandingan tidak ditemukan dalam pilihan ini.'
                        : query
                          ? 'Tidak ada lawan yang cocok.'
                          : 'Belum ada pertandingan.'}
                </p>
            {/each}
        </div>
        <nav
            aria-label="Halaman pertandingan"
            class="flex flex-wrap justify-between gap-3 text-sm underline underline-offset-4"
        >
            {#if records.prev_page_url}<Link
                    class="inline-flex min-h-11 items-center motion-safe:active:scale-[0.97]"
                    href={records.prev_page_url}>Sebelumnya</Link
                >{/if}
            {#if records.next_page_url}<Link
                    class="inline-flex min-h-11 items-center motion-safe:active:scale-[0.97]"
                    href={records.next_page_url}>Berikutnya</Link
                >{/if}
        </nav>
    </section>
</Workspace>
