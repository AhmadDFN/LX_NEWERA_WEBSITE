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

<article class="lx-command-panel min-w-0 p-4 sm:p-5" data-command-card>
    <p class="text-sm text-slate-300">{label}</p>
    <p
        class="mt-3 text-3xl font-semibold tracking-tight tabular-nums sm:text-4xl"
        class:text-lx-cyan={tone === 'cyan'}
        class:text-lx-gold={tone === 'gold'}
        class:text-slate-100={tone === 'neutral'}
    >
        {value}
    </p>
    <p class="mt-2 text-xs leading-relaxed text-slate-300">{detail}</p>
</article>
