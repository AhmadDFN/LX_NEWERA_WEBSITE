<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import RosterTabs from '@/components/RosterTabs.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    let {
        preview,
        enabled,
        headers,
    }: {
        preview:
            | {
                  line: number;
                  ign: string;
                  pathway: string;
                  status: string;
                  consent: boolean;
                  teams: string[];
              }[]
            | null;
        enabled: boolean;
        headers: string[];
    } = $props();
    let files = $state<FileList>();
    let busy = $state(false);
    let errors = $state<Record<string, string>>({});
    let previewReady = $state(false);
    const steps = ['Unduh & isi', 'Pilih file', 'Periksa data', 'Simpan'];
    let downloaded = $state(false);
    const step = $derived(
        previewReady ? 3 : files?.length ? 2 : downloaded ? 1 : 0,
    );
    function issue(key: string, message: string) {
        const row = key.match(/^rows\.(\d+)\.([^.]+)/);

        if (!row) {
            return { label: 'File Excel', message };
        }

        const slot = message.match(
            /^((?:operation|warfare|detonation)_slot) · /,
        );
        const column = slot?.[1] ?? row[2];
        const index = headers.indexOf(column);

        return {
            label:
                index < 0
                    ? 'Baris ' + row[1]
                    : String.fromCharCode(65 + index) + row[1] + ' · ' + column,
            message: message.slice(slot?.[0].length ?? 0),
        };
    }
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
    description="Tambahkan profil pemain baru. Untuk mengubah pemain yang sudah terdaftar, kembali ke roster."
    eyebrow="LX / DATA IMPORT"
    backHref="/management"
    backLabel="Kembali ke ringkasan"
>
    <RosterTabs active="import" />
    <ol
        aria-label="Tahapan impor roster"
        class="grid grid-cols-2 gap-2 md:grid-cols-4"
    >
        {#each steps as title, i (title)}
            <li
                aria-current={step === i ? 'step' : undefined}
                class="rounded-lg border border-[var(--nexus-border)] px-3 py-2 text-sm aria-[current=step]:border-[var(--nexus-gold)]"
            >
                <span class="mr-2 font-mono text-[var(--nexus-gold)]"
                    >0{i + 1}</span
                >{title}
            </li>
        {/each}
    </ol>
    <section class="lx-work-panel space-y-4 p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-semibold">Mulai dengan 3 kolom wajib</h2>
            <a
                class="rounded-lg bg-[#eac369] px-4 py-3 text-sm font-semibold text-black hover:underline"
                onclick={() => {
                    downloaded = true;
                }}
                href="/management/roster/import/template"
                download>Unduh template XLSX</a
            >
        </div>
        <p class="text-sm">
            Isi lembar <strong>Roster</strong> mulai baris 2. Satu pemain per baris.
            Pertahankan nama dan urutan kolom.
        </p>
        <div class="grid gap-3 text-sm md:grid-cols-3">
            {#each [['A · ign', 'Nama unik dalam game, maksimal 100 karakter.'], ['B · pathway', 'competitive, trial atau casual'], ['C · status', 'active (aktif) atau inactive (nonaktif)']] as field (field[0])}
                <div class="rounded-lg border border-[var(--nexus-border)] p-3">
                    <strong>{field[0]}</strong>
                    <p class="mt-1 text-muted-foreground">{field[1]}</p>
                </div>
            {/each}
        </div>
        <details class="text-sm leading-relaxed">
            <summary class="cursor-pointer font-semibold"
                >Panduan kolom tambahan D–Q</summary
            >
            <ul class="mt-3 list-disc space-y-2 pl-5">
                <li>
                    <strong>D · Izin publikasi.</strong> Isi 1 hanya dengan persetujuan
                    pemain. Kosong atau 0 berarti tidak setuju.
                </li>
                <li>
                    <strong>E–F · Akun.</strong> Username hanya untuk akun member
                    yang belum punya profil. Impor tidak membuat akun. Simpan UID
                    sebagai teks agar nol di depan tetap ada.
                </li>
                <li>
                    <strong>G–J · Role dan kendaraan.</strong> Pilih satu role utama.
                    Pisahkan beberapa role tambahan dengan | seperti Medic|Recon.
                    Isi I dengan 1 jika mengisi spesialisasi kendaraan di J.
                </li>
                <li>
                    <strong>K–Q · Tim.</strong> Isi nama tim terdaftar dan pilih starter
                    atau substitute. Warfare memakai K–M (kode skuad opsional), Detonation
                    N–O, Operation P–Q. Kosongkan grup yang tidak dipakai.
                </li>
                <li>
                    Lihat daftar lengkap di lembar Petunjuk. Tempel sebagai
                    nilai tanpa formula. Unggah foto melalui roster setelah
                    impor.
                </li>
            </ul>
        </details>
    </section>
    {#if enabled}
        <form
            class="lx-work-panel space-y-4 p-5"
            aria-busy={busy}
            onsubmit={(event) => {
                event.preventDefault();
                submit(false);
            }}
        >
            <label
                class="grid min-w-0 grid-cols-1 cursor-pointer items-center gap-2 rounded-lg border border-dashed border-[var(--nexus-border)] bg-[var(--nexus-raised)]/40 p-5 text-center text-sm hover:border-[var(--nexus-cyan)]"
                ><span class="font-semibold"
                    >Pilih file .xlsx · Maksimal 5 MB dan 500 baris data</span
                >
                <Input
                    type="file"
                    accept=".xlsx"
                    disabled={busy}
                    class="min-h-11"
                    onchange={(event) => {
                        files = event.currentTarget.files ?? undefined;
                        previewReady = false;
                        errors = {};
                    }}
                    required
                /></label
            >
            <p class="text-sm text-muted-foreground">
                {#if files?.[0]}<span class="break-all"
                        >{files[0].name} · {Math.ceil(files[0].size / 1024)} KB</span
                    >{/if} Validasi hanya memeriksa file. Jika file berubah, pilih
                ulang dan validasi lagi.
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
                    {preview.length} profil baru · {preview.reduce(
                        (total, row) => total + row.teams.length,
                        0,
                    )} penempatan · {preview.filter((row) => row.consent)
                        .length} dengan izin publikasi
                </h2>
                <div class="lx-work-panel max-h-72 overflow-auto p-4">
                    <table
                        class="w-full min-w-[580px] text-left [&_td]:p-2 [&_th]:p-2 text-sm"
                    >
                        <thead
                            ><tr
                                ><th>Baris</th><th>IGN</th><th>Jalur</th><th
                                    >Status</th
                                ><th
                                    >Tim, slot dan skuad · sebelum →
                                    sesudah/kuota</th
                                ><th>Izin publikasi</th></tr
                            ></thead
                        ><tbody
                            >{#each preview as row (row.line)}<tr
                                    class="border-t"
                                    ><td>{row.line}</td><td>{row.ign}</td><td
                                        >{row.pathway}</td
                                    ><td>{row.status}</td><td
                                        >{#each row.teams as team, index (index)}<div
                                            >
                                                {team}
                                            </div>{:else}—{/each}</td
                                    ><td>{row.consent ? 'Ya' : 'Tidak'}</td></tr
                                >{/each}</tbody
                        >
                    </table>
                </div>
                <p class="text-sm text-muted-foreground">
                    Menyimpan akan menambahkan seluruh baris pratinjau ini
                    sekaligus. Tidak ada penyimpanan sebagian jika ada baris
                    yang bentrok.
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
            <section
                class="space-y-2 text-sm"
                role="alert"
                aria-label="Kesalahan workbook"
            >
                <h2 class="font-semibold">
                    Perbaiki {Object.keys(errors).length} kesalahan di Excel. Belum
                    ada data tersimpan.
                </h2>
                <ul class="max-h-80 overflow-auto divide-y">
                    {#each Object.entries(errors) as [key, error] (key)}
                        {@const item = issue(key, error)}
                        <li class="py-2 break-words">
                            <strong class="mr-2">{item.label}</strong
                            >{item.message}
                        </li>
                    {/each}
                </ul>
                <p>
                    Simpan perubahan di Excel, pilih ulang file, lalu validasi
                    kembali.
                </p>
            </section>
        {/if}
    {:else}<p>Impor sedang dinonaktifkan oleh superadmin.</p>{/if}
</Workspace>
