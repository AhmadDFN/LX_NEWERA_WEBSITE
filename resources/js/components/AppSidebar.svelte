<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import CalendarDays from 'lucide-svelte/icons/calendar-days';
    import ClipboardList from 'lucide-svelte/icons/clipboard-list';
    import FileSpreadsheet from 'lucide-svelte/icons/file-spreadsheet';
    import Globe from 'lucide-svelte/icons/globe';
    import Handshake from 'lucide-svelte/icons/handshake';
    import History from 'lucide-svelte/icons/history';
    import LayoutGrid from 'lucide-svelte/icons/layout-grid';
    import RadioTower from 'lucide-svelte/icons/radio-tower';
    import Settings from 'lucide-svelte/icons/settings';
    import ShieldCheck from 'lucide-svelte/icons/shield-check';
    import SlidersHorizontal from 'lucide-svelte/icons/sliders-horizontal';
    import Swords from 'lucide-svelte/icons/swords';
    import Users from 'lucide-svelte/icons/users';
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
    import { dashboard, home } from '@/routes';
    import { edit } from '@/routes/profile';
    import { index } from '@/routes/roster';
    import type { NavItem } from '@/types';

    let {
        children,
    }: {
        children?: Snippet;
    } = $props();

    const mainNavItems: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        },
        {
            title: 'Jadwal LX',
            href: '/calendar',
            icon: CalendarDays,
        },
        {
            title: 'Roster LX',
            href: index(),
            icon: Users,
        },
        {
            title: 'Portal LX',
            href: home(),
            icon: Globe,
        },
    ];

    const accountNavItems: NavItem[] = [
        { title: 'Profil', href: edit(), icon: Users },
        { title: 'Keamanan', href: '/settings/security', icon: ShieldCheck },
        { title: 'Tampilan', href: '/settings/appearance', icon: Settings },
    ];

    const role = $derived(page.props.auth.effectiveRole);

    const managementNavItems: NavItem[] = [
        {
            title: 'Ringkasan operasional',
            href: '/management',
            icon: Swords,
        },
        {
            title: 'Jadwal & scrim',
            href: '/management/calendar',
            icon: CalendarDays,
        },
        {
            title: 'Pengurus LX',
            href: '/management/staff',
            icon: Users,
        },
        {
            title: 'Roster & tim',
            href: '/management/players',
            icon: ClipboardList,
        },
        {
            title: 'Akun member',
            href: '/management/accounts',
            icon: Users,
        },
        {
            title: 'Impor roster',
            href: '/management/roster/import',
            icon: FileSpreadsheet,
        },
        {
            title: 'Rekrutmen',
            href: '/management/settings',
            icon: RadioTower,
        },
        {
            title: 'Konten publik',
            href: '/management/content',
            icon: Globe,
        },
        {
            title: 'LX ALLIANCE',
            href: '/management/alliance/campaigns',
            icon: Handshake,
        },
        {
            title: 'Audit operasional',
            href: '/management/logs',
            icon: History,
        },
    ];

    const governanceNavItems: NavItem[] = [
        {
            title: 'Ringkasan sistem',
            href: '/superadmin',
            icon: ShieldCheck,
        },
        {
            title: 'Akun & hak akses',
            href: '/superadmin/accounts',
            icon: Users,
        },
        {
            title: 'Discord Center',
            href: '/superadmin/discord',
            icon: RadioTower,
        },
        {
            title: 'Diagnostik sistem',
            href: '/superadmin/system',
            icon: SlidersHorizontal,
        },
        {
            title: 'Konten publik',
            href: '/superadmin/content',
            icon: Globe,
        },
        {
            title: 'LX ALLIANCE',
            href: '/management/alliance/campaigns',
            icon: Handshake,
        },
        {
            title: 'Audit governance',
            href: '/superadmin/logs',
            icon: History,
        },
    ];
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
        <NavMain label="Member Center" items={mainNavItems} />
        {#if role === 'management' || role === 'superadmin'}
            <NavMain label="Command Center" items={managementNavItems} />
        {/if}
        {#if role === 'superadmin'}
            <NavMain label="System Governance" items={governanceNavItems} />
        {/if}
        <NavMain label="My Account" items={accountNavItems} />
    </SidebarContent>

    <SidebarFooter>
        <NavUser />
    </SidebarFooter>
</Sidebar>
{@render children?.()}
