<script lang="ts">
    import { onDestroy } from 'svelte';
    import { Button } from '@/components/ui/button';

    let {
        currentUrl = null,
        disabled = false,
        file = $bindable<File | null>(null),
    }: {
        currentUrl?: string | null;
        disabled?: boolean;
        file?: File | null;
    } = $props();

    const width = 800;
    const height = 1000;
    const types = ['image/jpeg', 'image/png', 'image/webp'];
    let dialog: HTMLDialogElement;
    let crop = $state<HTMLCanvasElement>();
    let landing = $state<HTMLCanvasElement>();
    let square = $state<HTMLCanvasElement>();
    let image = $state<HTMLImageElement | null>(null);
    let previewUrl = $state('');
    let zoom = $state(1);
    let x = $state(0);
    let y = $state(0);
    let rotation = $state(0);
    let error = $state('');
    let loading = $state(false);
    let exporting = $state(false);
    let generation = 0;
    let drag: {
        id: number;
        px: number;
        py: number;
        x: number;
        y: number;
    } | null = null;

    function geometry(img: HTMLImageElement, angle: number, factor: number) {
        const swapped = angle % 180 !== 0;
        const w = swapped ? img.naturalHeight : img.naturalWidth;
        const h = swapped ? img.naturalWidth : img.naturalHeight;
        const scale = Math.max(width / w, height / h) * factor;

        return {
            scale,
            roomX: Math.max(0, (w * scale - width) / 2),
            roomY: Math.max(0, (h * scale - height) / 2),
        };
    }

    function draw(
        canvas: HTMLCanvasElement,
        img: HTMLImageElement,
        angle: number,
        factor: number,
        px: number,
        py: number,
    ) {
        const ctx = canvas.getContext('2d');

        if (!ctx) {
            return;
        }

        const { scale, roomX, roomY } = geometry(img, angle, factor);
        ctx.clearRect(0, 0, width, height);
        ctx.save();
        ctx.translate(width / 2 + px * roomX, height / 2 + py * roomY);
        ctx.rotate((angle * Math.PI) / 180);
        ctx.scale(scale, scale);
        ctx.drawImage(img, -img.naturalWidth / 2, -img.naturalHeight / 2);
        ctx.restore();
    }

    $effect(() => {
        if (!file) {
            previewUrl = '';

            return;
        }

        const url = URL.createObjectURL(file);
        previewUrl = url;

        return () => URL.revokeObjectURL(url);
    });

    $effect(() => {
        if (!image || !crop) {
            return;
        }

        draw(crop, image, rotation, zoom, x, y);

        if (landing) {
            const ctx = landing.getContext('2d');
            ctx?.clearRect(0, 0, 240, 300);
            ctx?.drawImage(crop, 0, 0, 240, 300);
        }

        if (square) {
            const ctx = square.getContext('2d');
            ctx?.clearRect(0, 0, 96, 96);
            ctx?.drawImage(crop, 0, 100, 800, 800, 0, 0, 96, 96);
        }
    });

    function reset() {
        zoom = 1;
        x = 0;
        y = 0;
        rotation = 0;
    }

    async function load(source: File | string) {
        const token = ++generation;
        loading = true;
        error = '';
        image = null;
        reset();
        let url: string | undefined;

        try {
            if (source instanceof File) {
                if (
                    !types.includes(source.type) ||
                    source.size > 4 * 1024 * 1024
                ) {
                    throw new Error(
                        'Gunakan JPEG, PNG, atau WebP maksimal 4 MB.',
                    );
                }

                url = URL.createObjectURL(source);
            } else {
                const address = new URL(source, window.location.href);

                if (address.origin !== window.location.origin) {
                    throw new Error('URL foto tidak valid.');
                }

                url = address.href;
            }

            const img = new Image();
            img.src = url;
            await img.decode();

            if (
                Math.max(img.naturalWidth, img.naturalHeight) > 4096 ||
                !img.naturalWidth ||
                !img.naturalHeight
            ) {
                throw new Error('Ukuran foto maksimal 4096 piksel per sisi.');
            }

            if (token === generation) {
                image = img;
            }
        } catch (e) {
            if (token === generation) {
                error =
                    e instanceof Error ? e.message : 'Foto tidak dapat dibaca.';
            }
        } finally {
            if (source instanceof File && url) {
                URL.revokeObjectURL(url);
            }

            if (token === generation) {
                loading = false;
            }
        }
    }

    function open() {
        if (disabled) {
            return;
        }

        dialog.showModal();
        const source = file ?? currentUrl;

        if (source) {
            void load(source);
        }
    }

    function clearDraft() {
        generation++;
        image = null;
        drag = null;
        error = '';
        loading = false;
        exporting = false;
        reset();
    }

    function choose(event: Event) {
        const input = event.currentTarget as HTMLInputElement;
        const selected = input.files?.[0];

        if (selected) {
            void load(selected);
        }

        input.value = '';
    }

    function startDrag(event: PointerEvent) {
        if (!image || event.button !== 0) {
            return;
        }

        (event.currentTarget as HTMLElement).setPointerCapture(event.pointerId);
        drag = {
            id: event.pointerId,
            px: event.clientX,
            py: event.clientY,
            x,
            y,
        };
    }

    function move(event: PointerEvent) {
        if (!image || !drag || event.pointerId !== drag.id) {
            return;
        }

        const bounds = (
            event.currentTarget as HTMLElement
        ).getBoundingClientRect();
        const { roomX, roomY } = geometry(image, rotation, zoom);
        const clamp = (v: number) => Math.min(1, Math.max(-1, v));

        if (roomX > 0) {
            x = clamp(
                drag.x +
                    ((event.clientX - drag.px) * width) / bounds.width / roomX,
            );
        }

        if (roomY > 0) {
            y = clamp(
                drag.y +
                    ((event.clientY - drag.py) * height) /
                        bounds.height /
                        roomY,
            );
        }
    }

    function stopDrag(event: PointerEvent) {
        if (drag?.id === event.pointerId) {
            drag = null;
        }
    }

    async function apply() {
        if (!image || !crop || exporting) {
            return;
        }

        exporting = true;
        const token = generation;

        try {
            draw(crop, image, rotation, zoom, x, y);
            const blob = await new Promise<Blob | null>((resolve) =>
                crop?.toBlob(resolve, 'image/webp', 0.92),
            );

            if (token !== generation) {
                return;
            }

            if (
                !blob ||
                !types.includes(blob.type) ||
                blob.size > 4 * 1024 * 1024
            ) {
                throw new Error('Hasil crop tidak dapat disimpan.');
            }

            file = new File(
                [blob],
                blob.type === 'image/webp' ? 'avatar.webp' : 'avatar.png',
                { type: blob.type },
            );
            dialog.close();
        } catch {
            if (token === generation) {
                error = 'Gagal membuat foto. Coba pilih foto lain.';
            }
        } finally {
            if (token === generation) {
                exporting = false;
            }
        }
    }

    onDestroy(() => {
        generation++;
    });
</script>

<div
    class="flex flex-wrap items-center gap-3 rounded-lg border bg-background p-3"
>
    <div class="aspect-[4/5] w-16 shrink-0 overflow-hidden rounded-md bg-muted">
        {#if previewUrl || currentUrl}
            <img
                src={previewUrl || currentUrl || ''}
                alt="Foto profil"
                class="size-full object-cover object-center"
            />
        {:else}
            <div
                class="grid size-full place-items-center text-xs text-muted-foreground"
            >
                Foto
            </div>
        {/if}
    </div>
    <div class="min-w-0 flex-1 space-y-2">
        <Button type="button" variant="outline" onclick={open} {disabled}
            >Edit foto</Button
        >
        {#if file}
            <Button
                type="button"
                variant="ghost"
                onclick={() => {
                    file = null;
                }}
                {disabled}>Batalkan hasil edit</Button
            >
        {/if}
        <p class="text-xs text-muted-foreground">
            {disabled
                ? 'Unggah avatar dinonaktifkan.'
                : file
                  ? 'Crop siap. Simpan formulir profil untuk menerapkan.'
                  : 'Atur foto dengan rasio landing 4:5.'}
        </p>
    </div>
</div>

<dialog
    bind:this={dialog}
    onclose={clearDraft}
    aria-label="Editor foto profil"
    class="fixed inset-0 m-auto max-h-[94dvh] w-[min(94vw,48rem)] overflow-y-auto rounded-xl border bg-background p-4 text-foreground shadow-xl backdrop:bg-black/70 sm:p-6"
>
    <div class="flex items-center justify-between gap-2">
        <h2 class="text-xl font-semibold">Edit foto profil</h2>
        <Button type="button" variant="ghost" onclick={() => dialog.close()}
            >Tutup</Button
        >
    </div>
    <p class="mt-1 text-sm text-muted-foreground">
        Geser foto di dalam kotak 4:5. Preview menunjukkan hasil crop yang akan
        disimpan.
    </p>
    <label class="mt-4 grid gap-2 text-sm"
        >Pilih foto JPEG, PNG, WebP (maks. 4 MB)
        <input
            type="file"
            accept="image/jpeg,image/png,image/webp"
            onchange={choose}
            disabled={exporting}
            class="w-full rounded-md border p-2 text-sm"
        />
    </label>
    {#if loading}<p role="status" class="mt-3 text-sm">Memuat foto...</p>{/if}
    {#if error}<p role="alert" class="mt-3 text-sm text-destructive">
            {error}
        </p>{/if}
    {#if image}
        <div class="mt-4 grid gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
            <div class="space-y-3">
                <button
                    type="button"
                    aria-label="Geser posisi foto; gunakan slider untuk keyboard"
                    class="relative mx-auto block aspect-[4/5] w-full max-w-[240px] touch-none overflow-hidden rounded-lg border border-cyan-500 bg-[#020612] cursor-grab active:cursor-grabbing"
                    onpointerdown={startDrag}
                    onpointermove={move}
                    onpointerup={stopDrag}
                    onpointercancel={stopDrag}
                    onlostpointercapture={stopDrag}
                >
                    <canvas bind:this={crop} {width} {height} class="size-full"
                    ></canvas>
                    <span
                        aria-hidden="true"
                        class="pointer-events-none absolute inset-0 grid grid-cols-3 grid-rows-3"
                        >{#each Array(9) as _, i (i)}<span
                                class="border border-white/20"
                            ></span>{/each}</span
                    >
                </button>
                <label class="grid gap-1 text-sm"
                    >Zoom ({zoom.toFixed(1)}×)<input
                        type="range"
                        min="1"
                        max="3"
                        step="0.05"
                        bind:value={zoom}
                    /></label
                >
                <label class="grid gap-1 text-sm"
                    >Posisi horizontal<input
                        type="range"
                        min="-1"
                        max="1"
                        step="0.02"
                        bind:value={x}
                    /></label
                >
                <label class="grid gap-1 text-sm"
                    >Posisi vertikal<input
                        type="range"
                        min="-1"
                        max="1"
                        step="0.02"
                        bind:value={y}
                    /></label
                >
                <div class="flex flex-wrap gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        onclick={() => {
                            rotation = (rotation + 90) % 360;
                            x = 0;
                            y = 0;
                        }}>Putar 90°</Button
                    >
                    <Button type="button" variant="outline" onclick={reset}
                        >Reset</Button
                    >
                </div>
            </div>
            <div class="space-y-4">
                <p class="text-sm font-semibold">Preview landing / roster</p>
                <div
                    class="relative mx-auto aspect-[4/5] w-full max-w-[180px] overflow-hidden rounded-lg border border-cyan-500/30 bg-[#020612]"
                >
                    <canvas
                        bind:this={landing}
                        width="240"
                        height="300"
                        class="size-full"
                    ></canvas>
                    <span
                        aria-hidden="true"
                        class="absolute inset-0 bg-gradient-to-t from-[#020612] via-[#020612]/20 to-transparent opacity-95"
                    ></span>
                </div>
                <p class="text-sm font-semibold">Preview profil / avatar</p>
                <canvas
                    bind:this={square}
                    width="96"
                    height="96"
                    class="size-24 rounded-xl border bg-muted"
                ></canvas>
            </div>
        </div>
    {/if}
    <div class="mt-5 flex flex-wrap justify-end gap-2">
        <Button type="button" variant="outline" onclick={() => dialog.close()}
            >Batal</Button
        >
        <Button
            type="button"
            onclick={apply}
            disabled={!image || loading || exporting}>Gunakan foto</Button
        >
    </div>
</dialog>
