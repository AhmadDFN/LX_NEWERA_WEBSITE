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
            ? 'text-[#22C55E]'
            : slug === 'detonation'
              ? 'text-[#EF4444]'
              : slug === 'operation'
                ? 'text-[#3B82F6]'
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
    eyebrow="LX / SCRIM CENTER"
    backHref={scrimLink('overview')}
>
    <ScrimAdminTabs active="negotiation" />
    <section class="lx-work-panel space-y-4 p-5" data-workspace-enter>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold">Papan negosiasi</h2>
                <p class="text-sm text-muted-foreground">
                    Status terbuka: {statuses.map(label).join(' · ')}. Hanya
                    Management/Superadmin.
                </p>
            </div>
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
                        class="rounded-md border p-4 [overflow-wrap:anywhere]"
                        data-match-id={item.id}
                    >
                        <div
                            class="flex flex-wrap items-start justify-between gap-2"
                        >
                            <div class="min-w-0">
                                <p class="font-semibold">
                                    {item.opponent ?? 'Opponent'}
                                    {#if item.team}<span
                                            class="font-normal text-muted-foreground"
                                        >
                                            · {item.team}</span
                                        >{/if}
                                </p>
                                <p
                                    class="text-sm {accent(
                                        item.division?.slug,
                                    )}"
                                >
                                    {item.division?.name ??
                                        'Divisi tidak tersedia'}
                                </p>
                            </div>
                            <span
                                class="rounded-full border px-3 py-1 text-xs font-medium"
                                data-status={item.status}
                            >
                                {label(item.status)}
                            </span>
                        </div>
                        <div
                            class="mt-3 flex flex-wrap items-center gap-3 text-xs text-muted-foreground"
                        >
                            <span>Dibuat {item.created_at ?? '-'} WIB</span>
                            <span>ID #{item.id}</span>
                            <Link
                                href={scrimLink(
                                    'builder',
                                    item.id,
                                    'negotiation',
                                )}
                                class="inline-flex min-h-11 items-center motion-safe:active:scale-[0.97] underline underline-offset-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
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
