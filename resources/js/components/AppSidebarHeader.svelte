<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import Breadcrumbs from '@/components/Breadcrumbs.svelte';
    import { SidebarTrigger } from '@/components/ui/sidebar';
    import type { BreadcrumbItem } from '@/types';

    let {
        breadcrumbs = [],
    }: {
        breadcrumbs?: BreadcrumbItem[];
    } = $props();

    const showViewAs = $derived(
        Boolean(page.props.auth.viewAs) ||
            page.props.auth.effectiveRole === 'superadmin' ||
            page.props.auth.effectiveRole === 'management',
    );
</script>

<header
    class="sticky top-0 z-30 flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/70 bg-background/95 px-4 backdrop-blur-md {showViewAs
        ? 'pr-64 sm:pr-72'
        : ''}"
>
    <div class="flex min-w-0 items-center gap-2">
        <SidebarTrigger class="-ml-1" />
        {#if breadcrumbs && breadcrumbs.length > 0}
            <div
                class={showViewAs
                    ? 'hidden min-w-0 overflow-hidden sm:block'
                    : 'min-w-0 overflow-hidden'}
            >
                <Breadcrumbs {breadcrumbs} />
            </div>
        {/if}
    </div>
</header>
