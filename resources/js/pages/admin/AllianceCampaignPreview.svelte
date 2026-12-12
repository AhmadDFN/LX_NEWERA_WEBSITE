<script lang="ts">
    import Workspace from '@/components/dashboard/Workspace.svelte';
    type Campaign = {
        title: string;
        partnerName: string;
        media_kind: 'tiktok' | 'image';
        source_url: string | null;
        lifecycle: string;
        placement: string;
        managementMediaUrl: string | null;
    };
    let { campaign }: { campaign: Campaign } = $props();
</script>

<Workspace
    title="Pratinjau Alliance"
    description="Pratinjau privat untuk pengurus. Campaign belum tentu memenuhi syarat tayang publik."
    eyebrow="LX / PRIVATE PREVIEW"
    backHref="/management/alliance/campaigns"
>
    <article
        class="lx-work-panel grid gap-6 p-6 md:grid-cols-2"
        data-workspace-enter
    >
        <div
            class="grid min-h-72 place-items-center rounded-xl border border-cyan-400/20 bg-black/30 p-4"
        >
            {#if campaign.managementMediaUrl}<img
                    src={campaign.managementMediaUrl}
                    alt="Poster campaign"
                    class="max-h-[70vh] max-w-full object-contain"
                />{:else if campaign.media_kind === 'tiktok'}<p
                    class="text-center text-sm text-muted-foreground"
                >
                    Player TikTok dimuat hanya setelah campaign publik dibuka.<br
                    />{campaign.source_url}
                </p>{:else}<p class="text-sm text-muted-foreground">
                    Media gambar belum tersedia.
                </p>{/if}
        </div>
        <div class="self-center">
            <p
                class="font-mono text-xs uppercase tracking-widest text-cyan-400"
            >
                {campaign.placement} · {campaign.lifecycle}
            </p>
            <p class="mt-3 text-sm text-muted-foreground">
                {campaign.partnerName}
            </p>
            <h2 class="mt-1 text-3xl font-semibold">{campaign.title}</h2>
            <p class="mt-4 text-sm leading-relaxed text-muted-foreground">
                Pratinjau ini hanya tersedia untuk management dan superadmin.
                Konten publik tetap menggunakan proyeksi campaign terpilih yang
                aktif.
            </p>
        </div>
    </article>
</Workspace>
