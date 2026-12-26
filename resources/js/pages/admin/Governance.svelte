<script module lang="ts">
    type Division = 'warfare' | 'detonation' | 'operation';
    type Quota = { starter: number; substitute: number };
    type Rules = Record<Division, Quota> & {
        interval: number;
        deadline: 'open_room' | 'start_game';
    };
    export function configurationLog(entry: { id: number; action: string }) {
        const params = new URLSearchParams({
            module: 'system',
            action: entry.action,
            selected: String(entry.id),
        });

        return `/superadmin/logs?${params}`;
    }
    export type GovernanceData = {
        governance: { version: number; ready: boolean; rules: Rules } | null;
        history: { version: number; created_at: string }[];
        recentConfiguration: {
            id: number;
            action: string;
            summary: string;
            created_at: string;
        }[];
        release: {
            source: string | null;
            artifact: string | null;
            deployment: string | null;
        };
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import { untrack } from 'svelte';
    import { Button } from '@/components/ui/button';
    let { governance, history, recentConfiguration, release }: GovernanceData =
        $props();
    const divisions: Division[] = ['warfare', 'detonation', 'operation'];
    let rules = $state(
        untrack(() =>
            governance
                ? (JSON.parse(JSON.stringify(governance.rules)) as Rules)
                : null,
        ),
    );
    let rollback = $state<number | null>(null);
    let preview = $state<{
        token: string;
        rules: Rules;
        impact: (Quota & {
            id: number;
            name: string;
            division: Division;
            over: boolean;
        })[];
    } | null>(null);
    let busy = $state(false);
    let message = $state('');

    async function submit(save: boolean) {
        if (busy || !governance || (save && !preview)) {
            return;
        }

        busy = true;
        message = '';
        const csrf = document.cookie
            .split('; ')
            .find((item) => item.startsWith('XSRF-TOKEN='))
            ?.slice(11);

        try {
            const response = await fetch(
                '/api/superadmin/system/governance' + (save ? '' : '/preview'),
                {
                    method: 'POST',
                    redirect: 'error',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-XSRF-TOKEN': decodeURIComponent(csrf ?? ''),
                    },
                    body: JSON.stringify({
                        version: governance.version,
                        ...(rollback === null ? { rules } : { rollback }),
                        token: preview?.token,
                    }),
                },
            );

            if (!response.ok) {
                preview = null;
                message =
                    response.status === 422
                        ? (await response.json()).message
                        : 'Periksa akses dan muat ulang halaman.';

                return;
            }

            if (save) {
                preview = null;
                message = 'Aturan tersimpan.';
                router.reload({
                    only: ['governance', 'history', 'recentConfiguration'],
                });
            } else {
                preview = await response.json();
            }
        } catch {
            preview = null;
            message =
                'Status belum diketahui. Muat ulang sebelum mencoba lagi.';
        } finally {
            busy = false;
        }
    }
</script>

<section
    class="lx-work-panel min-w-0 space-y-4 rounded-lg p-4 text-sm tabular-nums"
>
    <h2 class="text-lg font-bold">Aturan tim dan pertandingan</h2>
    {#if governance?.ready && rules}
        <p>
            Versi aktif {governance.version}. Perubahan tidak menghapus pemain
            atau menulis ulang jadwal dan riwayat pertandingan.
        </p>
        <form
            onsubmit={(event) => {
                event.preventDefault();
                submit(false);
            }}
        >
            <fieldset disabled={busy || !!preview} class="min-w-0 space-y-4">
                <label
                    >Riwayat versi
                    <select
                        bind:value={rollback}
                        class="w-full rounded border bg-background p-2"
                    >
                        <option value={null}>Edit aturan aktif</option>
                        {#each history as item (item.version)}
                            <option value={item.version}
                                >Pulihkan v{item.version} · {item.created_at}</option
                            >
                        {/each}
                    </select>
                </label>
                {#if rollback === null}
                    <div class="grid gap-4 lg:grid-cols-3">
                        {#each divisions as slug (slug)}
                            <fieldset class="grid min-w-0 grid-cols-2 gap-2">
                                <legend class="font-bold capitalize"
                                    >{slug} · per tim</legend
                                >
                                <label
                                    >Starter<input
                                        class="w-full rounded border bg-background p-2"
                                        type="number"
                                        min="1"
                                        max="1000"
                                        required
                                        bind:value={rules[slug].starter}
                                    /></label
                                >
                                <label
                                    >Cadangan<input
                                        class="w-full rounded border bg-background p-2"
                                        type="number"
                                        min="0"
                                        max="1000"
                                        required
                                        bind:value={rules[slug].substitute}
                                    /></label
                                >
                            </fieldset>
                        {/each}
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label
                            >Start Game setelah Open Room (menit)<input
                                class="w-full rounded border bg-background p-2"
                                type="number"
                                min="1"
                                max="1440"
                                required
                                bind:value={rules.interval}
                            /></label
                        >
                        <label
                            >Batas RSVP<select
                                class="w-full rounded border bg-background p-2"
                                bind:value={rules.deadline}
                                ><option value="open_room">Open Room</option
                                ><option value="start_game">Start Game</option
                                ></select
                            ></label
                        >
                    </div>
                {/if}
                {#if !preview}<Button type="submit">Pratinjau dampak</Button
                    >{/if}
            </fieldset>
        </form>
        {#if preview}
            <div aria-live="polite" class="space-y-2">
                <h3 class="font-bold">
                    Sebelum dan sesudah · starter + cadangan
                </h3>
                {#each divisions as slug (slug)}
                    <p class="capitalize">
                        {slug}: {governance.rules[slug].starter} + {governance
                            .rules[slug].substitute} menjadi {preview.rules[
                            slug
                        ].starter} + {preview.rules[slug].substitute}
                    </p>
                {/each}
                <p>
                    Interval: {governance.rules.interval} menjadi {preview.rules
                        .interval} menit. RSVP: {governance.rules.deadline ===
                    'open_room'
                        ? 'Open Room'
                        : 'Start Game'} menjadi {preview.rules.deadline ===
                    'open_room'
                        ? 'Open Room'
                        : 'Start Game'}.
                </p>
                {#each preview.impact as team (team.id)}
                    <p>
                        {team.division} · {team.name}: {team.starter} + {team.substitute}
                        ·
                        <strong
                            >{team.over
                                ? 'Melebihi kuota, perlu penyesuaian manual'
                                : 'Sesuai kuota'}</strong
                        >
                    </p>
                {:else}<p>Tidak ada tim dengan perubahan kuota.</p>{/each}
                <div class="flex flex-wrap gap-2">
                    <Button disabled={busy} onclick={() => submit(true)}
                        >{rollback === null
                            ? 'Simpan versi baru'
                            : 'Konfirmasi pemulihan'}</Button
                    >
                    <Button
                        disabled={busy}
                        variant="outline"
                        onclick={() => (preview = null)}>Batal</Button
                    >
                </div>
            </div>
        {/if}
        <p role="status">{message}</p>
    {:else}<p>Editor belum tersedia. Periksa migrasi sistem.</p>{/if}
</section>
<section
    class="lx-work-panel min-w-0 space-y-3 rounded-lg p-4 text-sm [overflow-wrap:anywhere]"
>
    <h2 class="font-bold">Aktivitas konfigurasi terbaru</h2>
    {#each recentConfiguration as entry (entry.id)}
        <Link
            class="block underline motion-safe:active:scale-[0.98]"
            href={configurationLog(entry)}
            >{entry.summary} · {new Date(entry.created_at).toLocaleString(
                'id-ID',
                { timeZone: 'Asia/Jakarta' },
            )} WIB</Link
        >
    {:else}<p>Belum ada aktivitas konfigurasi.</p>{/each}
    <h2 class="font-bold">Revisi rilis</h2>
    <p>Sumber: {release.source ?? 'Tidak diketahui'}</p>
    <p>Artefak lx-build: {release.artifact ?? 'Tidak diketahui'}</p>
    <p>Deployment: {release.deployment ?? 'Tidak terverifikasi'}</p>
</section>
