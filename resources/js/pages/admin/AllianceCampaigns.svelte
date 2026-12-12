<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';

    type Partner = { id: number; name: string; is_active: boolean };
    type Campaign = {
        id: number;
        sponsor_id: number;
        title: string;
        media_kind: 'tiktok' | 'image';
        source_url: string | null;
        placement: 'featured';
        priority: number;
        publish_state: 'draft' | 'published' | 'paused' | 'archived';
        starts_at: string | null;
        ends_at: string | null;
        version: number;
        partnerName: string;
        partnerActive: boolean;
        lifecycle: string;
        publicEligible: boolean;
        canSelectFeatured: boolean;
        managementMediaUrl: string | null;
    };

    let {
        campaigns,
        partners,
        featuredCampaignId,
        previewUrl,
    }: {
        campaigns: Campaign[];
        partners: Partner[];
        featuredCampaignId: number | null;
        previewUrl: string;
    } = $props();

    const localDate = (value: string | null) =>
        value ? value.slice(0, 16) : '';
</script>

{#snippet editor(entry?: Campaign)}
    <Form
        action={entry
            ? `/management/alliance/campaigns/${entry.id}`
            : '/management/alliance/campaigns'}
        method={entry ? 'patch' : 'post'}
        enctype="multipart/form-data"
        class="grid gap-4 sm:grid-cols-2"
    >
        {#snippet children({ errors, processing, recentlySuccessful })}
            {#if entry}<input
                    type="hidden"
                    name="version"
                    value={entry.version}
                />{/if}
            <label class="grid gap-1">
                Partner
                <select
                    name="sponsor_id"
                    required
                    value={entry?.sponsor_id ?? ''}
                    class="rounded-md border bg-background p-2"
                >
                    <option value="" disabled>Pilih partner tersimpan</option>
                    {#each partners as partner (partner.id)}
                        <option value={partner.id}
                            >{partner.name}{partner.is_active
                                ? ''
                                : ' · nonaktif'}</option
                        >
                    {/each}
                </select>
            </label>
            <label class="grid gap-1"
                >Judul<Input
                    name="title"
                    value={entry?.title ?? ''}
                    maxlength={160}
                    required
                    placeholder="LX × RAPS POINT"
                /></label
            >
            <label class="grid gap-1">
                Media
                <select
                    name="media_kind"
                    value={entry?.media_kind ?? 'tiktok'}
                    class="rounded-md border bg-background p-2"
                >
                    <option value="tiktok">TikTok post</option>
                    <option value="image">Gambar campaign</option>
                </select>
            </label>
            <label class="grid gap-1"
                >URL TikTok (abaikan untuk campaign gambar)<Input
                    name="source_url"
                    type="url"
                    value={entry?.source_url ?? ''}
                    maxlength={2048}
                    placeholder="https://www.tiktok.com/@akun/video/ID"
                /></label
            >
            <div class="grid gap-1">
                <span>Placement</span>
                <span class="rounded-md border bg-background p-2 text-sm"
                    >Featured · Exclusive selection</span
                >
                <input type="hidden" name="placement" value="featured" />
            </div>
            <label class="grid gap-1"
                >Prioritas 1–100<Input
                    name="priority"
                    type="number"
                    min={1}
                    max={100}
                    required
                    value={entry?.priority ?? 100}
                /></label
            >
            <label class="grid gap-1"
                >Mulai (WIB)<Input
                    name="starts_at"
                    type="datetime-local"
                    value={localDate(entry?.starts_at ?? null)}
                /></label
            >
            <label class="grid gap-1"
                >Berakhir (WIB, opsional)<Input
                    name="ends_at"
                    type="datetime-local"
                    value={localDate(entry?.ends_at ?? null)}
                /></label
            >
            <label class="grid gap-1 sm:col-span-2">
                Poster / gambar (opsional untuk TikTok; wajib untuk gambar)
                <input
                    name="media_upload"
                    type="file"
                    accept="image/png,image/jpeg,image/webp,image/gif"
                    class="rounded-md border bg-background p-2 text-sm"
                />
                <span class="text-xs text-muted-foreground"
                    >Maks. 5 MB. Disimpan privat dan diubah menjadi WebP.</span
                >
            </label>
            {#if entry?.managementMediaUrl}<img
                    src={entry.managementMediaUrl}
                    alt="Media campaign tersimpan"
                    class="max-h-56 w-fit rounded-lg border object-contain sm:col-span-2"
                />{/if}
            {#each Object.entries(errors) as [field, error] (field)}<p
                    role="alert"
                    class="text-sm text-destructive sm:col-span-2"
                >
                    {field}: {error}
                </p>{/each}
            {#if recentlySuccessful}<p
                    role="status"
                    class="text-sm text-emerald-500 sm:col-span-2"
                >
                    Campaign tersimpan.
                </p>{/if}
            <Button
                type="submit"
                disabled={processing}
                class="justify-self-start"
                >{processing ? 'Menyimpan…' : 'Simpan campaign'}</Button
            >
        {/snippet}
    </Form>
{/snippet}

<Workspace
    title="LX ALLIANCE"
    description="Kelola campaign partnership yang merujuk partner tersimpan. Publikasi campaign tidak mengubah atau menggandakan data sponsor."
    eyebrow="LX / PARTNERSHIP CAMPAIGNS"
    backHref="/management"
>
    <section class="lx-work-panel space-y-4 p-5" data-workspace-enter>
        <h2 class="text-xl font-semibold">Campaign baru</h2>
        {#if partners.length === 0}<p class="text-sm text-muted-foreground">
                Tambahkan partner melalui Konten Publik sebelum membuat
                campaign.
            </p>{:else}{@render editor()}{/if}
    </section>

    <section class="space-y-3" aria-labelledby="alliance-campaigns-title">
        <h2 id="alliance-campaigns-title" class="text-xl font-semibold">
            Campaign tersimpan · {campaigns.length}
        </h2>
        {#if campaigns.length === 0}<p
                class="lx-work-panel p-5 text-sm text-muted-foreground"
            >
                Belum ada campaign. Campaign pertama dapat dihubungkan ke
                partner resmi yang sudah ada.
            </p>{/if}
        {#each campaigns as campaign (campaign.id)}
            <article class="lx-work-panel space-y-4 p-5" data-workspace-enter>
                <header
                    class="flex flex-wrap items-start justify-between gap-3"
                >
                    <div>
                        <p
                            class="font-mono text-xs uppercase tracking-widest text-cyan-400"
                        >
                            {campaign.placement} · {campaign.lifecycle}
                        </p>
                        <h3 class="mt-1 text-lg font-semibold">
                            {campaign.title}
                        </h3>
                        <p class="text-sm text-muted-foreground">
                            {campaign.partnerName}{campaign.partnerActive
                                ? ''
                                : ' · partner nonaktif'} · prioritas {campaign.priority}
                        </p>
                    </div>
                    {#if featuredCampaignId === campaign.id}<span
                            class="rounded-full border border-yellow-500/40 px-3 py-1 text-xs text-yellow-400"
                            >Exclusive selection</span
                        >{/if}
                </header>
                <details class="rounded-lg border p-4">
                    <summary class="cursor-pointer font-medium"
                        >Edit campaign</summary
                    >
                    <div class="mt-4">{@render editor(campaign)}</div>
                </details>
                <div class="flex flex-wrap gap-2">
                    <Form action={previewUrl} method="post"
                        ><input
                            type="hidden"
                            name="campaign_id"
                            value={campaign.id}
                        /><Button variant="outline" type="submit"
                            >Pratinjau</Button
                        ></Form
                    >
                    {#if campaign.publish_state === 'draft' || campaign.publish_state === 'paused'}
                        <Form
                            action={`/management/alliance/campaigns/${campaign.id}/published`}
                            method="post"
                            ><input
                                type="hidden"
                                name="version"
                                value={campaign.version}
                            /><Button
                                type="submit"
                                disabled={!campaign.partnerActive}
                                >{campaign.publish_state === 'draft'
                                    ? 'Publikasikan'
                                    : 'Lanjutkan'}</Button
                            ></Form
                        >
                    {/if}
                    {#if campaign.publish_state === 'published'}
                        <Form
                            action={`/management/alliance/campaigns/${campaign.id}/paused`}
                            method="post"
                            ><input
                                type="hidden"
                                name="version"
                                value={campaign.version}
                            /><Button variant="outline" type="submit"
                                >Jeda</Button
                            ></Form
                        >
                    {/if}
                    {#if campaign.publish_state !== 'archived'}
                        <Form
                            action={`/management/alliance/campaigns/${campaign.id}/archived`}
                            method="post"
                            ><input
                                type="hidden"
                                name="version"
                                value={campaign.version}
                            /><Button variant="outline" type="submit"
                                >Arsipkan</Button
                            ></Form
                        >
                    {/if}
                    {#if campaign.canSelectFeatured}
                        <Form
                            action={`/management/alliance/campaigns/${campaign.id}/feature`}
                            method="post"
                            ><input
                                type="hidden"
                                name="version"
                                value={campaign.version}
                            /><Button
                                variant="outline"
                                type="submit"
                                onclick={(event) => {
                                    if (
                                        featuredCampaignId &&
                                        featuredCampaignId !== campaign.id &&
                                        !window.confirm(
                                            'Ganti campaign exclusive yang sedang dipilih?',
                                        )
                                    ) {
                                        event.preventDefault();
                                    }
                                }}>Pilih sebagai Featured</Button
                            ></Form
                        >
                    {/if}
                </div>
            </article>
        {/each}
    </section>
</Workspace>
