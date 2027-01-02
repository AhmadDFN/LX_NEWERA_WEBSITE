<script module lang="ts">
    export const layout = {
        breadcrumbs: [
            { title: 'Scrim Center', href: '/scrims' },
            { title: 'Foto Map', href: '/management/scrims/maps' },
        ],
    };
</script>

<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import Drawer from '@/components/nexus/Drawer.svelte';
    import PageHead from '@/components/nexus/PageHead.svelte';
    import MapArt from '@/components/scrims/MapArt.svelte';

    type MapRow = {
        id: number;
        slug: string;
        name: string;
        division: string;
        photo: string | null;
    };
    let { maps }: { maps: MapRow[] } = $props();
    let selected = $state<MapRow>();
    let file = $state<File>();
    let preview = $state('');
    let busy = $state(false);
    let error = $state('');
    let notice = $state('');
    $effect(() => {
        if (!file) {
            preview = '';

            return;
        }

        const url = URL.createObjectURL(file);
        preview = url;

        return () => URL.revokeObjectURL(url);
    });

    function close() {
        if (busy) {
            return;
        }

        selected = undefined;
        file = undefined;
        error = '';
    }
    function save(map: MapRow, remove = false) {
        if (
            busy ||
            (remove &&
                !window.confirm(
                    'Hapus foto ' + map.name + ' dan gunakan ikon kembali?',
                ))
        ) {
            return;
        }

        busy = true;
        error = '';
        router.post(
            '/management/scrims/maps/' + map.id,
            remove
                ? { _method: 'delete', previous: map.photo }
                : { file, previous: map.photo },
            {
                preserveScroll: true,
                onSuccess: () => {
                    busy = false;
                    close();
                    notice =
                        map.name +
                        (remove
                            ? ' kembali memakai ikon.'
                            : ' sudah memakai foto baru.');
                },
                onError: (errors) => {
                    error =
                        errors.file ??
                        'Foto gagal disimpan. Muat ulang dan coba kembali.';
                },
                onFinish: () => {
                    busy = false;
                },
            },
        );
    }
</script>

<AppHead title="Foto Map — Scrim Center" />
<div class="space-y-6">
    <PageHead code="02" eyebrow="Scrim Center" title="Foto Map">
        {#snippet actions()}<Link class="nx-btn" href="/scrims"
                >Kembali ke Scrim</Link
            >{/snippet}
    </PageHead>
    <p class="text-sm text-muted-foreground">
        Pilih nama map untuk memasang atau mengganti foto. Semua pengurus bisa
        memperbaruinya.
    </p>
    {#if notice}<p role="status">{notice}</p>{/if}
    {#each ['warfare', 'detonation'] as division (division)}
        {@const pool = maps.filter((map) => map.division === division)}
        <section class="space-y-3">
            <h2 class="text-lg font-bold">
                {division === 'warfare' ? 'WF · Victory Unite' : 'Detonation'} · {pool.length}
            </h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                {#each pool as map (map.id)}
                    <button
                        type="button"
                        class="nx-card nx-lift min-w-0 p-3 text-left [overflow-wrap:anywhere]"
                        onclick={() => {
                            selected = map;
                            notice = '';
                        }}
                    >
                        <span
                            class="flex aspect-video items-center justify-center rounded-md bg-slate-900"
                            style:color={division === 'warfare'
                                ? '#67e8f9'
                                : '#ffbe77'}
                            ><MapArt slug={map.slug} photo={map.photo} /></span
                        >
                        <strong class="mt-2 block">{map.name}</strong>
                        <span class="text-sm text-muted-foreground"
                            >{map.photo ? 'Ganti foto' : 'Pasang foto'}</span
                        >
                    </button>
                {/each}
            </div>
        </section>
    {/each}
</div>
{#if selected}
    {@const map = selected}
    <Drawer title={map.name} dirty={!!file} onclose={close}>
        <div class="space-y-4">
            <div
                class="flex aspect-video items-center justify-center rounded-md bg-slate-900 text-cyan-300"
            >
                <MapArt slug={map.slug} photo={preview || map.photo} />
            </div>
            <label class="block space-y-2"
                >Pilih foto
                <input
                    class="nx-field block w-full"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    disabled={busy}
                    onchange={(e) => {
                        file = e.currentTarget.files?.[0];
                        error = '';
                    }}
                />
            </label>
            <p class="text-sm text-muted-foreground">
                JPG, PNG atau WebP hingga 8 MB, maksimal 4096 px per sisi dan 10
                megapiksel. Rasio 16∶9 disarankan.
            </p>
            {#if error}<p role="alert" class="text-destructive">{error}</p>{/if}
            <button
                type="button"
                class="nx-btn nx-btn-gold"
                disabled={busy || !file}
                onclick={() => save(map)}
                >{busy ? 'Menyimpan…' : 'Simpan foto'}</button
            >
            {#if map.photo}<button
                    type="button"
                    class="nx-btn"
                    disabled={busy}
                    onclick={() => save(map, true)}>Kembali ke ikon</button
                >{/if}
        </div>
    </Drawer>
{/if}
