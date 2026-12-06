<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import { home } from '@/routes';

    let {
        title = '',
        description = '',
        children,
    }: {
        title?: string;
        description?: string;
        children?: Snippet;
    } = $props();
</script>

<div
    class="dark flex min-h-svh flex-col items-center justify-center bg-lx-canvas p-4 text-slate-100 md:p-10"
>
    <div class="w-full max-w-md rounded-2xl border border-lx-gold/30 bg-background p-6 shadow-xl md:p-8">
        <div class="flex flex-col gap-8">
            <div class="flex flex-col items-center gap-4">
                <Link
                    href={home()}
                    class="flex flex-col items-center gap-2 font-medium"
                >
                    <img
                        src="/images/logo-lx.png"
                        alt=""
                        class="size-20 object-contain"
                    />
                    <span class="font-mono text-xs tracking-widest text-lx-gold">
                        LUXURY ELITE
                    </span>
                </Link>
                <div class="space-y-2 text-center">
                    <h1 class="text-xl font-medium">{title}</h1>
                    <p class="text-center text-sm text-muted-foreground">
                        {description}
                    </p>
                </div>
            </div>
            {@render children?.()}
        </div>
    </div>
</div>
