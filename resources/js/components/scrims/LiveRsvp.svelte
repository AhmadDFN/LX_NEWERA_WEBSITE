<script module lang="ts">
    const choices = ['IN', 'TENTATIVE', 'OUT'] as const;
    type Choice = (typeof choices)[number];
    export type ResponseSummary = {
        mine: Choice | null;
        counts: Record<Choice, number>;
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    let { matchId, response }: { matchId: number; response: ResponseSummary } =
        $props();
    let pending = $state(false);
    let error = $state('');
    function submit(status: Choice) {
        if (pending || status === response.mine) {
            return;
        }

        pending = true;
        error = '';
        router.post(
            `/scrims/${matchId}/rsvp`,
            { status },
            {
                preserveScroll: true,
                onError: (errors) => {
                    error = errors.status || 'RSVP gagal disimpan.';
                },
                onFinish: () => {
                    pending = false;
                },
            },
        );
    }
</script>

<fieldset class="my-3 min-w-0 space-y-2" disabled={pending}>
    <legend class="text-xs font-semibold"
        >Live RSVP <span aria-live="polite" class="text-[var(--nexus-cyan)]"
            >· {pending
                ? 'Menyimpan…'
                : (response.mine ?? 'Belum dijawab')}</span
        ></legend
    >
    <div class="grid grid-cols-[1fr_1.65fr_1fr] gap-1">
        {#each choices as choice (choice)}
            <button
                type="button"
                aria-pressed={response.mine === choice}
                onclick={() => submit(choice)}
                class="min-h-11 min-w-0 rounded-md border border-[var(--nexus-border)] py-1 font-mono text-xs tabular-nums hover:border-[var(--nexus-cyan)] focus-visible:outline-2 disabled:opacity-60 aria-pressed:border-[var(--nexus-cyan)] aria-pressed:bg-[var(--nexus-cyan)] aria-pressed:font-bold aria-pressed:text-[var(--nexus-canvas)] motion-safe:active:scale-[0.97]"
                >{choice}<span class="block">{response.counts[choice]}</span
                ></button
            >
        {/each}
    </div>
    {#if error}<p role="alert" class="text-xs">{error}</p>{/if}
</fieldset>
