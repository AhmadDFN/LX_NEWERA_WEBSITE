<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';

    type Section = 'legacy' | 'achievements' | 'sponsors';
    type RecordFields = Record<string, string | number | boolean | null>;
    type Entry = RecordFields & { id: number };
    let {
        area,
        collections,
        sponsorDescriptionAvailable,
    }: {
        area: 'management' | 'superadmin';
        collections: Record<Section, Entry[]>;
        sponsorDescriptionAvailable: boolean;
    } = $props();

    const sections: { key: Section; label: string; published: string }[] = [
        { key: 'legacy', label: 'Riwayat LX', published: 'is_verified' },
        { key: 'achievements', label: 'Prestasi', published: 'is_verified' },
        { key: 'sponsors', label: 'Sponsor', published: 'is_active' },
    ];
</script>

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
            {:else if section.key === 'sponsors'}
                {#if sponsorDescriptionAvailable}
                    <label class="grid gap-1">
                        Deskripsi (opsional)
                        <textarea
                            name="description"
                            class="min-h-16 rounded-md border bg-background p-3"
                            value={String(entry.description ?? '')}
                            maxlength={1000}
                            placeholder="Deskripsi singkat sponsor/partner"
                        ></textarea>
                    </label>
                {:else}
                    <p class="text-sm text-muted-foreground">
                        Deskripsi tersedia setelah migrasi database sponsor.
                    </p>
                {/if}
                <label class="grid gap-1">
                    Upload logo (opsional, maks 2 MB — PNG/JPG/WebP/GIF)
                    <input
                        type="file"
                        name="logo_upload"
                        accept="image/png,image/jpeg,image/webp,image/gif"
                        class="rounded-md border bg-background p-2 text-sm"
                    />
                </label>
                <label class="grid gap-1">
                    URL/path logo manual (opsional, dilewati jika upload di
                    atas)
                    <Input
                        name="logo_path"
                        value={String(entry.logo_path ?? '')}
                        placeholder="images/sponsors/nama.png atau https://"
                    />
                </label>
            {:else}
                <label class="grid gap-1">
                    URL sumber (wajib saat publikasi)
                    <Input
                        name="source_url"
                        type="url"
                        value={String(entry.source_url ?? '')}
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

<Workspace
    title="Konten publik LX"
    description="Kelola riwayat, prestasi terverifikasi dan sponsor resmi. Perubahan publikasi tetap mengikuti aturan yang berlaku."
    eyebrow="LX / CONTENT GOVERNANCE"
    backHref={`/${area}`}
    backLabel="Kembali ke ringkasan"
>
    <div class="grid gap-3 sm:grid-cols-3">
        {#each sections as section (section.key)}
            <article class="lx-work-panel p-5" data-workspace-enter>
                <p class="text-sm text-muted-foreground">{section.label}</p>
                <p class="mt-2 text-3xl font-semibold tabular-nums">
                    {collections[section.key].length}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    {collections[section.key].filter((entry) =>
                        Boolean(entry[section.published]),
                    ).length} ditandai publik
                </p>
            </article>
        {/each}
    </div>
    {#each sections as section (section.key)}
        <section class="space-y-3">
            <h2 class="text-xl font-semibold">{section.label}</h2>
            <details class="lx-work-panel p-5">
                <summary class="cursor-pointer font-semibold"
                    >Tambah {section.label.toLowerCase()}</summary
                >
                <div class="mt-4">{@render editor(section)}</div>
            </details>
            {#each collections[section.key] as entry (entry.id)}
                <details class="lx-work-panel p-5">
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
</Workspace>
