<script lang="ts">
    let { slug, suffix }: { slug: string; suffix?: string | null } = $props();
</script>

<span class="nx-chip" data-tone={slug === 'operation' ? 'gold' : 'cyan'}
    >{slug || 'Tanpa divisi'}{suffix ? ` · ${suffix}` : ''}</span
>
