<script lang="ts">
    import { page } from '@inertiajs/svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import PersonRow from '@/components/roster/PersonRow.svelte';
    import RosterProfileForm from '@/components/RosterProfileForm.svelte';
    import type {
        Options,
        Profile,
    } from '@/components/RosterProfileForm.svelte';
    import { Input } from '@/components/ui/input';

    let { profiles, options }: { profiles: Profile[]; options: Options } =
        $props();
    const selectedId = $derived(
        Number(
            new URL(page.url, 'https://lx.invalid').searchParams.get('profile'),
        ),
    );
    let search = $state('');
    const normalizedSearch = $derived(search.trim().toLowerCase());
    const matches = (profile: Profile, term: string) =>
        [profile.ign, profile.title ?? '', profile.staff_division ?? ''].some(
            (value) => value.toLowerCase().includes(term),
        );
    const matchingProfiles = $derived(
        profiles.filter((profile) => matches(profile, normalizedSearch)).length,
    );
</script>

<Workspace
    title="Pengurus LX"
    description="Kelola profil organisasi dan penempatan pengurus. Hak akses, status akun, dan profil owner tetap dikelola Superadmin."
    eyebrow="LX / STAFF OPERATIONS"
>
    <div class="lx-work-panel space-y-3 p-5">
        <label class="grid gap-2 text-sm">
            Cari pengurus
            <Input
                type="search"
                bind:value={search}
                placeholder="IGN, jabatan atau divisi organisasi"
            />
        </label>
        <p class="text-sm text-muted-foreground" aria-live="polite">
            {matchingProfiles} dari {profiles.length} profil.
        </p>
    </div>
    {#if profiles.length && matchingProfiles === 0}
        <p class="lx-work-panel p-5 text-sm text-muted-foreground">
            Tidak ada pengurus yang cocok dengan pencarian.
        </p>
    {/if}
    {#each profiles as profile (profile.id)}
        {#if matches(profile, normalizedSearch)}
            <PersonRow
                title={profile.ign}
                subtitle={profile.title ?? 'Pengurus'}
                initial={profile.id === selectedId}
            >
                <div class="mt-4">
                    <RosterProfileForm
                        action={`/management/staff/${profile.id}`}
                        {profile}
                        {options}
                        staff
                        delegated
                    />
                </div>
            </PersonRow>{/if}
    {:else}
        <p>Belum ada profil pengurus yang dapat dikelola.</p>
    {/each}
</Workspace>
