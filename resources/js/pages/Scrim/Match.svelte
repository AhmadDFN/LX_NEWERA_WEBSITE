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
    import { Link, router } from '@inertiajs/svelte';
    import { untrack } from 'svelte';
    import AppHead from '@/components/AppHead.svelte';
    import MatchHero from '@/components/nexus/MatchHero.svelte';
    import PageHead from '@/components/nexus/PageHead.svelte';
    import StatusChip from '@/components/nexus/StatusChip.svelte';
    import AgreementForm from '@/components/scrims/AgreementForm.svelte';
    import type { BuilderProps } from '@/components/scrims/AgreementForm.svelte';
    import CloseMatch from '@/components/scrims/CloseMatch.svelte';
    import LiveRsvp from '@/components/scrims/LiveRsvp.svelte';
    import { matchName } from '@/components/scrims/match';
    import type { MatchSummary } from '@/components/scrims/match';
    import MediaVault from '@/components/scrims/MediaVault.svelte';
    import Results from '@/components/scrims/Results.svelte';
    import Schedule from '@/components/scrims/Schedule.svelte';

    type Step = 'agreement' | 'schedule' | 'result' | 'media';
    let {
        builder,
        step,
        match,
    }: {
        builder: BuilderProps;
        step: Step;
        match:
            | (MatchSummary & {
                  open_room_at: string | null;
                  ends_at: string | null;
                  finalized: boolean;
                  games: { id: number; number: number }[];
                  past: boolean;
                  can: Record<
                      | 'edit'
                      | 'schedule'
                      | 'confirm'
                      | 'decline'
                      | 'cancel'
                      | 'result',
                      boolean
                  >;
              })
            | null;
    } = $props();

    const steps = $derived([
        ['agreement', 'Kesepakatan'],
        ['schedule', 'Jadwal'],
        ['result', 'Hasil'],
        ['media', 'SS & VOD'],
    ] as [Step, string][]);
    const closed = $derived(
        ['CANCELLED', 'DECLINED'].includes(match?.status ?? ''),
    );
    const reached = $derived.by(() => {
        if (!match || ['BID', 'NEGOTIABLE'].includes(match.status)) {
            return 0;
        }

        if (match.status === 'COMPLETED') {
            return match.finalized ? 3 : 2;
        }

        return match.status === 'LIVE' ||
            (match.status === 'CONFIRMED' && match.past)
            ? 2
            : 1;
    });
    const progress = (index: number) =>
        closed
            ? { text: '', tone: 'muted' }
            : index < reached
              ? { text: 'Selesai', tone: 'emerald' }
              : index === reached
                ? { text: 'Sekarang', tone: 'cyan' }
                : { text: 'Nanti', tone: 'muted' };
    const title = $derived(match ? matchName(match) : 'Buat Scrim Baru');
    // Back to the list that holds this match now.
    const back = $derived.by(() => {
        if (!match) {
            return '/scrims?tab=plan';
        }

        if (closed || (match.status === 'COMPLETED' && match.finalized)) {
            return '/scrims?tab=all';
        }

        if (!match.scheduled && match.status !== 'COMPLETED') {
            return '/scrims?tab=plan';
        }

        return match.past || match.status === 'COMPLETED'
            ? '/scrims?tab=result'
            : '/scrims';
    });
    let declining = $state(false);

    // The version this page's forms were opened with. Our own saves move it;
    // a version that arrives any other way belongs to another admin.
    let seen = $state(untrack(() => match?.version));
    let problems = $state<string[]>([]);
    const editing = $derived(step === 'agreement' || step === 'schedule');
    const stale = $derived(editing && match !== null && match.version !== seen);
    const saved = () => {
        seen = match?.version;
        problems = [];
    };
    const failed = (messages: string[]) => (problems = messages);

    const polling = $derived(Boolean(match?.rsvp));
    $effect(() => {
        if (!polling) {
            return;
        }

        const poll = router.poll(
            15000,
            { only: ['match'] },
            { background: 'pause' },
        );

        return () => poll.stop();
    });
</script>

<AppHead title={`${title} — LX NEXUS`} />

<div class="min-w-0 space-y-6 [overflow-wrap:anywhere]">
    <div>
        {#key back}<Link
                href={back}
                class="nx-data mb-3 inline-flex min-h-11 items-center text-[var(--nexus-cyan)] hover:underline md:min-h-0"
                >← Scrim Center</Link
            >{/key}
        {#snippet status()}{#if match}<span class="self-start sm:self-auto"
                    ><StatusChip status={match.status} /></span
                >{/if}{/snippet}
        <PageHead
            code="02"
            eyebrow="Scrim Center / Match"
            {title}
            tone="gold"
            actions={match ? status : undefined}
        />
    </div>

    {#if match}
        <div class="nx-raised flex flex-wrap gap-x-5 gap-y-2 p-4 text-sm">
            <span
                >{match.date_wib ?? 'Belum dijadwalkan'} · {match.open_room_wib ??
                    '—'} WIB</span
            >
            <strong>{match.series ?? '—'}</strong>
            {#if builder.match?.negotiation_notes}<p
                    class="w-full whitespace-pre-wrap"
                >
                    {builder.match.negotiation_notes}
                </p>{/if}
        </div>
    {/if}
    {#if match?.scheduled && match.series !== 'Zenaf' && !match.past && !closed && match.status !== 'COMPLETED'}
        {#snippet rsvp()}
            <span class="nx-eyebrow"
                >Status RSVP Anda{match?.rsvp?.mine
                    ? ''
                    : ' · belum dijawab'}</span
            >
            {#if match?.rsvp}<LiveRsvp
                    matchId={match.id}
                    response={match.rsvp}
                    primary
                />{/if}
        {/snippet}
        <MatchHero {match} footer={match.rsvp ? rsvp : undefined} />
    {/if}

    <nav
        aria-label="Langkah match"
        class="grid grid-cols-2 gap-3 lg:grid-cols-4"
    >
        {#each steps as [id, label], index (id)}
            {@const state = progress(index)}
            {#snippet card()}
                <span
                    class="nx-tone flex justify-between font-mono text-[11px] uppercase"
                    data-tone={state.tone}
                    ><span>0{index + 1}</span><span>{state.text}</span></span
                >
                <span class="mt-1 block text-sm font-semibold">{label}</span>
            {/snippet}
            {#if match}
                {#key match.id}<Link
                        href={`/management/scrims/${match.id}?step=${id}`}
                        preserveScroll
                        aria-current={step === id ? 'step' : undefined}
                        class="nx-step min-w-0">{@render card()}</Link
                    >{/key}
            {:else}
                <div
                    class={['nx-step min-w-0', index && 'opacity-60']}
                    aria-current={index ? undefined : 'step'}
                >
                    {@render card()}
                </div>
            {/if}
        {/each}
    </nav>

    <section
        class="nx-card min-w-0 space-y-4 p-5"
        aria-labelledby="step-heading"
    >
        <h2 id="step-heading" class="nx-label">
            // {steps.find(([id]) => id === step)?.[1]}
        </h2>
        {#if step === 'agreement'}
            {#if match && !match.can.edit}
                <p class="text-sm text-[var(--nexus-text-muted)]">
                    {closed
                        ? 'Match sudah ditutup. Kesepakatan hanya bisa dibaca.'
                        : 'Kesepakatan ini hanya bisa dibaca.'}
                </p>
            {/if}
            {#key `${match?.id}-${seen}`}
                <AgreementForm
                    {builder}
                    editable={!match || match.can.edit}
                    {saved}
                />
            {/key}
            {#if match?.can.decline}
                <div class="border-t border-[var(--nx-hairline)] pt-4">
                    <CloseMatch
                        {match}
                        mode="decline"
                        bind:open={declining}
                        {failed}
                        {saved}
                    />
                </div>
            {/if}
        {:else if match && step === 'schedule'}
            {#key `${match.id}-${seen}`}<Schedule
                    {match}
                    interval={builder.startIntervalMinutes}
                    {failed}
                    {saved}
                />{/key}
        {:else if match && step === 'result'}
            {#if match.can.result}
                {#key match.id}<Results
                        matchId={match.id}
                        changed={() =>
                            router.reload({
                                only: ['match'],
                                onSuccess: saved,
                            })}
                    />{/key}
            {:else}
                <div class="py-6 text-center">
                    <p class="nx-eyebrow" data-tone="cyan">
                        {closed ? 'Match ditutup' : 'Belum bisa diisi'}
                    </p>
                    <p class="mt-1 font-semibold">
                        {closed
                            ? 'Tidak ada hasil untuk match ini'
                            : match.can.confirm
                              ? 'Konfirmasi match di langkah Jadwal lebih dulu'
                              : 'Skor dapat diisi setelah match dikonfirmasi'}
                    </p>
                </div>
            {/if}
        {:else if match}
            {#key match.id}<MediaVault
                    matchId={match.id}
                    games={match.games}
                    {closed}
                />{/key}
        {/if}
        {#if stale || problems.length}
            <div
                role="alert"
                class="nx-raised flex flex-wrap items-center justify-between gap-3 border-[var(--nexus-red)] p-4 text-sm"
            >
                <div class="min-w-0 flex-1 basis-60 space-y-1">
                    {#each problems as problem, index (index)}<p
                            class="text-[var(--nexus-red)]"
                        >
                            {problem}
                        </p>{/each}
                    {#if stale}<p>
                            Match ini baru saja diubah pengurus lain. Isian Anda
                            belum tersimpan. Muat ulang untuk melihat versi
                            terbaru.
                        </p>{/if}
                </div>
                {#if stale}<button
                        type="button"
                        class="nx-btn"
                        onclick={() => router.reload({ onSuccess: saved })}
                        >Muat ulang</button
                    >{/if}
            </div>
        {/if}
    </section>
</div>
