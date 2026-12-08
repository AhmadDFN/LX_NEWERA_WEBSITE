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
            color: '#d4af37',
        },
        {
            label: 'Casual',
            count: Number(pathways.casual ?? 0),
            color: '#22d3ee',
        },
        {
            label: 'Trial',
            count: Number(pathways.trial ?? 0),
            color: '#a78bfa',
        },
    ]);
    const total = $derived(groups.reduce((sum, group) => sum + group.count, 0));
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
    const actions = [
        { label: 'Pengurus LX', href: '/management/staff' },
        { label: 'Roster dan tim', href: '/management/players' },
        { label: 'Akun member', href: '/management/accounts' },
        { label: 'Impor Excel', href: '/management/roster/import' },
        { label: 'Rekrutmen', href: '/management/settings' },
        { label: 'Konten publik', href: '/management/content' },
        { label: 'Audit log', href: '/management/logs' },
    ];

    onMount(() => {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const context = gsap.context(() => {
            gsap.from('[data-command-card]', {
                y: 12,
                opacity: 0,
                duration: 0.32,
                stagger: 0.045,
                ease: 'power2.out',
                clearProps: 'transform,opacity',
            });
            gsap.from('[data-command-bar]', {
                scaleX: 0,
                transformOrigin: 'left center',
                duration: 0.5,
                ease: 'power2.out',
                clearProps: 'transform',
            });
        }, root);

        return () => context.revert();
    });
</script>

<AppHead title="Command Overview" />

<section
    bind:this={root}
    class="lx-command-canvas min-w-0 flex-1 space-y-5 p-4 pb-24 text-slate-100 sm:p-7"
    aria-labelledby="command-heading"
>
    <div class="mx-auto max-w-7xl space-y-5">
        <header class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="font-mono text-xs tracking-widest text-lx-gold">
                    LX / MANAGEMENT WORKSPACE
                </p>
                <h1
                    id="command-heading"
                    class="mt-2 text-3xl font-semibold tracking-tight"
                >
                    Command Overview
                </h1>
                <p class="mt-1 text-sm text-slate-300">
                    Ringkasan operasional Luxury Elite.
                </p>
            </div>
            <span
                class="rounded-full border border-cyan-300/25 px-3 py-1 text-xs text-cyan-200"
            >
                {role === 'superadmin' ? 'Superadmin' : 'Management'}
            </span>
        </header>
        <div class="grid gap-4 lg:grid-cols-3">
            <article
                data-command-card
                class="lx-command-panel relative isolate overflow-hidden p-6 sm:p-8 lg:col-span-2"
            >
                <div class="relative z-10 max-w-md space-y-4">
                    <p class="font-mono text-xs tracking-widest text-lx-cyan">
                        CLAN OPERATIONS
                    </p>
                    <h2 class="text-3xl font-semibold sm:text-4xl">
                        Welcome to LX.
                    </h2>
                    <p class="max-w-sm text-sm leading-relaxed text-slate-300">
                        Kelola pengurus, roster dan penempatan tim dalam satu
                        workspace.
                    </p>
                    <Link href="/management/players" class="lx-pill-primary">
                        Kelola roster
                    </Link>
                </div>
                <img
                    src="/images/logo-lx.png"
                    alt=""
                    class="pointer-events-none absolute right-3 bottom-4 -z-10 size-32 object-contain opacity-20 sm:right-8 sm:size-48 sm:opacity-45"
                />
            </article>
            <article
                class="lx-command-panel flex flex-col justify-between gap-4 p-5"
                data-command-card
            >
                <div>
                    <p class="font-mono text-xs tracking-widest text-lx-gold">
                        OPERATIONS STATUS
                    </p>
                    <h2 class="mt-3 text-lg font-semibold">Rekrutmen LX</h2>
                    <span
                        class="mt-3 inline-flex items-center gap-2 rounded-full border border-white/15 px-3 py-1 text-sm"
                        class:text-emerald-300={recruitmentOpen}
                        class:text-amber-200={!recruitmentOpen}
                    >
                        <span
                            aria-hidden="true"
                            class="size-2 rounded-full bg-current"
                        ></span>
                        {recruitmentOpen ? 'Dibuka' : 'Ditutup'}
                    </span>
                </div>
                <Link href="/management/settings" class="lx-command-action">
                    Pengaturan rekrutmen <ArrowUpRight
                        class="size-4 shrink-0"
                    />
                </Link>
            </article>
        </div>
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <KpiCard
                label="Roster aktif"
                value={total}
                detail="Jumlah profil aktif"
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
        <div class="grid gap-4 xl:grid-cols-5">
            <article
                class="lx-command-panel p-5 xl:col-span-3"
                data-command-card
            >
                <h2 class="text-lg font-semibold">Penempatan divisi</h2>
                <p class="mt-1 text-xs text-slate-300">
                    Pemain aktif per divisi; satu pemain dapat memiliki beberapa
                    penempatan.
                </p>
                <div class="mt-6 space-y-5">
                    {#each divisions as division (division.id)}
                        <div>
                            <div
                                class="mb-2 flex items-center justify-between gap-3 text-sm"
                            >
                                <span>{division.name}</span>
                                <span class="font-mono text-lx-cyan"
                                    >{division.active_count}</span
                                >
                            </div>
                            <div
                                class="h-2 overflow-hidden rounded-full bg-white/10"
                                aria-hidden="true"
                            >
                                <div
                                    data-command-bar
                                    class="h-full rounded-full bg-linear-to-r from-cyan-600 to-cyan-300"
                                    style:width={`${(division.active_count / maximum) * 100}%`}
                                ></div>
                            </div>
                        </div>
                    {:else}
                        <p class="text-sm text-slate-300">
                            Belum ada divisi terdaftar.
                        </p>
                    {/each}
                </div>
            </article>
            <article
                class="lx-command-panel p-5 xl:col-span-2"
                data-command-card
            >
                <h2 class="text-lg font-semibold">Distribusi pathway</h2>
                <p class="mt-1 text-xs text-slate-300">
                    Profil aktif menurut jalur keanggotaan.
                </p>
                <div class="mx-auto mt-3 max-w-40">
                    <svg
                        viewBox="0 0 120 120"
                        class="w-full"
                        aria-hidden="true"
                    >
                        <circle
                            cx="60"
                            cy="60"
                            r="48"
                            fill="none"
                            stroke="#334155"
                            stroke-width="12"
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
                            fill="#f1f5f9"
                            font-size="23"
                            font-weight="600">{total}</text
                        >
                        <text
                            x="60"
                            y="74"
                            text-anchor="middle"
                            fill="#cbd5e1"
                            font-size="9">Aktif</text
                        >
                    </svg>
                </div>
                <div class="mt-3 space-y-2">
                    {#each groups as group (group.label)}
                        <div
                            class="flex items-center justify-between gap-2 text-sm"
                        >
                            <span class="flex items-center gap-2"
                                ><span
                                    class="size-2 rounded-full"
                                    style:background={group.color}
                                    aria-hidden="true"
                                ></span>{group.label}</span
                            >
                            <span class="tabular-nums">{group.count}</span>
                        </div>
                    {/each}
                </div>
            </article>
        </div>
        <div class="grid gap-4 lg:grid-cols-2">
            <article class="lx-command-panel p-5" data-command-card>
                <h2 class="text-lg font-semibold">Quick actions</h2>
                <nav
                    aria-label="Operasi admin"
                    class="mt-4 grid gap-2 sm:grid-cols-2"
                >
                    {#each actions as action (action.href)}
                        <Link href={action.href} class="lx-command-action"
                            >{action.label}<ArrowUpRight
                                class="size-4 shrink-0"
                            /></Link
                        >
                    {/each}
                </nav>
            </article>
            <article class="lx-command-panel p-5" data-command-card>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-semibold">Aktivitas terbaru</h2>
                    <Link
                        href="/management/logs"
                        class="text-sm text-lx-cyan underline">Lihat audit</Link
                    >
                </div>
                <div class="mt-3 divide-y divide-white/10">
                    {#each recent as entry (entry.id)}
                        <Link
                            href={`/management/logs/${entry.id}`}
                            class="block py-3 text-sm hover:text-lx-cyan"
                        >
                            <p class="break-words">{entry.summary}</p>
                            <time
                                datetime={entry.created_at}
                                class="mt-1 block text-xs text-slate-300"
                                >{new Date(entry.created_at).toLocaleString(
                                    'id-ID',
                                )}</time
                            >
                        </Link>
                    {:else}
                        <p class="py-4 text-sm text-slate-300">
                            Belum ada aktivitas tercatat.
                        </p>
                    {/each}
                </div>
            </article>
        </div>
        <div aria-label="View As" class="flex flex-wrap gap-3">
            {#if role === 'superadmin'}
                <Link
                    as="button"
                    method="post"
                    href="/view-as"
                    data={{ role: 'management' }}
                    class="lx-pill-secondary">View As: Management</Link
                >
            {/if}
            {#if role === 'superadmin' || role === 'management'}
                <Link
                    as="button"
                    method="post"
                    href="/view-as"
                    data={{ role: 'user' }}
                    class="lx-command-action">View As: User</Link
                >
            {/if}
        </div>
    </div>
</section>
