<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';

    let { dashboard = false }: { dashboard?: boolean } = $props();

    const preview = $derived(page.props.auth.viewAs);
    const role = $derived(page.props.auth.effectiveRole);
    const showControls = $derived(
        dashboard && (role === 'superadmin' || role === 'management'),
    );
</script>

{#if dashboard && (preview || showControls)}
    <aside
        aria-label="Pratinjau akses"
        class="fixed top-3 right-3 z-40 flex max-w-[calc(100vw-3.5rem)] items-center gap-1 rounded-xl border border-lx-gold/35 bg-slate-950/95 p-1.5 text-xs text-slate-100 shadow-lg backdrop-blur-md sm:right-5"
    >
        <span class="px-1 font-medium text-amber-200">
            View As{preview
                ? `: ${preview === 'management' ? 'Management' : 'User'}`
                : ''}
        </span>
        {#if role === 'superadmin'}
            <Link
                as="button"
                method="post"
                href="/view-as"
                data={{ role: 'management' }}
                aria-label="View As: Management"
                class="min-h-11 sm:min-h-9 rounded-lg border border-white/15 px-2 font-semibold transition-transform hover:bg-white/10 motion-safe:active:scale-[0.97] focus-visible:outline-2 focus-visible:outline-lx-cyan"
                >Management</Link
            >
        {/if}
        {#if role === 'superadmin' || role === 'management'}
            <Link
                as="button"
                method="post"
                href="/view-as"
                data={{ role: 'user' }}
                aria-label="View As: User"
                class="min-h-11 sm:min-h-9 rounded-lg border border-white/15 px-2 font-semibold transition-transform hover:bg-white/10 motion-safe:active:scale-[0.97] focus-visible:outline-2 focus-visible:outline-lx-cyan"
                >User</Link
            >
        {/if}
        {#if preview}
            <Link
                as="button"
                method="delete"
                href="/view-as"
                aria-label="Keluar pratinjau"
                class="min-h-11 sm:min-h-9 rounded-lg bg-amber-200 px-2 font-semibold text-slate-950 transition-transform hover:bg-amber-100 motion-safe:active:scale-[0.97] focus-visible:outline-2 focus-visible:outline-lx-cyan"
                >Keluar</Link
            >
        {/if}
    </aside>
{:else if preview}
    <aside
        aria-label="Pratinjau akses"
        class="fixed right-3 bottom-16 left-3 z-[70] mx-auto flex max-w-md items-center justify-between gap-3 rounded-lg border border-yellow-400/50 bg-slate-950 px-4 py-2 text-sm text-yellow-100 shadow-lg sm:left-auto"
    >
        <span
            >View As: <strong
                >{preview === 'management' ? 'Management' : 'User'}</strong
            ></span
        >
        <Link
            as="button"
            method="delete"
            href="/view-as"
            class="min-h-11 rounded-md px-2 font-semibold underline focus-visible:outline-2"
            >Keluar pratinjau</Link
        >
    </aside>
{/if}
