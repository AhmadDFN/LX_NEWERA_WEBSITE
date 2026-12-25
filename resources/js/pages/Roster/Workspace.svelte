<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    let {
        categories,
        membersByCategory,
    }: {
        categories: { key: string; label: string }[];
        membersByCategory: Record<
            string,
            {
                id: number | string;
                ign: string;
                avatarUrl: string | null;
                title?: string | null;
            }[]
        >;
    } = $props();
    let selected = $state('all');
    let query = $state('');
    const role = $derived(page.props.auth.effectiveRole);
    const results = $derived(
        (membersByCategory[selected] ?? []).filter((member) =>
            member.ign.toLowerCase().includes(query.trim().toLowerCase()),
        ),
    );
</script>

<Workspace
    title="Roster"
    eyebrow="LX / PERSONNEL"
    description="Hanya anggota aktif yang menyetujui publikasi profil yang tampil di sini."
    backHref="/dashboard"
    backLabel="Kembali ke Lobby"
>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <input
            type="search"
            aria-label="Cari pemain berdasarkan IGN"
            placeholder="Cari IGN"
            bind:value={query}
            class="min-h-11 w-full rounded-lg border bg-transparent px-3 sm:w-72"
        />
        {#if role === 'management' || role === 'superadmin'}<Link
                href="/management/players"
                class="rounded-lg bg-cyan-300 px-4 py-3 font-semibold text-slate-950 motion-safe:active:scale-[0.97]"
                >Kelola roster</Link
            >{/if}
    </div>
    <div class="flex flex-wrap gap-2" role="group" aria-label="Kategori roster">
        {#each categories as category (category.key)}
            <button
                type="button"
                aria-pressed={selected === category.key}
                onclick={() => (selected = category.key)}
                class="min-h-11 rounded-lg border px-3 text-sm hover:border-cyan-300 aria-pressed:border-cyan-300 aria-pressed:bg-cyan-300/10 aria-pressed:font-bold motion-safe:active:scale-[0.97]"
                >{category.label} ({membersByCategory[category.key]?.length ??
                    0})</button
            >
        {/each}
    </div>
    <p aria-live="polite" class="text-sm text-muted-foreground">
        {results.length} anggota
    </p>
    <div
        class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5"
    >
        {#each results as member (member.id)}
            <article class="lx-work-panel min-w-0 overflow-hidden">
                <div
                    class="grid aspect-[4/5] place-items-center bg-slate-900 text-4xl font-bold text-cyan-300"
                >
                    {#if member.avatarUrl}<img
                            src={member.avatarUrl}
                            alt=""
                            loading="lazy"
                            class="h-full w-full object-cover object-top"
                        />{:else}<span aria-hidden="true"
                            >{Array.from(member.ign)[0]}</span
                        >{/if}
                </div>
                <div
                    class="border-t-2 border-cyan-400 p-3 [overflow-wrap:anywhere]"
                >
                    <h2 class="font-bold">{member.ign}</h2>
                    {#if member.title}<p class="text-sm text-muted-foreground">
                            {member.title}
                        </p>{/if}
                </div>
            </article>
        {:else}<p class="lx-work-panel col-span-full p-5">
                {query.trim()
                    ? 'Tidak ada IGN yang cocok.'
                    : 'Belum ada profil publik di kategori ini.'}
            </p>{/each}
    </div>
</Workspace>
