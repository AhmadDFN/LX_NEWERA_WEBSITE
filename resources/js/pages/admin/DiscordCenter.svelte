<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';

    type SyncCounts = {
        synced: number;
        retry: number;
        review: number;
        sending: number;
    };
    type Destination = {
        channel_configured: boolean;
        webhook_configured: boolean;
        route_ready: boolean | null;
        sync: SyncCounts | null;
    };

    let {
        diagnostics,
        sync,
        destinations,
        unclassified,
    }: {
        diagnostics: {
            enabled: boolean;
            application_configured: boolean;
            public_key_configured: boolean;
            sodium_available: boolean;
            guild_configured: boolean;
            channel_configured: boolean;
            role_configured: boolean;
            calendar_enabled: boolean;
            general_aligned: boolean;
            schema_ready: boolean;
            debug: boolean;
        };
        sync: SyncCounts | null;
        destinations: Record<string, Destination>;
        unclassified: SyncCounts | null;
    } = $props();

    const checks = $derived([
        { label: 'Application ID', ready: diagnostics.application_configured },
        { label: 'Public Key', ready: diagnostics.public_key_configured },
        { label: 'PHP Sodium', ready: diagnostics.sodium_available },
        { label: 'Guild LX', ready: diagnostics.guild_configured },
        {
            label: 'Channel command umum',
            ready: diagnostics.channel_configured,
        },
        { label: 'Allowlist role manusia', ready: diagnostics.role_configured },
        { label: 'Skema Calendar', ready: diagnostics.schema_ready },
        { label: 'Debug nonaktif', ready: !diagnostics.debug },
    ]);

    const destinationLabels = [
        { slug: 'general', title: 'General', detail: 'Agenda umum (opsional)' },
        {
            slug: 'detonation',
            title: 'Detonation',
            detail: 'Scrim khusus divisi',
        },
        { slug: 'warfare', title: 'Warfare', detail: 'Scrim khusus divisi' },
        {
            slug: 'operation',
            title: 'Operation',
            detail: 'Scrim khusus divisi',
        },
    ];

    const commands = [
        { name: '/schedule', description: 'Agenda yang telah dipublikasikan' },
        { name: '/today', description: 'Jadwal hari ini (WIB)' },
        { name: '/scrim', description: 'Daftar scrim di channel divisi' },
        {
            name: '/nextscrim',
            description: 'Scrim berikutnya di channel divisi',
        },
        { name: '/calendar', description: 'Tautan kalender LX' },
        { name: '/help', description: 'Panduan command' },
    ];
</script>

<Workspace
    title="Discord Center"
    description="Periksa konfigurasi iZuna dan sinkronisasi Calendar tanpa membuka credential."
    eyebrow="LX / SYSTEM GOVERNANCE"
    backHref="/superadmin"
>
    <section class="grid gap-4 sm:grid-cols-2" aria-label="Status integrasi">
        <article class="lx-work-panel space-y-2 p-5" data-workspace-enter>
            <p class="text-sm text-muted-foreground">iZuna HTTP Interactions</p>
            <h2 class="text-2xl font-semibold">
                {diagnostics.enabled ? 'Diaktifkan' : 'Nonaktif'}
            </h2>
            <p class="text-sm text-muted-foreground">
                Status konfigurasi lokal, bukan status online Discord.
            </p>
        </article>
        <article class="lx-work-panel space-y-2 p-5" data-workspace-enter>
            <p class="text-sm text-muted-foreground">Calendar Discord Sync</p>
            <h2 class="text-2xl font-semibold">
                {diagnostics.calendar_enabled ? 'Diaktifkan' : 'Nonaktif'}
            </h2>
            <p class="text-sm text-muted-foreground">
                Eksekusi scheduler belum diverifikasi dari halaman ini.
            </p>
        </article>
    </section>

    <section class="lx-work-panel space-y-4 p-5" data-workspace-enter>
        <h2 class="text-xl font-semibold">Kesiapan konfigurasi</h2>
        <p class="text-sm text-muted-foreground">
            Pemeriksaan lokal. Nilai konfigurasi dan credential tidak dikirim ke
            browser.
        </p>
        <dl class="grid gap-3 sm:grid-cols-2">
            {#each checks as check (check.label)}
                <div
                    class="flex items-center justify-between gap-3 border-b border-border py-2 text-sm"
                >
                    <dt>{check.label}</dt>
                    <dd class="text-right font-medium">
                        {check.ready ? 'Siap' : 'Perlu diperiksa'}
                    </dd>
                </div>
            {/each}
        </dl>
    </section>

    <section class="space-y-3" aria-label="Destinasi Discord">
        <h2 class="text-xl font-semibold">Destinasi publikasi</h2>
        <p class="text-sm text-muted-foreground">
            Validasi konfigurasi lokal. Webhook umum opsional; scrim tidak
            pernah dialihkan ke channel umum.
        </p>
        <div class="grid gap-4 sm:grid-cols-2">
            {#each destinationLabels as item (item.slug)}
                {@const target = destinations[item.slug]}
                <article
                    class="lx-work-panel min-w-0 space-y-3 p-5"
                    data-workspace-enter
                >
                    <div>
                        <h3 class="text-lg font-semibold">{item.title}</h3>
                        <p class="text-sm text-muted-foreground">
                            {item.detail}
                        </p>
                    </div>
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt>Channel publikasi</dt>
                            <dd>
                                {target.channel_configured
                                    ? 'Format valid'
                                    : 'Belum valid'}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt>Webhook</dt>
                            <dd>
                                {target.webhook_configured
                                    ? 'Format valid'
                                    : 'Belum valid'}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt>Routing lokal</dt>
                            <dd class="text-right font-medium">
                                {target.route_ready === null
                                    ? 'Sync nonaktif'
                                    : target.route_ready
                                      ? 'Valid'
                                      : 'Tidak tersedia'}
                            </dd>
                        </div>
                        {#if item.slug === 'general'}
                            <div class="flex justify-between gap-3">
                                <dt>Selaras channel command</dt>
                                <dd>
                                    {diagnostics.general_aligned
                                        ? 'Ya'
                                        : 'Tidak'}
                                </dd>
                            </div>
                        {/if}
                    </dl>
                    {#if target.sync}
                        <dl
                            class="grid grid-cols-2 gap-2 border-t border-border pt-3 text-sm"
                        >
                            {#each [{ label: 'Tersinkron', count: target.sync.synced }, { label: 'Retry', count: target.sync.retry }, { label: 'Review', count: target.sync.review }, { label: 'Diproses', count: target.sync.sending }] as stat (stat.label)}
                                <div>
                                    <dt class="text-muted-foreground">
                                        {stat.label}
                                    </dt>
                                    <dd class="font-semibold tabular-nums">
                                        {stat.count}
                                    </dd>
                                </div>
                            {/each}
                        </dl>
                    {:else}
                        <p class="text-sm text-muted-foreground">
                            Catatan belum tersedia.
                        </p>
                    {/if}
                </article>
            {/each}
        </div>
        <p class="text-xs text-muted-foreground">
            Catatan dikelompokkan menurut kategori dan divisi event, bukan bukti
            pesan masih ada atau terikat ke webhook saat ini.
        </p>
        {#if unclassified && Object.values(unclassified).some((count) => count > 0)}
            <p
                role="status"
                class="rounded-lg border border-border p-3 text-sm"
            >
                {Object.values(unclassified).reduce(
                    (total, count) => total + count,
                    0,
                )}
                catatan scrim tanpa divisi yang didukung. Periksa secara manual.
            </p>
        {/if}
    </section>

    <section class="lx-work-panel space-y-4 p-5" data-workspace-enter>
        <h2 class="text-xl font-semibold">Ringkasan sinkronisasi</h2>
        <p class="text-sm text-muted-foreground">
            Jumlah catatan berdasarkan status tersimpan, bukan pemeriksaan pesan
            langsung di Discord.
        </p>
        {#if sync}
            <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                {#each [{ label: 'Tersinkron', count: sync.synced }, { label: 'Menunggu retry', count: sync.retry }, { label: 'Perlu review', count: sync.review }, { label: 'Sedang diproses', count: sync.sending }] as item (item.label)}
                    <div class="rounded-lg border border-border p-3">
                        <dt class="text-sm text-muted-foreground">
                            {item.label}
                        </dt>
                        <dd class="mt-1 text-2xl font-semibold tabular-nums">
                            {item.count}
                        </dd>
                    </div>
                {/each}
            </dl>
        {:else}
            <p role="status" class="text-sm text-muted-foreground">
                Data sinkronisasi belum tersedia.
            </p>
        {/if}
        <Link href="/management/calendar" class="lx-pill-primary">
            Buka kalender operasional
        </Link>
    </section>

    <section class="lx-work-panel space-y-4 p-5" data-workspace-enter>
        <h2 class="text-xl font-semibold">Slash commands</h2>
        <p class="text-sm text-muted-foreground">
            Handler tersedia dalam kode. Registrasi dan pengujian langsung di
            Discord belum diverifikasi di sini.
        </p>
        <dl class="grid gap-3 sm:grid-cols-2">
            {#each commands as command (command.name)}
                <div class="rounded-lg border border-border p-3">
                    <dt class="font-mono font-medium">{command.name}</dt>
                    <dd class="mt-1 text-sm text-muted-foreground">
                        {command.description}
                    </dd>
                </div>
            {/each}
        </dl>
    </section>

    <section class="lx-work-panel space-y-3 p-5" data-workspace-enter>
        <h2 class="text-xl font-semibold">Checklist aktivasi</h2>
        <ol class="list-decimal space-y-2 pl-5 text-sm text-muted-foreground">
            <li>Verifikasi aplikasi privat dan instalasi pada server LX.</li>
            <li>
                Pastikan tiga channel scrim, allowlist FAMS/Administrator/Compe,
                dan webhook tujuan disetujui.
            </li>
            <li>Verifikasi backup, host, dan persetujuan rilis.</li>
            <li>Konfigurasi server, lalu validasi signed PING di Discord.</li>
            <li>
                Registrasikan command guild dan lakukan pengujian terisolasi
                yang disetujui.
            </li>
            <li>Verifikasi scheduler sebelum sinkronisasi operasional.</li>
        </ol>
        <p class="text-sm text-muted-foreground">
            Halaman ini hanya membaca status. Aktivasi, registrasi, dan
            pemulihan pesan dilakukan melalui prosedur rilis yang disetujui.
        </p>
    </section>
</Workspace>
