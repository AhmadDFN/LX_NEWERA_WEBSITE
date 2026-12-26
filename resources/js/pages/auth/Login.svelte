<script module lang="ts">
    export const layout = {
        title: 'Masuk ke Luxury Elite',
        description: 'Masuk dengan username atau email akun LX.',
    };
</script>

<script lang="ts">
    import { Form } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import InputError from '@/components/InputError.svelte';
    import PasskeyVerify from '@/components/PasskeyVerify.svelte';
    import PasswordInput from '@/components/PasswordInput.svelte';
    import TextLink from '@/components/TextLink.svelte';
    import { Button } from '@/components/ui/button';
    import { Checkbox } from '@/components/ui/checkbox';
    import { Input } from '@/components/ui/input';
    import { Label } from '@/components/ui/label';
    import { Spinner } from '@/components/ui/spinner';
    import { store } from '@/routes/login';
    import { request } from '@/routes/password';

    let {
        status = '',
        canResetPassword,
    }: {
        status?: string;
        canResetPassword: boolean;
    } = $props();
</script>

<AppHead title="Log in" />

{#if status}
    <div class="mb-4 text-center text-sm font-medium text-green-600">
        {status}
    </div>
{/if}

<p class="mb-4 text-sm leading-relaxed text-muted-foreground">
    <strong class="text-foreground">Management dan Superadmin:</strong>
    masuk dengan kata sandi dan kode 2FA. Passkey saja tidak cukup untuk akses pengurus.
    Jika belum siap, verifikasi email di Profil lalu aktifkan 2FA di Keamanan.
</p>

<PasskeyVerify
    label="Masuk dengan passkey"
    loadingLabel="Memverifikasi passkey…"
    separator="Atau gunakan username atau email"
/>

<Form
    {...store.form()}
    resetOnSuccess={['password']}
    class="flex flex-col gap-6"
>
    {#snippet children({ errors, processing })}
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="login">Username or Email</Label>
                <Input
                    id="login"
                    type="text"
                    name="login"
                    required
                    autocomplete="username"
                    placeholder="Username or Email"
                />
                <InputError message={errors.login} />
            </div>

            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <Label for="password">Password</Label>
                    {#if canResetPassword}
                        <TextLink href={request()} class="text-sm">
                            Forgot your password?
                        </TextLink>
                    {/if}
                </div>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="Password"
                />
                <InputError message={errors.password} />
            </div>

            <div class="flex items-center justify-between">
                <Label for="remember" class="flex items-center space-x-3">
                    <Checkbox id="remember" name="remember" />
                    <span>Remember me</span>
                </Label>
            </div>

            <Button
                type="submit"
                class="mt-4 min-h-11 w-full bg-lx-cyan text-slate-950 hover:bg-cyan-300"
                disabled={processing}
                data-test="login-button"
            >
                {#if processing}<Spinner />{/if}
                Log in
            </Button>
        </div>
    {/snippet}
</Form>
