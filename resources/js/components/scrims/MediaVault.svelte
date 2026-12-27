<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import {
        kinds,
        part,
        reasonText,
        request,
        states,
        vodPattern,
    } from './media';
    import type { Kind, MediaItem } from './media';
    import MediaActions from './MediaActions.svelte';
    import MediaPreview from './MediaPreview.svelte';

    let {
        matchId,
        games,
        closed = false,
    }: {
        matchId: number;
        games: { id: number; number: number }[];
        closed?: boolean;
    } = $props();
    const endpoint = $derived(`/management/scrims/${matchId}/media`);
    let kind = $state<Kind>('screenshot');
    let game = $state<number | null>(null);
    let files = $state<FileList>();
    let items = $state<MediaItem[]>([]);
    let page = $state(1);
    let more = $state(false);
    let busy = $state(true);
    let error = $state('');
    let message = $state('');
    const controller = new AbortController();

    onMount(() => {
        void load(1);

        return () => controller.abort();
    });

    async function load(target: number, done = '') {
        const { signal } = controller;
        busy = true;
        error = '';
        message = done;

        try {
            const result = await request(`${endpoint}?page=${target}`, signal);
            items = result.data.map((item: MediaItem) => ({
                ...item,
                match_id: matchId,
            }));
            page = target;
            more = result.has_more;
        } catch (reason) {
            if (!signal.aborted) {
                error = reasonText(reason, 'Daftar media gagal dimuat.');
            }
        } finally {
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

        if (kind === 'vod') {
            if (!vodPattern.test(String(body.get('vod_url')))) {
                error =
                    'Gunakan tautan video YouTube atau Twitch tanpa parameter tambahan.';

                return;
            }
        } else {
            if (!(file instanceof File) || !file.size) {
                error = 'Pilih gambar lebih dulu.';

                return;
            }

            if (file.size > 8 * 1024 * 1024) {
                error = 'Ukuran gambar melebihi 8 MB.';

                return;
            }

            body.set('kind', kind);
        }

        if (game) {
            body.set('game_id', String(game));
        }

        busy = true;
        message = 'Menyimpan media…';

        try {
            await request(endpoint, controller.signal, body);
            form.reset();
            files = undefined;
            await load(1, 'Media tersimpan sebagai privat.');
        } catch (reason) {
            if (!controller.signal.aborted) {
                busy = false;
                message = '';
                error = reasonText(
                    reason,
                    'Periksa daftar media sebelum mencoba menyimpan lagi.',
                );
            }
        }
    }
</script>

<section
    class="grid min-w-0 items-start gap-5 text-sm lg:grid-cols-5"
    aria-label="Media Vault"
>
    <div class="nx-raised min-w-0 space-y-4 p-4 lg:col-span-2">
        <h3 class="nx-label">Tambah media</h3>
        {#if closed}
            <p class="text-[var(--nexus-text-muted)]">
                Match ditutup, unggahan baru tidak diterima. Media lama tetap
                bisa dilihat dan diatur aksesnya.
            </p>
        {:else}
            <form
                onsubmit={save}
                method="post"
                enctype="multipart/form-data"
                action={endpoint}
            >
                <fieldset disabled={busy} class="min-w-0 space-y-4">
                    <legend class="sr-only">Tambah media</legend>
                    <div
                        role="group"
                        aria-label="Jenis media"
                        class="flex flex-wrap gap-1.5"
                    >
                        {#each Object.entries(kinds) as [value, { label }] (value)}<button
                                type="button"
                                class="nx-pill"
                                aria-pressed={kind === value}
                                onclick={() => (kind = value as Kind)}
                                >{label}</button
                            >{/each}
                    </div>
                    {#if kind === 'vod'}
                        <label class="grid gap-1 text-xs"
                            ><span class="text-[var(--nexus-text-muted)]"
                                >Tautan VOD YouTube atau Twitch</span
                            ><input
                                class="nx-field"
                                name="vod_url"
                                type="url"
                                required
                                maxlength="255"
                                placeholder="https://youtu.be/…"
                            /></label
                        >
                    {:else}
                        <!-- The input covers the area, so drop, tap and keyboard all use the native control. -->
                        <label
                            class="relative block rounded-lg border border-dashed border-[#22d3ee]/45 p-7 text-center focus-within:outline-2 focus-within:outline-[var(--nexus-cyan)] hover:border-[#22d3ee]"
                        >
                            <span class="block font-bold"
                                >{files?.[0]?.name ??
                                    'Tarik gambar ke sini'}</span
                            >
                            <span
                                class="block text-xs text-[var(--nexus-text-muted)]"
                                >{files?.length
                                    ? 'Ketuk untuk mengganti'
                                    : 'atau ketuk untuk memilih'} · JPG, PNG atau
                                WebP · maks. 8 MB, 4096 px per sisi, 10 MP</span
                            >
                            <input
                                class="absolute inset-0 size-full cursor-pointer opacity-0"
                                type="file"
                                name="file"
                                aria-label="Gambar"
                                accept="image/jpeg,image/png,image/webp"
                                bind:files
                            />
                        </label>
                    {/if}
                    {#if games.length}
                        <div class="space-y-1.5">
                            <p class="text-xs text-[var(--nexus-text-muted)]">
                                Untuk bagian mana?
                            </p>
                            <div
                                role="group"
                                aria-label="Bagian match"
                                class="flex flex-wrap gap-1.5"
                            >
                                <button
                                    type="button"
                                    class="nx-pill"
                                    aria-pressed={game === null}
                                    onclick={() => (game = null)}
                                    >Seluruh match</button
                                >
                                {#each games as { id, number } (id)}<button
                                        type="button"
                                        class="nx-pill"
                                        aria-pressed={game === id}
                                        onclick={() => (game = id)}
                                        >Game {number}</button
                                    >{/each}
                            </div>
                        </div>
                    {/if}
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <span
                            class="nx-data text-[11px] text-[var(--nexus-text-muted)]"
                            >Unggahan baru selalu privat</span
                        >
                        <button class="nx-btn nx-btn-cyan" type="submit"
                            >Simpan media</button
                        >
                    </div>
                </fieldset>
            </form>
        {/if}
        <p role="status" class:sr-only={!message}>{message}</p>
        {#if error}<p role="alert" class="text-[var(--nexus-red)]">
                {error}
            </p>{/if}
    </div>
    <div class="min-w-0 space-y-3 lg:col-span-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="nx-label">Media match ini</h3>
            <Link href={`/battle-records/media?match=${matchId}`} class="nx-btn"
                >Buka di galeri</Link
            >
        </div>
        <ul class="space-y-3" aria-busy={busy}>
            {#each items as item (item.id)}
                <li class="nx-raised flex flex-wrap items-center gap-3 p-3">
                    <a
                        href={item.preview_url ?? item.vod_url}
                        target="_blank"
                        rel="noopener noreferrer"
                        class="block w-28 shrink-0 overflow-hidden rounded-lg focus-visible:outline-2 focus-visible:outline-[var(--nexus-cyan)]"
                        ><MediaPreview {item} class="h-16" /><span
                            class="sr-only">Buka (tab baru)</span
                        ></a
                    >
                    <div class="min-w-32 flex-1 space-y-1">
                        <strong class="block"
                            >{kinds[item.kind].label} #{item.id}</strong
                        >
                        <span
                            class="block text-xs text-[var(--nexus-text-muted)]"
                            >{part(item)}</span
                        >
                        {#if item.visibility}<span
                                class="nx-chip"
                                data-tone={states[item.visibility].tone}
                                >{states[item.visibility].label}</span
                            >{/if}
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        {#if item.download_url}<a
                                class="nx-btn"
                                href={item.download_url}
                                download
                                >Unduh<span class="sr-only">
                                    #{item.id}</span
                                ></a
                            >{/if}
                        <MediaActions
                            {item}
                            changed={() =>
                                load(page, 'Akses media diperbarui.')}
                        />
                    </div>
                </li>
            {:else}
                {#if !error}<li
                        class="nx-raised p-6 text-center text-[var(--nexus-text-muted)]"
                    >
                        {busy ? 'Memuat media…' : 'Belum ada media.'}
                    </li>{/if}
            {/each}
        </ul>
        {#if page > 1 || more}
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    class="nx-btn"
                    disabled={busy || page === 1}
                    onclick={() => load(page - 1)}>Sebelumnya</button
                >
                <span class="nx-data">Halaman {page}</span>
                <button
                    type="button"
                    class="nx-btn"
                    disabled={busy || !more}
                    onclick={() => load(page + 1)}>Berikutnya</button
                >
            </div>
        {/if}
    </div>
</section>
