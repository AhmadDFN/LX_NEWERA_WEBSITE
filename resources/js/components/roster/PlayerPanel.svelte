<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import Drawer from '@/components/nexus/Drawer.svelte';
    import PhotoEditor from '@/components/PhotoEditor.svelte';
    import type { Profile } from '@/components/RosterProfileForm.svelte';
    import { divisionTone, pathwayTones, quotaLabel } from './roster';
    import type { Capacities, Division } from './roster';

    let {
        playerId,
        base,
        divisions,
        capacities,
        classes,
        vehicles,
        avatarUrl = null,
        onclose,
        saved,
    }: {
        /** null opens an empty form for a new player. */
        playerId: number | null;
        base: string;
        divisions: Division[];
        capacities: Capacities;
        classes: string[];
        vehicles: string[];
        avatarUrl?: string | null;
        onclose: () => void;
        saved: (message: string) => void;
    } = $props();

    type Section = 'placement' | 'identity' | 'publication' | 'account';
    const sections: [Section, string][] = [
        ['placement', 'Penempatan'],
        ['identity', 'Identitas'],
        ['publication', 'Publikasi'],
        ['account', 'Akun'],
    ];
    const owners: Record<string, Section> = {
        placements: 'placement',
        publish_consent: 'publication',
        user_id: 'account',
        name: 'account',
        username: 'account',
        email: 'account',
        password: 'account',
    };
    const uid = $props.id();
    let section = $state<Section>('placement');
    let profile = $state<Profile | null>(null);
    let accounts = $state<{ id: number; username: string }[]>([]);
    let ready = $state(false);
    let failed = $state(false);
    let busy = $state(false);
    let dirty = $state(false);
    // Only touched divisions are sent, so an open panel never undoes another admin's move.
    let moved = $state<number[]>([]);
    let vehicle = $state(false);
    let mode = $state('none');
    let avatar = $state<File | null>(null);
    let errors = $state<Record<string, string>>({});
    let teams = $state<Record<number, string>>({});

    const sectionOf = (key: string) =>
        owners[key.split('.')[0]] ?? ('identity' as Section);
    const problems = $derived(
        Object.entries(errors).filter(([key]) => sectionOf(key) === section),
    );

    onMount(load);

    function load() {
        failed = false;
        router.reload({
            only: playerId ? ['player', 'accounts'] : ['accounts'],
            data: playerId ? { player: playerId } : {},
            preserveUrl: true,
            onSuccess: ({ props }) => {
                profile = (props.player as Profile | undefined) ?? null;
                accounts = props.accounts as typeof accounts;
                vehicle = profile?.is_vehicle_user ?? false;
                teams = Object.fromEntries(
                    divisions.map(({ id }) => [
                        id,
                        String(current(id)?.team_id ?? ''),
                    ]),
                );
                section = playerId ? 'placement' : 'identity';
                ready = true;
            },
            onError: () => (failed = true),
            onHttpException: () => {
                failed = true;

                return false;
            },
            onNetworkError: () => {
                failed = true;

                return false;
            },
        });
    }
    const current = (division: number) =>
        profile?.placements?.find((item) => item.division_id === division);

    function submit(event: SubmitEvent & { currentTarget: HTMLFormElement }) {
        event.preventDefault();

        if (busy) {
            return;
        }

        const fields = new FormData(event.currentTarget);
        const text = (key: string) => String(fields.get(key) ?? '');
        const account =
            profile?.user || mode === 'new'
                ? {
                      name: text('name'),
                      username: text('username'),
                      email: text('email'),
                      ...(text('password')
                          ? {
                                password: text('password'),
                                password_confirmation: text(
                                    'password_confirmation',
                                ),
                            }
                          : {}),
                  }
                : mode === 'attach'
                  ? { user_id: Number(text('user_id')) }
                  : {};
        const payload = {
            ...account,
            ign: text('ign'),
            pathway: text('pathway'),
            status: text('status'),
            publish_consent: Number(fields.has('publish_consent')),
            primary_role: text('primary_role'),
            secondary_roles: fields.getAll('secondary_roles').map(String),
            is_vehicle_user: Number(vehicle),
            vehicle_specialties: vehicle
                ? fields.getAll('vehicle_specialties').map(String)
                : [],
            account_uid: text('account_uid'),
            province: text('province'),
            city: text('city'),
            is_ladies: Number(fields.has('is_ladies')),
            ...(moved.length
                ? {
                      placement_divisions: moved,
                      placements: divisions
                          .filter(({ id }) => moved.includes(id) && teams[id])
                          .map(({ id }) => ({
                              division_id: id,
                              team_id: Number(teams[id]),
                              slot: text(`slot_${id}`),
                              squad_code: text(`squad_${id}`),
                          })),
                  }
                : {}),
            ...(avatar ? { avatar } : {}),
        };
        const options = {
            preserveScroll: true,
            preserveState: true,
            onStart: () => {
                busy = true;
                errors = {};
            },
            onFinish: () => (busy = false),
            onError: (messages: Record<string, string>) => {
                errors = messages;
                section = sectionOf(Object.keys(messages)[0]);
            },
            onSuccess: () => {
                dirty = false;
                saved(`${payload.ign} tersimpan.`);
            },
        };
        const action = profile ? `${base}/${profile.id}` : base;

        if (avatar) {
            const body = new FormData();

            for (const [key, value] of Object.entries(payload)) {
                body.set(
                    key,
                    value instanceof File
                        ? value
                        : Array.isArray(value)
                          ? JSON.stringify(value)
                          : String(value),
                );
            }

            if (profile) {
                body.set('_method', 'PATCH');
            }

            router.post(action, body, options);
        } else if (profile) {
            router.patch(action, payload, options);
        } else {
            router.post(action, payload, options);
        }
    }

    function remove() {
        if (
            !profile ||
            busy ||
            !window.confirm(
                `Hapus ${profile.ign} secara permanen? Profil, penempatan, avatar, dan akun login yang terhubung akan ikut terhapus. Tindakan ini tidak dapat dibatalkan.`,
            )
        ) {
            return;
        }

        const { ign } = profile;
        router.delete(`${base}/${profile.id}`, {
            preserveScroll: true,
            preserveState: true,
            onStart: () => (busy = true),
            onFinish: () => (busy = false),
            onError: (messages) => (errors = messages),
            onSuccess: () => {
                dirty = false;
                saved(`${ign} dihapus.`);
            },
        });
    }
</script>

{#snippet field(
    label: string,
    name: string,
    value: string | null | undefined,
    type = 'text',
    autocomplete: 'off' | 'new-password' = 'off',
)}
    <label class="grid gap-1 text-xs"
        ><span class="text-[var(--nexus-text-muted)]">{label}</span><input
            class="nx-field"
            {name}
            {type}
            {autocomplete}
            value={value ?? ''}
            maxlength={type === 'password' ? 255 : 100}
            aria-invalid={errors[name] ? 'true' : undefined}
        /></label
    >
{/snippet}
{#snippet choice(
    label: string,
    name: string,
    value: string,
    options: [string, string][],
)}
    <label class="grid gap-1 text-xs"
        ><span class="text-[var(--nexus-text-muted)]">{label}</span><select
            class="nx-field"
            {name}
            {value}
            >{#each options as [key, text] (key)}<option value={key}
                    >{text}</option
                >{/each}</select
        ></label
    >
{/snippet}
{#snippet check(label: string, name: string, checked: boolean, value = 'on')}
    <label class="flex min-h-11 items-center gap-2.5 text-sm md:min-h-7"
        ><input
            type="checkbox"
            class="size-4 shrink-0 accent-[#22d3ee]"
            {name}
            {value}
            {checked}
        />{label}</label
    >
{/snippet}

<Drawer
    title={profile?.ign ?? (playerId ? 'Memuat pemain…' : 'Pemain baru')}
    dirty={dirty || avatar !== null}
    {onclose}
>
    {#snippet header()}
        {#if profile}<div class="mb-1.5 flex flex-wrap gap-1.5">
                <span class="nx-chip" data-tone={pathwayTones[profile.pathway]}
                    >{profile.pathway}</span
                ><span
                    class="nx-chip"
                    data-tone={profile.status === 'active' ? 'emerald' : 'red'}
                    >{profile.status === 'active' ? 'Aktif' : 'Nonaktif'}</span
                >
            </div>{/if}
    {/snippet}
    {#if failed}
        <div role="alert" class="nx-raised space-y-3 p-4 text-sm">
            <p>Data pemain tidak dapat dimuat.</p>
            <button type="button" class="nx-btn" onclick={load}
                >Coba lagi</button
            >
        </div>
    {:else if !ready}
        <p role="status" class="text-sm text-[var(--nexus-text-muted)]">
            Memuat…
        </p>
    {:else}
        <div role="group" aria-label="Bagian profil" class="lx-module-tabs">
            {#each sections as [key, label] (key)}
                <button
                    type="button"
                    class="lx-module-tab"
                    aria-pressed={section === key}
                    onclick={() => (section = key)}
                    >{label}{#if Object.keys(errors).some((error) => sectionOf(error) === key)}<span
                            class="nx-tone ml-1.5"
                            data-tone="amber"
                            >●<span class="sr-only">
                                perlu diperbaiki</span
                            ></span
                        >{/if}</button
                >
            {/each}
        </div>
        {#if problems.length}<div
                role="alert"
                class="nx-raised space-y-1 border-[var(--nexus-red)] p-3 text-sm text-[var(--nexus-red)]"
            >
                {#each problems as [key, message] (key)}<p>{message}</p>{/each}
            </div>{/if}
        <!-- The server validates: a required field in a hidden section would block the browser silently. -->
        <form
            id={uid}
            novalidate
            onsubmit={submit}
            oninput={() => (dirty = true)}
        >
            <fieldset
                disabled={busy}
                hidden={section !== 'placement'}
                class="space-y-3"
            >
                <legend class="sr-only">Penempatan</legend>
                <p class="text-xs text-[var(--nexus-text-muted)]">
                    Satu pemain boleh berada di beberapa divisi, tetapi satu tim
                    per divisi.
                </p>
                {#each divisions as division (division.id)}
                    {@const placed = current(division.id)}
                    <div
                        class="nx-raised space-y-3 p-3.5"
                        oninput={() => {
                            if (!moved.includes(division.id)) {
                                moved = [...moved, division.id];
                            }
                        }}
                    >
                        <p
                            class="nx-data nx-tone font-bold uppercase"
                            data-tone={divisionTone(division.slug)}
                        >
                            {division.slug} ({quotaLabel(
                                capacities,
                                division.slug,
                            )})
                        </p>
                        <div
                            class="grid grid-cols-2 gap-2.5 {division.slug ===
                            'warfare'
                                ? 'sm:grid-cols-3'
                                : ''}"
                        >
                            <label class="grid min-w-0 gap-1 text-xs"
                                ><span class="text-[var(--nexus-text-muted)]"
                                    >Tim <span class="sr-only"
                                        >{division.name}</span
                                    ></span
                                ><select
                                    class="nx-field"
                                    bind:value={teams[division.id]}
                                    ><option value="">Tanpa tim</option
                                    >{#each division.teams as team (team.id)}<option
                                            value={String(team.id)}
                                            >{team.name}</option
                                        >{/each}</select
                                ></label
                            >
                            <label class="grid min-w-0 gap-1 text-xs"
                                ><span class="text-[var(--nexus-text-muted)]"
                                    >Slot <span class="sr-only"
                                        >{division.name}</span
                                    ></span
                                ><select
                                    class="nx-field"
                                    name={`slot_${division.id}`}
                                    value={placed?.slot ?? 'starter'}
                                    disabled={!teams[division.id]}
                                    ><option value="starter">Starter</option
                                    ><option value="substitute">Cadangan</option
                                    ></select
                                ></label
                            >
                            {#if division.slug === 'warfare'}<label
                                    class="grid min-w-0 gap-1 text-xs"
                                    ><span
                                        class="text-[var(--nexus-text-muted)]"
                                        >Kode skuad</span
                                    ><input
                                        class="nx-field"
                                        name={`squad_${division.id}`}
                                        maxlength="32"
                                        value={placed?.squad_code ?? ''}
                                        disabled={!teams[division.id]}
                                    /></label
                                >{/if}
                        </div>
                        {#each division.teams.filter((team) => String(team.id) === teams[division.id]) as team (team.id)}
                            <p
                                class="nx-data text-[11px] text-[var(--nexus-text-muted)]"
                            >
                                {team.name}: {team.starters}/{capacities[
                                    division.slug
                                ]?.starter} starter · {team.substitutes}/{capacities[
                                    division.slug
                                ]?.substitute} cadangan
                            </p>
                        {/each}
                    </div>
                {/each}
            </fieldset>
            <fieldset
                disabled={busy}
                hidden={section !== 'identity'}
                class="space-y-4"
            >
                <legend class="sr-only">Identitas</legend>
                <PhotoEditor
                    disabled={busy}
                    currentUrl={avatarUrl}
                    bind:file={avatar}
                />
                <div class="grid grid-cols-2 gap-3">
                    {@render field('IGN', 'ign', profile?.ign)}
                    {@render field(
                        'UID Delta Force',
                        'account_uid',
                        profile?.game_accounts?.[0]?.account_uid,
                    )}
                    {@render choice(
                        'Jalur',
                        'pathway',
                        profile?.pathway ?? 'casual',
                        [
                            ['competitive', 'Competitive'],
                            ['trial', 'Trial'],
                            ['casual', 'Casual'],
                        ],
                    )}
                    {@render choice(
                        'Status',
                        'status',
                        profile?.status ?? 'active',
                        [
                            ['active', 'Aktif'],
                            ['inactive', 'Nonaktif'],
                        ],
                    )}
                    {@render field('Provinsi', 'province', profile?.province)}
                    {@render field('Kota', 'city', profile?.city)}
                    {@render choice(
                        'Class utama',
                        'primary_role',
                        profile?.primary_role ?? '',
                        [
                            ['', 'Tidak dipilih'],
                            ...classes.map((item): [string, string] => [
                                item,
                                item,
                            ]),
                        ],
                    )}
                </div>
                <div role="group" aria-label="Class sekunder">
                    <p class="nx-label mb-1">Class sekunder</p>
                    <div class="flex flex-wrap gap-x-4">
                        {#each classes as item (item)}{@render check(
                                item,
                                'secondary_roles',
                                profile?.secondary_roles?.includes(item) ??
                                    false,
                                item,
                            )}{/each}
                    </div>
                </div>
                <div>
                    <label
                        class="flex min-h-11 items-center gap-2.5 text-sm md:min-h-7"
                        ><input
                            type="checkbox"
                            class="size-4 shrink-0 accent-[#22d3ee]"
                            bind:checked={vehicle}
                        />Spesialis kendaraan</label
                    >
                    {#if vehicle}<div
                            role="group"
                            aria-label="Kendaraan"
                            class="nx-raised mt-1 flex flex-wrap gap-x-4 p-3"
                        >
                            {#each vehicles as item (item)}{@render check(
                                    item,
                                    'vehicle_specialties',
                                    profile?.vehicle_specialties?.includes(
                                        item,
                                    ) ?? false,
                                    item,
                                )}{/each}
                        </div>{/if}
                    {@render check(
                        'Ladies (penanda internal)',
                        'is_ladies',
                        profile?.is_ladies ?? false,
                    )}
                </div>
            </fieldset>
            <fieldset
                disabled={busy}
                hidden={section !== 'publication'}
                class="space-y-3"
            >
                <legend class="sr-only">Publikasi</legend>
                {@render check(
                    'Ada persetujuan publikasi IGN dan foto',
                    'publish_consent',
                    profile?.publish_consent ?? false,
                )}
                <div class="nx-raised space-y-1.5 p-3.5 text-xs">
                    <p class="text-sm font-bold">
                        Yang terlihat di website publik
                    </p>
                    <p>IGN, foto, dan divisi, selama pemain berstatus aktif.</p>
                    <p class="text-[var(--nexus-text-muted)]">
                        UID, domisili, class, kendaraan, jalur, dan penanda
                        Ladies tidak pernah tampil.
                    </p>
                </div>
            </fieldset>
            <fieldset
                disabled={busy}
                hidden={section !== 'account'}
                class="space-y-3"
            >
                <legend class="sr-only">Akun</legend>
                {#if !profile?.user}
                    <label class="grid gap-1 text-xs"
                        ><span class="text-[var(--nexus-text-muted)]"
                            >Akun login</span
                        ><select class="nx-field" bind:value={mode}
                            ><option value="none">Tanpa akun</option><option
                                value="new">Buat akun user</option
                            >{#if accounts.length}<option value="attach"
                                    >Hubungkan akun user yang ada</option
                                >{/if}</select
                        ></label
                    >
                    {#if mode === 'attach'}{@render choice(
                            'Akun user',
                            'user_id',
                            '',
                            [
                                ['', 'Pilih akun'],
                                ...accounts.map((item): [string, string] => [
                                    String(item.id),
                                    item.username,
                                ]),
                            ],
                        )}{/if}
                {/if}
                {#if profile?.user || mode === 'new'}
                    <div class="grid grid-cols-2 gap-3">
                        {@render field(
                            'Nama akun',
                            'name',
                            profile?.user?.name,
                        )}
                        {@render field(
                            'Username',
                            'username',
                            profile?.user?.username,
                        )}
                    </div>
                    {@render field(
                        'Email (opsional)',
                        'email',
                        profile?.user?.email,
                        'email',
                    )}
                    <div class="grid grid-cols-2 gap-3">
                        {@render field(
                            profile?.user
                                ? 'Password baru (opsional)'
                                : 'Password',
                            'password',
                            '',
                            'password',
                            'new-password',
                        )}
                        {@render field(
                            'Konfirmasi password',
                            'password_confirmation',
                            '',
                            'password',
                            'new-password',
                        )}
                    </div>
                {/if}
                {#if profile}<div
                        class="space-y-2.5 rounded-lg border border-[var(--nexus-red)]/40 p-3.5"
                    >
                        <p class="text-sm font-bold text-[var(--nexus-red)]">
                            Hapus pemain
                        </p>
                        <p class="text-xs text-[var(--nexus-text-muted)]">
                            Profil, penempatan, foto, dan akun login ikut
                            terhapus permanen. Jika hanya berhenti main, ubah
                            Status menjadi Nonaktif.
                        </p>
                        <button
                            type="button"
                            class="nx-btn nx-btn-danger"
                            onclick={remove}>Hapus permanen</button
                        >
                    </div>{/if}
            </fieldset>
        </form>
    {/if}
    {#snippet footer()}
        <span class="text-xs text-[var(--nexus-text-muted)]"
            >Satu tombol simpan untuk semua bagian</span
        >
        <button
            type="submit"
            form={uid}
            class="nx-btn nx-btn-cyan"
            disabled={!ready || busy}
            >{busy ? 'Menyimpan…' : 'Simpan pemain'}</button
        >
    {/snippet}
</Drawer>
