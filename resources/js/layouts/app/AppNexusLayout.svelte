<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import CalendarDays from 'lucide-svelte/icons/calendar-days';
    import ChevronDown from 'lucide-svelte/icons/chevron-down';
    import ClipboardList from 'lucide-svelte/icons/clipboard-list';
    import Globe from 'lucide-svelte/icons/globe';
    import Handshake from 'lucide-svelte/icons/handshake';
    import History from 'lucide-svelte/icons/history';
    import LayoutGrid from 'lucide-svelte/icons/layout-grid';
    import Menu from 'lucide-svelte/icons/menu';
    import Moon from 'lucide-svelte/icons/moon';
    import RadioTower from 'lucide-svelte/icons/radio-tower';
    import Settings from 'lucide-svelte/icons/settings';
    import ShieldCheck from 'lucide-svelte/icons/shield-check';
    import SlidersHorizontal from 'lucide-svelte/icons/sliders-horizontal';
    import Sun from 'lucide-svelte/icons/sun';
    import Swords from 'lucide-svelte/icons/swords';
    import Users from 'lucide-svelte/icons/users';
    import type { Snippet } from 'svelte';
    import { Avatar, AvatarFallback } from '@/components/ui/avatar';
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuTrigger,
    } from '@/components/ui/dropdown-menu';
    import {
        Sheet,
        SheetContent,
        SheetDescription,
        SheetHeader,
        SheetTitle,
        SheetTrigger,
    } from '@/components/ui/sheet';
    import { Toaster } from '@/components/ui/sonner';
    import UserMenuContent from '@/components/UserMenuContent.svelte';
    import ViewAsBanner from '@/components/ViewAsBanner.svelte';
    import { currentUrlState } from '@/lib/currentUrl.svelte';
    import { getInitials } from '@/lib/initials';
    import { themeState } from '@/lib/theme.svelte';
    import type { BreadcrumbItem, NavItem } from '@/types';

    let {
        breadcrumbs = [],
        children,
    }: {
        breadcrumbs?: BreadcrumbItem[];
        children?: Snippet;
    } = $props();

    type NavEntry = {
        id: string;
        title: string;
        href: string;
        icon: NonNullable<NavItem['icon']>;
    };

    type RailGroup = {
        label: string;
        items: NavEntry[];
    };

    const url = currentUrlState();
    const theme = themeState();
    let moreOpen = $state(false);
    let railOpen = $state(false);

    const user = $derived(page.props.auth.user);
    const role = $derived(page.props.auth.effectiveRole);
    const viewAs = $derived(page.props.auth.viewAs);
    const path = $derived(url.currentUrl.split(/[?#]/)[0]);
    const activeModule = $derived.by(() => {
        if (/^\/(management\/)?scrims(\/|$)/.test(path)) {
            return 'scrim';
        }

        if (/^\/(management\/)?calendar(\/|$)/.test(path)) {
            return 'calendar';
        }

        if (/^\/(roster|management\/(players|roster|teams))(\/|$)/.test(path)) {
            return 'roster';
        }

        if (path.startsWith('/superadmin')) {
            return 'system';
        }

        if (path.startsWith('/management')) {
            return 'command';
        }

        if (path.startsWith('/settings')) {
            return 'account';
        }

        return 'lobby';
    });
    const isCommandArea = $derived(
        activeModule === 'command' || activeModule === 'system',
    );
    const railTitle = $derived(
        activeModule === 'system' ? 'System' : 'Management',
    );
    const roleLabel = $derived(
        role === 'superadmin'
            ? 'Superadmin'
            : role === 'management'
              ? 'Management'
              : 'Member',
    );

    const globalTiles = $derived.by((): NavEntry[] => {
        const items: NavEntry[] = [
            {
                id: 'lobby',
                title: 'Lobby',
                href: '/dashboard',
                icon: LayoutGrid,
            },
            {
                id: 'scrim',
                title: 'Scrim Center',
                href: '/scrims',
                icon: Swords,
            },
            {
                id: 'calendar',
                title: 'Jadwal LX',
                href: '/calendar',
                icon: CalendarDays,
            },
            {
                id: 'roster',
                title: 'Roster',
                href: '/roster',
                icon: Users,
            },
        ];

        if (role === 'management' || role === 'superadmin') {
            items.push({
                id: 'command',
                title: 'Management',
                href: '/management',
                icon: ClipboardList,
            });
        }

        if (role === 'superadmin') {
            items.push({
                id: 'system',
                title: 'System',
                href: '/superadmin',
                icon: ShieldCheck,
            });
        }

        items.push({
            id: 'account',
            title: 'Akun',
            href: '/settings/profile',
            icon: Settings,
        });

        return items;
    });

    const primary = $derived(globalTiles.slice(0, 4));
    const secondary = $derived(globalTiles.slice(4));
    const railGroups = $derived.by((): RailGroup[] => {
        if (role !== 'management' && role !== 'superadmin') {
            return [];
        }

        const groups: RailGroup[] = [
            {
                label: 'Management',
                items: [
                    {
                        id: 'ops-overview',
                        title: 'Ringkasan',
                        href: '/management',
                        icon: Swords,
                    },
                ],
            },
            {
                label: 'Keanggotaan',
                items: [
                    {
                        id: 'ops-settings',
                        title: 'Rekrutmen',
                        href: '/management/settings',
                        icon: RadioTower,
                    },
                    {
                        id: 'ppl-accounts',
                        title: 'Akun Member',
                        href: '/management/accounts',
                        icon: Users,
                    },
                ],
            },
            {
                label: 'Organisasi',
                items: [
                    {
                        id: 'ppl-staff',
                        title: 'Pengurus LX',
                        href: '/management/staff',
                        icon: Users,
                    },
                    {
                        id: 'cnt-alliance',
                        title: 'LX Alliance',
                        href: '/management/alliance/campaigns',
                        icon: Handshake,
                    },
                ],
            },
            {
                label: 'Konten & aktivitas',
                items: [
                    {
                        id: 'cnt-public',
                        title: 'Konten Publik',
                        href: '/management/content',
                        icon: Globe,
                    },
                    {
                        id: 'cnt-logs',
                        title: 'Audit Operasional',
                        href: '/management/logs',
                        icon: History,
                    },
                ],
            },
        ];

        if (activeModule === 'system' && role === 'superadmin') {
            return [
                {
                    label: 'Governance',
                    items: [
                        {
                            id: 'gov-overview',
                            title: 'Ringkasan Sistem',
                            href: '/superadmin',
                            icon: ShieldCheck,
                        },
                        {
                            id: 'gov-accounts',
                            title: 'Akun & Hak Akses',
                            href: '/superadmin/accounts',
                            icon: Users,
                        },
                        {
                            id: 'gov-discord',
                            title: 'Discord Center',
                            href: '/superadmin/discord',
                            icon: RadioTower,
                        },
                        {
                            id: 'gov-system',
                            title: 'Diagnostik Sistem',
                            href: '/superadmin/system',
                            icon: SlidersHorizontal,
                        },
                        {
                            id: 'gov-content',
                            title: 'Konten Owner',
                            href: '/superadmin/content',
                            icon: Globe,
                        },
                        {
                            id: 'gov-logs',
                            title: 'Audit Governance',
                            href: '/superadmin/logs',
                            icon: History,
                        },
                    ],
                },
            ];
        }

        return groups;
    });

    function isRailActive(href: string): boolean {
        if (href === '/management' || href === '/superadmin') {
            return path === href;
        }

        return path === href || path.startsWith(`${href}/`);
    }

    function toggleTheme(): void {
        const next = theme.resolvedAppearance() === 'dark' ? 'light' : 'dark';
        theme.updateAppearance(next);
    }
</script>

<div class="lx-nexus-shell flex min-h-svh flex-col">
    <!-- Top utility header (64px) -->
    <header class="lx-nexus-header sticky top-0 z-40">
        <div
            class="mx-auto flex h-full w-full max-w-[1440px] items-center justify-between gap-3 px-4 sm:px-6 lg:px-8"
        >
            <div class="flex min-w-0 items-center gap-3">
                <Link
                    href="/dashboard"
                    class="flex min-h-11 items-center gap-2.5 rounded-lg px-1 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)]"
                >
                    <img
                        src="/images/logo-lx.png"
                        alt="Luxury Elite"
                        class="size-9 shrink-0 object-contain"
                    />
                    <span
                        class="hidden h-7 w-px bg-[var(--nexus-border)] sm:block"
                        aria-hidden="true"
                    ></span>
                    <span class="min-w-0">
                        <span
                            class="block truncate text-sm font-bold tracking-[0.14em] uppercase"
                            >LX NEXUS</span
                        >
                        <span
                            class="hidden font-mono text-[11px] tracking-wider text-[var(--nexus-text-muted)] uppercase sm:block"
                        >
                            {roleLabel}{viewAs ? ' · Preview' : ''}
                        </span>
                    </span>
                </Link>
            </div>

            <div class="flex items-center gap-2">
                <div class="hidden lg:block">
                    <ViewAsBanner dashboard inline />
                </div>

                <button
                    type="button"
                    onclick={toggleTheme}
                    aria-label={theme.resolvedAppearance() === 'dark'
                        ? 'Aktifkan mode terang'
                        : 'Aktifkan mode gelap'}
                    class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-[var(--nexus-border)] bg-[var(--nexus-glass)] text-[var(--nexus-text-secondary)] transition-colors hover:border-[var(--nexus-cyan)] hover:text-[var(--nexus-text)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.97]"
                >
                    {#if theme.resolvedAppearance() === 'dark'}
                        <Sun class="size-4" />
                    {:else}
                        <Moon class="size-4" />
                    {/if}
                </button>

                {#if user}
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            {#snippet children(props)}
                                <button
                                    type="button"
                                    {...props}
                                    aria-label="Menu akun"
                                    class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-[var(--nexus-border)] bg-[var(--nexus-glass)] px-2.5 py-1.5 text-left transition-colors hover:border-[var(--nexus-gold-edge)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.97]"
                                >
                                    <Avatar
                                        class="size-8 rounded-md border border-[var(--nexus-gold-edge)]"
                                    >
                                        <AvatarFallback
                                            class="rounded-md bg-[var(--nexus-slate)] text-xs font-semibold text-[var(--nexus-text)]"
                                        >
                                            {getInitials(user.name)}
                                        </AvatarFallback>
                                    </Avatar>
                                    <span
                                        class="hidden max-w-32 truncate text-sm font-medium sm:inline"
                                    >
                                        {user.name}
                                    </span>
                                    <ChevronDown
                                        class="size-4 shrink-0 text-[var(--nexus-text-muted)]"
                                    />
                                </button>
                            {/snippet}
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            class="w-56 rounded-lg"
                            align="end"
                            sideOffset={6}
                        >
                            <UserMenuContent {user} />
                        </DropdownMenuContent>
                    </DropdownMenu>
                {/if}
            </div>
        </div>
    </header>

    <!-- View As banner for <lg screens so it stays visible without crowding header -->
    <div
        class="mx-auto w-full max-w-[1440px] px-4 pt-3 sm:px-6 lg:hidden lg:px-8"
    >
        <ViewAsBanner dashboard inline />
    </div>

    <!-- Global parallelogram tile strip (tablet/desktop) -->
    <nav
        aria-label="Navigasi utama LX NEXUS"
        class="hidden border-b border-[var(--nexus-border)]/60 bg-[var(--nexus-base)]/75 md:block"
    >
        <div
            class="mx-auto flex w-full max-w-[1440px] items-center gap-2 overflow-x-auto px-4 py-2.5 sm:px-6 lg:px-8"
        >
            {#each globalTiles as tile (tile.id)}
                {@const Icon = tile.icon}
                <Link
                    href={tile.href}
                    aria-current={activeModule === tile.id ? 'page' : undefined}
                    class="lx-nexus-tile motion-safe:active:scale-[0.97]"
                    data-active={activeModule === tile.id ? 'true' : 'false'}
                >
                    <span class="lx-nexus-tile-inner">
                        <Icon class="size-4 shrink-0" />
                        <span>{tile.title}</span>
                    </span>
                </Link>
            {/each}
        </div>
    </nav>

    <!-- Main body: optional contextual XMB rail + page content -->
    <div
        class="mx-auto flex w-full max-w-[1440px] flex-1 flex-col gap-5 px-4 pt-5 pb-24 sm:px-6 md:pb-10 lg:flex-row lg:px-8"
    >
        {#if isCommandArea && railGroups.length > 0}
            <!-- Mobile/tablet contextual drawer trigger -->
            <div class="flex items-center justify-between gap-3 lg:hidden">
                <Sheet bind:open={railOpen}>
                    <SheetTrigger asChild>
                        {#snippet children(props)}
                            <button
                                type="button"
                                {...props}
                                class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-[var(--nexus-border)] bg-[var(--nexus-panel)] px-3.5 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.97]"
                            >
                                <Menu class="size-4" />
                                <span>Menu {railTitle}</span>
                            </button>
                        {/snippet}
                    </SheetTrigger>
                    <SheetContent side="left" class="w-72 overflow-y-auto">
                        <SheetHeader>
                            <SheetTitle>{railTitle}</SheetTitle>
                            <SheetDescription>
                                Navigasi modul operasional ({roleLabel}).
                            </SheetDescription>
                        </SheetHeader>
                        <nav
                            aria-label="Menu kontekstual {railTitle}"
                            class="mt-4 space-y-5"
                        >
                            {#each railGroups as group (group.label)}
                                <div class="space-y-1">
                                    <p
                                        class="px-2 font-mono text-xs tracking-wider text-[var(--nexus-text-muted)] uppercase"
                                    >
                                        {group.label}
                                    </p>
                                    {#each group.items as item (item.id)}
                                        {@const Icon = item.icon}
                                        <Link
                                            href={item.href}
                                            aria-current={isRailActive(
                                                item.href,
                                            )
                                                ? 'page'
                                                : undefined}
                                            onclick={() => (railOpen = false)}
                                            class="lx-nexus-rail-link"
                                            data-active={isRailActive(item.href)
                                                ? 'true'
                                                : 'false'}
                                        >
                                            <Icon class="size-4 shrink-0" />
                                            <span>{item.title}</span>
                                        </Link>
                                    {/each}
                                </div>
                            {/each}
                        </nav>
                    </SheetContent>
                </Sheet>

                {#if breadcrumbs.length > 0}
                    <p
                        class="truncate font-mono text-xs text-[var(--nexus-text-muted)]"
                    >
                        {breadcrumbs.map((b) => b.title).join(' / ')}
                    </p>
                {/if}
            </div>

            <!-- Desktop contextual XMB rail (232px) -->
            <aside
                aria-label="Navigasi {railTitle}"
                class="hidden lg:block lg:w-[232px] lg:shrink-0"
            >
                <div class="lx-nexus-rail sticky top-20 space-y-4">
                    {#each railGroups as group (group.label)}
                        <div class="space-y-1">
                            <p
                                class="px-2.5 font-mono text-[11px] font-semibold tracking-wider text-[var(--nexus-text-muted)] uppercase"
                            >
                                {group.label}
                            </p>
                            {#each group.items as item (item.id)}
                                {@const Icon = item.icon}
                                <Link
                                    href={item.href}
                                    aria-current={isRailActive(item.href)
                                        ? 'page'
                                        : undefined}
                                    class="lx-nexus-rail-link motion-safe:active:scale-[0.98]"
                                    data-active={isRailActive(item.href)
                                        ? 'true'
                                        : 'false'}
                                >
                                    <Icon class="size-4 shrink-0" />
                                    <span class="truncate">{item.title}</span>
                                </Link>
                            {/each}
                        </div>
                    {/each}
                </div>
            </aside>
        {/if}

        <main class="min-w-0 flex-1">
            {@render children?.()}
        </main>
    </div>

    <footer
        class="hidden border-t border-[var(--nexus-border)]/50 py-4 text-xs text-[var(--nexus-text-muted)] md:block"
    >
        <div
            class="mx-auto flex w-full max-w-[1440px] items-center justify-between px-4 sm:px-6 lg:px-8"
        >
            <span>LX NEXUS · Luxury Elite Command Interface</span>
            <span class="font-mono">Developed by iRzell</span>
        </div>
    </footer>

    <!-- Mobile bottom navigation (<= 767px) -->
    <nav
        aria-label="Navigasi mobile"
        class="fixed inset-x-0 bottom-0 z-40 border-t border-[var(--nexus-border)] bg-[var(--nexus-base)]/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-md md:hidden"
    >
        <div class="grid grid-cols-5 gap-1 px-2 py-1.5">
            {#each primary as item (item.id)}
                {@const Icon = item.icon}
                <Link
                    href={item.href}
                    aria-current={activeModule === item.id ? 'page' : undefined}
                    class="flex min-h-11 flex-col items-center justify-center gap-0.5 rounded-lg text-xs font-medium focus-visible:outline-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.97] aria-[current=page]:bg-[var(--nexus-cyan)]/10 aria-[current=page]:font-bold aria-[current=page]:text-[var(--nexus-cyan)]"
                >
                    <Icon class="size-4" />
                    <span>{item.title.split(' ')[0]}</span>
                </Link>
            {/each}
            <Sheet bind:open={moreOpen}>
                <SheetTrigger asChild>
                    {#snippet children(props)}
                        <button
                            type="button"
                            {...props}
                            aria-current={secondary.some(
                                (item) => item.id === activeModule,
                            )
                                ? 'page'
                                : undefined}
                            class="aria-[current=page]:text-[var(--nexus-cyan)] aria-[current=page]:font-bold flex min-h-11 flex-col items-center justify-center gap-0.5 rounded-lg text-[11px] font-medium focus-visible:outline-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.97]"
                        >
                            <Menu class="size-4" />
                            <span>Menu</span>
                        </button>
                    {/snippet}
                </SheetTrigger>
                <SheetContent
                    side="bottom"
                    class="max-h-[80svh] overflow-y-auto"
                >
                    <SheetHeader>
                        <SheetTitle>Menu LX NEXUS</SheetTitle>
                        <SheetDescription>
                            Akses cepat sesuai peran ({roleLabel}).
                        </SheetDescription>
                    </SheetHeader>
                    <div class="mt-4 grid gap-2 pb-4">
                        {#each secondary as item (item.id)}
                            {@const Icon = item.icon}
                            <Link
                                href={item.href}
                                onclick={() => (moreOpen = false)}
                                class="lx-nexus-rail-link min-h-11 motion-safe:active:scale-[0.98]"
                                data-active={activeModule === item.id
                                    ? 'true'
                                    : 'false'}
                                ><Icon class="size-4" />{item.title}</Link
                            >
                        {/each}
                        <Link
                            href="/"
                            onclick={() => (moreOpen = false)}
                            class="lx-nexus-rail-link"
                        >
                            <Globe class="size-4" />
                            <span>Kunjungi Website</span>
                        </Link>
                    </div>
                </SheetContent>
            </Sheet>
        </div>
    </nav>

    <Toaster />
</div>
