<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import PageHead from '@/components/nexus/PageHead.svelte';
    import Avatar from '@/components/roster/Avatar.svelte';
    import CapacityCards from '@/components/roster/CapacityCards.svelte';
    import { divisionTone } from '@/components/roster/roster';
    import type { Capacities, Team } from '@/components/roster/roster';

    type Member = {
        id: number;
        ign: string;
        avatarUrl: string | null;
        title?: string | null;
    };
    let {
        categories,
        teamQuotas = [],
        capacities,
        membersByCategory,
    }: {
        categories: { key: string; label: string }[];
        teamQuotas?: (Team & { division: string })[];
        capacities: Capacities;
        membersByCategory: Record<string, Member[]>;
    } = $props();
    let selected = $state('all');
    let query = $state('');

    const manages = $derived(
        ['management', 'superadmin'].includes(
            page.props.auth.effectiveRole ?? '',
        ),
    );
    const ordered = $derived([
        ...categories.filter(({ key }) => key === 'all'),
        ...categories.filter(({ key }) => key !== 'all'),
    ]);
    const divisions = $derived(
        categories
            .filter(({ key }) => capacities[key])
            .map(({ key, label }) => ({
                slug: key,
                name: label,
                teams: teamQuotas.filter((team) => team.division === key),
            })),
    );
    const groups = $derived(
        ['warfare', 'detonation', 'operation', 'casual'].map((key) => ({
            key,
            ids: new Set((membersByCategory[key] ?? []).map(({ id }) => id)),
        })),
    );
    const results = $derived(
        (membersByCategory[selected] ?? []).filter((member) =>
            member.ign.toLowerCase().includes(query.trim().toLowerCase()),
        ),
    );
</script>

<AppHead title="Roster & Tim" />

<section class="min-w-0 space-y-5 [overflow-wrap:anywhere]">
    <PageHead
        code="05"
        eyebrow="Roster & Tim"
        title="Kuota Divisi & Direktori Anggota"
    >
        {#snippet actions()}
            {#if manages}<Link href="/management/roster" class="nx-btn"
                    >Kelola roster</Link
                >{/if}
        {/snippet}
    </PageHead>
    <p
        class="nx-raised border-emerald-500/40 px-4 py-2.5 text-xs text-[var(--nexus-text-muted)]"
    >
        <strong class="nx-tone" data-tone="emerald">Privacy Guard aktif</strong>
        · Hanya anggota aktif yang menyetujui publikasi. UID, domisili, dan class
        tidak ditampilkan.
    </p>
    <CapacityCards {divisions} {capacities} note="Profil publik saja" detail />
    <div
        class="nx-raised flex flex-col gap-3 p-3 xl:flex-row xl:items-center xl:justify-between"
    >
        <div
            role="group"
            aria-label="Kategori"
            class="flex gap-1.5 overflow-x-auto pb-1 xl:flex-wrap xl:pb-0"
        >
            {#each ordered as { key, label } (key)}<button
                    type="button"
                    class="nx-pill shrink-0"
                    aria-pressed={selected === key}
                    onclick={() => (selected = key)}
                    >{key === 'all' ? 'Semua' : label}
                    {membersByCategory[key]?.length ?? 0}</button
                >{/each}
        </div>
        <input
            type="search"
            class="nx-field xl:w-60"
            aria-label="Cari IGN"
            placeholder="Cari IGN"
            bind:value={query}
        />
    </div>
    <p aria-live="polite" class="sr-only">{results.length} anggota</p>
    <div
        class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 [overflow-wrap:anywhere]"
    >
        {#each results as member (member.id)}
            <article class="nx-card flex min-w-0 items-center gap-3 p-4">
                <Avatar
                    ign={member.ign}
                    url={member.avatarUrl}
                    class="size-14"
                />
                <div class="min-w-0 flex-1 space-y-1.5">
                    <h2 class="text-base leading-tight font-bold">
                        {member.ign}
                    </h2>
                    {#if member.title}<p
                            class="nx-tone text-xs"
                            data-tone="gold"
                        >
                            {member.title}
                        </p>{/if}
                    <div class="flex flex-wrap gap-1.5">
                        {#each groups.filter( ({ ids }) => ids.has(member.id) ) as { key } (key)}<span
                                class="nx-chip"
                                data-tone={key === 'casual'
                                    ? undefined
                                    : divisionTone(key)}>{key}</span
                            >{/each}
                    </div>
                </div>
            </article>
        {:else}
            <div class="nx-card col-span-full space-y-3 p-8 text-center">
                <p class="font-bold">
                    {query.trim()
                        ? 'Tidak ada pemain yang cocok'
                        : 'Belum ada profil publik di kategori ini'}
                </p>
                <button
                    type="button"
                    class="nx-btn"
                    onclick={() => {
                        query = '';
                        selected = 'all';
                    }}>Tampilkan semua</button
                >
            </div>
        {/each}
    </div>
</section>
