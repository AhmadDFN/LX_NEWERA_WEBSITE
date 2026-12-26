<script lang="ts">
    let {
        value,
        max,
        tone = 'gold',
    }: { value: number; max: number; tone?: 'gold' | 'emerald' } = $props();

    const percent = $derived(
        max > 0 ? Math.min(100, Math.max(0, (100 * value) / max)) : 0,
    );
</script>

<!-- The figures always stand next to the bar as text. -->
<span class="nx-meter" data-tone={tone} aria-hidden="true"
    ><span style:width={`${percent}%`}></span></span
>
