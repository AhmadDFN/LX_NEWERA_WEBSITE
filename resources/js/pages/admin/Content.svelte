<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';

    type Section = 'legacy' | 'achievements' | 'sponsors';
    type RecordFields = Record<string, string | number | boolean | null>;
    type Entry = RecordFields & { id: number };
    let {
        area,
        collections,
    }: {
        area: 'management' | 'superadmin';
        collections: Record<Section, Entry[]>;
    } = $props();

    const sections: { key: Section; label: string; published: string }[] = [
        { key: 'legacy', label: 'Riwayat LX', published: 'is_verified' },
        { key: 'achievements', label: 'Prestasi', published: 'is_verified' },
        { key: 'sponsors', label: 'Sponsor', published: 'is_active' },
    ];
</script>

<AppHead title="Konten publik LX" />

{#snippet editor(section: (typeof sections)[number], entry: RecordFields = {})}
    <Form
        action={`/${area}/content/${section.key}${entry.id ? '/' + entry.id : ''}`}
        method="post"
        errorBag={`content-${section.key}-${entry.id ?? 'new'}`}
        resetOnSuccess={!entry.id}
        class="grid gap-3"
    >
        {#snippet children({ errors, processing, recentlySuccessful })}
            <label class="grid gap-1">
                {section.key === 'sponsors' ? 'Nama' : 'Judul'}
                <Input
                    name={section.key === 'sponsors' ? 'name' : 'title'}
                    value={String(entry.title ?? entry.name ?? '')}
                    required
                    maxlength={255}
                />
            </label>
            {#if section.key === 'legacy'}
                <label class="grid gap-1"
                    >Fase<Input
                        name="phase"
                        value={String(entry.phase ?? '')}
                        required
                        maxlength={100}
                    /></label
                >
                <label class="grid gap-1"
                    >Isi<textarea
                        name="body"
                        class="min-h-24 rounded-md border bg-background p-3"
                        value={String(entry.body ?? '')}
                        required
                        maxlength={10000}
                    ></textarea></label
                >
                <label class="grid gap-1"
                    >Urutan<Input
                        name="display_order"
                        type="number"
                        value={Number(entry.display_order ?? 0)}
                        required
                        min={0}
                        max={65535}
                    /></label
                >
            {:else}
                <label class="grid gap-1">
                    {section.key === 'sponsors'
                        ? 'URL logo (opsional)'
                        : 'URL sumber (wajib saat publikasi)'}
                    <Input
                        name={section.key === 'sponsors'
                            ? 'logo_path'
                            : 'source_url'}
                        type="url"
                        value={String(
                            entry.logo_path ?? entry.source_url ?? '',
                        )}
                        placeholder="https://"
                    />
                </label>
            {/if}
            <label class="grid gap-1">
                Publikasi
                <select
                    name={section.published}
                    value={Number(Boolean(entry[section.published])).toString()}
                    class="rounded-md border bg-background p-2"
                >
                    <option value="0">Simpan privat</option>
                    <option value="1">Publikasikan</option>
                </select>
            </label>
            {#each Object.entries(errors) as [field, error] (field)}
                <p role="alert" class="text-sm text-destructive">{error}</p>
            {/each}
            {#if recentlySuccessful}<p role="status">Konten tersimpan.</p>{/if}
            <Button
                type="submit"
                disabled={processing}
                class="justify-self-start"
                >{processing ? 'Menyimpan…' : 'Simpan konten'}</Button
            >
        {/snippet}
    </Form>
{/snippet}

<main class="mx-auto w-full max-w-4xl space-y-6 p-5 sm:p-8">
    <Link href={`/${area}`} class="underline">Kembali ke ringkasan</Link>
    <h1 class="text-2xl font-bold">Konten publik LX</h1>
    {#each sections as section (section.key)}
        <section class="space-y-3">
            <h2 class="text-xl font-semibold">{section.label}</h2>
            <details class="rounded-lg border p-4">
                <summary class="cursor-pointer font-semibold"
                    >Tambah {section.label.toLowerCase()}</summary
                >
                <div class="mt-4">{@render editor(section)}</div>
            </details>
            {#each collections[section.key] as entry (entry.id)}
                <details class="rounded-lg border p-4">
                    <summary class="cursor-pointer"
                        >{entry.title ?? entry.name} · {entry[section.published]
                            ? 'Publik'
                            : 'Privat'}</summary
                    >
                    <div class="mt-4">{@render editor(section, entry)}</div>
                </details>
            {/each}
        </section>
    {/each}
</main>
