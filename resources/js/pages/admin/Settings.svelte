<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    let {
        settings,
    }: {
        settings: { recruitment_open: boolean; recruitment_url: string | null };
    } = $props();
</script>

<section class="mx-auto w-full max-w-3xl space-y-5 p-5 sm:p-8">
    <Link href="/management" class="underline">Ringkasan</Link>
    <h1 class="text-2xl font-bold">Pengaturan rekrutmen</h1>
    <Form
        method="patch"
        action="/management/settings"
        class="space-y-4 rounded-lg border p-4"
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
</section>
