<script module lang="ts">
    export type PersonalProfile = {
        ign: string;
        title: string | null;
        staff_division: string | null;
        status: string;
        pathway: string;
        publish_consent: boolean;
        province: string | null;
        city: string | null;
        primary_role: string | null;
        secondary_roles: string[] | null;
        is_vehicle_user: boolean;
        vehicle_specialties: string[] | null;
        uid: string | null;
        avatar_url: string | null;
        placements: {
            division: string;
            team: string;
            slot: string;
            squad_code: string | null;
        }[];
    };
    export type PersonalOptions = { classes: string[]; vehicles: string[] };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';

    let {
        profile,
        options,
        avatarUpload,
    }: {
        profile: PersonalProfile;
        options: PersonalOptions;
        avatarUpload: boolean;
    } = $props();
    let vehicle = $derived(Boolean(profile.is_vehicle_user));
    let busy = $state(false);
    let saved = $state(false);
    let errors = $state<Record<string, string>>({});
    const select = 'w-full rounded-md border bg-background px-3 py-2 text-sm';

    function submit(event: SubmitEvent) {
        event.preventDefault();
        const form = event.currentTarget as HTMLFormElement;
        const fields = new FormData(form);
        fields.set(
            'secondary_roles',
            JSON.stringify(fields.getAll('secondary_roles')),
        );
        fields.set(
            'vehicle_specialties',
            JSON.stringify(vehicle ? fields.getAll('vehicle_specialties') : []),
        );
        fields.set('is_vehicle_user', vehicle ? '1' : '0');
        fields.set(
            'publish_consent',
            fields.has('publish_consent') ? '1' : '0',
        );
        fields.set(
            'consent_confirmed',
            fields.has('consent_confirmed') ? '1' : '0',
        );
        const avatar = fields.get('avatar');

        if (!(avatar instanceof File) || avatar.size === 0) {
            fields.delete('avatar');
        }

        saved = false;
        errors = {};
        router.post('/settings/roster-profile', fields, {
            preserveScroll: true,
            onStart: () => {
                busy = true;
            },
            onFinish: () => {
                busy = false;
            },
            onError: (messages) => {
                errors = messages;
            },
            onSuccess: () => {
                const confirm = form.querySelector<HTMLInputElement>(
                    '[name="consent_confirmed"]',
                );
                const upload =
                    form.querySelector<HTMLInputElement>('[name="avatar"]');

                if (confirm) {
                    confirm.checked = false;
                }

                if (upload) {
                    upload.value = '';
                }

                saved = true;
            },
        });
    }
</script>

<form onsubmit={submit} class="space-y-5">
    <section id="game-profile" class="rounded-xl border bg-card p-5 sm:p-6">
        <h2 class="text-lg font-semibold">Game Profile</h2>
        <p class="mt-1 text-sm text-muted-foreground">
            Identitas Delta Force dan spesialisasi bermain.
        </p>
        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <label class="grid gap-2 text-sm"
                >IGN<Input
                    name="ign"
                    value={profile.ign}
                    required
                    maxlength={100}
                /></label
            >
            <label class="grid gap-2 text-sm"
                >UID Delta Force<Input
                    value={profile.uid ?? 'Belum terdaftar'}
                    readonly
                /></label
            >
            <label class="grid gap-2 text-sm"
                >Provinsi<Input
                    name="province"
                    value={profile.province ?? ''}
                    maxlength={100}
                /></label
            >
            <label class="grid gap-2 text-sm"
                >Kota<Input
                    name="city"
                    value={profile.city ?? ''}
                    maxlength={100}
                /></label
            >
            <label class="grid gap-2 text-sm"
                >Class utama<select
                    name="primary_role"
                    class={select}
                    value={profile.primary_role ?? ''}
                    ><option value="">Belum dipilih</option
                    >{#each options.classes as item (item)}<option value={item}
                            >{item}</option
                        >{/each}</select
                ></label
            >
            <label class="grid gap-2 text-sm"
                >Foto profil<Input
                    type="file"
                    name="avatar"
                    accept="image/jpeg,image/png,image/webp"
                    disabled={!avatarUpload}
                />
                <span class="text-xs text-muted-foreground"
                    >{avatarUpload
                        ? 'JPEG, PNG, WebP hingga 4 MB.'
                        : 'Unggah avatar sedang dinonaktifkan.'}</span
                ></label
            >
        </div>
        <fieldset
            class="mt-5 flex flex-wrap gap-4 rounded-lg border p-3 text-sm"
        >
            <legend>Class sekunder</legend>
            {#each options.classes as item (item)}
                <label class="flex items-center gap-2"
                    ><input
                        type="checkbox"
                        name="secondary_roles"
                        value={item}
                        checked={profile.secondary_roles?.includes(item) ??
                            false}
                    />{item}</label
                >
            {/each}
        </fieldset>
        <label class="mt-5 flex items-center gap-2 text-sm"
            ><input type="checkbox" bind:checked={vehicle} />Spesialis kendaraan</label
        >
        {#if vehicle}
            <fieldset
                class="mt-3 flex flex-wrap gap-4 rounded-lg border p-3 text-sm"
            >
                <legend>Jenis kendaraan</legend>
                {#each options.vehicles as item (item)}
                    <label class="flex items-center gap-2"
                        ><input
                            type="checkbox"
                            name="vehicle_specialties"
                            value={item}
                            checked={profile.vehicle_specialties?.includes(
                                item,
                            ) ?? false}
                        />{item}</label
                    >
                {/each}
            </fieldset>
        {/if}
    </section>
    <section id="privacy" class="rounded-xl border bg-card p-5 sm:p-6">
        <h2 class="text-lg font-semibold">Privacy</h2>
        <p class="mt-1 text-sm text-muted-foreground">
            UID, lokasi, class, dan detail internal tidak ditampilkan kepada
            publik.
        </p>
        <label class="mt-4 flex items-start gap-3 text-sm"
            ><input
                type="checkbox"
                name="publish_consent"
                checked={profile.publish_consent}
            />Saya mengizinkan IGN dan foto saya tampil di portal publik LX.</label
        >
        <label class="mt-4 flex items-start gap-3 text-sm"
            ><input type="checkbox" name="consent_confirmed" />Saya
            mengonfirmasi persetujuan untuk IGN dan foto terbaru jika publikasi
            diaktifkan atau diperbarui.</label
        >
    </section>
    {#each Object.entries(errors) as [field, message] (field)}
        <p role="alert" class="text-sm text-destructive">{field}: {message}</p>
    {/each}
    {#if saved}<p role="status" class="text-sm text-muted-foreground">
            Profil roster tersimpan.
        </p>{/if}
    <Button type="submit" disabled={busy}
        >{busy ? 'Menyimpan...' : 'Simpan profil roster'}</Button
    >
</form>
