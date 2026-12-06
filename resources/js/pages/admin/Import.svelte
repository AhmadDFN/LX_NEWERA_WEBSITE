<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    let {
        preview,
        enabled,
    }: {
        preview:
            | { line: number; ign: string; pathway: string; status: string }[]
            | null;
        enabled: boolean;
    } = $props();
    let files = $state<FileList>();
    let busy = $state(false);
    let errors = $state<Record<string, string>>({});
    let previewReady = $state(false);
    function submit(commit: boolean) {
        if (!files?.[0]) {
            return;
        }

        const data = new FormData();
        data.set('workbook', files[0]);
        data.set('commit', commit ? '1' : '0');
        errors = {};
        previewReady = false;
        router.post('/management/roster/import', data, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => {
                busy = true;
            },
            onFinish: () => {
                busy = false;
            },
            onError: (e) => {
                errors = e;
            },
            onSuccess: () => {
                previewReady = !commit;
            },
        });
    }
</script>

<section class="mx-auto w-full max-w-3xl space-y-5 p-5 sm:p-8">
    <Link href="/management/players" class="underline">Kembali ke roster</Link>
    <h1 class="text-2xl font-bold">Impor roster Excel</h1>
    <p>
        Gunakan template satu sheet. Maksimum 5 MB dan 500 baris. Format UID
        sebagai teks agar nol di depan tidak hilang. Pisahkan pilihan jamak
        dengan <code>|</code>.
    </p>
    <a href="/management/roster/import/template" class="underline" download
        >Unduh template XLSX</a
    >
    {#if enabled}
        <form
            class="space-y-3 border rounded-lg p-4"
            onsubmit={(event) => {
                event.preventDefault();
                submit(false);
            }}
        >
            <label class="grid gap-1 text-sm"
                >Workbook XLSX<Input
                    type="file"
                    accept=".xlsx"
                    onchange={(event) => {
                        files = event.currentTarget.files ?? undefined;
                        previewReady = false;
                        errors = {};
                    }}
                    required
                /></label
            >
            <Button type="submit" disabled={busy || !files?.length}
                >{busy ? 'Memproses…' : 'Validasi dan lihat pratinjau'}</Button
            >
        </form>
        {#if previewReady && preview}
            <h2 class="font-semibold">Pratinjau {preview.length} baris</h2>
            <div class="max-h-72 overflow-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        ><tr
                            ><th>Baris</th><th>IGN</th><th>Jalur</th><th
                                >Status</th
                            ></tr
                        ></thead
                    ><tbody
                        >{#each preview as row (row.line)}<tr class="border-t"
                                ><td>{row.line}</td><td>{row.ign}</td><td
                                    >{row.pathway}</td
                                ><td>{row.status}</td></tr
                            >{/each}</tbody
                    >
                </table>
            </div>
            <Button onclick={() => submit(true)} disabled={busy}
                >Simpan semua baris</Button
            >
        {/if}
        {#if Object.keys(errors).length}
            <ul
                class="space-y-1 text-sm text-destructive"
                aria-label="Kesalahan workbook"
            >
                {#each Object.entries(errors) as [key, error] (key)}{@const parts =
                        key.match(/^rows\.(\d+)\.(.+)$/)}
                    <li>
                        {parts
                            ? `Baris ${parts[1]}, kolom ${parts[2]}`
                            : 'Workbook'}: {error}
                    </li>{/each}
            </ul>
        {/if}
    {:else}<p>Impor sedang dinonaktifkan oleh superadmin.</p>{/if}
</section>
