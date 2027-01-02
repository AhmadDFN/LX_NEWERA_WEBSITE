<script lang="ts">
    import Lock from 'lucide-svelte/icons/lock';
    import Radar from 'lucide-svelte/icons/radar';
    import { onMount, tick } from 'svelte';
    import { randomIndex } from '@/lib/draft';
    import { MAP_POOLS, drawMaps, emptyMapDraw } from '@/lib/draftMaps';
    import type { MapMode, MapSeries, MapName } from '@/lib/draftMaps';
    import type { DraftSession } from '@/lib/draftSession.svelte';
    import MapFilm from './MapFilm.svelte';

    let { session, ondone }: { session: DraftSession; ondone: () => void } =
        $props();
    const modes: MapMode[] = ['warfare', 'detonation', 'operation'];
    const series: MapSeries[] = [1, 2, 3, 4];
    const draw = $derived(session.maps);
    const pool = $derived(MAP_POOLS[draw.mode]);
    const count = $derived(pool.length - draw.excluded.length);
    const complete = $derived(draw.picks.length === draw.series);
    const locked = $derived(draw.picks.length > 0);
    const qualityOptions = {
        full: '3D penuh',
        light: '3D ringan',
        flat: 'Tanpa 3D',
    };
    let quality = $state<keyof typeof qualityOptions>('full');
    let sound = $state(true);
    let film = $state.raw<string[]>([]);
    let modal: HTMLDialogElement;
    let full = $state(false);
    let reduced = $state(false);
    let board: HTMLElement;
    onMount(() => {
        const media = matchMedia('(prefers-reduced-motion: reduce)');
        const check = () => {
            reduced = media.matches;

            if (reduced && film.length) {
                finish();
            }
        };
        check();
        media.addEventListener('change', check);

        try {
            const saved = localStorage.getItem('lx-draft-view');
            quality =
                saved === 'flat' ? 'flat' : saved === 'lite' ? 'light' : 'full';
            sound = localStorage.getItem('lx-draft-sound') !== 'off';
        } catch {
            /* Storage is optional. */
        }

        return () => media.removeEventListener('change', check);
    });
    function mute() {
        sound = !sound;

        try {
            localStorage.setItem('lx-draft-sound', sound ? 'on' : 'off');
        } catch {
            /* Session only. */
        }
    }
    function exclude(name: MapName) {
        const excluded = draw.excluded.includes(name)
            ? draw.excluded.filter((x) => x !== name)
            : [...draw.excluded, name];
        session.setMaps({ ...draw, excluded });
    }
    let filmTotal = $state(0);
    let filmStart = $state(0);
    async function play(names: string[], total = names.length) {
        if (!reduced) {
            filmTotal = total;
            filmStart = draw.picks.length - names.length;
            film = [...names];
            modal.showModal();
        } else {
            await tick();
            board.focus();
        }
    }
    function finish() {
        film = [];
        full = false;
        modal.close();
        board.focus();
    }
    function pick(action: 'one' | 'all' | 'reroll') {
        if (film.length) {
            return;
        }

        const before = draw;
        const result = drawMaps(before, action, randomIndex);

        if (before === result) {
            return;
        }

        session.setMaps(result);
        void play(
            result.picks.slice(action === 'reroll' ? 0 : before.picks.length),
            result.series,
        );
    }
</script>

<section
    aria-labelledby="map-title"
    class="grid min-w-0 items-start gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]"
>
    <div class="nx-card min-w-0 space-y-5 p-4 sm:p-6">
        <div>
            <p class="nx-label" data-tone="cyan">01 / Pengaturan</p>
            <h2 id="map-title" class="mt-1 text-2xl font-black">Map Draw</h2>
        </div>
        <fieldset disabled={locked} class="space-y-4 disabled:opacity-75">
            <label class="block text-sm font-bold"
                >Mode permainan
                <select
                    class="nx-field mt-2 w-full capitalize"
                    value={draw.mode}
                    onchange={(e) =>
                        session.setMaps(
                            emptyMapDraw(
                                e.currentTarget.value as MapMode,
                                draw.series,
                            ),
                        )}
                >
                    {#each modes as m (m)}<option value={m}
                            >{m[0].toUpperCase() + m.slice(1)}</option
                        >{/each}
                </select></label
            >
            <div
                role="group"
                aria-label="Format pertandingan"
                class="grid grid-cols-4 gap-2"
            >
                {#each series as n (n)}
                    <button
                        type="button"
                        aria-pressed={draw.series === n}
                        class="min-h-11 rounded-lg border border-white/15 font-bold aria-pressed:border-cyan-300 aria-pressed:bg-cyan-300/15 aria-pressed:text-cyan-200"
                        onclick={() => session.setMaps({ ...draw, series: n })}
                        >BO{n}</button
                    >
                {/each}
            </div>
            <p class="text-sm text-slate-300">
                {draw.series % 2 === 0
                    ? draw.series + ' game tetap, hasil bisa seri.'
                    : draw.series === 3
                      ? 'Menang dua game untuk mengunci seri.'
                      : 'Satu game penentu.'}
            </p>
            <details class="rounded-xl border border-white/10 bg-black/15 px-3">
                <summary class="cursor-pointer py-3 text-sm font-semibold"
                    >Pool map · {count}/{pool.length} aktif</summary
                >
                <p class="text-sm text-slate-400">
                    Hilangkan centang untuk mengecualikan map.
                </p>
                {#each pool as name (name)}
                    <label class="flex min-h-11 items-center gap-3"
                        ><input
                            type="checkbox"
                            class="size-5 accent-cyan-300"
                            checked={!draw.excluded.includes(name)}
                            onchange={() => exclude(name)}
                        />{name}</label
                    >
                {/each}
            </details>
        </fieldset>
        {#if locked}
            <button
                type="button"
                class="nx-btn"
                onclick={() => {
                    if (
                        confirm(
                            'Hapus hasil dan riwayat map untuk mengubah pengaturan?',
                        )
                    ) {
                        session.setMaps({ ...draw, picks: [], history: [] });
                    }
                }}>Atur ulang map</button
            >
        {/if}
        <div class="flex flex-wrap gap-2">
            <select
                aria-label="Kualitas animasi map"
                class="nx-field min-h-11 flex-1"
                bind:value={quality}
                >{#each Object.entries(qualityOptions) as [key, label] (key)}<option
                        value={key}>{label}</option
                    >{/each}</select
            >
            <button
                type="button"
                class="nx-btn"
                aria-pressed={sound}
                onclick={mute}>Suara {sound ? 'aktif' : 'mati'}</button
            >
        </div>
        {#if reduced}<p class="text-sm text-slate-300">
                Pengurangan gerak aktif. Hasil langsung ditampilkan.
            </p>{/if}
    </div>
    <div class="nx-card min-w-0 overflow-hidden">
        <div
            class="relative isolate overflow-hidden border-b border-cyan-200/20 bg-[radial-gradient(circle_at_88%_55%,#16566b,#0b1829_60%)] p-5 sm:p-7"
        >
            <Radar
                class="absolute -top-7 -right-5 -z-10 size-48 text-cyan-200/25"
                strokeWidth={0.6}
            />
            <p class="nx-label" data-tone="cyan">02 / Orbital Recon</p>
            <h3 class="my-2 text-2xl font-black capitalize">
                {draw.mode} · BO{draw.series}
            </h3>
            <p class="text-sm text-slate-200">
                Setiap map hanya bisa terpilih sekali per seri.
            </p>
        </div>
        <div class="space-y-4 p-4 sm:p-6">
            <div
                tabindex="-1"
                bind:this={board}
                class="space-y-2 outline-none"
                aria-label="Urutan map"
                role="group"
                aria-live={film.length ? 'off' : 'polite'}
            >
                {#each series.slice(0, draw.series) as n (n)}
                    {@const name = draw.picks[n - 1]}
                    <div
                        class="flex min-h-16 items-center gap-4 rounded-xl border px-4 {name
                            ? 'border-cyan-300/35 bg-cyan-300/5'
                            : 'border-dashed border-white/15 text-slate-400'}"
                    >
                        <span class="font-mono text-sm text-cyan-200">0{n}</span
                        >
                        <span class="grow font-bold"
                            >{name ?? 'Belum diundi'}</span
                        >
                        {#if name}<Radar
                                class="size-5 text-cyan-300"
                            />{:else}<Lock class="size-4" />{/if}
                    </div>
                {/each}
            </div>
            {#if count < draw.series}<p
                    role="alert"
                    class="text-sm text-amber-200"
                >
                    BO{draw.series} perlu {draw.series} map berbeda. Aktifkan lebih
                    banyak map, ubah mode atau pilih seri lebih pendek.
                </p>{/if}
            <div class="flex flex-wrap gap-2">
                {#if !complete}
                    <button
                        type="button"
                        class="nx-btn nx-btn-gold grow"
                        disabled={count < draw.series}
                        onclick={() => pick('all')}
                        >{locked ? 'Undi sisanya' : 'Undi semua map'}</button
                    >
                    {#if draw.series - draw.picks.length > 1}<button
                            type="button"
                            class="nx-btn grow"
                            disabled={count < draw.series}
                            onclick={() => pick('one')}>Undi satu map</button
                        >{/if}
                {:else}
                    <button
                        type="button"
                        class="nx-btn nx-btn-gold grow"
                        onclick={ondone}>Lihat hasil</button
                    >
                    <button
                        type="button"
                        class="nx-btn"
                        onclick={() => pick('reroll')}>Undi ulang seri</button
                    >
                {/if}
                {#if locked && !reduced}<button
                        type="button"
                        class="nx-btn"
                        onclick={() => play(draw.picks, draw.series)}
                        >Putar ulang film</button
                    >{/if}
            </div>
            {#if draw.history.length}
                <details>
                    <summary class="cursor-pointer py-3"
                        >Riwayat undian ({draw.history.length})</summary
                    >
                    <ol class="space-y-2 text-sm text-slate-300">
                        {#each draw.history as maps, i (i)}<li>
                                {i + 1}. {maps.join(' → ')}
                            </li>{/each}
                    </ol>
                </details>
            {/if}
        </div>
    </div>
</section>

<dialog
    bind:this={modal}
    aria-label="Film undian map"
    oncancel={(e) => {
        e.preventDefault();
        finish();
    }}
    class="m-auto max-h-dvh max-w-full overflow-hidden bg-[#040e19] text-white backdrop:bg-black/90 {full
        ? 'h-dvh w-screen'
        : 'w-[min(96vw,1100px)] rounded-2xl'}"
>
    {#if film.length}
        <div class="flex flex-col {full ? 'h-full' : 'h-[min(88dvh,700px)]'}">
            <div class="relative min-h-0 grow">
                <MapFilm
                    maps={film}
                    total={filmTotal}
                    start={filmStart}
                    {quality}
                    {sound}
                    onfinish={finish}
                />
            </div>
            <div
                class="flex flex-wrap items-center justify-center gap-2 border-t border-white/10 p-2 pb-[max(8px,env(safe-area-inset-bottom))]"
            >
                <button
                    type="button"
                    class="nx-btn text-sm"
                    aria-pressed={sound}
                    onclick={mute}>{sound ? 'Bisukan' : 'Suara'}</button
                >
                <button
                    type="button"
                    class="nx-btn text-sm"
                    aria-pressed={full}
                    onclick={() => (full = !full)}
                    >{full ? 'Perkecil' : 'Layar penuh'}</button
                >
                <button
                    type="button"
                    class="nx-btn nx-btn-cyan text-sm"
                    onclick={finish}>Lewati</button
                >
            </div>
        </div>
    {/if}
</dialog>
