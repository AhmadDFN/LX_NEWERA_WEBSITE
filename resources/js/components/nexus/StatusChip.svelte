<script module lang="ts">
    export const statusLabels: Record<string, string> = {
        BID: 'Bid masuk',
        NEGOTIABLE: 'Negosiasi',
        PENDING: 'Pending',
        CONFIRMED: 'Confirmed',
        LIVE: 'Live',
        COMPLETED: 'Completed',
        CANCELLED: 'Dibatalkan',
        DECLINED: 'Ditutup',
    };
    const tones: Record<string, string> = {
        BID: 'cyan',
        NEGOTIABLE: 'amber',
        PENDING: 'amber',
        CONFIRMED: 'emerald',
        LIVE: 'red',
        CANCELLED: 'red',
    };
</script>

<script lang="ts">
    let { status }: { status: string } = $props();
</script>

<span class="nx-chip" data-tone={tones[status] ?? 'muted'} data-status={status}
    >{statusLabels[status] ?? status}</span
>
