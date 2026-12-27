<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import DivisionChip from '@/components/nexus/DivisionChip.svelte';
    import Drawer from '@/components/nexus/Drawer.svelte';
    import { outcomeTones } from '@/lib/battlePerformance';
    import {
        day,
        kinds,
        part,
        request,
        resultLabel,
        states,
        vodPattern,
    } from './media';
    import type { GalleryItem, MediaItem, Visibility } from './media';
    import MediaActions from './MediaActions.svelte';
    import MediaPreview from './MediaPreview.svelte';

    let {
        item,
        canManage,
        onclose,
        changed,
    }: {
        item: GalleryItem;
        canManage: boolean;
        onclose: () => void;
        changed: () => void;
    } = $props();
    // The panel keeps showing a media that just left the filtered list behind it.
    // svelte-ignore state_referenced_locally
    let current = $state<GalleryItem>({ ...item });
    let media = $state<MediaItem[]>([]);
    const others = $derived(
        media.filter(
            (other) =>
                other.id !== current.id && other.visibility !== 'ARCHIVED',
        ),
    );

    $effect(() => {
        const controller = new AbortController();
        request(
            `${canManage ? '/management' : ''}/scrims/${item.match_id}/media`,
            controller.signal,
        )
            .then(({ data }) => (media = data))
            // The rest of the match is an extra; the panel works without it.
            .catch(() => (media = []));

        return () => controller.abort();
    });

    function update(id: number, visibility: Visibility) {
        if (current.id === id) {
            current.visibility = visibility;
        }

        media = media.map((other) =>
            other.id === id ? { ...other, visibility } : other,
        );
        changed();
    }
</script>

<Drawer title={`vs ${current.opponent || 'Lawan belum diisi'}`} {onclose}>
    {#snippet header()}
        <div class="mb-1.5 flex flex-wrap gap-1.5">
            <span class="nx-chip" data-tone={kinds[current.kind].tone}
                >{kinds[current.kind].label}</span
            ><DivisionChip slug={current.division ?? ''} />
        </div>
    {/snippet}
    <div class="nx-raised overflow-hidden">
        <MediaPreview
            item={current}
            opponent={current.opponent}
            class="h-64"
            contain
        />
    </div>
    <dl class="nx-data space-y-1.5 text-xs">
        {#snippet row(label: string, value: string, tone?: string)}
            <div class="flex justify-between gap-3">
                <dt class="text-[var(--nexus-text-muted)]">{label}</dt>
                <dd
                    class="nx-tone text-right first-letter:uppercase"
                    data-tone={tone}
                >
                    {value}
                </dd>
            </div>
        {/snippet}
        {@render row('Tanggal', day(current.date))}
        {@render row(
            'Hasil',
            current.result ? resultLabel(current.result) : 'Belum final',
            current.result ? outcomeTones[current.result.result] : undefined,
        )}
        {@render row('Bagian', part(current))}
        {#if current.visibility}{@render row(
                'Akses',
                states[current.visibility].label,
                states[current.visibility].tone,
            )}{/if}
    </dl>
    <div class="flex flex-wrap gap-2">
        {#if current.download_url}<a
                href={current.download_url}
                download
                class="nx-btn">Unduh gambar</a
            >{:else if current.vod_url && vodPattern.test(current.vod_url)}<a
                href={current.vod_url}
                target="_blank"
                rel="noopener noreferrer"
                class="nx-btn">Buka VOD (tab baru)</a
            >{/if}
        {#if canManage}<Link
                href={`/management/scrims/${current.match_id}?step=media`}
                class="nx-btn">Buka halaman match</Link
            >{/if}
    </div>
    {#if others.length}
        <section class="space-y-2.5">
            <h3 class="nx-label">Media lain dari match ini</h3>
            <ul class="grid grid-cols-2 gap-2.5">
                {#each others as other (other.id)}
                    <li>
                        <button
                            type="button"
                            class="nx-raised nx-lift block w-full overflow-hidden text-left focus-visible:outline-2 focus-visible:outline-[var(--nexus-cyan)]"
                            onclick={() => (current = { ...current, ...other })}
                        >
                            <MediaPreview
                                item={other}
                                opponent={current.opponent}
                                class="h-20"
                            />
                            <span class="block p-2.5 text-xs"
                                ><strong class="block"
                                    >{kinds[other.kind].label}</strong
                                ><span class="text-[var(--nexus-text-muted)]"
                                    >{part(other)}</span
                                ></span
                            >
                        </button>
                    </li>
                {/each}
            </ul>
        </section>
    {/if}
    {#if canManage}
        <div class="border-t border-[var(--nx-hairline)] pt-4">
            {#key current.id}<MediaActions
                    item={current}
                    changed={update}
                />{/key}
        </div>
    {/if}
</Drawer>
