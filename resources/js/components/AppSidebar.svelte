<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import AppLogo from '@/components/AppLogo.svelte';
    import NavMain from '@/components/NavMain.svelte';
    import NavUser from '@/components/NavUser.svelte';
    import {
        Sidebar,
        SidebarContent,
        SidebarFooter,
        SidebarHeader,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
    } from '@/components/ui/sidebar';
    import { toUrl } from '@/lib/utils';
    import { workspaceIcons } from '@/lib/workspaceIcons';
    import { workspaceNavigation } from '@/lib/workspaceNavigation';
    import { dashboard } from '@/routes';
    let {
        children,
    }: {
        children?: Snippet;
    } = $props();

    const navigation = $derived(
        workspaceNavigation(page.props.auth.effectiveRole, page.url),
    );
</script>

<Sidebar collapsible="icon" variant="inset">
    <SidebarHeader>
        <SidebarMenu>
            <SidebarMenuItem>
                <SidebarMenuButton size="lg" asChild>
                    {#snippet children(props)}
                        <Link
                            {...props}
                            href={toUrl(dashboard())}
                            class={props.class}
                        >
                            <AppLogo />
                        </Link>
                    {/snippet}
                </SidebarMenuButton>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarHeader>

    <SidebarContent>
        {#each navigation.groups as group (group.label)}
            <NavMain
                label={group.label}
                items={group.items.map((item) => ({
                    ...item,
                    icon: workspaceIcons[item.icon],
                    isActive: navigation.active === item.id,
                }))}
            />
        {/each}
    </SidebarContent>

    <SidebarFooter>
        <NavUser />
    </SidebarFooter>
</Sidebar>
{@render children?.()}
