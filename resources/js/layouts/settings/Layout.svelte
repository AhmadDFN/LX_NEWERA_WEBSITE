<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import { Button } from '@/components/ui/button';
    import { Separator } from '@/components/ui/separator';
    import { currentUrlState } from '@/lib/currentUrl.svelte';
    import { toUrl } from '@/lib/utils';
    import { edit as editAppearance } from '@/routes/appearance';
    import { edit as editProfile } from '@/routes/profile';
    import { edit as editSecurity } from '@/routes/security';
    import type { NavItem } from '@/types';

    let {
        children,
    }: {
        children?: Snippet;
    } = $props();

    const sidebarNavItems: NavItem[] = [
        {
            title: 'Profil',
            href: editProfile(),
        },
        {
            title: 'Keamanan',
            href: editSecurity(),
        },
        {
            title: 'Tampilan',
            href: editAppearance(),
        },
    ];

    const url = currentUrlState();
</script>

<Workspace
    title="Pengaturan akun"
    description="Kelola profil, keamanan dan preferensi tampilan akun LX."
    eyebrow="LX / ACCOUNT SETTINGS"
    manageTitle={false}
>
    <div class="flex flex-col gap-5 lg:flex-row">
        <aside class="lx-work-panel h-fit w-full p-3 lg:w-52 lg:shrink-0">
            <nav
                class="flex flex-col space-y-1 space-x-0"
                aria-label="Pengaturan akun"
            >
                {#each sidebarNavItems as item (toUrl(item.href))}
                    <Button
                        variant="ghost"
                        class="w-full justify-start {url.isCurrentUrl(
                            item.href,
                            url.currentUrl,
                        )
                            ? 'bg-muted'
                            : ''}"
                        asChild
                    >
                        {#snippet children(props)}
                            <Link href={toUrl(item.href)} class={props.class}>
                                {item.title}
                            </Link>
                        {/snippet}
                    </Button>
                {/each}
            </nav>
        </aside>

        <Separator class="my-6 lg:hidden" />

        <div class="lx-work-panel min-w-0 flex-1 p-5 sm:p-7">
            <section class="max-w-xl space-y-12">
                {@render children?.()}
            </section>
        </div>
    </div>
</Workspace>
