<script module lang="ts">
    export const statusLabels: Record<string, string> = {
        BOOKING: 'Booking',
        BID: 'Draf',
        NEGOTIABLE: 'Negosiasi',
        PENDING: 'Diajukan',
        CONFIRMED: 'Terkonfirmasi',
        LIVE: 'Live',
        COMPLETED: 'Selesai',
        CANCELLED: 'Dibatalkan',
        DECLINED: 'Ditutup',
    };
    const tones: Record<string, string> = {
        BOOKING: 'amber',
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
