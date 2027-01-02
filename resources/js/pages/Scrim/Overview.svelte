<script module lang="ts">
    import { dashboard } from '@/routes';

    export const layout = {
        breadcrumbs: [
            { title: 'Lobby', href: dashboard() },
            { title: 'Scrim Center', href: '/scrims' },
        ],
    };
</script>

<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import DivisionChip from '@/components/nexus/DivisionChip.svelte';
    import PageHead from '@/components/nexus/PageHead.svelte';
    import Readiness from '@/components/nexus/Readiness.svelte';
    import StatusChip, {
        statusLabels,
    } from '@/components/nexus/StatusChip.svelte';
    import CloseMatch from '@/components/scrims/CloseMatch.svelte';
    import LiveRsvp from '@/components/scrims/LiveRsvp.svelte';
    import { matchName, matchTime, rsvpState } from '@/components/scrims/match';
    import type { MatchSummary } from '@/components/scrims/match';

    type Tab = 'next' | 'plan' | 'result' | 'all';
    type Row = MatchSummary & {
        created_wib?: string | null;
        reason?: string | null;
    };
    let {
        tab,
        counts,
        matches,
        filters,
        canManage,
    }: {
        tab: Tab;
        counts: { next: number; plan: number; result: number } | null;
        matches: {
            data: Row[];
            total: number;
            current_page: number;
            last_page: number;
            prev_page_url: string | null;
            next_page_url: string | null;
        };
        filters: { q: string; status: string | null };
        canManage: boolean;
    } = $props();

    const division = $derived(
        new URLSearchParams(page.url.split('?')[1]).get('division'),
    );
    const address = (path: string, params: Record<string, string>) => {
        const query = new URLSearchParams(params);

        if (division) {
            query.set('division', division);
        }

        return query.size ? `${path}?${query}` : path;
    };
    const tabs = $derived<{ id: Tab; label: string; count?: number }[]>([
        { id: 'next', label: 'Mendatang & RSVP', count: counts?.next },
        { id: 'plan', label: 'Belum Dijadwalkan', count: counts?.plan },
        { id: 'result', label: 'Perlu Hasil', count: counts?.result },
        { id: 'all', label: 'Semua Match' },
    ]);
    const empty = $derived(
        {
            next: 'Belum ada scrim terjadwal',
            plan: 'Tidak ada match yang menunggu jadwal',
            result: 'Semua hasil sudah final',
            all:
                filters.q || filters.status
                    ? 'Tidak ada match yang cocok'
                    : 'Belum ada match',
        }[tab],
    );
    const manage = (match: Row, step?: string) =>
        `/management/scrims/${match.id}${step ? `?step=${step}` : ''}`;
    const calendar = (match: Row) =>
        `/calendar?date=${match.calendar_date}&event=${match.calendar_event_id}`;

    let closing = $state<number | null>(null);
    // Kept here because a match that someone else closed takes its card along.
    let refused = $state<{ id: number; name: string; messages: string[] }>();
    const orphaned = $derived(
        refused?.messages.length &&
            !matches.data.some((match) => match.id === refused?.id)
            ? refused
            : undefined,
    );

    const polling = $derived(matches.data.some((match) => match.rsvp));
    $effect(() => {
        if (!polling) {
            return;
        }

        const poll = router.poll(
            15000,
            { only: ['matches'] },
            { background: 'pause' },
        );

        return () => poll.stop();
    });

    function search(event: SubmitEvent & { currentTarget: HTMLFormElement }) {
        event.preventDefault();
        const form = new FormData(event.currentTarget);
        const params: Record<string, string> = { tab: 'all' };

        for (const key of ['q', 'status']) {
            const value = String(form.get(key) ?? '').trim();

            if (value) {
                params[key] = value;
            }
        }

        router.get(address('/scrims', params), {}, { preserveScroll: true });
    }
    const textLink =
        'nx-data inline-flex min-h-11 shrink-0 items-center text-[var(--nexus-cyan)] hover:underline md:min-h-0';
</script>

<AppHead title="Scrim Center — LX NEXUS" />

{#snippet create()}
    <div class="flex flex-wrap gap-2">
        <Link class="nx-btn" href="/management/scrims/maps">Foto Map</Link>
        {#key division}<Link
                href={address('/management/scrims/builder', {})}
                class="nx-btn nx-btn-gold self-start sm:self-auto"
                >+ Ajukan Scrim</Link
            >{/key}
    </div>
{/snippet}

<div class="min-w-0 space-y-6 [overflow-wrap:anywhere]">
    <PageHead
        code="02"
        eyebrow="Scrim Center & RSVP"
        title={canManage
            ? 'Manajemen Scrim & Kehadiran Live'
            : 'Jadwal Scrim & Kehadiran Live'}
        tone="gold"
        actions={canManage ? create : undefined}
    />

    {#if canManage}
        <nav
            aria-label="Daftar match"
            class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap"
        >
            {#each tabs as item (item.id)}
                {#key division}<Link
                        href={address('/scrims', { tab: item.id })}
                        preserveScroll
                        aria-current={tab === item.id ? 'page' : undefined}
                        class="nx-pill"
                        >{item.label}{item.count === undefined
                            ? ''
                            : ` (${item.count})`}</Link
                    >{/key}
            {/each}
        </nav>
    {/if}

    {#if tab === 'all'}
        {#key `${filters.q}|${filters.status}`}
            <form class="flex flex-wrap gap-2" role="search" onsubmit={search}>
                <input
                    class="nx-field sm:w-64"
                    type="search"
                    name="q"
                    maxlength="100"
                    aria-label="Cari lawan"
                    placeholder="Cari lawan"
                    value={filters.q}
                />
                <select
                    class="nx-field min-w-0 flex-1 sm:w-48 sm:flex-none"
                    name="status"
                    aria-label="Status"
                    value={filters.status ?? ''}
                    onchange={(event) =>
                        event.currentTarget.form?.requestSubmit()}
                >
                    <option value="">Semua status</option>
                    {#each Object.entries(statusLabels).filter(([key]) => !['DECLINED', 'CANCELLED'].includes(key)) as [value, label] (value)}
                        <option {value}>{label}</option>
                    {/each}
                </select>
                <button class="nx-btn">Cari</button>
            </form>
        {/key}
    {/if}

    {#if orphaned}
        <p role="alert" class="nx-raised border-[var(--nexus-red)] p-4 text-sm">
            <strong>{orphaned.name}</strong> sudah diubah pengurus lain, jadi
            alasan Anda tidak tersimpan. {orphaned.messages.join(' ')}
        </p>
    {/if}

    {#if !matches.data.length}
        <div class="nx-card p-8 text-center" data-state="empty">
            <p class="font-bold">{empty}</p>
            {#if division}<p
                    class="mt-1 text-sm text-[var(--nexus-text-muted)]"
                >
                    Ganti divisi di bilah atas untuk melihat yang lain.
                </p>{/if}
        </div>
    {:else if tab === 'next'}
        <ul class="grid gap-4 lg:grid-cols-2">
            {#each matches.data as match (match.id)}
                {@const state = rsvpState(match)}
                <li
                    class="nx-card nx-lift min-w-0 space-y-4 p-5"
                    data-match-id={match.id}
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <div class="flex flex-wrap items-center gap-2">
                            <DivisionChip
                                slug={match.division.slug}
                                suffix={match.series}
                            /><StatusChip status={match.status} />
                        </div>
                        <span
                            class="nx-data nx-tone text-[11px] uppercase"
                            data-tone={state.tone}>{state.text}</span
                        >
                    </div>
                    <div
                        class="flex flex-wrap items-end justify-between gap-x-3"
                    >
                        <div class="min-w-0">
                            <h2 class="font-bold">{matchName(match)}</h2>
                            <p
                                class="nx-data mt-0.5 text-[var(--nexus-text-muted)]"
                            >
                                {matchTime(match)}
                            </p>
                        </div>
                        {#key match.calendar_date}<Link
                                href={canManage
                                    ? manage(match)
                                    : calendar(match)}
                                class={textLink}
                                >{canManage
                                    ? 'Detail Scrim'
                                    : 'Lihat di Jadwal LX'} →<span
                                    class="sr-only"
                                >
                                    {matchName(match)}</span
                                ></Link
                            >{/key}
                    </div>
                    {#if match.series !== 'Zenaf'}<Readiness {match} />{/if}
                    {#if match.rsvp}
                        <div
                            class="flex flex-wrap items-center justify-between gap-2 border-t border-[var(--nx-hairline)] pt-3"
                        >
                            <span
                                class="nx-data text-[11px] text-[var(--nexus-text-muted)]"
                                >STATUS RSVP ANDA<span class="block"
                                    >Ditutup {match.rsvp_deadline_wib} WIB</span
                                ></span
                            >
                            <LiveRsvp
                                matchId={match.id}
                                response={match.rsvp}
                            />
                        </div>
                    {/if}
                </li>
            {/each}
        </ul>
    {:else if tab === 'plan'}
        <ul class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            {#each matches.data as match (match.id)}
                <li
                    class="nx-card nx-lift flex min-w-0 flex-col gap-3 p-4"
                    data-match-id={match.id}
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <DivisionChip
                            slug={match.division.slug}
                            suffix={match.series}
                        />
                        <StatusChip status={match.status} />
                    </div>
                    <div class="flex-1">
                        <h2 class="text-sm font-bold">{matchName(match)}</h2>
                        <p
                            class="nx-data mt-0.5 text-[var(--nexus-text-muted)]"
                        >
                            {match.date_wib
                                ? `Usulan ${matchTime(match)}`
                                : matchTime(match)}
                        </p>
                        <p
                            class="nx-data mt-1 text-[11px] text-[var(--nexus-text-muted)]"
                        >
                            Dibuat {match.created_wib} WIB
                        </p>
                    </div>
                    <div
                        class="flex flex-wrap items-center gap-1.5 border-t border-[var(--nx-hairline)] pt-3"
                    >
                        {#if closing !== match.id}
                            <Link
                                href={manage(match)}
                                class="nx-btn flex-1 bg-[rgb(34_211_238/18%)] text-[var(--nexus-cyan)]"
                                >{match.status === 'LIVE'
                                    ? 'Isi hasil'
                                    : ['PENDING', 'CONFIRMED'].includes(
                                            match.status,
                                        )
                                      ? 'Jadwalkan'
                                      : 'Lanjutkan'}<span class="sr-only">
                                    {matchName(match)}</span
                                ></Link
                            >
                        {/if}
                        {#if match.status !== 'LIVE'}
                            <CloseMatch
                                {match}
                                mode="decline"
                                failed={(messages) =>
                                    (refused = {
                                        id: match.id,
                                        name: matchName(match),
                                        messages,
                                    })}
                                bind:open={
                                    () => closing === match.id,
                                    (open) => (closing = open ? match.id : null)
                                }
                            />
                        {/if}
                    </div>
                </li>
            {/each}
        </ul>
    {:else if tab === 'result'}
        <ul class="grid gap-4 lg:grid-cols-2">
            {#each matches.data as match (match.id)}
                <li
                    class="nx-card nx-lift min-w-0 space-y-4 p-5"
                    data-match-id={match.id}
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <DivisionChip
                            slug={match.division.slug}
                            suffix={match.series}
                        />
                        <span class="nx-chip" data-tone="amber"
                            >{match.reason}</span
                        >
                    </div>
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="font-bold">{matchName(match)}</h2>
                            <p
                                class="nx-data mt-0.5 text-[var(--nexus-text-muted)]"
                            >
                                {matchTime(match)}
                            </p>
                        </div>
                        <Link href={manage(match)} class="nx-btn nx-btn-cyan"
                            >{match.status === 'PENDING'
                                ? 'Konfirmasi'
                                : match.status === 'COMPLETED'
                                  ? 'Finalisasi'
                                  : 'Isi hasil'}<span class="sr-only">
                                {matchName(match)}</span
                            ></Link
                        >
                    </div>
                </li>
            {/each}
        </ul>
    {:else}
        <ul class="nx-card divide-y divide-[var(--nx-hairline)]">
            {#each matches.data as match (match.id)}
                <li data-match-id={match.id}>
                    <Link
                        href={manage(match)}
                        class="grid gap-x-4 gap-y-1 p-3.5 hover:bg-[var(--nexus-raised)] focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] sm:grid-cols-[9rem_minmax(0,1fr)_auto_7rem] sm:items-center"
                    >
                        <span
                            ><DivisionChip
                                slug={match.division.slug}
                                suffix={match.series}
                            /></span
                        >
                        <span class="min-w-0 text-sm font-bold"
                            >{matchName(match)}</span
                        >
                        <span class="nx-data text-[var(--nexus-text-muted)]"
                            >{matchTime(match)}</span
                        >
                        <span class="sm:text-right"
                            ><StatusChip status={match.status} /></span
                        >
                    </Link>
                </li>
            {/each}
        </ul>
    {/if}

    {#if matches.last_page > 1}
        <nav
            aria-label="Halaman"
            class="flex flex-wrap items-center justify-between gap-3"
        >
            <span class="nx-data text-[var(--nexus-text-muted)]"
                >Halaman {matches.current_page} dari {matches.last_page} · {matches.total}
                match</span
            >
            {#key matches.current_page}
                <span class="flex gap-2">
                    {#if matches.prev_page_url}<Link
                            href={matches.prev_page_url}
                            class="nx-btn">Sebelumnya</Link
                        >{/if}
                    {#if matches.next_page_url}<Link
                            href={matches.next_page_url}
                            class="nx-btn">Berikutnya</Link
                        >{/if}
                </span>
            {/key}
        </nav>
    {/if}
</div>
