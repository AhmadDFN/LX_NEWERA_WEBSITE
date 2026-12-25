<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import MediaVault from '@/components/scrims/MediaVault.svelte';
    import Results from '@/components/scrims/Results.svelte';
    import ScrimAdminTabs from '@/components/scrims/ScrimAdminTabs.svelte';

    let statuses = $state<Record<number, string>>({});
    type Match = {
        id: number;
        opponent: string | null;
        status: string;
        version: number;
        division: { name: string } | null;
    };
    let {
        records,
        query,
    }: {
        records: {
            data: Match[];
            next_page_url: string | null;
            prev_page_url: string | null;
        };
        query: string;
    } = $props();
    let active = $state<number | null>(null);
</script>

<Workspace
    title="Pertandingan"
    description="Cari lawan dan buka detail pertandingan untuk mengelola jadwal, hasil, serta bukti."
    eyebrow="LX / SCRIM CENTER"
    backHref="/management"
>
    <ScrimAdminTabs active="records" />
    <section
        class="lx-work-panel min-w-0 space-y-4 p-4 sm:p-6"
        data-workspace-enter
    >
        <form
            class="flex gap-2"
            method="get"
            action="/management/scrims/records"
        >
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
                        <Results
                            matchId={match.id}
                            changed={(status) => (statuses[match.id] = status)}
                        />
                        <MediaVault matchId={match.id} />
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
