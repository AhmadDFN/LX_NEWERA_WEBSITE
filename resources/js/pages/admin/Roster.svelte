<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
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
</script>

<section class="mx-auto w-full max-w-5xl space-y-6 p-5 sm:p-8">
    <div class="flex flex-wrap gap-4 text-sm">
        <Link href="/management" class="underline">Ringkasan</Link><Link
            href="/management/roster/import"
            class="underline">Impor Excel</Link
        ><Link href="/management/accounts" class="underline">Akun member</Link>
    </div>
    <h1 class="text-2xl font-bold">Roster dan akun member</h1>
    <details class="space-y-3 rounded-lg border p-4">
        <summary class="cursor-pointer font-semibold">Tambah member</summary
        ><RosterProfileForm action={base} {options} {accounts} />
    </details>
    {#each profiles.data as profile (profile.id)}
        <details class="space-y-3 rounded-lg border p-4">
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
                        'Hapus profil, penempatan, dan akun login yang terhubung?',
                    )}
            >
                {#snippet children({ processing })}<Button
                        variant="destructive"
                        size="sm"
                        type="submit"
                        disabled={processing}>Hapus member</Button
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
        <section class="space-y-3 rounded-lg border p-4">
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
                        ><Button type="submit" disabled={processing}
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
                                    disabled={processing}>Ubah nama</Button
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
                        onBefore={() => confirm(`Hapus tim ${team.name}?`)}
                    >
                        {#snippet children({ processing, errors })}<Button
                                variant="destructive"
                                type="submit"
                                disabled={processing}>Hapus tim</Button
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
</section>
