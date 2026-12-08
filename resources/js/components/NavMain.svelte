<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import {
        SidebarGroup,
        SidebarGroupLabel,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
    } from '@/components/ui/sidebar';
    import { currentUrlState } from '@/lib/currentUrl.svelte';
    import { toUrl } from '@/lib/utils';
    import type { NavItem } from '@/types';

    let {
        items = [],
        label = 'Platform',
    }: {
        items: NavItem[];
        label?: string;
    } = $props();

    const url = currentUrlState();

    function active(href: NavItem['href']) {
        const target = toUrl(href);
        const current = url.currentUrl;

        return (
            current === target ||
            (typeof target === 'string' &&
                target.split('/').filter(Boolean).length > 1 &&
                current.startsWith(`${target}/`))
        );
    }
</script>

<SidebarGroup class="px-2 py-0">
    <SidebarGroupLabel>{label}</SidebarGroupLabel>
    <SidebarMenu>
        {#each items as item (toUrl(item.href))}
            <SidebarMenuItem>
                <SidebarMenuButton
                    asChild
                    isActive={active(item.href)}
                    tooltip={item.title}
                >
                    {#snippet children(props)}
                        <Link
                            {...props}
                            href={toUrl(item.href)}
                            class={props.class}
                            aria-current={active(item.href)
                                ? 'page'
                                : undefined}
                        >
                            {#if item.icon}
                                <item.icon class="size-4 shrink-0" />
                            {/if}
                            <span>{item.title}</span>
                        </Link>
                    {/snippet}
                </SidebarMenuButton>
            </SidebarMenuItem>
        {/each}
    </SidebarMenu>
</SidebarGroup>
