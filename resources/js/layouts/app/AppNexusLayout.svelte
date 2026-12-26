<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import ChevronDown from 'lucide-svelte/icons/chevron-down';
    import Menu from 'lucide-svelte/icons/menu';
    import Moon from 'lucide-svelte/icons/moon';

    import Sun from 'lucide-svelte/icons/sun';
    import type { Snippet } from 'svelte';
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
        drawer?.close();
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
{#snippet filter()}
    <label
        class="flex min-h-11 items-center gap-2 nx-shell-control border border-[var(--nexus-border)] px-3 font-mono text-xs"
    >
        <span class="text-[var(--nexus-text-muted)]">Divisi</span>
        <select
            aria-label="Divisi Scrim dan Battle Records"
            title="Filter Scrim Center dan Battle Records"
            class="min-h-11 bg-[var(--nexus-panel)] font-semibold text-[var(--nexus-cyan)]"
            value={selected}
            onchange={(event) => selectDivision(event.currentTarget.value)}
            ><option value="">ALL</option
            >{#each divisions as name (name)}<option value={name.toLowerCase()}
                    >{name}</option
                >{/each}</select
        ></label
    >
{/snippet}
{#snippet rail(mobile: boolean)}
    {#each railGroups.filter((g) => !mobile || g.items.some((entry) => !primary.includes(entry))) as group (group.label)}
        <div class="space-y-1">
            <p
                class="px-2.5 font-mono text-[11px] font-semibold tracking-wider text-[var(--nexus-text-muted)] uppercase"
            >
                {group.label}
            </p>
            {#each group.items.filter((entry) => !mobile || !primary.includes(entry)) as item (item.id)}
                {@const Icon = workspaceIcons[item.icon]}
                <Link
                    href={destination(item.href)}
                    onclick={() => {
                        if (mobile) {
                            drawer.close();
                        }
                    }}
                    aria-current={activeModule === item.id ? 'page' : undefined}
                    class="lx-nexus-rail-link motion-safe:active:scale-[0.98]"
                    data-active={activeModule === item.id ? 'true' : 'false'}
                >
                    <Icon class="size-4 shrink-0" />
                    <span class="truncate">{item.title}</span>
                </Link>
            {/each}
        </div>
    {/each}
{/snippet}
<div class="lx-nexus-shell flex min-h-svh flex-col">
    <!-- Top utility header (64px) -->
    <header class="lx-nexus-header sticky top-0 z-40">
        <div
            class="mx-auto flex h-full w-full max-w-[1680px] items-center justify-between gap-1 px-2 sm:px-6 lg:px-8"
        >
            <div class="flex min-w-0 items-center gap-3">
                <Link
                    href="/dashboard"
                    class="flex motion-safe:active:scale-[0.97] min-h-11 min-w-0 items-center gap-2.5 rounded-lg px-1 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)]"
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

            <div class="hidden items-center gap-4 md:flex">
                {@render filter()}<span
                    class="hidden font-mono text-xs tracking-widest text-[var(--nexus-gold)] xl:inline"
                    >ASTRA-CORE</span
                >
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
    <div
        class="mx-auto flex w-full max-w-[1680px] flex-1 gap-5 px-4 pt-5 pb-[calc(6rem+env(safe-area-inset-bottom))] sm:px-6 lg:px-8 md:pb-10"
    >
        <nav
            aria-label="Navigasi utama LX NEXUS"
            class="hidden w-48 shrink-0 md:block lg:w-64"
        >
            <div
                class="lx-nexus-rail sticky top-20 max-h-[calc(100svh-6rem)] space-y-4 overflow-y-auto"
            >
                {@render rail(false)}
            </div>
        </nav>
        <main class="min-w-0 flex-1">
            {#if breadcrumbs.length}<p
                    class="mb-3 truncate font-mono text-xs text-[var(--nexus-text-muted)]"
                >
                    {breadcrumbs.map((b) => b.title).join(' / ')}
                </p>{/if}{@render children?.()}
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
        class="fixed inset-x-0 bottom-0 z-40 border-t border-[var(--nexus-border)] bg-[var(--nexus-base)] pb-[env(safe-area-inset-bottom)] md:hidden"
    >
        <div class="grid grid-cols-5 gap-1 px-2 py-1.5">
            {#each primary as item (item.id)}
                {@const Icon = workspaceIcons[item.icon]}
                <Link
                    href={destination(item.href)}
                    aria-current={activeModule === item.id ? 'page' : undefined}
                    class="flex min-h-11 flex-col items-center justify-center gap-0.5 rounded-lg text-xs font-medium focus-visible:outline-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.97] aria-[current=page]:bg-[var(--nexus-cyan)]/10 aria-[current=page]:font-bold aria-[current=page]:text-[var(--nexus-cyan)]"
                >
                    <Icon class="size-4" />
                    <span>{item.title.split(' ')[0]}</span>
                </Link>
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
                class="flex min-h-11 flex-col items-center justify-center gap-0.5 rounded-lg text-xs font-medium motion-safe:active:scale-[0.97] aria-[current=page]:font-bold aria-[current=page]:text-[var(--nexus-cyan)]"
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
                        <p
                            class="font-mono text-xs text-[var(--nexus-text-muted)]"
                        >
                            {roleLabel} · Astra-Core
                        </p>
                    </div>
                    <button
                        class="min-h-11 px-2 text-sm motion-safe:active:scale-[0.97]"
                        type="button"
                        onclick={() => drawer.close()}>Tutup</button
                    >
                </div>
                {@render filter()}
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
    nav :global([aria-current='page']) {
        text-decoration: underline;
        text-underline-offset: 0.2em;
    }
    @media (prefers-reduced-motion: reduce) {
        nav :global(.lx-nexus-rail-link) {
            transition: none;
            transform: none;
        }
    }
</style>
