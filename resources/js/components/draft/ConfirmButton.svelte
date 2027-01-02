<script lang="ts">
    let {
        label,
        confirm,
        disabled = false,
        onconfirm,
    }: {
        label: string;
        confirm: string;
        disabled?: boolean;
        onconfirm: () => void;
    } = $props();
    let asking = $state(false);
</script>

<button
    type="button"
    class="nx-btn {asking ? 'nx-btn-danger' : ''}"
    {disabled}
    onblur={() => (asking = false)}
    onclick={() => {
        if (asking) {
            onconfirm();
        }

        asking = !asking;
    }}>{asking ? confirm : label}</button
>
