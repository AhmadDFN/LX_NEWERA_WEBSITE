<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import RosterProfileForm from '@/components/RosterProfileForm.svelte';
    import type {
        Options,
        Profile,
    } from '@/components/RosterProfileForm.svelte';
    import RosterTabs from '@/components/RosterTabs.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    let {
        activeTab,
        capacities,
        base,
        profiles,
        accounts,
        divisions,
        classes,
        vehicles,
    }: Options & {
        activeTab: 'players' | 'teams' | 'placement';
        base: string;
        capacities: Record<string, { starter: number; substitute: number }>;
        profiles: {
            data: Profile[];
            prev_page_url: string | null;
            next_page_url: string | null;
        };
        accounts: { id: number; username: string }[];
    } = $props();
    let options = $derived({ divisions, classes, vehicles });

    let search = $state('');
    let pathwayFilter = $state('all');
    let statusFilter = $state('all');
    let consentFilter = $state('all');
    const normalizedSearch = $derived(search.trim().toLowerCase());
    const matches = (profile: Profile, term: string) => {
        const textOk =
            !term ||
            [profile.ign, profile.pathway, profile.status].some((value) =>
                value.toLowerCase().includes(term),
            );
        const pathwayOk =
            pathwayFilter === 'all' || profile.pathway === pathwayFilter;
        const statusOk =
            statusFilter === 'all' || profile.status === statusFilter;
        const consentOk =
            consentFilter === 'all' ||
            (consentFilter === 'yes'
                ? Boolean(profile.publish_consent)
                : !profile.publish_consent);

        return textOk && pathwayOk && statusOk && consentOk;
    };
    const matchingProfiles = $derived(
        profiles.data.filter((profile) => matches(profile, normalizedSearch))
            .length,
    );
</script>

<Workspace
    title="Roster dan tim"
    description="Kelola profil anggota, akun terkait, tim dan penempatan divisi dengan validasi yang sudah berlaku."
    eyebrow="LX / ROSTER OPERATIONS"
    backHref="/management"
    backLabel="Kembali ke ringkasan"
>
    <RosterTabs active={activeTab} />
    <div class="grid gap-3 sm:grid-cols-2">
        <article class="lx-work-panel p-5" data-workspace-enter>
            <p class="text-sm text-muted-foreground">Profil pada halaman ini</p>
            <p class="mt-2 text-3xl font-semibold tabular-nums">
                {profiles.data.length}
            </p>
        </article>
        <article class="lx-work-panel p-5" data-workspace-enter>
            <p class="text-sm text-muted-foreground">
                Tim terdaftar di semua divisi
            </p>
            <p class="mt-2 text-3xl font-semibold tabular-nums">
                {divisions.reduce(
                    (total, division) => total + division.teams.length,
                    0,
                )}
            </p>
        </article>
    </div>
    {#if activeTab !== 'teams'}
        {#if activeTab === 'players'}
            <details class="lx-work-panel space-y-3 p-5">
                <summary
                    class="cursor-pointer font-semibold [overflow-wrap:anywhere]"
                    >Tambah member</summary
                ><RosterProfileForm action={base} {options} {accounts} />
            </details>
        {:else}<p>
                Pilih pemain untuk mengubah tim dan slot per divisi. Simpan
                perubahan di akhir formulir.
            </p>{/if}
        <div class="lx-work-panel space-y-3 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-semibold">Filter &amp; Pencarian</h2>
                {#if search || pathwayFilter !== 'all' || statusFilter !== 'all' || consentFilter !== 'all'}
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onclick={() => {
                            search = '';
                            pathwayFilter = 'all';
                            statusFilter = 'all';
                            consentFilter = 'all';
                        }}>Reset filter</Button
                    >
                {/if}
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label class="grid gap-1.5 text-sm">
                    Cari IGN / jalur / status
                    <Input
                        type="search"
                        bind:value={search}
                        placeholder="IGN, pathway atau status"
                        class="min-h-11"
                    />
                </label>
                <label class="grid gap-1.5 text-sm">
                    Pathway
                    <select
                        bind:value={pathwayFilter}
                        class="min-h-11 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="all">Semua pathway</option>
                        <option value="competitive">Competitive</option>
                        <option value="trial">Trial</option>
                        <option value="casual">Casual</option>
                    </select>
                </label>
                <label class="grid gap-1.5 text-sm">
                    Status
                    <select
                        bind:value={statusFilter}
                        class="min-h-11 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="all">Semua status</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </select>
                </label>
                <label class="grid gap-1.5 text-sm">
                    Consent publik
                    <select
                        bind:value={consentFilter}
                        class="min-h-11 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="all">Semua</option>
                        <option value="yes">Consent tercatat</option>
                        <option value="no">Belum consent</option>
                    </select>
                </label>
            </div>
            <p class="text-sm text-muted-foreground" aria-live="polite">
                {matchingProfiles} dari {profiles.data.length} profil pada halaman
                ini.
            </p>
        </div>
        {#if profiles.data.length && matchingProfiles === 0}
            <p class="lx-work-panel p-5 text-sm text-muted-foreground">
                Tidak ada profil yang cocok dengan pencarian.
            </p>
        {/if}
        <h2 class="text-xl font-semibold">
            {activeTab === 'placement' ? 'Penempatan pemain' : 'Profil member'}
        </h2>
        {#each profiles.data as profile (profile.id)}
            <details
                class="lx-work-panel space-y-3 p-5"
                hidden={!matches(profile, normalizedSearch)}
            >
                <summary
                    class="cursor-pointer font-semibold [overflow-wrap:anywhere]"
                >
                    <span class="inline-flex flex-wrap items-center gap-2">
                        <span
                            >{profile.ign} · {profile.pathway} · {profile.status ===
                            'active'
                                ? 'Aktif'
                                : 'Nonaktif'}</span
                        >
                        <span
                            class="rounded-full border px-2 py-0.5 text-xs font-normal"
                            style:border-color={profile.publish_consent
                                ? 'var(--nexus-warfare)'
                                : 'var(--nexus-border)'}
                            >{profile.publish_consent
                                ? 'Consent publik'
                                : 'Privat'}</span
                        >
                        {#if activeTab === 'placement'}
                            {#each profile.placements as placement (placement.division_id)}
                                {@const division = divisions.find(
                                    (d) => d.id === placement.division_id,
                                )}
                                <span
                                    class="text-sm font-normal [overflow-wrap:anywhere]"
                                    >{division?.name}: {division?.teams.find(
                                        (team) => team.id === placement.team_id,
                                    )?.name ?? 'Tanpa tim'} · {placement.slot}</span
                                >
                            {:else}<span class="text-sm font-normal"
                                    >Belum ditempatkan</span
                                >{/each}
                        {/if}
                    </span>
                </summary>
                <RosterProfileForm
                    action={`${base}/${profile.id}`}
                    placementFirst={activeTab === 'placement'}
                    {profile}
                    {options}
                    {accounts}
                />
                {#if activeTab === 'players'}<Form
                        action={`${base}/${profile.id}`}
                        method="delete"
                        onBefore={() =>
                            confirm(
                                `Hapus ${profile.ign} secara permanen? Profil, penempatan, avatar, dan akun login yang terhubung akan ikut terhapus. Tindakan ini tidak dapat dibatalkan.`,
                            )}
                    >
                        {#snippet children({ processing })}<Button
                                variant="destructive"
                                size="sm"
                                type="submit"
                                class="motion-safe:active:scale-[0.97]"
                                disabled={processing}
                                >{processing
                                    ? 'Menghapus…'
                                    : 'Hapus member'}</Button
                            >{/snippet}
                    </Form>{/if}
            </details>
        {:else}<p class="text-muted-foreground">
                Belum ada profil member. Tambah satu profil atau impor Excel.
            </p>{/each}
        <nav aria-label="Halaman roster" class="flex gap-4 text-sm">
            {#if profiles.prev_page_url}<Link
                    href={profiles.prev_page_url}
                    class="underline">Sebelumnya</Link
                >{/if}
            {#if profiles.next_page_url}<Link
                    href={profiles.next_page_url}
                    class="underline">Berikutnya</Link
                >{/if}
        </nav>
    {/if}
    {#if activeTab === 'teams'}
        <h2 class="text-xl font-semibold">Tim per divisi</h2>
        {#each divisions as division (division.id)}
            <section class="lx-work-panel space-y-3 p-5">
                <h3 class="font-semibold">{division.name}</h3>
                {#if capacities[division.slug]}<p class="text-sm tabular-nums">
                        Per tim: {capacities[division.slug].starter} starter + {capacities[
                            division.slug
                        ].substitute} cadangan{#if division.slug === 'warfare'}
                            · Kode skuad di Penempatan{/if}
                    </p>{/if}
                <Form
                    action="/management/teams"
                    method="post"
                    errorBag={`division-${division.id}`}
                    resetOnSuccess
                >
                    {#snippet children({ processing, errors })}
                        <input
                            type="hidden"
                            name="division_id"
                            value={division.id}
                        />
                        <div class="flex flex-wrap items-end gap-2">
                            <label class="grid gap-1 text-sm"
                                >Nama tim baru<Input
                                    name="name"
                                    required
                                    maxlength={100}
                                /></label
                            ><Button
                                type="submit"
                                disabled={processing}
                                class="motion-safe:active:scale-[0.97]"
                                >Tambah tim</Button
                            >
                        </div>
                        {#each Object.entries(errors) as [field, error] (field)}<p
                                role="alert"
                                class="text-sm text-destructive"
                            >
                                {error}
                            </p>{/each}
                    {/snippet}
                </Form>
                {#each division.teams as team (team.id)}
                    {@const quota = capacities[division.slug]}
                    {#if quota}
                        <p
                            class="text-sm tabular-nums [overflow-wrap:anywhere]"
                        >
                            {team.name} · Starter {team.starters}/{quota.starter}
                            · Cadangan {team.substitutes}/{quota.substitute}
                            {#if (team.starters ?? 0) > quota.starter || (team.substitutes ?? 0) > quota.substitute}
                                <strong
                                    >Over Capacity · Pindahkan pemain di
                                    Penempatan sebelum menambah anggota.</strong
                                >
                            {/if}
                        </p>
                    {/if}
                    <div class="flex flex-wrap items-end gap-2">
                        <Form
                            action={`/management/teams/${team.id}`}
                            method="patch"
                            errorBag={`rename-${team.id}`}
                        >
                            {#snippet children({ processing, errors })}
                                <div class="flex flex-wrap items-end gap-2">
                                    <label class="grid gap-1 text-sm"
                                        >Nama tim<Input
                                            name="name"
                                            value={team.name}
                                            required
                                            maxlength={100}
                                        /></label
                                    ><Button
                                        type="submit"
                                        variant="outline"
                                        class="motion-safe:active:scale-[0.97]"
                                        disabled={processing}
                                        >{processing
                                            ? 'Menyimpan…'
                                            : 'Ubah nama'}</Button
                                    >
                                </div>
                                {#each Object.entries(errors) as [field, error] (field)}<p
                                        role="alert"
                                        class="text-sm text-destructive"
                                    >
                                        {error}
                                    </p>{/each}
                            {/snippet}
                        </Form>
                        <Form
                            action={`/management/teams/${team.id}`}
                            method="delete"
                            errorBag={`delete-${team.id}`}
                            onBefore={() =>
                                confirm(
                                    `Hapus tim "${team.name}"? Penempatan pemain pada tim harus dikosongkan lebih dulu, jika tidak penghapusan akan ditolak.`,
                                )}
                        >
                            {#snippet children({ processing, errors })}<Button
                                    variant="destructive"
                                    type="submit"
                                    class="motion-safe:active:scale-[0.97]"
                                    disabled={processing}
                                    >{processing
                                        ? 'Menghapus…'
                                        : 'Hapus tim'}</Button
                                >{#each Object.entries(errors) as [field, error] (field)}<p
                                        role="alert"
                                        class="text-sm text-destructive"
                                    >
                                        {error}
                                    </p>{/each}{/snippet}
                        </Form>
                    </div>
                {/each}
            </section>
        {/each}
    {/if}
</Workspace>
