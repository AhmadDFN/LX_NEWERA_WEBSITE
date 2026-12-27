<script lang="ts">
    let {
        ign,
        url,
        class: size = 'size-10',
    }: { ign: string; url: string | null; class?: string } = $props();
    const initials = $derived(
        Array.from(ign.replace(/[^\p{L}\p{N}]/gu, ''))
            .slice(0, 2)
            .join('')
            .toUpperCase() || 'LX',
    );
</script>

{#if url}<img
        src={url}
        alt=""
        loading="lazy"
        class="{size} shrink-0 rounded-lg border border-[var(--nx-hairline)] object-cover object-top"
    />{:else}<span
        aria-hidden="true"
        class="{size} flex shrink-0 items-center justify-center rounded-lg border border-[#22d3ee]/35 bg-[#020612] font-mono text-xs font-bold text-[#22d3ee]"
        >{initials}</span
    >{/if}
