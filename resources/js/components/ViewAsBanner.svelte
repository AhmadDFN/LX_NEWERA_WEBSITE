<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';

    const preview = $derived(page.props.auth.viewAs);
</script>

{#if preview}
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
            class="min-h-10 rounded-md px-2 font-semibold underline focus-visible:outline-2"
            >Keluar pratinjau</Link
        >
    </aside>
{/if}
