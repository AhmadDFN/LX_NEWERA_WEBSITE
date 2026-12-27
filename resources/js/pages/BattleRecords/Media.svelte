<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import DivisionChip from '@/components/nexus/DivisionChip.svelte';
    import Drawer from '@/components/nexus/Drawer.svelte';
    import PageHead from '@/components/nexus/PageHead.svelte';
    import {
        day,
        kinds,
        part,
        resultLabel,
        states,
    } from '@/components/scrims/media';
    import type { GalleryItem } from '@/components/scrims/media';
    import MediaActions from '@/components/scrims/MediaActions.svelte';
    import MediaPanel from '@/components/scrims/MediaPanel.svelte';
    import MediaPreview from '@/components/scrims/MediaPreview.svelte';
    import RecordTabs from '@/components/scrims/RecordTabs.svelte';
    import { outcomeTones } from '@/lib/battlePerformance';

    type Filters = {
        division?: string;
        kind?: string;
        state?: string;
        match?: string;
    };
    type Match = {
        id: number;
        opponent: string | null;
        division: string | null;
        team: string | null;
        date: string | null;
    };
    let {
        items,
        filters,
        match,
        reviewCount,
        canManage,
    }: {
        items: {
            data: GalleryItem[];
            total: number;
            current_page: number;
            last_page: number;
        };
        filters: Filters;
        match: { id: number; opponent: string | null } | null;
        reviewCount: number | null;
        canManage: boolean;
    } = $props();

    let open = $state<GalleryItem | null>(null);
    let picking = $state(false);
    let matches = $state<Match[] | null>(null);
    let failed = $state(false);
    let search = $state('');
    let notice = $state('');
    let timer: ReturnType<typeof setTimeout>;
    let pending: { cancel: () => void } | undefined;

    const kindTabs = [
        ['', 'Semua jenis'],
        ['screenshot', 'Scoreboard'],
        ['vod', 'VOD Review'],
        ['evidence', 'Bukti'],
    ];
    const stateTabs = [
        ['', 'Aktif'],
        ['review', 'Perlu ditinjau'],
        ['visible', 'Terlihat anggota'],
        ['archived', 'Arsip'],
    ];

    function url(changes: Partial<Filters> & { page?: number }) {
        const params = new URLSearchParams();

        for (const [key, value] of Object.entries({ ...filters, ...changes })) {
            if (value) {
                params.set(key, String(value));
            }
        }

        return `/battle-records/media${params.size ? `?${params}` : ''}`;
    }
    function changed() {
        notice = 'Akses media diperbarui.';
        router.reload({
            only: ['items', 'reviewCount'],
            onSuccess: () => {
                // The last card of the last page just left the list.
                if (items.current_page > items.last_page) {
                    router.visit(url({ page: items.last_page }), {
                        preserveState: true,
                        replace: true,
                    });
                }
            },
        });
    }
    function loadMatches() {
        const stop = () => {
            failed = true;

            return false;
        };
        failed = false;
        pending?.cancel();
        router.reload({
            only: ['matches'],
            data: { opponent: search.trim() },
            preserveUrl: true,
            // Only the newest search may answer.
            onCancelToken: (token) => (pending = token),
            onSuccess: ({ props }) => (matches = props.matches as Match[]),
            onHttpException: stop,
            onNetworkError: stop,
        });
    }
    function pick() {
        picking = true;
        search = '';
        matches = null;
        loadMatches();
    }
</script>

<AppHead title="Media & VOD — LX NEXUS" />

{#snippet pills(label: string, key: 'kind' | 'state', tabs: string[][])}
    <nav aria-label={label} class="flex gap-1.5 overflow-x-auto lg:flex-wrap">
        {#each tabs as [value, text] (value)}
            {#key url({ [key]: value })}<Link
                    href={url({ [key]: value })}
                    preserveScroll
                    aria-current={(filters[key] ?? '') === value
                        ? 'page'
                        : undefined}
                    class="nx-pill shrink-0"
                    >{text}{value === 'review' && reviewCount
                        ? ` ${reviewCount}`
                        : ''}</Link
                >{/key}
        {/each}
    </nav>
{/snippet}

<div class="min-w-0 space-y-5 [overflow-wrap:anywhere]">
    <PageHead
        code="04"
        eyebrow="Battle Records & Media"
        title="Galeri Scoreboard & VOD Review"
        tone="emerald"
    >
        {#snippet actions()}
            {#if canManage}<button
                    type="button"
                    class="nx-btn nx-btn-gold"
                    onclick={pick}>+ Tambah Media</button
                >{/if}
        {/snippet}
    </PageHead>
    <RecordTabs active="media" division={filters.division} {reviewCount} />
    <p role="status" class="sr-only">{notice}</p>

    {#if filters.match}
        <div class="flex flex-wrap items-center gap-2">
            <span class="nx-label">Match:</span>
            {#key url({ match: '' })}<Link
                    href={url({ match: '' })}
                    class="nx-pill whitespace-normal"
                    aria-current="true"
                    >{match
                        ? `vs ${match.opponent || 'Lawan belum diisi'}`
                        : 'Tidak ditemukan'} ✕<span class="sr-only">
                        Hapus saringan match</span
                    ></Link
                >{/key}
        </div>
    {/if}
    <div
        class="nx-raised flex flex-col gap-3 px-3 py-2.5 xl:flex-row xl:items-center xl:justify-between"
    >
        {@render pills('Jenis media', 'kind', kindTabs)}
        {#if canManage}{@render pills('Status akses', 'state', stateTabs)}{/if}
    </div>

    {#if items.data.length}
        <ul class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
            {#each items.data as item (item.id)}
                <li class="nx-card nx-lift flex min-w-0 flex-col">
                    <button
                        type="button"
                        class="block w-full overflow-hidden rounded-t-[0.6rem] focus-visible:outline-2 focus-visible:outline-[var(--nexus-cyan)]"
                        aria-label={`Buka ${kinds[item.kind].label} vs ${item.opponent || 'lawan belum diisi'}, ${part(item)}`}
                        onclick={() => (open = item)}
                        ><MediaPreview
                            {item}
                            opponent={item.opponent}
                        /></button
                    >
                    <div class="flex flex-1 flex-col gap-2.5 p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span
                                class="nx-chip"
                                data-tone={kinds[item.kind].tone}
                                >{kinds[item.kind].label}</span
                            ><DivisionChip slug={item.division ?? ''} />
                        </div>
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="min-w-0 text-base font-bold">
                                vs {item.opponent || 'Lawan belum diisi'}
                            </h2>
                            {#if item.result}<span
                                    class="nx-chip shrink-0"
                                    data-tone={outcomeTones[item.result.result]}
                                    >{resultLabel(item.result)}</span
                                >{/if}
                        </div>
                        <div
                            class="nx-data flex flex-wrap items-center justify-between gap-2 text-[11px] text-[var(--nexus-text-muted)]"
                        >
                            <span>{day(item.date)} · {part(item)}</span>
                            {#if item.visibility}<span
                                    class="nx-chip"
                                    data-tone={states[item.visibility].tone}
                                    >{states[item.visibility].label}</span
                                >{/if}
                        </div>
                        {#if canManage}
                            <div
                                class="mt-auto border-t border-[var(--nx-hairline)] pt-3"
                            >
                                <MediaActions {item} {changed} />
                            </div>
                        {/if}
                    </div>
                </li>
            {/each}
        </ul>
    {:else}
        <div class="nx-card p-8 text-center" data-state="empty">
            <p class="font-bold">
                {filters.state === 'review'
                    ? 'Tidak ada media yang menunggu'
                    : 'Belum ada media untuk filter ini'}
            </p>
            <p class="mt-1 text-sm text-[var(--nexus-text-muted)]">
                {canManage
                    ? 'Media ditambahkan dari halaman match, langkah Media.'
                    : 'Media tampil di sini setelah disetujui pengurus.'}
            </p>
        </div>
    {/if}

    {#if items.last_page > 1}
        <nav
            aria-label="Halaman galeri"
            class="flex flex-wrap items-center justify-between gap-3"
        >
            <span class="nx-data text-xs text-[var(--nexus-text-muted)]"
                >Halaman {items.current_page} dari {items.last_page} · {items.total}
                media</span
            >
            {#key url({ page: items.current_page })}
                <span class="flex gap-2">
                    {#if items.current_page > 1}<Link
                            href={url({ page: items.current_page - 1 })}
                            class="nx-btn">Sebelumnya</Link
                        >{/if}
                    {#if items.current_page < items.last_page}<Link
                            href={url({ page: items.current_page + 1 })}
                            class="nx-btn">Berikutnya</Link
                        >{/if}
                </span>
            {/key}
        </nav>
    {/if}
</div>

{#if open}<MediaPanel
        item={open}
        {canManage}
        {changed}
        onclose={() => (open = null)}
    />{/if}
{#if picking}
    <Drawer
        title="Tambah media"
        onclose={() => {
            clearTimeout(timer);
            picking = false;
        }}
    >
        {#snippet header()}<p class="nx-eyebrow mb-1" data-tone="gold">
                Pilih match
            </p>{/snippet}
        <input
            type="search"
            class="nx-field"
            aria-label="Cari lawan"
            placeholder="Cari lawan"
            maxlength="100"
            bind:value={search}
            oninput={() => {
                clearTimeout(timer);
                timer = setTimeout(loadMatches, 300);
            }}
        />
        <p class="text-xs text-[var(--nexus-text-muted)]">
            Match yang dipilih membuka langkah Media. Formulir unggah hanya ada
            di sana.
        </p>
        {#if failed}<div role="alert" class="space-y-2 text-sm">
                <p>Daftar match tidak dapat dimuat.</p>
                <button type="button" class="nx-btn" onclick={loadMatches}
                    >Coba lagi</button
                >
            </div>{/if}
        <ul class="space-y-2" aria-busy={!matches}>
            {#each matches ?? [] as option (option.id)}
                <li>
                    <Link
                        href={`/management/scrims/${option.id}?step=media`}
                        class="nx-raised nx-lift flex min-h-11 items-center justify-between gap-2 p-3 focus-visible:outline-2 focus-visible:outline-[var(--nexus-cyan)]"
                        ><span class="min-w-0"
                            ><strong class="block text-sm"
                                >vs {option.opponent ||
                                    'Lawan belum diisi'}</strong
                            ><span
                                class="nx-data block text-[11px] text-[var(--nexus-text-muted)]"
                                >{[day(option.date), option.team]
                                    .filter(Boolean)
                                    .join(' · ')}</span
                            ></span
                        ><DivisionChip slug={option.division ?? ''} /></Link
                    >
                </li>
            {:else}{#if !failed}<li
                        class="text-sm text-[var(--nexus-text-muted)]"
                    >
                        {matches ? 'Tidak ada match yang cocok.' : 'Memuat…'}
                    </li>{/if}{/each}
        </ul>
    </Drawer>
{/if}
