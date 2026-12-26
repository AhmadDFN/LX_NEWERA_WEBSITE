<script module lang="ts">
    const choices = ['IN', 'TENTATIVE', 'OUT'] as const;
    type Choice = (typeof choices)[number];
    export type ResponseSummary = {
        mine: Choice | null;
        counts: Record<Choice, number>;
    };
    const tones = { IN: 'emerald', TENTATIVE: 'amber', OUT: 'red' };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    let {
        matchId,
        response,
        primary = false,
    }: {
        matchId: number;
        response: ResponseSummary;
        primary?: boolean;
    } = $props();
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

<fieldset class="min-w-0 max-w-full" disabled={pending}>
    <legend class="sr-only"
        >RSVP Anda: <span aria-live="polite"
            >{pending ? 'Menyimpan…' : (response.mine ?? 'Belum dijawab')}</span
        ></legend
    >
    <div class="flex flex-wrap gap-1.5">
        {#each choices as choice (choice)}
            <button
                type="button"
                aria-pressed={response.mine === choice}
                data-tone={tones[choice]}
                onclick={() => submit(choice)}
                class={[
                    'nx-pill nx-rsvp px-2.5',
                    primary &&
                        choice === 'IN' &&
                        !response.mine &&
                        'nx-btn-cyan',
                ]}
                >{choice}
                <span class="opacity-80">{response.counts[choice]}</span
                ></button
            >
        {/each}
    </div>
    {#if error}<p role="alert" class="mt-1 text-xs text-[var(--nexus-red)]">
            {error}
        </p>{/if}
</fieldset>
