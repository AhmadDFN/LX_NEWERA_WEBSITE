<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import Drawer from '@/components/nexus/Drawer.svelte';
    import type { Division } from './roster';

    let {
        divisions,
        team = null,
        division = null,
        onclose,
        saved,
    }: {
        divisions: Division[];
        /** null creates a new team. */
        team?: { id: number; name: string } | null;
        division?: number | null;
        onclose: () => void;
        saved: (message: string, id?: number) => void;
    } = $props();
    const uid = $props.id();
    let busy = $state(false);
    let dirty = $state(false);
    let errors = $state<string[]>([]);

    function submit(event: SubmitEvent & { currentTarget: HTMLFormElement }) {
        event.preventDefault();

        if (busy) {
            return;
        }

        const fields = new FormData(event.currentTarget);
        const name = String(fields.get('name')).trim();
        const target = Number(fields.get('division_id'));
        const options = {
            preserveScroll: true,
            preserveState: true,
            onStart: () => {
                busy = true;
                errors = [];
            },
            onFinish: () => (busy = false),
            onError: (messages: Record<string, string>) =>
                (errors = Object.values(messages)),
        };

        if (team) {
            router.patch(
                `/management/teams/${team.id}`,
                { name },
                { ...options, onSuccess: () => saved('Nama tim diubah.') },
            );
        } else {
            router.post(
                '/management/teams',
                { division_id: target, name },
                {
                    ...options,
                    onSuccess: ({ props }) =>
                        saved(
                            `${name} dibuat.`,
                            (props.divisions as Division[])
                                .find(({ id }) => id === target)
                                ?.teams.find((item) => item.name === name)?.id,
                        ),
                },
            );
        }
    }
</script>

<Drawer title={team ? 'Ubah nama tim' : 'Buat tim'} {dirty} {onclose}>
    {#if errors.length}<div
            role="alert"
            class="nx-raised space-y-1 border-[var(--nexus-red)] p-3 text-sm text-[var(--nexus-red)]"
        >
            {#each errors as error (error)}<p>{error}</p>{/each}
        </div>{/if}
    <form
        id={uid}
        onsubmit={submit}
        oninput={() => (dirty = true)}
        class="space-y-4"
    >
        {#if !team}<label class="grid gap-1 text-xs"
                ><span class="text-[var(--nexus-text-muted)]">Divisi</span
                ><select
                    class="nx-field"
                    name="division_id"
                    value={String(division ?? divisions[0]?.id ?? '')}
                    >{#each divisions as item (item.id)}<option
                            value={String(item.id)}>{item.name}</option
                        >{/each}</select
                ></label
            >{/if}
        <label class="grid gap-1 text-xs"
            ><span class="text-[var(--nexus-text-muted)]">Nama tim</span><input
                class="nx-field"
                name="name"
                maxlength="100"
                required
                value={team?.name ?? ''}
            /></label
        >
    </form>
    {#snippet footer()}<button
            type="submit"
            form={uid}
            class="nx-btn nx-btn-cyan ml-auto"
            disabled={busy}
            >{busy ? 'Menyimpan…' : team ? 'Simpan nama' : 'Buat tim'}</button
        >{/snippet}
</Drawer>
