<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import { scrimLink } from '@/components/scrims/navigation';
    import ScrimAdminTabs from '@/components/scrims/ScrimAdminTabs.svelte';

    type Division = { slug: string; name: string };
    type Negotiation = {
        id: number;
        version: number;
        status: string;
        division: Division | null;
        team: string | null;
        opponent: string | null;
        created_at: string | null;
    };

    let {
        negotiations,
        statuses,
    }: {
        negotiations: Negotiation[];
        statuses: string[];
        canBuild: boolean;
        builderUrl: string;
    } = $props();

    const accent = (slug?: string) =>
        slug === 'warfare'
            ? 'text-[var(--nexus-warfare)]'
            : slug === 'detonation'
              ? 'text-[var(--nexus-detonation)]'
              : slug === 'operation'
                ? 'text-[var(--nexus-operation)]'
                : 'text-muted-foreground';

    const label = (status: string) =>
        status === 'BID'
            ? 'Bid'
            : status === 'NEGOTIABLE'
              ? 'Negosiasi'
              : status;
</script>

<Workspace
    title="Negosiasi"
    description="Daftar bid dan negosiasi yang belum dijadwalkan. Menyimpan scrim di sini tidak membuat agenda kalender; jadwalkan dari Pertandingan setelah status Pending atau Confirmed."
    eyebrow="Module 03 · Scrim Center"
    backHref={scrimLink('overview')}
>
    <ScrimAdminTabs active="negotiation" />
    <section
        class="lx-work-panel min-w-0 space-y-4 p-4 [overflow-wrap:anywhere] sm:p-6"
        data-workspace-enter
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold">Papan negosiasi</h2>
                <p class="text-sm text-muted-foreground">
                    {#each statuses as status (status)}
                        <span class="mr-3 inline-block tabular-nums">
                            {label(status)}: {negotiations.filter(
                                (item) => item.status === status,
                            ).length}
                        </span>
                    {/each}
                </p>
            </div>
            <span
                class="rounded border border-[var(--nexus-gold-edge)] bg-[var(--nexus-gold-bg)] px-3 py-1 font-mono text-xs text-[var(--nexus-gold)] tabular-nums"
                >{negotiations.length} terbuka</span
            >
        </div>

        {#if negotiations.length === 0}
            <p
                class="rounded-md border border-dashed p-5 text-sm text-muted-foreground"
                data-state="empty"
            >
                Belum ada bid atau negosiasi. Buat scrim baru untuk memulai.
            </p>
        {:else}
            <ul class="space-y-3" aria-label="Daftar negosiasi">
                {#each negotiations as item (item.id)}
                    <li
                        class="rounded-lg border border-[var(--nexus-border)] bg-[var(--nexus-raised)] p-4 lg:flex lg:items-center lg:justify-between lg:gap-5 [overflow-wrap:anywhere]"
                        data-match-id={item.id}
                    >
                        <div
                            class="flex min-w-0 flex-1 flex-wrap items-start justify-between gap-2"
                        >
                            <div class="min-w-0">
                                <p class="text-lg font-bold">
                                    {item.opponent ?? 'Lawan belum ditentukan'}
                                    {#if item.team}<span
                                            class="font-normal text-muted-foreground"
                                        >
                                            · {item.team}</span
                                        >{/if}
                                </p>
                                <p
                                    class="font-mono text-xs uppercase {accent(
                                        item.division?.slug,
                                    )}"
                                >
                                    {item.division?.name ??
                                        'Divisi tidak tersedia'}
                                </p>
                            </div>
                            <span
                                class="rounded border border-[var(--nexus-gold-edge)] px-3 py-1 font-mono text-xs text-[var(--nexus-gold)]"
                                data-status={item.status}
                            >
                                {label(item.status)}
                            </span>
                        </div>
                        <div
                            class="mt-3 flex min-w-0 flex-wrap items-center gap-3 font-mono text-xs text-[var(--nexus-text-muted)] tabular-nums lg:mt-0 lg:max-w-1/2 lg:justify-end"
                        >
                            <span
                                >Dibuat {item.created_at
                                    ? `${item.created_at} WIB`
                                    : '—'}</span
                            >
                            <span>ID #{item.id}</span>
                            <Link
                                href={scrimLink(
                                    'builder',
                                    item.id,
                                    'negotiation',
                                )}
                                class="inline-flex min-h-11 items-center rounded-md border border-current px-4 font-sans text-sm font-semibold text-[var(--nexus-cyan)] hover:bg-[var(--nexus-panel)] motion-safe:active:scale-[0.97] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                            >
                                Lanjutkan
                            </Link>
                        </div>
                    </li>
                {/each}
            </ul>
        {/if}
    </section>

    <p class="text-xs text-muted-foreground">
        Kontak PIC, catatan negosiasi, dan informasi room bersifat
        management-private dan tidak ditampilkan pada kalender anggota, Discord,
        atau halaman publik.
    </p>
</Workspace>
