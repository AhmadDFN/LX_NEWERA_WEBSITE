<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';

    let {
        dashboard = false,
        inline = false,
    }: { dashboard?: boolean; inline?: boolean } = $props();

    const preview = $derived(page.props.auth.viewAs);
    const role = $derived(page.props.auth.effectiveRole);
    const showControls = $derived(
        dashboard && (role === 'superadmin' || role === 'management'),
    );
</script>

{#if dashboard && (preview || showControls)}
    <aside
        aria-label="Pratinjau akses"
        class={inline
            ? 'flex flex-wrap items-center gap-1 rounded-lg border border-[var(--nexus-gold-edge)]/45 bg-[var(--nexus-glass)] px-2 py-1 text-xs text-[var(--nexus-text)]'
            : 'fixed top-3 right-3 z-40 flex max-w-[calc(100vw-3.5rem)] items-center gap-1 rounded-xl border border-lx-gold/35 bg-slate-950/95 p-1.5 text-xs text-slate-100 shadow-lg backdrop-blur-md sm:right-5'}
    >
        <span class="px-1 font-semibold text-[var(--nexus-gold)]">
            View As{preview
                ? `: ${preview === 'management' ? 'Management' : 'User'} · Hanya baca`
                : ''}
        </span>
        {#if role === 'superadmin'}
            <Link
                as="button"
                method="post"
                href="/view-as"
                data={{ role: 'management' }}
                aria-label="View As: Management"
                class="min-h-11 rounded-md border border-[var(--nexus-border)] px-2.5 font-semibold transition-colors hover:border-[var(--nexus-cyan)] focus-visible:outline-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.97] sm:min-h-8"
                >Management</Link
            >
        {/if}
        {#if !preview && (role === 'superadmin' || role === 'management')}
            <Link
                as="button"
                method="post"
                href="/view-as"
                data={{ role: 'user' }}
                aria-label="View As: User"
                class="min-h-11 rounded-md border border-[var(--nexus-border)] px-2.5 font-semibold transition-colors hover:border-[var(--nexus-cyan)] focus-visible:outline-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.97] sm:min-h-8"
                >User</Link
            >
        {/if}
        {#if preview}
            <Link
                as="button"
                method="delete"
                href="/view-as"
                aria-label="Keluar pratinjau"
                class="min-h-11 rounded-md bg-[var(--nexus-gold)] px-2.5 font-semibold text-slate-950 transition-opacity hover:opacity-90 focus-visible:outline-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.97] sm:min-h-8"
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
                >{preview === 'management' ? 'Management' : 'User'} · Hanya baca</strong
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
