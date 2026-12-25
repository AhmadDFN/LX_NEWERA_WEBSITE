<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import gsap from 'gsap';
    import ArrowUpRight from 'lucide-svelte/icons/arrow-up-right';
    import { onMount } from 'svelte';
    import AppHead from '@/components/AppHead.svelte';
    import KpiCard from '@/components/dashboard/KpiCard.svelte';

    let {
        pathways,
        divisions,
        recruitmentOpen,
        recent,
    }: {
        pathways: Record<string, number>;
        divisions: { id: number; name: string; active_count: number }[];
        recruitmentOpen: boolean;
        recent: { id: number; summary: string; created_at: string }[];
    } = $props();

    let root: HTMLElement;
    const role = $derived(page.props.auth.effectiveRole);
    const groups = $derived([
        {
            label: 'Competitive',
            count: Number(pathways.competitive ?? 0),
            color: '#e9ba59',
        },
        {
            label: 'Casual',
            count: Number(pathways.casual ?? 0),
            color: '#44d9f2',
        },
        {
            label: 'Trial',
            count: Number(pathways.trial ?? 0),
            color: '#a78bfa',
        },
    ]);
    const total = $derived(groups.reduce((sum, group) => sum + group.count, 0));
    const extraCount = $derived(
        Object.entries(pathways)
            .filter(
                ([key]) =>
                    key !== 'competitive' &&
                    key !== 'casual' &&
                    key !== 'trial',
            )
            .reduce((sum, [, count]) => sum + Number(count ?? 0), 0),
    );
    const rosterDetail = $derived(
        extraCount > 0
            ? `3 jalur utama; ${extraCount} profil di jalur lain`
            : 'Jumlah profil aktif',
    );
    const centerLabel = $derived(extraCount > 0 ? '3 jalur' : 'Aktif');
    const maximum = $derived(
        Math.max(1, ...divisions.map((division) => division.active_count)),
    );
    const segments = $derived.by(() => {
        let offset = 0;

        return groups.map((group) => {
            const length = total ? (group.count / total) * 100 : 0;
            const segment = { ...group, offset, length };
            offset += length;

            return segment;
        });
    });

    const dailyActions = [
        {
            label: 'Scrim: Hasil & Media',
            hint: 'Catat skor, koreksi & bukti',
            href: '/management/scrims/records',
        },
        {
            label: 'Scrim: Negosiasi',
            hint: 'Bid & negosiasi sebelum jadwal',
            href: '/management/scrims',
        },
        {
            label: 'Kalender Operasional',
            hint: 'Kelola agenda & jadwal resmi',
            href: '/management/calendar',
        },
        {
            label: 'Roster & Tim',
            hint: 'Pemain, divisi & penempatan',
            href: '/management/players',
        },
        {
            label: 'Pengurus LX',
            hint: 'Profil organisasi & consent',
            href: '/management/staff',
        },
        {
            label: 'Akun Member',
            hint: 'Kelola akun Level 1',
            href: '/management/accounts',
        },
        {
            label: 'Impor Roster',
            hint: 'Unggah XLSX atomik',
            href: '/management/roster/import',
        },
        {
            label: 'Konten Publik',
            hint: 'Riwayat, prestasi & sponsor',
            href: '/management/content',
        },
    ];

    onMount(() => {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const context = gsap.context(() => {
            gsap.from('[data-command-card]', {
                y: 12,
                opacity: 0,
                duration: 0.3,
                stagger: 0.04,
                ease: 'power2.out',
                clearProps: 'transform,opacity',
                immediateRender: false,
            });
            gsap.from('[data-command-bar]', {
                scaleX: 0,
                transformOrigin: 'left center',
                duration: 0.45,
                ease: 'power2.out',
                clearProps: 'transform',
                immediateRender: false,
            });
        }, root);

        return () => context.revert();
    });
</script>

<AppHead title="Command Overview" />

<section
    bind:this={root}
    class="min-w-0 flex-1 space-y-5"
    aria-labelledby="command-heading"
>
    <header
        class="lx-nexus-panel flex flex-wrap items-center justify-between gap-3 p-5 sm:p-6"
    >
        <div>
            <p
                class="font-mono text-xs tracking-widest text-[var(--nexus-gold)] uppercase"
            >
                LX / MANAGEMENT WORKSPACE
            </p>
            <h1
                id="command-heading"
                class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl"
            >
                Command Overview
            </h1>
            <p class="mt-1 text-sm text-[var(--nexus-text-secondary)]">
                Pusat operasi harian Luxury Elite — angka berasal langsung dari
                database aktif.
            </p>
        </div>
        <span
            class="rounded-full border border-[var(--nexus-cyan)]/40 bg-[var(--nexus-cyan)]/10 px-3 py-1 font-mono text-xs font-semibold text-[var(--nexus-cyan)]"
        >
            {role === 'superadmin' ? 'Superadmin' : 'Management'}
        </span>
    </header>

    <!-- Daily Actions + Recruitment Status -->
    <div class="grid gap-4 lg:grid-cols-12">
        <article
            data-command-card
            class="lx-nexus-gold-frame p-5 lg:col-span-8"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p
                        class="font-mono text-xs tracking-widest text-[var(--nexus-gold)] uppercase"
                    >
                        AKSI CEPAT HARIAN
                    </p>
                    <h2 class="mt-1 text-lg font-semibold">Operasi Pengurus</h2>
                </div>
                <Link
                    href="/management/alliance/campaigns"
                    class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-[var(--nexus-cyan)] hover:underline"
                >
                    <span>LX Alliance</span>
                    <ArrowUpRight class="size-4" />
                </Link>
            </div>
            <nav
                aria-label="Aksi cepat harian pengurus"
                class="mt-4 grid gap-2.5 sm:grid-cols-2 xl:grid-cols-3"
            >
                {#each dailyActions as action, index (action.href)}
                    <Link
                        href={action.href}
                        class="group flex min-h-14 items-center justify-between gap-3 rounded-lg border border-[var(--nexus-border)] bg-[var(--nexus-glass)] px-3.5 py-2.5 transition-colors hover:border-[var(--nexus-cyan)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.98]"
                    >
                        <span class="min-w-0">
                            <span class="flex items-center gap-2">
                                <span
                                    class="font-mono text-[11px] text-[var(--nexus-text-muted)]"
                                    aria-hidden="true">0{index + 1}</span
                                >
                                <span
                                    class="truncate text-sm font-semibold group-hover:text-[var(--nexus-cyan)]"
                                    >{action.label}</span
                                >
                            </span>
                            <span
                                class="mt-0.5 block truncate text-xs text-[var(--nexus-text-muted)]"
                                >{action.hint}</span
                            >
                        </span>
                        <ArrowUpRight
                            class="size-4 shrink-0 text-[var(--nexus-text-muted)] group-hover:text-[var(--nexus-cyan)]"
                        />
                    </Link>
                {/each}
            </nav>
        </article>

        <article
            class="lx-nexus-panel flex flex-col justify-between gap-4 p-5 lg:col-span-4"
            data-command-card
        >
            <div>
                <p
                    class="font-mono text-xs tracking-widest text-[var(--nexus-gold)] uppercase"
                >
                    STATUS REKRUTMEN
                </p>
                <h2 class="mt-2 text-lg font-semibold">Pendaftaran Anggota</h2>
                <span
                    class="mt-3 inline-flex items-center gap-2 rounded-full border border-[var(--nexus-border)] px-3 py-1 text-sm font-medium"
                >
                    <span
                        aria-hidden="true"
                        class="size-2 rounded-full"
                        style:background={recruitmentOpen
                            ? 'var(--nexus-warfare)'
                            : 'var(--nexus-gold)'}
                    ></span>
                    {recruitmentOpen ? 'Dibuka' : 'Ditutup'}
                </span>
            </div>
            <Link
                href="/management/settings"
                class="inline-flex min-h-11 items-center justify-between gap-2 rounded-lg border border-[var(--nexus-border)] bg-[var(--nexus-glass)] px-3.5 text-sm font-medium transition-colors hover:border-[var(--nexus-cyan)] focus-visible:outline-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.98]"
            >
                <span>Pengaturan rekrutmen</span>
                <ArrowUpRight class="size-4 shrink-0" />
            </Link>
        </article>
    </div>

    <!-- Real KPI Counts -->
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <KpiCard
            label="Roster aktif"
            value={total}
            detail={rosterDetail}
            tone="neutral"
        />
        <KpiCard
            label="Competitive"
            value={groups[0].count}
            detail="Jalur kompetitif"
            tone="gold"
        />
        <KpiCard
            label="Casual"
            value={groups[1].count}
            detail="Jalur komunitas"
        />
        <KpiCard
            label="Trial"
            value={groups[2].count}
            detail="Jalur trial"
            tone="neutral"
        />
    </div>

    <!-- Divisions + Pathway Donut + Recent Activity -->
    <div class="grid gap-4 xl:grid-cols-12">
        <article class="lx-nexus-panel p-5 xl:col-span-5" data-command-card>
            <h2 class="text-lg font-semibold">Penempatan divisi</h2>
            <p class="mt-1 text-xs text-[var(--nexus-text-muted)]">
                Pemain aktif per divisi; satu pemain dapat memiliki beberapa
                penempatan.
            </p>
            <div class="mt-4 space-y-4">
                {#each divisions as division (division.id)}
                    <div>
                        <div
                            class="mb-1.5 flex items-center justify-between gap-3 text-sm"
                        >
                            <span class="min-w-0 truncate font-medium"
                                >{division.name}</span
                            >
                            <span
                                class="font-mono font-semibold text-[var(--nexus-cyan)] tabular-nums"
                                >{division.active_count}</span
                            >
                        </div>
                        <div
                            class="h-2 overflow-hidden rounded-full bg-[var(--nexus-border)]/35"
                            aria-hidden="true"
                        >
                            <div
                                data-command-bar
                                class="h-full rounded-full bg-linear-to-r from-cyan-600 to-cyan-400"
                                style:width={`${(division.active_count / maximum) * 100}%`}
                            ></div>
                        </div>
                    </div>
                {:else}
                    <p class="text-sm text-[var(--nexus-text-secondary)]">
                        Belum ada divisi terdaftar.
                    </p>
                {/each}
            </div>
        </article>

        <article class="lx-nexus-panel p-5 xl:col-span-3" data-command-card>
            <h2 class="text-lg font-semibold">Distribusi pathway</h2>
            <p class="mt-1 text-xs text-[var(--nexus-text-muted)]">
                Profil aktif menurut jalur keanggotaan.
            </p>
            <div class="mx-auto mt-3 max-w-36">
                <svg viewBox="0 0 120 120" class="w-full" aria-hidden="true">
                    <circle
                        cx="60"
                        cy="60"
                        r="48"
                        fill="none"
                        stroke="var(--nexus-border)"
                        stroke-width="12"
                        opacity="0.45"
                    />
                    {#each segments as segment (segment.label)}
                        {#if segment.length > 0}
                            <circle
                                cx="60"
                                cy="60"
                                r="48"
                                fill="none"
                                stroke={segment.color}
                                stroke-width="12"
                                pathLength="100"
                                stroke-dasharray={`${segment.length} ${100 - segment.length}`}
                                stroke-dashoffset={-segment.offset}
                                transform="rotate(-90 60 60)"
                            />
                        {/if}
                    {/each}
                    <text
                        x="60"
                        y="58"
                        text-anchor="middle"
                        fill="var(--nexus-text)"
                        font-size="22"
                        font-weight="600">{total}</text
                    >
                    <text
                        x="60"
                        y="74"
                        text-anchor="middle"
                        fill="var(--nexus-text-muted)"
                        font-size="9">{centerLabel}</text
                    >
                </svg>
            </div>
            <div class="mt-3 space-y-1.5">
                {#each groups as group (group.label)}
                    <div
                        class="flex items-center justify-between gap-2 text-sm"
                    >
                        <span class="flex items-center gap-2">
                            <span
                                class="size-2.5 rounded-full"
                                style:background={group.color}
                                aria-hidden="true"
                            ></span>
                            {group.label}
                        </span>
                        <span class="font-mono tabular-nums">{group.count}</span
                        >
                    </div>
                {/each}
            </div>
        </article>

        <article class="lx-nexus-panel p-5 xl:col-span-4" data-command-card>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-semibold">Aktivitas terbaru</h2>
                <Link
                    href="/management/logs"
                    class="inline-flex min-h-11 items-center text-sm font-medium text-[var(--nexus-cyan)] hover:underline"
                    >Lihat audit</Link
                >
            </div>
            <div class="mt-2 divide-y divide-[var(--nexus-border)]/50">
                {#each recent as entry (entry.id)}
                    <Link
                        href={`/management/logs/${entry.id}`}
                        class="block py-3 text-sm transition-colors hover:text-[var(--nexus-cyan)]"
                    >
                        <p class="break-words">{entry.summary}</p>
                        <time
                            datetime={entry.created_at}
                            class="mt-1 block font-mono text-xs text-[var(--nexus-text-muted)] tabular-nums"
                            >{new Date(entry.created_at).toLocaleString(
                                'id-ID',
                            )}</time
                        >
                    </Link>
                {:else}
                    <p class="py-4 text-sm text-[var(--nexus-text-secondary)]">
                        Belum ada aktivitas tercatat.
                    </p>
                {/each}
            </div>
        </article>
    </div>
</section>
