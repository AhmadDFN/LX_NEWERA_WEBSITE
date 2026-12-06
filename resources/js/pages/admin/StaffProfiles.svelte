<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import RosterProfileForm from '@/components/RosterProfileForm.svelte';
    import type {
        Options,
        Profile,
    } from '@/components/RosterProfileForm.svelte';

    let { profiles, options }: { profiles: Profile[]; options: Options } =
        $props();
</script>

<main class="mx-auto w-full max-w-4xl space-y-6 p-5 sm:p-8">
    <Link href="/management" class="underline">Kembali ke ringkasan</Link>
    <h1 class="text-2xl font-bold">Pengurus LX</h1>
    <p class="text-sm text-muted-foreground">
        Kelola profil organisasi dan penempatan pengurus. Hak akses, status akun,
        dan profil owner tetap dikelola Superadmin.
    </p>
    {#each profiles as profile (profile.id)}
        <details class="rounded-lg border p-4">
            <summary class="cursor-pointer font-semibold">
                {profile.ign} · {profile.title ?? 'Pengurus'}
            </summary>
            <div class="mt-4">
                <RosterProfileForm
                    action={`/management/staff/${profile.id}`}
                    {profile}
                    {options}
                    staff
                    delegated
                />
            </div>
        </details>
    {:else}
        <p>Belum ada profil pengurus yang dapat dikelola.</p>
    {/each}
</main>
