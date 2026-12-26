<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import ChevronDown from 'lucide-svelte/icons/chevron-down';
    import Menu from 'lucide-svelte/icons/menu';
    import Moon from 'lucide-svelte/icons/moon';

    import Sun from 'lucide-svelte/icons/sun';
    import type { Snippet } from 'svelte';
    import ModuleTabs from '@/components/dashboard/ModuleTabs.svelte';
    import { Avatar, AvatarFallback } from '@/components/ui/avatar';
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuTrigger,
    } from '@/components/ui/dropdown-menu';
    import { Toaster } from '@/components/ui/sonner';
    import UserMenuContent from '@/components/UserMenuContent.svelte';
    import ViewAsBanner from '@/components/ViewAsBanner.svelte';
    import { getInitials } from '@/lib/initials';
    import { themeState } from '@/lib/theme.svelte';
    import { workspaceIcons } from '@/lib/workspaceIcons';
    import { workspaceNavigation } from '@/lib/workspaceNavigation';
    import type { BreadcrumbItem } from '@/types';

    let {
        breadcrumbs = [],
        children,
    }: {
        breadcrumbs?: BreadcrumbItem[];
        children?: Snippet;
    } = $props();

    const theme = themeState();

    let drawer: HTMLDialogElement;
    let railOpen = $state(false);

    const user = $derived(page.props.auth.user);
    const role = $derived(page.props.auth.effectiveRole);
    const viewAs = $derived(page.props.auth.viewAs);
    const navigation = $derived(workspaceNavigation(role, page.url));
    const {
        groups: railGroups,
        primary,
        active: activeModule,
        path,
        tabs,
        activeTab,
    } = $derived(navigation);
    const roleLabel = $derived(
        role === 'superadmin'
            ? 'Superadmin'
            : role === 'management'
              ? 'Management'
              : 'Member',
    );

    const divisions = ['Warfare', 'Detonation', 'Operation'];
    const query = $derived(new URLSearchParams(page.url.split('?')[1]));
    const divisionPaths = [
        '/scrims',
        '/management/scrims',
        '/management/scrims/records',
        '/battle-records',
    ];
    const scoped = $derived(divisionPaths.includes(path));
    // Scrim Center and Battle Records already filter inside the page.
    const showDivisions = $derived(
        ['/management/scrims', '/management/scrims/records'].includes(path),
    );
    let preference = $state('');
    const selected = $derived(
        scoped ? (query.get('division') ?? '') : preference,
    );
    function destination(href: string) {
        if (!selected || !divisionPaths.includes(href.split('?')[0])) {
            return href;
        }

        return (
            href +
            (href.includes('?') ? '&' : '?') +
            'division=' +
            encodeURIComponent(selected)
        );
    }
    $effect(() => {
        if (viewAs && drawer?.open) {
            drawer.close();
        }
    });

    function selectDivision(value: string) {
        preference = value;

        if (scoped) {
            const params = new URLSearchParams(query);

            for (const key of ['page', 'match', 'division']) {
                params.delete(key);
            }

            if (value) {
                params.set('division', value);
            }

            router.get(path, Object.fromEntries(params), {
                preserveScroll: true,
            });
        }
    }
    $effect(() => {
        if (scoped) {
            preference = query.get('division') ?? '';
        }
    });
    function toggleTheme(): void {
        const next = theme.resolvedAppearance() === 'dark' ? 'light' : 'dark';
        theme.updateAppearance(next);
    }
</script>

<svelte:window
    onresize={() => {
        if (window.innerWidth >= 768 && drawer?.open) {
            drawer.close();
        }
    }}
/>
{#snippet divisionFilter()}
    <div
        role="group"
        aria-label="Filter divisi"
        class="mb-5 flex gap-2 overflow-x-auto"
    >
        {#each ['', ...divisions] as name (name)}
            <button
                type="button"
                aria-pressed={selected === name.toLowerCase()}
                onclick={() => selectDivision(name.toLowerCase())}
                class="lx-module-tab border border-[var(--nx-hairline)]"
                >{name || 'Semua divisi'}</button
            >
        {/each}
    </div>
{/snippet}
{#snippet rail(mobile: boolean)}
    {#each railGroups.filter((g) => !mobile || g.items.some((entry) => !primary.includes(entry))) as group (group.label)}
        <div class="space-y-1">
            <p class="px-3 pb-1 text-xs text-[var(--nexus-text-muted)]">
                {group.label}
            </p>
            {#each group.items.filter((entry) => !mobile || !primary.includes(entry)) as item (item.id)}
                {@const Icon = workspaceIcons[item.icon]}
                <!-- Inertia's Link keeps navigating to the previous href after an update, so remount it. -->
                {#key destination(item.href)}
                    <Link
                        href={destination(item.href)}
                        onclick={() => {
                            if (mobile) {
                                drawer.close();
                            }
                        }}
                        aria-current={activeModule === item.id
                            ? 'page'
                            : undefined}
                        class="lx-nexus-rail-link motion-safe:active:scale-[0.98]"
                        data-active={activeModule === item.id
                            ? 'true'
                            : 'false'}
                    >
                        <Icon class="size-4 shrink-0" strokeWidth={1.5} />
                        <span class="truncate">{item.title}</span>
                    </Link>
                {/key}
            {/each}
        </div>
    {/each}
{/snippet}
<div class="lx-nexus-shell flex min-h-svh flex-col">
    <header class="lx-nexus-header sticky top-0 z-40">
        <div
            class="flex h-full w-full items-center justify-between gap-1 px-2 sm:px-5"
        >
            <div class="flex min-w-0 items-center gap-3">
                <Link
                    href="/dashboard"
                    class="flex motion-safe:active:scale-[0.97] min-h-11 min-w-0 items-center gap-2.5 rounded-lg px-1 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)]"
                >
                    <img
                        src="/images/logo-lx.png"
                        alt="Luxury Elite"
                        class="size-9 shrink-0 scale-125 object-cover"
                    />
                    <span
                        class="hidden h-7 w-px bg-[var(--nexus-border)] sm:block"
                        aria-hidden="true"
                    ></span>
                    <span class="min-w-0">
                        <span class="block truncate text-base font-semibold"
                            >LX NEXUS</span
                        >
                        <span
                            class="hidden text-xs text-[var(--nexus-text-muted)] sm:block"
                        >
                            {roleLabel}{viewAs ? ' · Preview' : ''}
                        </span>
                    </span>
                </Link>
            </div>

            <div class="flex shrink-0 items-center gap-2">
                {#if !viewAs}<div class="hidden lg:block">
                        <ViewAsBanner dashboard inline />
                    </div>{/if}

                <button
                    type="button"
                    onclick={toggleTheme}
                    aria-label={theme.resolvedAppearance() === 'dark'
                        ? 'Aktifkan mode terang'
                        : 'Aktifkan mode gelap'}
                    class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-[var(--nexus-border)] bg-[var(--nexus-glass)] text-[var(--nexus-text-secondary)] motion-safe:transition-colors hover:border-[var(--nexus-cyan)] hover:text-[var(--nexus-text)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.97]"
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
                                    class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-[var(--nexus-border)] bg-[var(--nexus-glass)] px-2.5 py-1.5 text-left motion-safe:transition-colors hover:border-[var(--nexus-gold-edge)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.97]"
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
    {#if !viewAs}<div class="hidden md:block lg:hidden">
            <ViewAsBanner dashboard inline />
        </div>{/if}{#if viewAs}<div class="lx-view-as">
            <ViewAsBanner dashboard inline />
        </div>{/if}
    <div class="flex w-full flex-1">
        <nav
            aria-label="Navigasi utama LX NEXUS"
            class="hidden w-48 shrink-0 border-r border-[var(--nx-hairline)] bg-[var(--nexus-panel)] md:block lg:w-64"
        >
            <div
                class="lx-nexus-rail sticky top-16 max-h-[calc(100svh-4rem)] space-y-5 overflow-y-auto px-3 py-5"
            >
                {@render rail(false)}
            </div>
        </nav>
        <main
            class="mx-auto w-full max-w-[1440px] min-w-0 flex-1 px-4 pt-5 pb-[calc(6rem+env(safe-area-inset-bottom))] sm:px-6 md:pb-10 lg:px-8 lg:pt-8"
        >
            {#if breadcrumbs.length > 1}<p
                    class="mb-3 truncate text-xs text-[var(--nexus-text-muted)]"
                >
                    {breadcrumbs.map((b) => b.title).join(' / ')}
                </p>{/if}
            <ModuleTabs {tabs} active={activeTab} />
            {#if showDivisions}{@render divisionFilter()}{/if}
            {@render children?.()}
        </main>
    </div>

    <footer
        class="hidden border-t border-[var(--nx-hairline)] py-4 text-xs text-[var(--nexus-text-muted)] md:block"
    >
        <div class="flex items-center justify-between gap-4 px-5">
            <span>LX NEXUS · Luxury Elite Command Interface</span>
            <span>Developed by iRzell</span>
        </div>
    </footer>

    <!-- Mobile bottom navigation (<= 767px) -->
    <nav
        aria-label="Navigasi mobile"
        class="fixed inset-x-0 bottom-0 z-40 border-t border-[var(--nexus-border)] bg-[var(--nexus-base)] pb-[env(safe-area-inset-bottom)] md:hidden"
    >
        <div class="grid grid-cols-5 gap-1 px-2 py-1.5">
            {#each primary as item (item.id)}
                {@const Icon = workspaceIcons[item.icon]}
                {#key destination(item.href)}<Link
                        href={destination(item.href)}
                        aria-current={activeModule === item.id
                            ? 'page'
                            : undefined}
                        class="flex min-h-11 flex-col items-center justify-center gap-0.5 rounded-lg text-xs font-medium focus-visible:outline-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.97] aria-[current=page]:bg-[var(--nexus-cyan)]/10 aria-[current=page]:font-semibold aria-[current=page]:text-[var(--nexus-cyan)]"
                    >
                        <Icon class="size-4" />
                        <span>{item.title.split(' ')[0]}</span>
                    </Link>{/key}
            {/each}

            <button
                type="button"
                aria-expanded={railOpen}
                aria-controls="lx-mobile-menu"
                aria-haspopup="dialog"
                aria-current={activeModule &&
                !primary.some((item) => item.id === activeModule)
                    ? 'page'
                    : undefined}
                onclick={() => {
                    drawer.showModal();
                    railOpen = true;
                }}
                class="flex min-h-11 flex-col items-center justify-center gap-0.5 rounded-lg text-xs font-medium motion-safe:active:scale-[0.97] aria-[current=page]:font-semibold aria-[current=page]:text-[var(--nexus-cyan)]"
                ><Menu class="size-4" />Menu</button
            >
            <dialog
                id="lx-mobile-menu"
                bind:this={drawer}
                aria-label="Menu LX NEXUS"
                onclose={() => (railOpen = false)}
                class="fixed inset-y-0 left-0 m-0 h-dvh max-h-dvh w-72 max-w-[92vw] space-y-4 overflow-y-auto border-r border-[var(--nexus-border)] bg-[var(--nexus-panel)] p-4 pb-16 text-[var(--nexus-text)] backdrop:bg-black/60"
            >
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="font-semibold">Menu LX NEXUS</h2>
                        <p class="text-xs text-[var(--nexus-text-muted)]">
                            {roleLabel}
                        </p>
                    </div>
                    <button
                        class="min-h-11 px-2 text-sm motion-safe:active:scale-[0.97]"
                        type="button"
                        onclick={() => drawer.close()}>Tutup</button
                    >
                </div>
                {#if !viewAs}<ViewAsBanner dashboard inline />{/if}
                {@render rail(true)}
            </dialog>
        </div>
    </nav>
    <Toaster />
</div>

<style>
    nav :global(:focus-visible) {
        outline: 2px solid var(--nexus-cyan);
        outline-offset: -2px;
    }
    @media (prefers-reduced-motion: reduce) {
        nav :global(.lx-nexus-rail-link) {
            transition: none;
            transform: none;
        }
    }
</style>
