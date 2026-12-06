<script lang="ts">
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import RosterProfileForm from '@/components/RosterProfileForm.svelte';
    import type {
        Options,
        Profile,
    } from '@/components/RosterProfileForm.svelte';
    import { Input } from '@/components/ui/input';

    let { profiles, options }: { profiles: Profile[]; options: Options } =
        $props();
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
    backHref="/management"
    backLabel="Kembali ke ringkasan"
>
    <div class="grid gap-3 sm:grid-cols-2">
        <article class="lx-work-panel p-5" data-workspace-enter>
            <p class="text-sm text-muted-foreground">
                Profil dalam lingkup pengelolaan
            </p>
            <p class="mt-2 text-3xl font-semibold tabular-nums">
                {profiles.length}
            </p>
        </article>
        <article class="lx-work-panel p-5" data-workspace-enter>
            <p class="text-sm text-muted-foreground">Izin publikasi tercatat</p>
            <p class="mt-2 text-3xl font-semibold tabular-nums">
                {profiles.filter((profile) => profile.publish_consent).length}
            </p>
        </article>
    </div>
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
        <details
            class="lx-work-panel p-5"
            hidden={!matches(profile, normalizedSearch)}
        >
            <summary class="cursor-pointer font-semibold">
                <span class="inline-flex flex-wrap items-center gap-2">
                    <span>{profile.ign} · {profile.title ?? 'Pengurus'}</span>
                    <span
                        class="rounded-full border px-2 py-1 text-xs font-normal"
                        >{profile.publish_consent
                            ? 'Consent tercatat'
                            : 'Belum consent'}</span
                    >
                </span>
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
</Workspace>
