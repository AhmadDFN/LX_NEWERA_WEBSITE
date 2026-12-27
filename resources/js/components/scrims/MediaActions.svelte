<script lang="ts">
    import { kinds, reasonText, request } from './media';
    import type { MediaItem, Visibility } from './media';

    let {
        item,
        busy = $bindable(false),
        changed,
    }: {
        item: MediaItem;
        busy?: boolean;
        /** Names the media, because the reader may have opened another one meanwhile. */
        changed: (id: number, visibility: Visibility) => void;
    } = $props();
    let error = $state('');

    async function change(visibility: Visibility) {
        if (
            busy ||
            (visibility === 'MEMBER_VISIBLE' &&
                !window.confirm(
                    `Izinkan anggota membuka ${kinds[item.kind].label} #${item.id}? Tautan atau salinan yang sudah dibagikan tidak dapat ditarik kembali.`,
                ))
        ) {
            return;
        }

        const { id, match_id: match } = item;
        const body = new FormData();
        body.set('_method', 'PATCH');
        body.set('visibility', visibility);
        busy = true;
        error = '';

        try {
            await request(
                `/management/scrims/${match}/media/${id}/visibility`,
                undefined,
                body,
            );
            changed(id, visibility);
        } catch (reason) {
            error = reasonText(
                reason,
                'Status akses belum terkonfirmasi. Muat ulang halaman.',
            );
        } finally {
            busy = false;
        }
    }
</script>

{#snippet button(label: string, to: Visibility, primary = false)}<button
        type="button"
        class="nx-btn {primary ? 'nx-btn-cyan' : ''}"
        disabled={busy}
        onclick={() => change(to)}
        >{label}<span class="sr-only"> #{item.id}</span></button
    >{/snippet}

<div class="flex flex-wrap items-center gap-2">
    {#if item.visibility === 'PRIVATE'}
        {@render button('Setujui untuk anggota', 'MEMBER_VISIBLE', true)}
        {@render button('Arsipkan', 'ARCHIVED')}
    {:else if item.visibility === 'MEMBER_VISIBLE'}
        {@render button('Cabut akses', 'PRIVATE')}
        {@render button('Arsipkan', 'ARCHIVED')}
    {:else if item.visibility === 'ARCHIVED'}
        {@render button('Pulihkan sebagai privat', 'PRIVATE')}
    {/if}
    {#if error}<p role="alert" class="w-full text-xs text-[var(--nexus-red)]">
            {error}
        </p>{/if}
</div>
