<script module lang="ts">
    export type Placement = {
        division_id: number;
        team_id: number;
        slot: string;
        squad_code: string | null;
    };
    export type AccountFields = {
        name: string;
        username: string;
        email: string | null;
    };
    export type Profile = {
        id: number;
        ign: string;
        title: string | null;
        staff_division?: string | null;
        staff_display_order?: number | null;
        pathway: string;
        status: string;
        publish_consent: boolean;
        province: string | null;
        city: string | null;
        is_ladies: boolean;
        primary_role: string | null;
        secondary_roles: string[] | null;
        is_vehicle_user: boolean;
        vehicle_specialties: string[] | null;
        placements: Placement[];
        game_accounts: { account_uid: string }[];
        user?: AccountFields | null;
    };
    export type Options = {
        divisions: {
            id: number;
            name: string;
            slug: string;
            teams: {
                id: number;
                name: string;
                starters?: number;
                substitutes?: number;
            }[];
        }[];
        classes: string[];
        vehicles: string[];
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import PhotoEditor from '@/components/PhotoEditor.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    let {
        action,
        profile = null,
        options,
        staff = false,
        owner = false,
        placementFirst = false,
        delegated = false,
        accounts = [],
    }: {
        action: string;
        profile?: Profile | null;
        options: Options;
        staff?: boolean;
        owner?: boolean;
        placementFirst?: boolean;
        delegated?: boolean;
        accounts?: { id: number; username: string }[];
    } = $props();
    let vehicle = $derived(profile?.is_vehicle_user ?? false);
    let mode = $state('none');
    let busy = $state(false);
    let avatarFile = $state<File | null>(null);
    let errors = $state<Record<string, string>>({});
    let saved = $state(false);
    const select = 'rounded-md border bg-background px-2 py-2 text-sm';

    function submit(event: SubmitEvent) {
        event.preventDefault();
        const fields = new FormData(event.currentTarget as HTMLFormElement);
        const data = Object.fromEntries(fields);
        const placements = options.divisions.flatMap((d) => {
            const team = data[`team_${d.id}`];

            return team
                ? [
                      {
                          division_id: d.id,
                          team_id: Number(team),
                          slot: String(data[`slot_${d.id}`]),
                          squad_code: String(data[`squad_${d.id}`] ?? ''),
                      },
                  ]
                : [];
        });
        const account =
            !staff && (profile?.user || mode === 'new')
                ? {
                      name: String(data.name ?? ''),
                      username: String(data.username ?? ''),
                      email: String(data.email ?? ''),
                      ...(data.password
                          ? {
                                password: String(data.password),
                                password_confirmation: String(
                                    data.password_confirmation ?? '',
                                ),
                            }
                          : {}),
                  }
                : !staff && mode === 'attach'
                  ? { user_id: Number(data.user_id) }
                  : {};
        const avatar = avatarFile;
        const payload = {
            ...account,
            ign: String(data.ign),
            pathway: String(data.pathway),
            publish_consent: Number(data.publish_consent === 'on'),
            placements,
            ...(delegated
                ? {
                      consent_confirmed: Number(
                          data.consent_confirmed === 'on',
                      ),
                  }
                : {
                      status: String(data.status),
                      primary_role: String(data.primary_role ?? ''),
                      secondary_roles: fields
                          .getAll('secondary_roles')
                          .map(String),
                      is_vehicle_user: Number(vehicle),
                      vehicle_specialties: vehicle
                          ? fields.getAll('vehicle_specialties').map(String)
                          : [],
                      account_uid: String(data.account_uid ?? ''),
                      province: String(data.province ?? ''),
                      city: String(data.city ?? ''),
                      is_ladies: Number(data.is_ladies === 'on'),
                  }),
            ...(staff
                ? {
                      title: String(data.title ?? ''),
                      staff_division: String(data.staff_division ?? ''),
                      ...(!delegated
                          ? {
                                staff_display_order: String(
                                    data.staff_display_order ?? '',
                                ),
                            }
                          : {}),
                  }
                : {}),
            ...(avatar ? { avatar } : {}),
        };
        saved = false;
        errors = {};

        if (avatar) {
            const multipart = new FormData();

            for (const [key, value] of Object.entries(payload)) {
                if (Array.isArray(value)) {
                    multipart.set(key, JSON.stringify(value));
                } else {
                    multipart.set(
                        key,
                        value instanceof File ? value : String(value),
                    );
                }
            }

            if (profile && action.startsWith('/management/roster/')) {
                multipart.set('_method', 'PATCH');
            }

            router.post(action, multipart, requestOptions());
        } else if (staff || profile) {
            router.patch(action, payload, requestOptions());
        } else {
            router.post(action, payload, requestOptions());
        }
    }
    function requestOptions() {
        return {
            preserveScroll: true,
            onStart: () => {
                busy = true;
            },
            onFinish: () => {
                busy = false;
            },
            onError: (messages: Record<string, string>) => {
                errors = messages;
            },
            onSuccess: () => {
                avatarFile = null;
                saved = true;
            },
        };
    }
</script>

<form onsubmit={submit} class="grid gap-3 sm:grid-cols-2">
    {#if placementFirst}{@render placementFields()}{/if}
    <label class="grid gap-1 text-sm"
        >IGN<Input
            name="ign"
            value={profile?.ign ?? ''}
            maxlength={100}
            required
        /></label
    >
    {#if staff}<label class="grid gap-1 text-sm"
            >Jabatan<Input
                name="title"
                value={profile?.title ?? ''}
                maxlength={100}
            /></label
        >
        <label class="grid gap-1 text-sm"
            >Divisi organisasi<Input
                name="staff_division"
                value={profile?.staff_division ?? ''}
                maxlength={100}
            /></label
        >
        <label class="grid gap-1 text-sm"
            >Urutan tampil{delegated ? ' (Superadmin)' : ''}<Input
                type="number"
                name="staff_display_order"
                readonly={delegated}
                value={profile?.staff_display_order ?? ''}
                min={0}
                max={65535}
            /></label
        >
    {/if}
    <label class="grid gap-1 text-sm"
        >Jalur<select
            name="pathway"
            class={select}
            value={profile?.pathway ?? 'casual'}
            disabled={staff && !profile}
            ><option value="casual">Casual</option><option value="competitive"
                >Competitive</option
            >{#if !staff}<option value="trial">Trial</option>{/if}</select
        ></label
    >
    {#if !delegated}
        <label class="grid gap-1 text-sm"
            >Status<select
                name="status"
                disabled={owner}
                class={select}
                value={profile?.status ?? 'active'}
                ><option value="active">Aktif</option><option value="inactive"
                    >Nonaktif</option
                ></select
            ></label
        >
        <label class="grid gap-1 text-sm"
            >UID Delta Force<Input
                name="account_uid"
                value={profile?.game_accounts?.[0]?.account_uid ?? ''}
            /></label
        >
        <label class="grid gap-1 text-sm"
            >Provinsi<Input
                name="province"
                value={profile?.province ?? ''}
            /></label
        >
        <label class="grid gap-1 text-sm"
            >Kota<Input name="city" value={profile?.city ?? ''} /></label
        >
        <label class="grid gap-1 text-sm"
            >Class utama<select
                name="primary_role"
                class={select}
                value={profile?.primary_role ?? ''}
                ><option value="">Tidak dipilih</option
                >{#each options.classes as item (item)}<option value={item}
                        >{item}</option
                    >{/each}</select
            ></label
        >
    {/if}
    <div class="grid gap-1 text-sm sm:col-span-2">
        <p>Foto profil</p>
        <PhotoEditor disabled={busy} bind:file={avatarFile} />
    </div>
    {#if !delegated}
        <fieldset class="flex flex-wrap gap-3 border p-3 text-sm sm:col-span-2">
            <legend>Class sekunder</legend
            >{#each options.classes as item (item)}<label class="flex gap-2"
                    ><input
                        type="checkbox"
                        name="secondary_roles"
                        value={item}
                        checked={profile?.secondary_roles?.includes(item) ??
                            false}
                    />{item}</label
                >{/each}
        </fieldset>
        <label class="flex gap-2 text-sm"
            ><input type="checkbox" bind:checked={vehicle} />Spesialis kendaraan</label
        >
        {#if vehicle}<fieldset
                class="flex flex-wrap gap-3 border p-3 text-sm sm:col-span-2"
            >
                <legend>Kendaraan</legend
                >{#each options.vehicles as item (item)}<label
                        class="flex gap-2"
                        ><input
                            type="checkbox"
                            name="vehicle_specialties"
                            value={item}
                            checked={profile?.vehicle_specialties?.includes(
                                item,
                            ) ?? false}
                        />{item}</label
                    >{/each}
            </fieldset>{/if}
        <label class="flex gap-2 text-sm"
            ><input
                type="checkbox"
                name="is_ladies"
                checked={profile?.is_ladies ?? false}
            />Ladies (internal)</label
        >
    {/if}
    <label class="flex gap-2 text-sm sm:col-span-2"
        ><input
            type="checkbox"
            name="publish_consent"
            checked={profile?.publish_consent ?? false}
        />Ada persetujuan publikasi IGN dan foto</label
    >
    {#if delegated}
        <label class="flex gap-2 text-sm sm:col-span-2">
            <input type="checkbox" name="consent_confirmed" />
            Saya telah memperoleh persetujuan pemilik untuk IGN dan foto ini.
        </label>
    {/if}
    {#if !placementFirst}{@render placementFields()}{/if}
    {#if !staff && !profile?.user}<label
            class="grid gap-1 text-sm sm:col-span-2"
            >Akun login<select bind:value={mode} class={select}
                ><option value="none">Tanpa akun</option><option value="new"
                    >Buat akun user</option
                >{#if accounts.length}<option value="attach"
                        >Hubungkan akun user yang ada</option
                    >{/if}</select
            ></label
        >{/if}
    {#if !staff && mode === 'attach'}<label class="grid gap-1 text-sm"
            >Akun user<select class={select} name="user_id" required
                ><option value="">Pilih akun</option
                >{#each accounts as account (account.id)}<option
                        value={account.id}>{account.username}</option
                    >{/each}</select
            ></label
        >{/if}
    {#if !staff && (profile?.user || mode === 'new')}
        <label class="grid gap-1 text-sm"
            >Nama akun<Input
                name="name"
                value={profile?.user?.name ?? ''}
                required
            /></label
        >
        <label class="grid gap-1 text-sm"
            >Username<Input
                name="username"
                value={profile?.user?.username ?? ''}
                required
            /></label
        >
        <label class="grid gap-1 text-sm"
            >Email opsional<Input
                type="email"
                name="email"
                value={profile?.user?.email ?? ''}
            /></label
        >
        <label class="grid gap-1 text-sm"
            >Password{profile?.user ? ' baru (opsional)' : ''}<Input
                type="password"
                name="password"
                autocomplete="new-password"
                required={!profile?.user}
            /></label
        >
        <label class="grid gap-1 text-sm"
            >Konfirmasi password<Input
                type="password"
                name="password_confirmation"
                autocomplete="new-password"
                required={!profile?.user}
            /></label
        >
    {/if}
    {#each Object.entries(errors) as [field, message] (field)}<p
            role="alert"
            class="text-sm text-destructive sm:col-span-2"
        >
            {field}: {message}
        </p>{/each}
    {#if saved}<p role="status" class="text-sm sm:col-span-2">
            Profil tersimpan.
        </p>{/if}
    <Button type="submit" class="justify-self-start" disabled={busy}
        >{busy ? 'Menyimpan…' : 'Simpan profil'}</Button
    >
</form>

{#snippet placementFields()}
    {#each options.divisions as division (division.id)}
        {@const current = profile?.placements?.find(
            (placement) => placement.division_id === division.id,
        )}
        <fieldset
            class="grid gap-2 border p-3 text-sm sm:col-span-2 sm:grid-cols-3"
        >
            <legend>{division.name}</legend>
            <label class="grid gap-1"
                >Tim<select
                    class={select}
                    name={`team_${division.id}`}
                    value={current?.team_id ?? ''}
                    ><option value="">Tanpa tim</option
                    >{#each division.teams as team (team.id)}<option
                            value={team.id}
                            >{team.name}{team.starters !== undefined
                                ? ` · ${team.starters} starter + ${team.substitutes} cadangan`
                                : ''}</option
                        >{/each}</select
                ></label
            >
            <label class="grid gap-1"
                >Slot<select
                    class={select}
                    name={`slot_${division.id}`}
                    value={current?.slot ?? 'starter'}
                    ><option value="starter">Starter</option><option
                        value="substitute">Substitute</option
                    ></select
                ></label
            >
            {#if division.slug === 'warfare'}<label class="grid gap-1"
                    >Kode skuad<Input
                        name={`squad_${division.id}`}
                        value={current?.squad_code ?? ''}
                    /></label
                >{/if}
        </fieldset>
    {/each}
{/snippet}
