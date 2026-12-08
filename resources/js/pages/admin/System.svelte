<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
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
    <h2 class="text-xl font-semibold">Feature flags</h2>
    {#each flags as flag (flag.key)}<Form
            action={`/superadmin/system/${flag.key}`}
            method="patch"
            class="lx-work-panel flex flex-wrap items-center gap-3 p-5"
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
        </Form>{:else}<p class="text-sm text-muted-foreground">
            Feature flags belum tersedia.
        </p>{/each}
</Workspace>
