<script lang="ts">
    import Play from 'lucide-svelte/icons/play';
    import { kinds, part } from './media';
    import type { MediaItem } from './media';

    let {
        item,
        opponent = null,
        class: size = 'h-40',
        contain = false,
    }: {
        item: MediaItem;
        opponent?: string | null;
        class?: string;
        contain?: boolean;
    } = $props();
    let failed = $state('');
    const alt = $derived(
        [kinds[item.kind].label, opponent ? `vs ${opponent}` : null, part(item)]
            .filter(Boolean)
            .join(', '),
    );
</script>

{#if item.preview_url && failed !== item.preview_url}<img
        src={item.preview_url}
        {alt}
        loading="lazy"
        onerror={() => (failed = item.preview_url ?? '')}
        class="{size} w-full bg-[#020612] {contain
            ? 'object-contain'
            : 'object-cover'}"
    />{:else}<span
        role="img"
        aria-label={alt}
        class="{size} flex w-full flex-col items-center justify-center gap-2 bg-[#0b1220] text-[#22d3ee]"
        >{#if item.kind === 'vod'}<Play
                class="size-7"
                aria-hidden="true"
            />{:else}<span class="nx-data text-[11px] text-slate-400"
                >Pratinjau tidak tersedia</span
            >{/if}</span
    >{/if}
