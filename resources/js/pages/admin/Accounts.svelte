<script lang="ts">
    import { Form, Link, router } from '@inertiajs/svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import PersonRow from '@/components/roster/PersonRow.svelte';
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
        accountRole = null,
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
        accountRole?: string | null;
        base: string;
        roles: string[];
        rosterOptions: Options | null;
        ownerProfile?: Profile | null;
        ownerProfileAction?: string | null;
        unlinkedStaff?: Profile[];
    } = $props();
    let accountSearch = $state('');
    let statusFilter = $state('all');
    let createOpen = $state(false);
    const normalizedSearch = $derived(accountSearch.trim().toLowerCase());
    const matches = (account: Account, term: string) => {
        const textOk =
            !term ||
            [account.username, account.name, account.role].some((value) =>
                value.toLowerCase().includes(term),
            );
        const statusOk =
            statusFilter === 'all' ||
            (statusFilter === 'active'
                ? account.is_active
                : !account.is_active);

        return textOk && statusOk;
    };
    const matchingAccounts = $derived(
        accounts.data.filter((account) => matches(account, normalizedSearch))
            .length,
    );
</script>

<Workspace
    title="Akun dan hak akses"
    description="Kelola akses login, profil pengurus, dan hubungan akun sesuai lingkup role."
    eyebrow="LX / ACCOUNT GOVERNANCE"
>
    <div class="lx-work-panel space-y-3 p-5" data-workspace-enter>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-xl font-semibold">Daftar akun</h2>
            {#if accountSearch || accountRole || statusFilter !== 'all'}
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onclick={() => {
                        accountSearch = '';

                        if (accountRole) {
                            router.get(base);
                        }

                        statusFilter = 'all';
                    }}>Reset filter</Button
                >
            {/if}
        </div>
        <div class="grid gap-3 sm:grid-cols-3">
            <label class="grid gap-1.5 text-sm sm:col-span-1">
                Cari pada halaman ini
                <Input
                    type="search"
                    bind:value={accountSearch}
                    placeholder="Username, nama atau role"
                    class="min-h-11"
                />
            </label>
            <label class="grid gap-1.5 text-sm">
                Filter role
                <select
                    value={accountRole ?? 'all'}
                    onchange={(event) => {
                        const role = event.currentTarget.value;
                        router.get(base, role === 'all' ? {} : { role });
                    }}
                    class="min-h-11 rounded-md border border-input bg-background px-3 text-sm"
                >
                    <option value="all">Semua role</option>
                    {#each roles as r (r)}
                        <option value={r}
                            >{r === 'management'
                                ? 'Akun pengurus'
                                : 'Akun anggota'}</option
                        >
                    {/each}
                </select>
            </label>
            <label class="grid gap-1.5 text-sm">
                Filter status
                <select
                    bind:value={statusFilter}
                    class="min-h-11 rounded-md border border-input bg-background px-3 text-sm"
                >
                    <option value="all">Semua status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
            </label>
        </div>
        <p class="text-sm text-muted-foreground" aria-live="polite">
            {matchingAccounts} dari {accounts.data.length} akun pada halaman ini.
        </p>
    </div>
    {#if accounts.data.length && matchingAccounts === 0}
        <p class="lx-work-panel p-5 text-sm text-muted-foreground">
            Tidak ada akun yang cocok dengan pencarian.
        </p>
    {/if}
    <details bind:open={createOpen} class="lx-work-panel p-5">
        <summary class="cursor-pointer font-semibold">Buat akun baru</summary>
        <p class="mt-2 text-sm text-muted-foreground">
            Isi data login hanya saat perlu menambahkan akun.
        </p>
        <Form
            action={base}
            method="post"
            resetOnSuccess
            onError={() => (createOpen = true)}
            class="mt-4 grid gap-4 sm:grid-cols-2"
        >
            {#snippet children({ errors, processing, recentlySuccessful })}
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
                                <option value={profile.id}>{profile.ign}</option
                                >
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
                        class="text-sm text-destructive"
                    >
                        {message}
                    </p>{/each}
                {#if recentlySuccessful}
                    <p role="status" class="text-sm">Akun berhasil dibuat.</p>
                {/if}
                <Button
                    type="submit"
                    disabled={processing}
                    class="justify-self-start"
                >
                    {processing ? 'Menyimpan…' : 'Buat akun'}
                </Button>
            {/snippet}
        </Form>
    </details>
    {#each accounts.data as account (account.id)}
        {#if matches(account, normalizedSearch)}
            <PersonRow
                title={account.username}
                subtitle={`${account.name} · ${account.role === 'management' ? 'Pengurus' : 'Anggota'} · ${account.is_active ? 'Aktif' : 'Nonaktif'}`}
            >
                <h3 class="mt-4 text-sm font-semibold">
                    Identitas dan akses login
                </h3>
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
                                >{#each roles as role (role)}<option
                                        value={role}>{role}</option
                                    >{/each}</select
                            ></label
                        >
                        <label class="grid gap-1"
                            >Status<select
                                name="is_active"
                                value={account.is_active ? '1' : '0'}
                                class="rounded border bg-background p-2"
                                ><option value="1">Aktif</option><option
                                    value="0">Nonaktif</option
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
                                    <option value="">Tanpa tautan profil</option
                                    >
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
                                class="text-sm text-destructive"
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
                <details class="mt-4 rounded-lg border border-border p-3">
                    <summary class="cursor-pointer font-semibold"
                        >Reset password</summary
                    >
                    <p class="mt-2 text-sm text-muted-foreground">
                        Gunakan hanya jika pengguna perlu kredensial baru.
                    </p>
                    <Form
                        action={`${base}/${account.id}`}
                        method="patch"
                        errorBag={`password-${account.id}`}
                        resetOnSuccess
                        class="mt-4 grid gap-3 sm:grid-cols-2"
                    >
                        {#snippet children({
                            errors,
                            processing,
                            recentlySuccessful,
                        })}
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
                </details>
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
                <details
                    class="mt-4 rounded-lg border border-destructive/40 p-3"
                >
                    <summary
                        class="cursor-pointer font-semibold text-destructive"
                        >Hapus akses login</summary
                    >
                    <p class="mt-2 text-sm text-muted-foreground">
                        Akun akan dihapus. Jika memiliki profil roster terkait,
                        profil tersebut dinonaktifkan. Gunakan status nonaktif
                        jika hanya ingin menghentikan akses sementara.
                    </p>
                    <Form
                        action={`${base}/${account.id}`}
                        method="delete"
                        class="mt-3"
                        onBefore={() =>
                            confirm(
                                `Hapus akun ${account.username}? Akses login dihapus dan profil roster terkait (jika ada) dinonaktifkan.`,
                            )}
                    >
                        {#snippet children({ processing })}<Button
                                type="submit"
                                variant="destructive"
                                size="sm"
                                disabled={processing}>Hapus akun</Button
                            >{/snippet}
                    </Form>
                </details>
            </PersonRow>{/if}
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
    {#if rosterOptions && ownerProfileAction}
        <h2 class="text-xl font-semibold">Profil pengurus resmi</h2>
        <PersonRow
            title={ownerProfile?.ign ?? 'Owner'}
            subtitle="Profil publik owner"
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
        </PersonRow>
        {#each unlinkedStaff as profile (profile.id)}
            <PersonRow title={profile.ign} subtitle="Pengurus tanpa akun">
                <div class="mt-4">
                    <RosterProfileForm
                        action={`/superadmin/official-staff/${profile.id}`}
                        {profile}
                        options={rosterOptions}
                        staff
                    />
                </div>
            </PersonRow>
        {/each}
    {/if}
</Workspace>
