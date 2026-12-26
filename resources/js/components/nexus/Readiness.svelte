<script lang="ts">
    import type { MatchSummary } from '@/components/scrims/match';
    import Meter from './Meter.svelte';

    let { match, detail = false }: { match: MatchSummary; detail?: boolean } =
        $props();
</script>

{#if match.rsvp && match.quota}
    {@const counts = match.rsvp.counts}
    <div class="space-y-1.5">
        <p class="nx-data flex flex-wrap justify-between gap-x-3">
            <span class="text-[var(--nexus-text-muted)]">Kesiapan hadir</span>
            <span
                ><strong class="text-[var(--nexus-cyan)]"
                    >{counts.IN}/{match.quota}</strong
                >
                IN{detail
                    ? ` · ${counts.TENTATIVE} TENTATIVE · ${counts.OUT} OUT`
                    : ''}</span
            >
        </p>
        <Meter value={counts.IN} max={match.quota} />
    </div>
{/if}
