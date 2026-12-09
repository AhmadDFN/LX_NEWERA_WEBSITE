<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import RosterProfileForm from '@/components/RosterProfileForm.svelte';
    import type {
        Options,
        Profile,
    } from '@/components/RosterProfileForm.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    let {
        base,
        profiles,
        accounts,
        divisions,
        classes,
        vehicles,
    }: Options & {
        base: string;
        profiles: {
            data: Profile[];
            prev_page_url: string | null;
            next_page_url: string | null;
        };
        accounts: { id: number; username: string }[];
    } = $props();
    let options = $derived({ divisions, classes, vehicles });
    let search = $state('');
    const normalizedSearch = $derived(search.trim().toLowerCase());
    const matches = (profile: Profile, term: string) =>
        [profile.ign, profile.pathway, profile.status].some((value) =>
            value.toLowerCase().includes(term),
        );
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
    <details class="lx-work-panel space-y-3 p-5">
        <summary class="cursor-pointer font-semibold">Tambah member</summary
        ><RosterProfileForm action={base} {options} {accounts} />
    </details>
    <div class="lx-work-panel space-y-3 p-5">
        <label class="grid gap-2 text-sm">
            Cari roster pada halaman ini
            <Input
                type="search"
                bind:value={search}
                placeholder="IGN, pathway atau status"
            />
        </label>
        <p class="text-sm text-muted-foreground" aria-live="polite">
            {matchingProfiles} dari {profiles.data.length} profil pada halaman ini.
        </p>
    </div>
    {#if profiles.data.length && matchingProfiles === 0}
        <p class="lx-work-panel p-5 text-sm text-muted-foreground">
            Tidak ada profil yang cocok dengan pencarian.
        </p>
    {/if}
    <h2 class="text-xl font-semibold">Profil member</h2>
    {#each profiles.data as profile (profile.id)}
        <details
            class="lx-work-panel space-y-3 p-5"
            hidden={!matches(profile, normalizedSearch)}
        >
            <summary class="cursor-pointer font-semibold"
                >{profile.ign} · {profile.pathway} · {profile.status ===
                'active'
                    ? 'Aktif'
                    : 'Nonaktif'}</summary
            >
            <RosterProfileForm
                action={`${base}/${profile.id}`}
                {profile}
                {options}
                {accounts}
            />
            <Form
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
                        >{processing ? 'Menghapus…' : 'Hapus member'}</Button
                    >{/snippet}
            </Form>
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
    <h2 class="text-xl font-semibold">Tim per divisi</h2>
    {#each divisions as division (division.id)}
        <section class="lx-work-panel space-y-3 p-5">
            <h3 class="font-semibold">{division.name}</h3>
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
</Workspace>
