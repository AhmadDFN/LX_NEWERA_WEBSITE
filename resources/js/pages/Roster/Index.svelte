<script lang="ts">
    import { gsap } from 'gsap';
    import Flip from 'gsap/Flip';
    import { onMount, tick } from 'svelte';
    import TiltCard from '@/components/public/TiltCard.svelte';
    gsap.registerPlugin(Flip);

    type Category = { key: string; label: string };
    type Member = {
        id: string | number;
        ign: string;
        avatarUrl: string | null;
        title?: string;
    };
    let {
        categories,
        membersByCategory,
    }: { categories: Category[]; membersByCategory: Record<string, Member[]> } =
        $props();
    let selected = $state('all');
    let members = $derived(membersByCategory[selected] ?? []);
    let grid: HTMLElement;
    let context: gsap.Context;
    let reduced = false;

    function selectCategory(key: string) {
        if (selected === key) {
            return;
        }

        const state =
            !reduced && grid
                ? Flip.getState(grid.querySelectorAll('[data-roster-card]'))
                : null;
        selected = key;
        void tick().then(() => {
            if (!state) {
                return;
            }

            try {
                context.add(() =>
                    Flip.from(state, {
                        duration: 0.35,
                        ease: 'power2.out',
                        absolute: true,
                        nested: true,
                        onEnter: (elements) =>
                            gsap.fromTo(
                                elements,
                                { opacity: 0, y: 12 },
                                { opacity: 1, y: 0, duration: 0.25 },
                            ),
                    }),
                );
            } catch {
                // Keep the updated category visible if Flip cannot animate it.
            }
        });
    }

    onMount(() => {
        reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        context = gsap.context(() => {}, grid);

        return () => context.revert();
    });
</script>

<svelte:head><title>Roster — Luxury Elite</title></svelte:head>
<main class="mx-auto min-h-[70vh] max-w-7xl px-6 py-16">
    <header class="mb-10">
        <p class="font-mono text-sm tracking-[0.2em] text-cyan-400">
            LX / PERSONNEL
        </p>
        <h1 class="mt-2 text-4xl font-black sm:text-6xl">ROSTER</h1>
    </header>
    <div aria-label="Kategori roster" class="mb-8 flex flex-wrap gap-2">
        {#each categories as category (category.key)}<button
                type="button"
                aria-pressed={selected === category.key}
                class="rounded border px-4 py-2 transition-colors focus-visible:outline-2 focus-visible:outline-cyan-300 {selected ===
                category.key
                    ? 'border-cyan-300 bg-cyan-300/10 text-cyan-200'
                    : 'border-white/15 text-slate-300 hover:border-white/40'}"
                onclick={() => selectCategory(category.key)}
                >{category.label}</button
            >{/each}
    </div>
    <div
        bind:this={grid}
        class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4"
    >
        {#each members as member (member.id)}<TiltCard
                ><article
                    data-roster-card
                    class="group overflow-hidden rounded-lg border border-white/10 bg-lx-surface"
                >
                    <img
                        src={member.avatarUrl ?? '/images/logo-lx.png'}
                        alt={member.avatarUrl
                            ? `Foto ${member.ign}`
                            : 'Emblem Luxury Elite'}
                        class="aspect-[4/5] w-full object-cover transition duration-300 group-hover:scale-[1.02]"
                    />
                    <div class="p-4">
                        <h2 class="font-bold">{member.ign}</h2>
                        {#if selected === 'management' && member.title}<p
                                class="mt-1 text-sm text-yellow-400"
                            >
                                {member.title}
                            </p>{/if}
                    </div>
                </article></TiltCard
            >{/each}
    </div>
    {#if members.length === 0}<p
            class="rounded-lg border border-dashed border-white/15 p-10 text-center text-slate-400"
        >
            Belum ada anggota yang dapat ditampilkan pada kategori ini.
        </p>{/if}
</main>
