<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    let {
        settings,
    }: {
        settings: { recruitment_open: boolean; recruitment_url: string | null };
    } = $props();
</script>

<Workspace
    title="Pengaturan rekrutmen"
    description="Atur status rekrutmen dan tautan formulir eksternal dari workspace operasional."
    eyebrow="LX / RECRUITMENT"
    backHref="/management"
    backLabel="Kembali ke ringkasan"
>
    <article class="lx-work-panel space-y-2 p-5" data-workspace-enter>
        <p class="lx-work-eyebrow font-mono text-xs tracking-widest">
            STATUS KONFIGURASI
        </p>
        <h2 class="text-xl font-semibold">
            {settings.recruitment_open
                ? 'Rekrutmen diaktifkan'
                : 'Rekrutmen dinonaktifkan'}
        </h2>
        <p class="text-sm text-muted-foreground">
            {settings.recruitment_url
                ? 'Tautan formulir tersedia.'
                : 'Tautan formulir belum tersedia. Rekrutmen publik memerlukan tautan yang valid.'}
        </p>
        <a
            href="/recruitment"
            class="inline-block py-2 underline underline-offset-4 motion-safe:active:scale-[0.97]"
        >
            Lihat status publik
        </a>
    </article>
    <Form
        method="patch"
        action="/management/settings"
        class="lx-work-panel space-y-4 p-5"
    >
        {#snippet children({ processing, errors, recentlySuccessful })}
            <label class="grid gap-1 text-sm"
                >Status<select
                    name="recruitment_open"
                    value={settings.recruitment_open ? '1' : '0'}
                    class="rounded-md border bg-background p-2"
                    ><option value="0">Tutup</option><option value="1"
                        >Buka</option
                    ></select
                ></label
            >
            <label class="grid gap-1 text-sm"
                >URL formulir eksternal<Input
                    type="url"
                    maxlength={2048}
                    placeholder="https://…"
                    name="recruitment_url"
                    value={settings.recruitment_url ?? ''}
                /></label
            >
            {#each Object.entries(errors) as [field, error] (field)}<p
                    role="alert"
                    class="text-sm text-destructive"
                >
                    {error}
                </p>{/each}
            {#if recentlySuccessful}<p role="status">
                    Pengaturan tersimpan.
                </p>{/if}
            <Button type="submit" disabled={processing}
                >Simpan pengaturan</Button
            >
        {/snippet}
    </Form>
</Workspace>
