<script lang="ts">
    import { onMount } from 'svelte';
    import type { Snippet } from 'svelte';

    let {
        title,
        dirty = false,
        onclose,
        header,
        footer,
        children,
    }: {
        title: string;
        /** Unsaved input: closing asks first. */
        dirty?: boolean;
        onclose: () => void;
        header?: Snippet;
        footer?: Snippet;
        children: Snippet;
    } = $props();
    const uid = $props.id();
    let dialog: HTMLDialogElement;

    onMount(() => {
        const opener = document.activeElement;
        dialog.showModal();

        return () => {
            if (opener instanceof HTMLElement && opener.isConnected) {
                opener.focus();
            }
        };
    });

    function request() {
        if (
            !dirty ||
            window.confirm('Perubahan belum disimpan. Tutup panel ini?')
        ) {
            onclose();
        }
    }
</script>

<dialog
    bind:this={dialog}
    aria-labelledby={uid}
    oncancel={(event) => {
        // A nested file picker also fires cancel, and that one bubbles.
        if (event.target === dialog) {
            event.preventDefault();
            request();
        }
    }}
    onkeydown={(event) => {
        // Chrome closes a dialog by itself after repeated Escape, so Escape is answered here.
        if (
            event.key === 'Escape' &&
            event.target instanceof Element &&
            event.target.closest('dialog') === dialog
        ) {
            event.preventDefault();
            request();
        }
    }}
    onclose={(event) => {
        if (event.target !== dialog) {
            return;
        }

        if (dirty) {
            dialog.showModal();
        } else {
            onclose();
        }
    }}
    onpointerdown={(event) => event.target === dialog && request()}
    class="fixed inset-y-0 right-0 left-auto m-0 h-dvh max-h-none w-full max-w-none border-l border-[var(--nx-hairline)] bg-[var(--nexus-panel)] p-0 text-[var(--nexus-text)] backdrop:bg-black/65 sm:max-w-[32.5rem]"
>
    <div class="flex h-full flex-col [overflow-wrap:anywhere]">
        <div
            aria-hidden="true"
            class="h-0.5 shrink-0 bg-gradient-to-r from-[#22d3ee] via-[#d4af37] to-transparent"
        ></div>
        <header
            class="flex shrink-0 items-start justify-between gap-3 border-b border-[var(--nx-hairline)] p-4 sm:px-5"
        >
            <div class="min-w-0">
                {@render header?.()}
                <h2 id={uid} class="line-clamp-3 text-xl font-bold">{title}</h2>
            </div>
            <button type="button" class="nx-btn shrink-0" onclick={request}
                >Tutup</button
            >
        </header>
        <div
            class="min-h-0 flex-1 space-y-5 overflow-y-auto overscroll-contain p-4 sm:p-5"
        >
            {@render children()}
        </div>
        {#if footer}<footer
                class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-t border-[var(--nx-hairline)] p-4"
            >
                {@render footer()}
            </footer>{/if}
    </div>
</dialog>
