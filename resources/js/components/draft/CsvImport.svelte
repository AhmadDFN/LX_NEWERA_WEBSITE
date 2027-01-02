<script lang="ts">
    import { LIMITS, nameKey } from '@/lib/draft';
    import { download, previewCsv, template } from '@/lib/draftFiles';
    import type { DraftSession } from '@/lib/draftSession.svelte';
    let { session }: { session: DraftSession } = $props();
    let input: HTMLInputElement;
    let busy = $state(false);
    let raw = $state('');
    let error = $state('');
    const rows = $derived(
        raw ? previewCsv(raw, session.draft.players, LIMITS, nameKey) : [],
    );
    const valid = $derived(rows.filter((row) => !row.reason));
    async function read(file?: File) {
        if (!file) {
            return;
        }

        input.value = '';
        raw = '';
        error = '';
        busy = true;

        try {
            if (!/\.csv$/i.test(file.name) || file.size > 512 * 1024) {
                error = 'Pilih CSV hingga 512 KB.';

                return;
            }

            const text = new TextDecoder('utf-8', { fatal: true }).decode(
                await file.arrayBuffer(),
            );

            if (text.includes('\0')) {
                error = 'Simpan ulang sebagai CSV UTF-8.';

                return;
            }

            previewCsv(text, session.draft.players, LIMITS, nameKey);
            raw = text;
        } catch (err) {
            error =
                err instanceof TypeError
                    ? 'Simpan ulang sebagai CSV UTF-8.'
                    : err instanceof Error
                      ? err.message
                      : 'CSV tidak dapat dibaca.';
        } finally {
            busy = false;
        }
    }
    function apply() {
        session.add(valid.map(({ name, pro }) => ({ name, pro })));
        raw = '';
    }
</script>

<div class="mt-5 border-t border-white/10 pt-4">
    <div class="flex flex-wrap gap-2">
        <input
            hidden
            type="file"
            accept=".csv,text/csv"
            bind:this={input}
            onchange={() => read(input.files?.[0])}
        />
        <button
            type="button"
            class="nx-btn"
            disabled={busy}
            onclick={() => input.click()}
            >{busy ? 'Membaca…' : 'Impor CSV'}</button
        >
        <button
            type="button"
            class="nx-btn"
            onclick={() => download('LX-Templat.csv', template)}
            >Unduh templat CSV</button
        >
    </div>
    <p class="mt-2 text-sm text-slate-400">
        CSV UTF-8 · Nama, Tipe (Pro atau Normal). Tipe kosong dianggap Normal.
        Berkas tetap di perangkat ini.
    </p>
    {#if error}<p class="mt-2 text-sm text-amber-300" role="alert">
            {error}
        </p>{/if}
    {#if raw}
        <section
            aria-label="Pratinjau CSV"
            class="mt-4 space-y-3 rounded-xl border border-cyan-300/25 bg-black/20 p-3"
        >
            <p role="status">
                {valid.length} siap ditambahkan · {rows.length - valid.length} dilewati
            </p>
            <ol class="max-h-60 overflow-y-auto text-sm" data-lenis-prevent>
                {#each rows as row (row.line)}
                    <li
                        class="flex flex-wrap gap-2 border-t border-white/10 py-2"
                    >
                        <span class="text-slate-400">{row.line}</span>
                        <span class="min-w-0 flex-1 wrap-anywhere"
                            >{row.name || '—'}</span
                        >
                        <span
                            class={row.reason
                                ? 'text-amber-300'
                                : 'text-cyan-200'}
                            >{row.reason || (row.pro ? 'Pro' : 'Normal')}</span
                        >
                    </li>
                {/each}
            </ol>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    class="nx-btn nx-btn-cyan"
                    disabled={!valid.length}
                    onclick={apply}>Tambahkan {valid.length} pemain</button
                >
                <button type="button" class="nx-btn" onclick={() => (raw = '')}
                    >Batal</button
                >
            </div>
        </section>
    {/if}
</div>
