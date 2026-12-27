<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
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
    const tones: Record<string, string> = {
        scrim: 'gold',
        records: 'emerald',
        accounts: 'gold',
        system: 'amber',
    };
    const roleLabel = $derived(
        role === 'superadmin'
            ? 'Superadmin'
            : role === 'management'
              ? 'Management'
              : 'Member',
    );

    // Pages that share one division scope; it travels between them in the URL.
    const divisionPaths = [
        '/dashboard',
        '/scrims',
        '/battle-records',
        '/battle-records/media',
    ];
    const query = $derived(new URLSearchParams(page.url.split('?')[1]));
    const scoped = $derived(divisionPaths.includes(path));
    const divisions = $derived(page.props.divisionQuotas ?? []);
    let preference = $state('');
    const selected = $derived(
        scoped ? (query.get('division') ?? '') : preference,
    );
    let headHeight = $state(57);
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

    function scopeUrl(value: string) {
        const params = new URLSearchParams(query);
        params.delete('page');
        params.delete('match');
        params.delete('division');

        if (value) {
            params.set('division', value);
        }

        return params.size ? `${path}?${params}` : path;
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
{#snippet scopeLink(slug: string, label: string, size: string)}
    {#key scopeUrl(slug)}<Link
            href={scopeUrl(slug)}
            preserveScroll
            aria-current={selected === slug ? 'page' : undefined}
            class="nx-pill shrink-0 border-transparent px-2.5"
            >{label}
            {#if size}<span
                    class={slug === 'operation'
                        ? 'text-[var(--nexus-gold)]'
                        : 'opacity-70'}>({size})</span
                >{/if}</Link
        >{/key}
{/snippet}
{#snippet rail(mobile: boolean)}
    {#each railGroups.filter((g) => !mobile || g.items.some((entry) => !primary.includes(entry))) as group (group.label)}
        <div class="space-y-0.5">
            <p class="nx-eyebrow px-2 pb-1">
                {group.label}
            </p>
            {#each group.items.filter((entry) => !mobile || !primary.includes(entry)) as item (item.id)}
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
                        <span
                            class="nx-tone w-6 shrink-0 font-mono text-[11px]"
                            data-tone={tones[item.id] ?? 'cyan'}
                            aria-hidden="true">{item.code}</span
                        >
                        <span>{item.title}</span>
                    </Link>
                {/key}
            {/each}
        </div>
    {/each}
{/snippet}
<div
    class="lx-nexus-shell flex min-h-svh flex-col"
    style:--nx-head={`${headHeight}px`}
>
    <header
        bind:offsetHeight={headHeight}
        class="lx-nexus-header sticky top-0 z-40"
    >
        <div
            class="flex h-14 w-full items-center justify-between gap-1 px-2 sm:px-5"
        >
            <div class="flex min-w-0 items-center gap-3">
                <Link
                    href="/dashboard"
                    class="flex motion-safe:active:scale-[0.97] min-h-11 min-w-0 items-center gap-2.5 rounded-lg px-1 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)]"
                >
                    <span
                        class="relative block size-8 shrink-0 overflow-hidden rounded-lg border border-[#d4af37]/55 bg-[#090b10]"
                    >
                        <img
                            src="/images/logo-lx.png"
                            alt="Luxury Elite"
                            class="size-full scale-125 object-cover"
                        />
                        <span
                            class="absolute inset-x-0 bottom-0 h-0.5 bg-gradient-to-r from-[#22d3ee] to-[#d4af37]"
                            aria-hidden="true"
                        ></span>
                    </span>
                    <span class="min-w-0 leading-tight">
                        <span
                            class="block font-mono text-sm font-bold tracking-wider whitespace-nowrap"
                            >LX<span class="text-[var(--nexus-cyan)]"
                                >&nbsp;//&nbsp;</span
                            ><span class="text-[var(--nexus-gold)]">NEXUS</span
                            ></span
                        >
                        <span class="nx-eyebrow hidden sm:block">
                            Luxury Elite Ops
                        </span>
                    </span>
                </Link>
                <nav
                    aria-label="Tautan cepat"
                    class="hidden items-center gap-1 border-l border-[var(--nx-hairline)] pl-3 xl:flex"
                >
                    {#each primary as item (item.id)}
                        {#key destination(item.href)}<Link
                                href={destination(item.href)}
                                aria-current={activeModule === item.id
                                    ? 'page'
                                    : undefined}
                                class="inline-flex min-h-9 items-center rounded-lg px-2.5 text-xs font-medium text-[var(--nexus-text-muted)] hover:text-[var(--nexus-text)] aria-[current=page]:bg-[#22d3ee]/15 aria-[current=page]:text-[var(--nexus-cyan)]"
                                >{item.id === 'calendar'
                                    ? 'Jadwal LX'
                                    : item.title.split(' ')[0]}</Link
                            >{/key}
                    {/each}
                </nav>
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
        {#if scoped && divisions.length}
            <div
                class="flex items-center justify-between gap-3 border-t border-[var(--nx-hairline)] px-2 py-1 sm:px-5"
            >
                <nav
                    aria-label="Filter divisi"
                    class="flex min-w-0 items-center gap-1.5 overflow-x-auto p-0.5"
                >
                    <span class="nx-eyebrow mr-1 hidden shrink-0 lg:inline"
                        >Division scope:</span
                    >
                    {@render scopeLink('', 'ALL DIVISIONS', '')}
                    {#each divisions as division (division.slug)}
                        {@render scopeLink(
                            division.slug,
                            division.slug.toUpperCase(),
                            `${division.starter}+${division.substitute}`,
                        )}
                    {/each}
                </nav>
                <p
                    class="hidden shrink-0 font-mono text-[11px] text-[var(--nexus-text-muted)] xl:block"
                >
                    TZ: WIB (UTC+7) ·
                    <span class="text-[var(--nexus-emerald)]"
                        >● DELTA FORCE PORTAL</span
                    >
                </p>
            </div>
        {/if}
    </header>
    {#if !viewAs}<div class="hidden md:block lg:hidden">
            <ViewAsBanner dashboard inline />
        </div>{/if}{#if viewAs}<div class="lx-view-as">
            <ViewAsBanner dashboard inline />
        </div>{/if}
    <div class="flex w-full flex-1">
        <nav
            aria-label="Navigasi utama LX NEXUS"
            class="hidden w-56 shrink-0 border-r border-[var(--nx-hairline)] bg-[var(--nexus-panel)]/95 md:block lg:w-64"
        >
            <div
                class="sticky top-[var(--nx-head)] flex h-[calc(100svh-var(--nx-head))] flex-col justify-between"
            >
                <div class="lx-nexus-rail space-y-4 overflow-y-auto p-3.5">
                    {@render rail(false)}
                </div>
                <div
                    class="border-t border-[var(--nx-hairline)] p-3 font-mono text-[11px] text-[var(--nexus-text-muted)]"
                >
                    <div class="flex justify-between gap-2">
                        <span>LX NEXUS</span>
                        <span
                            class="font-bold text-[var(--nexus-cyan)] uppercase"
                            >{roleLabel}{viewAs ? ' · Preview' : ''}</span
                        >
                    </div>
                    <p class="mt-1">Developed by iRzell</p>
                </div>
            </div>
        </nav>
        <main
            class="mx-auto w-full max-w-[1440px] min-w-0 flex-1 px-4 pt-4 pb-[calc(6rem+env(safe-area-inset-bottom))] sm:px-6 sm:pt-6 md:pb-10 lg:p-7"
        >
            {#if breadcrumbs.length > 1}<p
                    class="mb-3 truncate text-xs text-[var(--nexus-text-muted)]"
                >
                    {breadcrumbs.map((b) => b.title).join(' / ')}
                </p>{/if}
            <ModuleTabs {tabs} active={activeTab} />
            {@render children?.()}
        </main>
    </div>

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
