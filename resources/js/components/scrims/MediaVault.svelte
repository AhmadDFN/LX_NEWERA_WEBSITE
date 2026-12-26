<script lang="ts">
    import { untrack } from 'svelte';

    type Media = {
        id: number;
        visibility: keyof typeof states;
        kind: 'screenshot' | 'evidence' | 'vod';
        game_id: number | null;
        width: number | null;
        height: number | null;
        download_url: string | null;
        vod_url: string | null;
    };

    let { matchId, member = false }: { matchId: number; member?: boolean } =
        $props();
    const states = {
        PRIVATE: 'Privat',
        MEMBER_VISIBLE: 'Disetujui untuk anggota',
        ARCHIVED: 'Diarsipkan',
    };
    let filter = $state('');
    let visibility = $state('');
    let game = $state<number>();
    const labels = {
        screenshot: 'Tangkapan layar',
        evidence: 'Bukti',
        vod: 'VOD',
    };
    const vodPattern =
        /^https:\/\/(?:(?:www\.)?youtube\.com\/watch\?v=[\w-]{11}|youtu\.be\/[\w-]{11}|(?:www\.)?twitch\.tv\/videos\/\d{1,20})$/;
    const control =
        'min-h-11 w-full rounded border border-white/25 bg-slate-950 p-2 text-white focus-visible:outline-2 focus-visible:outline-cyan-300';
    const action =
        'inline-flex min-h-11 items-center justify-center rounded px-3 font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-cyan-300 disabled:opacity-50 motion-safe:active:scale-[0.97]';
    let endpoint = $derived(
        `${member ? '' : '/management'}/scrims/${matchId}/media`,
    );
    let kind = $state<Media['kind']>('screenshot');
    let items = $state<Media[]>([]);
    let page = $state(1);
    let more = $state(false);
    let busy = $state(false);
    let error = $state('');
    let message = $state('');
    let controller: AbortController;

    $effect(() => {
        const id = endpoint;
        controller = new AbortController();
        kind = 'screenshot';
        items = [];
        page = 1;
        more = false;

        if (id && matchId > 0) {
            untrack(() => load(1));
        }

        return () => controller.abort();
    });

    async function request(url: string, signal: AbortSignal, body?: FormData) {
        const headers = new Headers({ Accept: 'application/json' });

        if (body) {
            const token = document.cookie
                .split('; ')
                .find((cookie) => cookie.startsWith('XSRF-TOKEN='));

            if (!token) {
                throw new Error('Muat ulang halaman untuk memperbarui sesi.');
            }

            headers.set(
                'X-XSRF-TOKEN',
                decodeURIComponent(token.slice('XSRF-TOKEN='.length)),
            );
        }

        const response = await fetch(url, {
            method: body ? 'POST' : 'GET',
            body,
            headers,
            signal,
            mode: 'same-origin',
            credentials: 'same-origin',
            cache: 'no-store',
            redirect: 'error',
        });

        if (response.status === 422) {
            const { errors } = await response.json();

            throw new Error(
                errors?.game_id?.[0] ??
                    errors?.file?.[0] ??
                    errors?.vod_url?.[0] ??
                    'Periksa data media.',
            );
        }

        if ([401, 419].includes(response.status)) {
            throw new Error('Sesi berakhir. Muat ulang halaman.');
        }

        if (response.status === 403) {
            throw new Error('Anda tidak memiliki akses ke media ini.');
        }

        if (response.status === 429) {
            throw new Error(
                'Terlalu banyak permintaan. Coba lagi sebentar lagi.',
            );
        }

        if (!response.ok) {
            throw new Error('Media tidak tersedia. Coba lagi.');
        }

        return response.json();
    }

    async function load(target: number, saved = false) {
        const { signal } = controller;
        busy = true;
        error = '';
        message = saved ? 'Media tersimpan. Memuat daftar…' : 'Memuat media…';

        try {
            const params = new URLSearchParams({ page: String(target) });

            if (filter) {
                params.set('kind', filter);
            }

            if (!member && visibility) {
                params.set('visibility', visibility);
            }

            if (game) {
                params.set('game_id', String(game));
            }

            items = [];
            const result = await request(`${endpoint}?${params}`, signal);

            if (signal.aborted) {
                return;
            }

            items = result.data;
            page = target;
            more = result.has_more;
            message = saved
                ? 'Media tersimpan.'
                : `Halaman ${page}: ${items.length} media.`;
        } catch (reason) {
            if (signal.aborted) {
                return;
            }

            message = saved ? 'Media tersimpan.' : '';
            error =
                reason instanceof Error && !(reason instanceof TypeError)
                    ? reason.message
                    : 'Daftar media gagal dimuat.';
        } finally {
            if (!signal.aborted) {
                busy = false;
            }
        }
    }

    async function change(item: Media, state: Media['visibility']) {
        if (busy) {
            return;
        }

        if (
            state === 'MEMBER_VISIBLE' &&
            !window.confirm(
                `Izinkan anggota membuka ${labels[item.kind]} #${item.id}? Tautan atau salinan yang sudah dibagikan tidak dapat ditarik kembali.`,
            )
        ) {
            return;
        }

        const { signal } = controller;
        const body = new FormData();
        body.set('_method', 'PATCH');
        body.set('visibility', state);
        busy = true;
        error = '';
        message = 'Memperbarui akses…';

        try {
            await request(`${endpoint}/${item.id}/visibility`, signal, body);

            if (!signal.aborted) {
                await load(
                    items.length === 1 && visibility && page > 1
                        ? page - 1
                        : page,
                    true,
                );
            }
        } catch {
            if (signal.aborted) {
                return;
            }

            error = 'Status akses belum terkonfirmasi. Muat ulang daftar.';
            message = '';
            busy = false;
        }
    }

    async function save(
        event: SubmitEvent & { currentTarget: HTMLFormElement },
    ) {
        event.preventDefault();

        if (busy) {
            return;
        }

        const form = event.currentTarget;
        const body = new FormData(form);
        const file = body.get('file');
        message = '';
        error = '';

        if (file instanceof File && file.size > 8 * 1024 * 1024) {
            error = 'Ukuran gambar melebihi 8 MB.';

            return;
        }

        if (kind === 'vod') {
            if (!vodPattern.test(String(body.get('vod_url')))) {
                error =
                    'Gunakan tautan video YouTube atau Twitch tanpa parameter tambahan.';

                return;
            }
        } else {
            body.set('kind', kind);
        }

        const { signal } = controller;
        busy = true;
        message = 'Menyimpan media…';

        try {
            await request(endpoint, signal, body);

            if (signal.aborted) {
                return;
            }

            form.reset();
            filter = visibility = '';
            game = undefined;
            kind = 'screenshot';
            await load(1, true);
        } catch (reason) {
            if (signal.aborted) {
                return;
            }

            busy = false;
            message = '';
            error =
                reason instanceof Error && !(reason instanceof TypeError)
                    ? reason.message
                    : 'Periksa daftar media sebelum mencoba menyimpan lagi.';
        }
    }
</script>

<section
    class="min-w-0 space-y-3 rounded-lg border border-white/15 bg-[#020612] p-4 text-sm text-slate-200"
    aria-label="Media Vault"
>
    <header>
        <h3 class="text-base font-bold uppercase tracking-wide text-white">
            Media Vault
        </h3>
        <p class="text-slate-300">
            {member ? 'Media yang disetujui' : 'Unggahan baru selalu privat'} · Scrim
            #{matchId}
        </p>
    </header>
    {#if !member}
        {#key matchId}
            <form
                onsubmit={save}
                method="post"
                enctype="multipart/form-data"
                action={endpoint}
            >
                <fieldset disabled={busy} class="grid min-w-0 gap-3">
                    <legend class="sr-only">Tambah media</legend>
                    <label
                        >Jenis media
                        <select class={control} bind:value={kind}>
                            {#each Object.entries(labels) as [value, label] (value)}
                                <option {value}>{label}</option>
                            {/each}
                        </select>
                    </label>
                    {#if kind === 'vod'}
                        <label
                            >Tautan VOD YouTube atau Twitch
                            <input
                                class={control}
                                name="vod_url"
                                type="url"
                                required
                                maxlength="255"
                                placeholder="https://youtu.be/…"
                            />
                        </label>
                    {:else}
                        <label class="min-w-0"
                            >Gambar JPG, PNG atau WebP · Maks. 8 MB, 4096 px per
                            sisi dan 10 MP
                            <input
                                class="{control} file:mr-2 file:text-cyan-300"
                                type="file"
                                name="file"
                                accept="image/jpeg,image/png,image/webp"
                                required
                            />
                        </label>
                    {/if}
                    <label
                        >ID game (opsional)
                        <input
                            class={control}
                            type="number"
                            name="game_id"
                            min="1"
                        />
                    </label>
                    <button
                        class="{action} bg-cyan-300 text-slate-950 hover:bg-cyan-200"
                        type="submit">Simpan media</button
                    >
                </fieldset>
            </form>
        {/key}
    {/if}
    <form
        onsubmit={(e) => {
            e.preventDefault();
            void load(1);
        }}
    >
        <fieldset disabled={busy} class="grid min-w-0 gap-2 sm:grid-cols-2">
            <legend class="font-semibold">Filter arsip</legend>
            <label
                >Jenis
                <select class={control} bind:value={filter}>
                    <option value="">Semua jenis</option>
                    {#each Object.entries(labels) as [value, label] (value)}
                        <option {value}>{label}</option>
                    {/each}
                </select>
            </label>
            {#if !member}
                <label
                    >Akses
                    <select class={control} bind:value={visibility}>
                        <option value="">Semua status</option>
                        {#each Object.entries(states) as [value, label] (value)}
                            <option {value}>{label}</option>
                        {/each}
                    </select>
                </label>
            {/if}
            <label
                >ID game<input
                    type="number"
                    min="1"
                    class={control}
                    bind:value={game}
                /></label
            >
            <button
                class="{action} self-end border border-cyan-300 text-cyan-300"
                type="submit">Terapkan filter</button
            >
        </fieldset>
    </form>
    <p role="status">{message}</p>
    {#if error}<p role="alert" class="text-rose-300">{error}</p>{/if}
    <ul class="divide-y divide-white/15" aria-busy={busy}>
        {#each items as item (item.id)}
            <li class="flex flex-wrap items-center justify-between gap-1 py-2">
                <span
                    >{labels[item.kind]} #{item.id}
                    {#if item.game_id}
                        · Game #{item.game_id}{/if}
                    {#if item.width}
                        · {item.width} × {item.height}{/if}
                </span>
                {#if item.download_url === `${endpoint}/${item.id}/download`}
                    <a
                        class="{action} text-cyan-300 hover:underline"
                        href={item.download_url}
                        download
                        >Unduh WebP<span class="sr-only"> #{item.id}</span></a
                    >
                {:else if item.vod_url && vodPattern.test(item.vod_url)}
                    <a
                        class="{action} text-cyan-300 hover:underline"
                        href={item.vod_url}
                        target="_blank"
                        rel="noopener noreferrer"
                        >Buka VOD<span class="sr-only"> #{item.id}</span> (tab baru)</a
                    >
                {/if}
                {#if !member}
                    <div class="flex w-full flex-wrap items-center gap-2">
                        <strong>{states[item.visibility]}</strong>
                        {#if item.visibility === 'PRIVATE'}
                            <button
                                type="button"
                                class="{action} text-cyan-300"
                                disabled={busy}
                                onclick={() => change(item, 'MEMBER_VISIBLE')}
                                >Setujui untuk anggota</button
                            >
                        {:else}
                            <button
                                type="button"
                                class="{action} text-amber-200"
                                disabled={busy}
                                onclick={() => change(item, 'PRIVATE')}
                                >{item.visibility === 'ARCHIVED'
                                    ? 'Pulihkan sebagai privat'
                                    : 'Cabut akses'}</button
                            >
                        {/if}
                        {#if item.visibility !== 'ARCHIVED'}
                            <button
                                type="button"
                                class={action}
                                disabled={busy}
                                onclick={() => change(item, 'ARCHIVED')}
                                >Arsipkan</button
                            >
                        {/if}
                    </div>
                {/if}
            </li>
        {:else}
            {#if !busy && !error}<li>Belum ada media.</li>{/if}
        {/each}
    </ul>
    <div class="flex flex-wrap items-center gap-2 text-cyan-300">
        <button
            type="button"
            class={action}
            disabled={busy}
            onclick={() => load(page)}>Muat ulang</button
        >
        {#if page > 1 || more}
            <button
                type="button"
                class={action}
                disabled={busy || page === 1}
                onclick={() => load(page - 1)}>Sebelumnya</button
            >
            <span class="text-white">Halaman {page}</span>
            <button
                type="button"
                class={action}
                disabled={busy || !more}
                onclick={() => load(page + 1)}>Berikutnya</button
            >
        {/if}
    </div>
</section>
