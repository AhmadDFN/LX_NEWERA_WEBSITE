<script lang="ts">
    import { Form, Link, page } from '@inertiajs/svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import { Button } from '@/components/ui/button';
    import Governance, { configurationLog } from './Governance.svelte';
    import type { GovernanceData } from './Governance.svelte';
    let {
        governance,
        history,
        recentConfiguration,
        release,
        diagnostics,
        flags,
        fonnte,
    }: GovernanceData & {
        diagnostics: {
            database: boolean;
            environment: string;
            debug: boolean;
            webp: boolean;
            avatar_directory_exists: boolean;
            avatar_storage_writable: boolean;
        };
        flags: { key: string; enabled: boolean }[];
        fonnte: {
            enabled: boolean;
            groups: { id: string; name: string }[];
            groups_refreshed_at: string | null;
            targets: Record<
                'warfare' | 'detonation' | 'operation',
                string | null
            >;
            token_configured: boolean;
        };
    } = $props();
    let tokenInput = $state('');
</script>

{#if page.props.auth.effectiveRole === 'superadmin'}
    <Workspace
        title="System Governance &amp; Audit Log"
        description="Periksa kondisi layanan, tinjau aktivitas admin, dan kelola pengaturan sistem."
        eyebrow="Module 09 · /superadmin/system"
        backHref="/superadmin"
    >
        <dl class="grid min-w-0 gap-4 font-mono text-xs md:grid-cols-3">
            <div class="lx-work-panel min-w-0 space-y-1 rounded-lg p-4">
                <dt class="text-muted-foreground uppercase">Environment</dt>
                <dd
                    class="text-base font-bold text-(--nexus-gold) [overflow-wrap:anywhere]"
                >
                    {diagnostics.environment}
                </dd>
                <dd>Debug: {diagnostics.debug ? 'Aktif' : 'Nonaktif'}</dd>
            </div>
            <div class="lx-work-panel space-y-1 rounded-lg p-4">
                <dt class="text-muted-foreground uppercase">Database</dt>
                <dd
                    class="text-base font-bold {diagnostics.database
                        ? 'text-(--nexus-cyan)'
                        : 'text-destructive'}"
                >
                    {diagnostics.database ? 'Terhubung' : 'Tidak terhubung'}
                </dd>
            </div>
            <div class="lx-work-panel space-y-1 rounded-lg p-4">
                <dt class="text-muted-foreground uppercase">Storage avatar</dt>
                <dd
                    class="text-base font-bold {diagnostics.avatar_storage_writable
                        ? 'text-emerald-700 dark:text-emerald-400'
                        : 'text-destructive'}"
                >
                    {diagnostics.avatar_storage_writable
                        ? 'Bisa ditulis'
                        : 'Tidak bisa ditulis'}
                </dd>
                <dd>
                    Direktori: {diagnostics.avatar_directory_exists
                        ? 'Sudah dibuat'
                        : 'Belum dibuat'}
                </dd>
                <dd>
                    Encoder WebP: {diagnostics.webp
                        ? 'Tersedia'
                        : 'Tidak tersedia'}
                </dd>
            </div>
        </dl>
        {#key governance?.version}
            <Governance
                {governance}
                {history}
                {recentConfiguration}
                {release}
            />
        {/key}
        <section
            class="lx-work-panel flex flex-wrap items-center justify-between gap-3 rounded-lg p-4"
            aria-labelledby="audit-title"
        >
            <div>
                <h2
                    id="audit-title"
                    class="font-mono text-xs text-muted-foreground uppercase"
                >
                    Governance Audit
                </h2>
                <p class="mt-1 text-sm">
                    Tinjau riwayat tindakan admin dan detail perubahan.
                </p>
            </div>
            <Link
                href="/superadmin/logs"
                class="inline-flex min-h-11 items-center rounded-md border px-4 text-sm font-semibold text-(--nexus-cyan) hover:underline motion-safe:active:scale-[0.97]"
                >Buka audit log</Link
            >
            {#if recentConfiguration[0]}
                <Link
                    href={configurationLog(recentConfiguration[0])}
                    class="inline-flex min-h-11 items-center underline motion-safe:active:scale-[0.97]"
                    >Buka konfigurasi terbaru</Link
                >
            {/if}
        </section>
        <section
            class="lx-work-panel min-w-0 space-y-4 p-4 [overflow-wrap:anywhere]"
            aria-labelledby="fonnte-title"
        >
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
                action="/superadmin/system/fonnte/groups/refresh"
                method="post"
                class="flex flex-wrap items-center gap-3 border-b pb-4"
            >
                {#snippet children({ processing, errors })}
                    <Button
                        type="submit"
                        variant="outline"
                        class="min-h-11 max-w-full whitespace-normal motion-safe:active:scale-[0.97]"
                        disabled={processing}
                    >
                        {processing
                            ? 'Memperbarui daftar...'
                            : 'Perbarui daftar grup Fonnte'}
                    </Button>
                    <span class="text-xs text-muted-foreground">
                        {fonnte.groups_refreshed_at
                            ? `Terakhir diperbarui: ${fonnte.groups_refreshed_at}`
                            : 'Belum pernah diperbarui'}
                    </span>
                    {#each Object.entries(errors) as [field, error] (field)}
                        <p role="alert" class="w-full text-sm text-destructive">
                            {field}: {error}
                        </p>
                    {/each}
                {/snippet}
            </Form>
            <Form
                action="/superadmin/system/fonnte"
                method="patch"
                class="grid gap-4 sm:grid-cols-2"
            >
                {#snippet children({ processing, errors })}
                    {#each [{ slug: 'warfare', label: 'Warfare' }, { slug: 'detonation', label: 'Detonation' }, { slug: 'operation', label: 'Operation' }] as division (division.slug)}
                        <label class="grid gap-1 text-sm">
                            Grup {division.label}
                            <select
                                class="min-h-11 w-full min-w-0 rounded-md border bg-background px-3"
                                name={`${division.slug}_target`}
                            >
                                <option value="">Tidak dipetakan</option>
                                {#each fonnte.groups as group (group.id)}
                                    <option
                                        value={group.id}
                                        selected={fonnte.targets[
                                            division.slug as keyof typeof fonnte.targets
                                        ] === group.id}
                                    >
                                        {group.name} · {group.id}
                                    </option>
                                {/each}
                            </select>
                        </label>
                    {/each}
                    <label class="grid gap-1 text-sm sm:col-span-2">
                        API token baru
                        <input
                            class="min-h-11 w-full min-w-0 rounded-md border bg-background px-3"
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
                        Token tersimpan: {fonnte.token_configured
                            ? 'Ya'
                            : 'Belum'} · Grup tersedia: {fonnte.groups.length}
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
                            class="min-h-11 max-w-full whitespace-normal motion-safe:active:scale-[0.97]"
                            disabled={processing}
                            >{processing
                                ? 'Menyimpan...'
                                : 'Simpan pemetaan Fonnte'}</Button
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
                        class="min-h-11 max-w-full whitespace-normal motion-safe:active:scale-[0.97]"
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
{/if}
