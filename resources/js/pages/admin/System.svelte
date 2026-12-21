<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import { Button } from '@/components/ui/button';
    let {
        diagnostics,
        flags,
        fonnte,
    }: {
        diagnostics: {
            database: boolean;
            environment: string;
            debug: boolean;
            webp: boolean;
            avatar_directory_exists: boolean;
            avatar_storage_writable: boolean;
        };
        flags: { key: string; enabled: boolean }[];
        fonnte: { enabled: boolean; target: string; token_configured: boolean };
    } = $props();
    let tokenInput = $state('');
</script>

<Workspace
    title="Diagnostik sistem"
    description="Periksa kondisi layanan berdasarkan data diagnostik aktual dan kelola feature flags."
    eyebrow="LX / SYSTEM GOVERNANCE"
    backHref="/superadmin"
>
    <dl class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        {#each [{ label: 'Database', value: diagnostics.database ? 'Terhubung' : 'Tidak terhubung' }, { label: 'Environment', value: diagnostics.environment }, { label: 'Debug', value: diagnostics.debug ? 'Aktif' : 'Nonaktif' }, { label: 'Encoder WebP', value: diagnostics.webp ? 'Tersedia' : 'Tidak tersedia' }, { label: 'Direktori avatar', value: diagnostics.avatar_directory_exists ? 'Sudah dibuat' : 'Belum dibuat' }, { label: 'Storage bisa ditulis', value: diagnostics.avatar_storage_writable ? 'Ya' : 'Tidak' }] as diagnostic (diagnostic.label)}
            <div class="lx-work-panel p-5" data-workspace-enter>
                <dt class="text-sm text-muted-foreground">
                    {diagnostic.label}
                </dt>
                <dd class="mt-2 break-words text-xl font-semibold">
                    {diagnostic.value}
                </dd>
            </div>
        {/each}
    </dl>
    <section class="lx-work-panel space-y-4 p-5" aria-labelledby="fonnte-title">
        <div>
            <h2 id="fonnte-title" class="text-xl font-semibold">
                WhatsApp agenda · Fonnte
            </h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Token hanya disimpan terenkripsi. Aktivasi mengizinkan
                pengiriman scrim terkonfirmasi setelah tindakan publish
                eksplisit.
            </p>
        </div>
        <Form
            action="/superadmin/system/fonnte"
            method="patch"
            class="grid gap-4 sm:grid-cols-2"
        >
            {#snippet children({ processing, errors })}
                <label class="grid gap-1 text-sm">
                    Grup WhatsApp ID
                    <input
                        class="min-h-11 rounded-md border bg-background px-3"
                        name="target"
                        value={fonnte.target}
                        required
                        maxlength="128"
                    />
                </label>
                <label class="grid gap-1 text-sm">
                    API token baru
                    <input
                        class="min-h-11 rounded-md border bg-background px-3"
                        type="password"
                        name="token"
                        bind:value={tokenInput}
                        autocomplete="new-password"
                        maxlength="2048"
                        placeholder={fonnte.token_configured
                            ? 'Sudah tersimpan · kosongkan untuk mempertahankan'
                            : 'Belum disetel'}
                    />
                </label>
                <label
                    class="flex min-h-11 items-center gap-2 text-sm sm:col-span-2"
                >
                    <input type="hidden" name="enabled" value="0" />
                    <input
                        type="checkbox"
                        name="enabled"
                        value="1"
                        checked={fonnte.enabled}
                    />
                    Aktifkan Fonnte (pengiriman tetap perlu publish eksplisit)
                </label>
                <p class="text-xs text-muted-foreground sm:col-span-2">
                    Token tersimpan: {fonnte.token_configured ? 'Ya' : 'Belum'}
                </p>
                {#each Object.entries(errors) as [field, error] (field)}
                    <p
                        role="alert"
                        class="text-sm text-destructive sm:col-span-2"
                    >
                        {field}: {error}
                    </p>
                {/each}
                <div class="sm:col-span-2">
                    <Button
                        type="submit"
                        class="min-h-11 motion-safe:active:scale-[0.97]"
                        disabled={processing}
                        >{processing
                            ? 'Menyimpan...'
                            : 'Simpan konfigurasi Fonnte'}</Button
                    >
                </div>
            {/snippet}
        </Form>
    </section>
    <h2 class="text-xl font-semibold">Feature flags</h2>
    {#each flags as flag (flag.key)}<Form
            action={`/superadmin/system/${flag.key}`}
            method="patch"
            class="lx-work-panel flex flex-wrap items-center justify-between gap-3 p-5"
        >
            {#snippet children({ processing, errors })}
                <div class="flex flex-wrap items-center gap-2.5">
                    <span
                        class="rounded-full border px-2.5 py-0.5 font-mono text-xs font-semibold"
                        style:border-color={flag.enabled
                            ? 'var(--nexus-warfare)'
                            : 'var(--nexus-border)'}
                    >
                        {flag.enabled ? 'ON' : 'OFF'}
                    </span>
                    <p class="font-medium">
                        {flag.key === 'avatar_upload'
                            ? 'Upload avatar'
                            : 'Impor roster'}
                    </p>
                </div>
                <input
                    type="hidden"
                    name="enabled"
                    value={flag.enabled ? '0' : '1'}
                />
                <Button
                    type="submit"
                    variant="outline"
                    class="min-h-11 motion-safe:active:scale-[0.97]"
                    disabled={processing}
                    >{flag.enabled ? 'Nonaktifkan' : 'Aktifkan'}</Button
                >
                {#each Object.entries(errors) as [field, error] (field)}<p
                        role="alert"
                        class="text-sm text-destructive"
                    >
                        {error}
                    </p>{/each}
            {/snippet}
        </Form>{:else}<p class="text-sm text-muted-foreground">
            Feature flags belum tersedia.
        </p>{/each}
</Workspace>
