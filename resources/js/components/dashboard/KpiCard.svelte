<script lang="ts">
    let {
        label,
        value,
        detail,
        tone = 'cyan',
    }: {
        label: string;
        value: number;
        detail: string;
        tone?: 'cyan' | 'gold' | 'neutral';
    } = $props();
</script>

<article class="lx-nexus-panel min-w-0 p-4 sm:p-5" data-command-card>
    <p class="text-sm text-[var(--nexus-text-secondary)]">{label}</p>
    <p
        class="mt-3 text-3xl font-semibold tracking-tight tabular-nums sm:text-4xl"
        style:color={tone === 'cyan'
            ? 'var(--nexus-cyan)'
            : tone === 'gold'
              ? 'var(--nexus-gold)'
              : 'var(--nexus-text)'}
    >
        {value}
    </p>
    <p class="mt-2 text-xs leading-relaxed text-[var(--nexus-text-muted)]">
        {detail}
    </p>
</article>
