<script lang="ts">
    import { Form, Link } from '@inertiajs/svelte';
    import RosterProfileForm from '@/components/RosterProfileForm.svelte';
    import type {
        Profile,
        Options,
    } from '@/components/RosterProfileForm.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    type Account = {
        id: number;
        name: string;
        username: string;
        role: string;
        is_active: boolean;
        email: string | null;
        player_profile?: Profile | null;
    };
    let {
        accounts,
        base,
        roles,
        rosterOptions,
        ownerProfile = null,
        ownerProfileAction = null,
        unlinkedStaff = [],
    }: {
        accounts: {
            data: Account[];
            prev_page_url: string | null;
            next_page_url: string | null;
        };
        base: string;
        roles: string[];
        rosterOptions: Options | null;
        ownerProfile?: Profile | null;
        ownerProfileAction?: string | null;
        unlinkedStaff?: Profile[];
    } = $props();
</script>

<main class="mx-auto w-full max-w-4xl space-y-6 p-5 sm:p-8">
    <Link href={base.replace('/accounts', '')} class="underline"
        >Kembali ke ringkasan</Link
    >
    <h1 class="text-2xl font-bold">Pengelolaan akun</h1>
    <Form
        action={base}
        method="post"
        resetOnSuccess
        class="grid gap-3 rounded-lg border p-4 sm:grid-cols-2"
    >
        {#snippet children({ errors, processing })}
            <label class="grid gap-1"
                >Username<input
                    class="rounded border bg-transparent p-2"
                    name="username"
                    required
                /></label
            >
            <label class="grid gap-1"
                >Nama<input
                    class="rounded border bg-transparent p-2"
                    name="name"
                    required
                /></label
            >
            <label class="grid gap-1"
                >Email (opsional)<input
                    class="rounded border bg-transparent p-2"
                    name="email"
                    type="email"
                /></label
            >
            <label class="grid gap-1"
                >Role<select
                    class="rounded border bg-background p-2"
                    name="role"
                    >{#each roles as role (role)}<option value={role}
                            >{role}</option
                        >{/each}</select
                ></label
            >
            {#if ownerProfileAction && unlinkedStaff.length}
                <label class="grid gap-1">
                    Profil pengurus resmi (opsional)
                    <select
                        name="official_profile_id"
                        class="rounded border bg-background p-2"
                    >
                        <option value="">Tanpa tautan profil</option>
                        {#each unlinkedStaff as profile (profile.id)}
                            <option value={profile.id}>{profile.ign}</option>
                        {/each}
                    </select>
                    <span class="text-xs text-muted-foreground">
                        Pilih role management untuk menautkan profil.
                    </span>
                </label>
            {/if}
            <label class="grid gap-1"
                >Password<input
                    class="rounded border bg-transparent p-2"
                    type="password"
                    name="password"
                    autocomplete="new-password"
                    required
                /></label
            >
            <label class="grid gap-1"
                >Konfirmasi password<input
                    class="rounded border bg-transparent p-2"
                    type="password"
                    name="password_confirmation"
                    autocomplete="new-password"
                    required
                /></label
            >
            {#each Object.entries(errors) as [field, message] (field)}<p
                    role="alert"
                    class="text-sm text-red-500"
                >
                    {message}
                </p>{/each}
            <button
                disabled={processing}
                class="justify-self-start rounded border px-4 py-2 font-semibold"
                >Buat akun</button
            >
        {/snippet}
    </Form>
    {#if rosterOptions && ownerProfileAction}
        <details class="rounded-lg border p-4">
            <summary class="cursor-pointer font-semibold"
                >Profil publik owner</summary
            >
            <div class="mt-4">
                <RosterProfileForm
                    action={ownerProfileAction}
                    profile={ownerProfile}
                    options={rosterOptions}
                    staff
                    owner
                />
            </div>
        </details>
        {#each unlinkedStaff as profile (profile.id)}
            <details class="rounded-lg border p-4">
                <summary class="cursor-pointer font-semibold"
                    >{profile.ign} · Pengurus tanpa akun</summary
                >
                <div class="mt-4">
                    <RosterProfileForm
                        action={`/superadmin/official-staff/${profile.id}`}
                        {profile}
                        options={rosterOptions}
                        staff
                    />
                </div>
            </details>
        {/each}
    {/if}
    {#each accounts.data as account (account.id)}
        <details class="rounded-lg border p-4">
            <summary class="cursor-pointer font-semibold"
                >{account.username} · {account.role} · {account.is_active
                    ? 'Aktif'
                    : 'Nonaktif'}</summary
            >
            <Form
                action={`${base}/${account.id}`}
                method="patch"
                errorBag={`account-${account.id}`}
                class="mt-4 grid gap-3 sm:grid-cols-2"
            >
                {#snippet children({ errors, processing })}
                    <label class="grid gap-1"
                        >Nama<input
                            name="name"
                            value={account.name}
                            class="rounded border bg-transparent p-2"
                            required
                        /></label
                    >
                    <label class="grid gap-1"
                        >Username<input
                            name="username"
                            value={account.username}
                            class="rounded border bg-transparent p-2"
                            required
                        /></label
                    >
                    <label class="grid gap-1"
                        >Email opsional<Input
                            type="email"
                            name="email"
                            value={account.email ?? ''}
                        /></label
                    >
                    <label class="grid gap-1"
                        >Role<select
                            name="role"
                            value={account.role}
                            class="rounded border bg-background p-2"
                            >{#each roles as role (role)}<option value={role}
                                    >{role}</option
                                >{/each}</select
                        ></label
                    >
                    <label class="grid gap-1"
                        >Status<select
                            name="is_active"
                            value={account.is_active ? '1' : '0'}
                            class="rounded border bg-background p-2"
                            ><option value="1">Aktif</option><option value="0"
                                >Nonaktif</option
                            ></select
                        ></label
                    >
                    {#if ownerProfileAction && account.role === 'management' && !account.player_profile && unlinkedStaff.length}
                        <label class="grid gap-1">
                            Tautkan profil resmi
                            <select
                                name="official_profile_id"
                                class="rounded border bg-background p-2"
                            >
                                <option value="">Tanpa tautan profil</option>
                                {#each unlinkedStaff as profile (profile.id)}
                                    <option value={profile.id}
                                        >{profile.ign}</option
                                    >
                                {/each}
                            </select>
                        </label>
                    {/if}
                    {#each Object.entries(errors) as [field, message] (field)}<p
                            role="alert"
                            class="text-sm text-red-500"
                        >
                            {message}
                        </p>{/each}
                    <button
                        disabled={processing}
                        class="justify-self-start rounded border px-4 py-2 font-semibold"
                        >Simpan perubahan</button
                    >
                {/snippet}
            </Form>
            <Form
                action={`${base}/${account.id}`}
                method="patch"
                errorBag={`password-${account.id}`}
                resetOnSuccess
                class="mt-4 grid gap-3 sm:grid-cols-2"
            >
                {#snippet children({ errors, processing, recentlySuccessful })}
                    <label class="grid gap-1 text-sm"
                        >Password baru<Input
                            type="password"
                            name="password"
                            autocomplete="new-password"
                            required
                        /></label
                    >
                    <label class="grid gap-1 text-sm"
                        >Konfirmasi password<Input
                            type="password"
                            name="password_confirmation"
                            autocomplete="new-password"
                            required
                        /></label
                    >
                    {#each Object.entries(errors) as [field, message] (field)}<p
                            role="alert"
                            class="text-sm text-destructive"
                        >
                            {message}
                        </p>{/each}
                    {#if recentlySuccessful}<p role="status">
                            Password diperbarui.
                        </p>{/if}
                    <Button
                        type="submit"
                        variant="outline"
                        class="justify-self-start"
                        disabled={processing}>Reset password</Button
                    >
                {/snippet}
            </Form>
            {#if account.role === 'management' && rosterOptions}
                <div class="mt-4 space-y-3 border-t pt-4">
                    <h2 class="font-semibold">Profil pengurus</h2>
                    <RosterProfileForm
                        action={`${base}/${account.id}/profile`}
                        profile={account.player_profile ?? null}
                        options={rosterOptions}
                        staff
                    />
                </div>
            {/if}
            <Form
                action={`${base}/${account.id}`}
                method="delete"
                class="mt-4"
                onBefore={() => confirm(`Hapus akun ${account.username}?`)}
            >
                {#snippet children({ processing })}<Button
                        type="submit"
                        variant="destructive"
                        size="sm"
                        disabled={processing}>Hapus akun</Button
                    >{/snippet}
            </Form>
        </details>
    {:else}<p>Belum ada akun pada lingkup ini.</p>{/each}
    <nav aria-label="Halaman akun" class="flex gap-4">
        {#if accounts.prev_page_url}<Link
                href={accounts.prev_page_url}
                class="underline">Sebelumnya</Link
            >{/if}
        {#if accounts.next_page_url}<Link
                href={accounts.next_page_url}
                class="underline">Berikutnya</Link
            >{/if}
    </nav>
</main>
