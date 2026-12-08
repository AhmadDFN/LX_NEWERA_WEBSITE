<script module lang="ts">
    import { edit } from '@/routes/profile';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Personal Profile',
                href: edit(),
            },
        ],
    };
</script>

<script lang="ts">
    import { Form, page } from '@inertiajs/svelte';
    import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
    import AppHead from '@/components/AppHead.svelte';
    import DeleteUser from '@/components/DeleteUser.svelte';
    import InputError from '@/components/InputError.svelte';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import PersonalRosterForm from '@/components/PersonalRosterForm.svelte';
    import type {
        PersonalOptions,
        PersonalProfile,
    } from '@/components/PersonalRosterForm.svelte';
    import TextLink from '@/components/TextLink.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { send } from '@/routes/verification';

    let {
        profile,
        rosterProfile,
        rosterOptions,
        canEditRoster,
        avatarUpload,
        canDeleteAccount,
    }: {
        profile: {
            name: string;
            username: string;
            email: string | null;
            email_verified_at: string | null;
            role: string;
            is_active: boolean;
        };
        rosterProfile: PersonalProfile | null;
        rosterOptions: PersonalOptions;
        canEditRoster: boolean;
        avatarUpload: boolean;
        canDeleteAccount: boolean;
    } = $props();
    let avatarFailed = $state(false);
    $effect(() => {
        void rosterProfile?.avatar_url;
        avatarFailed = false;
    });
</script>

<AppHead title="Personal Profile" />

<div class="min-w-0 space-y-5">
    <header
        class="relative isolate overflow-hidden rounded-2xl border border-cyan-500/20 bg-card p-5 sm:p-7"
    >
        <div
            class="pointer-events-none absolute inset-0 -z-10 bg-linear-to-br from-cyan-500/10 via-transparent to-yellow-500/10"
        ></div>
        <p class="text-xs font-semibold tracking-widest text-muted-foreground">
            LX // PERSONAL PROFILE
        </p>
        <div
            class="mt-5 flex flex-col items-start gap-5 sm:flex-row sm:items-center"
        >
            <div
                class="grid size-24 shrink-0 place-items-center overflow-hidden rounded-2xl border border-cyan-500/30 bg-muted"
            >
                {#if rosterProfile?.avatar_url && !avatarFailed}
                    <img
                        src={rosterProfile.avatar_url}
                        alt="Avatar profil sendiri"
                        class="size-full object-cover"
                        onerror={() => {
                            avatarFailed = true;
                        }}
                    />
                {:else}
                    <span class="text-3xl font-bold"
                        >{(rosterProfile?.ign || profile.name)
                            .slice(0, 2)
                            .toUpperCase()}</span
                    >
                {/if}
            </div>
            <div class="min-w-0 space-y-2">
                <h1 class="text-3xl font-bold break-words">
                    {rosterProfile?.ign ?? profile.name}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {rosterProfile?.title ??
                        (profile.role === 'user'
                            ? 'Member LX'
                            : profile.role)}{rosterProfile?.staff_division
                        ? ' · ' + rosterProfile.staff_division
                        : ''}
                </p>
                <div class="flex flex-wrap gap-2 text-xs">
                    <span class="rounded-full border px-3 py-1"
                        >{profile.role}</span
                    >
                    <span class="rounded-full border px-3 py-1"
                        >{profile.is_active
                            ? 'Akun aktif'
                            : 'Akun nonaktif'}</span
                    >
                    {#if rosterProfile}
                        <span class="rounded-full border px-3 py-1"
                            >{rosterProfile.pathway}</span
                        >
                        <span class="rounded-full border px-3 py-1"
                            >{rosterProfile.publish_consent
                                ? 'Profil publik'
                                : 'Profil privat'}</span
                        >
                    {/if}
                </div>
            </div>
        </div>
    </header>
    <section id="my-profile" class="rounded-xl border bg-card p-5 sm:p-6">
        <h2 class="text-lg font-semibold">My Profile</h2>
        <p class="mt-1 text-sm text-muted-foreground">
            Kelola informasi akun login. Username tetap administratif.
        </p>
        <Form
            {...ProfileController.update.form()}
            class="mt-5 space-y-5"
            options={{ preserveScroll: true }}
            resetOnSuccess={['current_password']}
            resetOnError={['current_password']}
        >
            {#snippet children({ errors, processing })}
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="name">Nama akun</Label>
                        <Input
                            id="name"
                            name="name"
                            value={profile.name}
                            required
                            autocomplete="name"
                        />
                        <InputError message={errors.name} />
                    </div>
                    <div class="grid gap-2">
                        <Label for="username">Username login</Label>
                        <Input
                            id="username"
                            value={profile.username}
                            readonly
                            autocomplete="username"
                        />
                    </div>
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="email">Email (opsional)</Label>
                        <Input
                            id="email"
                            type="email"
                            name="email"
                            value={profile.email ?? ''}
                            autocomplete="email"
                        />
                        <InputError message={errors.email} />
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label for="current_password">Password saat ini</Label>
                    <PasswordInput
                        id="current_password"
                        name="current_password"
                        autocomplete="current-password"
                        placeholder="Wajib saat mengubah email"
                    />
                    <p class="text-sm text-muted-foreground">
                        Perubahan email memerlukan password. Sesi lain akan
                        dikeluarkan setelah perubahan.
                    </p>
                    <InputError message={errors.current_password} />
                </div>
                {#if Boolean(page.props.mustVerifyEmail) && !profile.email_verified_at}
                    <p class="text-sm text-muted-foreground">
                        Email belum terverifikasi. <TextLink
                            href={send()}
                            as="button"
                            method="post">Kirim ulang verifikasi.</TextLink
                        >
                    </p>
                    {#if page.props.status === 'verification-link-sent'}
                        <p role="status" class="text-sm text-muted-foreground">
                            Link verifikasi sudah dikirim.
                        </p>
                    {/if}
                {/if}
                <Button
                    type="submit"
                    disabled={processing}
                    data-test="update-profile-button">Simpan akun</Button
                >
            {/snippet}
        </Form>
    </section>
    {#if rosterProfile}
        <section id="my-division" class="rounded-xl border bg-card p-5 sm:p-6">
            <h2 class="text-lg font-semibold">My Division</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Penempatan roster ditentukan pengurus.
            </p>
            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-muted-foreground">Jalur</dt>
                    <dd class="font-medium capitalize">
                        {rosterProfile.pathway}
                    </dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Status roster</dt>
                    <dd class="font-medium">
                        {rosterProfile.status === 'active'
                            ? 'Aktif'
                            : 'Nonaktif'}
                    </dd>
                </div>
            </dl>
            {#each rosterProfile.placements as placement (placement.division)}
                <div class="mt-3 rounded-lg border p-3 text-sm">
                    <p class="font-semibold">
                        {placement.division} · {placement.team}
                    </p>
                    <p class="mt-1 text-muted-foreground capitalize">
                        {placement.slot}{placement.squad_code
                            ? ' · Squad ' + placement.squad_code
                            : ''}
                    </p>
                </div>
            {:else}
                <p class="mt-4 text-sm text-muted-foreground">
                    Belum ada penempatan tim.
                </p>
            {/each}
        </section>
        {#if canEditRoster}
            <PersonalRosterForm
                profile={rosterProfile}
                options={rosterOptions}
                {avatarUpload}
            />
        {:else}
            <p class="rounded-xl border p-5 text-sm text-muted-foreground">
                Keluar dari View As untuk mengedit profil roster milik sendiri.
            </p>
        {/if}
    {:else}
        <section class="rounded-xl border bg-card p-5">
            <h2 class="font-semibold">Profil roster belum terhubung</h2>
            <p class="mt-2 text-sm text-muted-foreground">
                Hubungi Management atau Superadmin untuk menghubungkan profil
                resmi. Tidak ada profil baru yang dibuat otomatis.
            </p>
        </section>
    {/if}
    {#if canDeleteAccount}
        <DeleteUser />
    {/if}
</div>
