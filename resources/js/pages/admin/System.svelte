<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import { Button } from '@/components/ui/button';
    let {
        diagnostics,
        flags,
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
    } = $props();
</script>

<section
    class="dark w-full flex-1 space-y-5 bg-lx-canvas p-5 text-slate-100 sm:p-8"
>
    <Link href="/superadmin" class="text-lx-cyan underline"
        >Ringkasan superadmin</Link
    >
    <header class="lx-glass-silk space-y-3 p-5">
        <p class="font-mono text-xs text-lx-gold">LX / SYSTEM GOVERNANCE</p>
        <h1 class="text-2xl font-bold">Diagnostik sistem</h1>
        <p class="text-sm text-slate-300">
            Periksa kondisi layanan dan kelola fitur operasional.
        </p>
    </header>
    <dl
        class="grid grid-cols-2 gap-3 rounded-xl border border-white/12 bg-lx-surface p-5 text-sm"
    >
        <dt>Database</dt>
        <dd>{diagnostics.database ? 'Terhubung' : 'Tidak terhubung'}</dd>
        <dt>Environment</dt>
        <dd>{diagnostics.environment}</dd>
        <dt>Debug</dt>
        <dd>{diagnostics.debug ? 'Aktif' : 'Nonaktif'}</dd>
        <dt>Encoder WebP</dt>
        <dd>{diagnostics.webp ? 'Tersedia' : 'Tidak tersedia'}</dd>
        <dt>Direktori avatar</dt>
        <dd>
            {diagnostics.avatar_directory_exists
                ? 'Sudah dibuat'
                : 'Belum dibuat'}
        </dd>
        <dt>Storage bisa ditulis</dt>
        <dd>{diagnostics.avatar_storage_writable ? 'Ya' : 'Tidak'}</dd>
    </dl>
    <h2 class="text-xl font-semibold">Feature flags</h2>
    {#each flags as flag (flag.key)}<Form
            action={`/superadmin/system/${flag.key}`}
            method="patch"
            class="flex flex-wrap items-center gap-3 rounded-xl border border-white/12 bg-lx-elevated p-4"
        >
            {#snippet children({ processing, errors })}
                <p class="grow">
                    {flag.key === 'avatar_upload'
                        ? 'Upload avatar'
                        : 'Impor roster'}: {flag.enabled ? 'Aktif' : 'Nonaktif'}
                </p>
                <input
                    type="hidden"
                    name="enabled"
                    value={flag.enabled ? '0' : '1'}
                />
                <Button type="submit" variant="outline" disabled={processing}
                    >{flag.enabled ? 'Nonaktifkan' : 'Aktifkan'}</Button
                >
                {#each Object.entries(errors) as [field, error] (field)}<p
                        role="alert"
                        class="text-sm text-destructive"
                    >
                        {error}
                    </p>{/each}
            {/snippet}
        </Form>{:else}<p class="text-sm text-slate-300">
            Feature flags belum tersedia.
        </p>{/each}
</section>
