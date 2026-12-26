<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import { tick } from 'svelte';

    let {
        match,
        mode,
        open = $bindable(false),
        failed,
        saved,
    }: {
        match: { id: number; version: number };
        mode: 'decline' | 'cancel';
        open?: boolean;
        /** Reports errors to the page, because this form may be gone by then. */
        failed?: (messages: string[]) => void;
        saved?: () => void;
    } = $props();

    const copy = $derived(
        mode === 'decline'
            ? {
                  submit: 'Tutup negosiasi',
                  note: 'Match pindah ke Semua Match dengan status Ditutup.',
              }
            : {
                  submit: 'Batalkan match',
                  note: 'Agenda tetap tercatat di Jadwal LX dengan status dibatalkan. Tindakan ini tidak dapat diurungkan.',
              },
    );
    let reason = $state('');
    // The version the admin saw when they decided, not one a refresh brought in.
    let version = 0;
    let busy = $state(false);
    let errors = $state<string[]>([]);
    let panel = $state<HTMLFormElement>();
    let trigger = $state<HTMLButtonElement>();

    async function show() {
        open = true;
        version = match.version;
        errors = [];
        await tick();
        panel?.querySelector<HTMLElement>('input, button')?.focus();
    }
    async function hide() {
        open = false;
        await tick();
        trigger?.focus();
    }
    function submit(event: SubmitEvent) {
        event.preventDefault();

        if (busy) {
            return;
        }

        // Props of an unmounted component are not readable later.
        const report = failed;
        const done = saved;
        router.post(
            `/management/scrims/${match.id}/${mode}`,
            mode === 'decline' ? { version, reason } : { version },
            {
                preserveScroll: true,
                onStart: () => {
                    busy = true;
                    errors = [];
                    report?.([]);
                },
                onError: (values) => {
                    errors = Object.values(values).map(String);
                    report?.(errors);
                },
                onSuccess: () => {
                    open = false;
                    done?.();
                },
                onFinish: () => (busy = false),
            },
        );
    }
</script>

<svelte:window
    onkeydown={(event) => open && !busy && event.key === 'Escape' && hide()}
/>

{#if open}
    <form bind:this={panel} onsubmit={submit} class="w-full min-w-0 space-y-2">
        <p class="text-xs text-[var(--nexus-text-muted)]">{copy.note}</p>
        {#if mode === 'decline'}
            <label class="block"
                ><span class="nx-label">Alasan (wajib)</span><input
                    class="nx-field mt-1"
                    required
                    maxlength="200"
                    bind:value={reason}
                /></label
            >
        {/if}
        {#each errors as error, index (index)}<p
                role="alert"
                class="text-xs text-[var(--nexus-red)]"
            >
                {error}
            </p>{/each}
        <div class="flex flex-wrap gap-1.5">
            <button
                type="button"
                class="nx-btn flex-1"
                disabled={busy}
                onclick={hide}>Kembali</button
            >
            <button class="nx-btn nx-btn-danger flex-1" disabled={busy}
                >{copy.submit}</button
            >
        </div>
    </form>
{:else}
    <button
        bind:this={trigger}
        type="button"
        class="nx-btn nx-btn-danger flex-1 sm:flex-none"
        onclick={show}>{copy.submit}</button
    >
{/if}
