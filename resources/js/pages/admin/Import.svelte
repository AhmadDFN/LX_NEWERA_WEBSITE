<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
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
        if (busy || !files?.[0] || (commit && !previewReady)) {
            return;
        }

        const data = new FormData();
        const workbook = files[0];
        data.set('workbook', workbook);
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
                previewReady = !commit && files?.[0] === workbook;
            },
        });
    }
</script>

<Workspace
    title="Impor roster Excel"
    description="Validasi workbook terlebih dahulu, periksa pratinjau, lalu simpan seluruh baris secara atomik."
    eyebrow="LX / DATA IMPORT"
    backHref="/management/players"
    backLabel="Kembali ke roster"
>
    <div class="lx-work-panel space-y-4 p-5" data-workspace-enter>
        <h2 class="text-lg font-semibold">Template dan aturan workbook</h2>
        <p class="text-sm text-muted-foreground">
            Isi di sheet <strong>Roster</strong> mulai baris 2. WAJIB: ign,
            pathway (competitive/trial/casual), status (active/inactive).
            OPSIONAL: publish_consent, username, account_uid, primary_role,
            secondary_roles, is_vehicle_user, vehicle_specialties, tim & slot.
            Pisah pilihan jamak dengan <code>|</code>. UID sebagai teks agar nol
            di depan tidak hilang. Foto avatar TIDAK lewat Excel — unggah lewat
            halaman roster setelah impor. Maks 5 MB / 500 baris. Petunjuk
            lengkap ada di sheet <strong>Petunjuk</strong> pada template.
        </p>
        <a href="/management/roster/import/template" class="underline" download
            >Unduh template XLSX (dengan petunjuk)</a
        >
    </div>
    {#if enabled}
        <form
            class="lx-work-panel space-y-4 p-5"
            aria-busy={busy}
            onsubmit={(event) => {
                event.preventDefault();
                submit(false);
            }}
        >
            <label class="grid gap-1 text-sm"
                >Workbook XLSX<Input
                    type="file"
                    accept=".xlsx"
                    disabled={busy}
                    onchange={(event) => {
                        files = event.currentTarget.files ?? undefined;
                        previewReady = false;
                        errors = {};
                    }}
                    required
                /></label
            >
            <p class="text-sm text-muted-foreground">
                Mengganti file akan menghapus pratinjau sebelumnya; validasi
                ulang file terbaru sebelum menyimpan.
            </p>
            <Button
                type="submit"
                class="motion-safe:active:scale-[0.97]"
                disabled={busy || !files?.length}
                >{busy ? 'Memproses…' : 'Validasi dan lihat pratinjau'}</Button
            >
        </form>
        {#if previewReady && preview}
            <section class="space-y-3">
                <h2 class="font-semibold">
                    Pratinjau {preview.length} baris dari file yang divalidasi
                </h2>
                <div class="lx-work-panel max-h-72 overflow-auto p-4">
                    <table class="w-full text-left text-sm">
                        <thead
                            ><tr
                                ><th>Baris</th><th>IGN</th><th>Jalur</th><th
                                    >Status</th
                                ></tr
                            ></thead
                        ><tbody
                            >{#each preview as row (row.line)}<tr
                                    class="border-t"
                                    ><td>{row.line}</td><td>{row.ign}</td><td
                                        >{row.pathway}</td
                                    ><td>{row.status}</td></tr
                                >{/each}</tbody
                        >
                    </table>
                </div>
                <p class="text-sm text-muted-foreground">
                    Menyimpan akan menambahkan seluruh baris pratinjau ini
                    sekaligus dalam satu transaksi; tidak ada penyimpanan
                    sebagian jika ada baris yang bentrok.
                </p>
                {#if !busy}
                    <Button
                        onclick={() => submit(true)}
                        class="motion-safe:active:scale-[0.97]"
                        disabled={busy}
                        >Konfirmasi dan simpan semua baris</Button
                    >
                {:else}
                    <Button disabled>Menyimpan…</Button>
                {/if}
            </section>
        {/if}
        {#if Object.keys(errors).length}
            <ul
                class="space-y-1 text-sm text-destructive"
                role="alert"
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
</Workspace>
