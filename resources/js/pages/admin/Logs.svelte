<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import Workspace from '@/components/dashboard/Workspace.svelte';
    import { Button } from '@/components/ui/button';
    import { Input } from '@/components/ui/input';
    type Actor = { id: number; username: string };
    type Entry = {
        id: number;
        actor_snapshot: Actor;
        actor_role: string;
        module: string;
        action: string;
        summary: string;
        created_at: string;
    };
    let {
        logs,
        full,
        actors,
        tab,
        actor,
        base,
        filters = {},
    }: {
        logs: {
            data: Entry[];
            prev_page_url: string | null;
            next_page_url: string | null;
        };
        full: boolean;
        actors: Actor[];
        tab: string;
        actor: number | null;
        base: string;
        filters?: { module?: string; action?: string };
    } = $props();
    let drawer: HTMLDialogElement;
    let heading: HTMLElement;
    let detail = $state<
        (Entry & { changes: { before: unknown; after: unknown } }) | null
    >(null);
    let failed = $state(false);
    const query = $derived(new URL(page.url, 'https://localhost').searchParams);
    const selected = $derived(query.get('selected'));

    function select(id: number | null) {
        const params = new URLSearchParams(query);

        if (id === null) {
            params.delete('selected');
        } else {
            params.set('selected', String(id));
        }

        router.replace({
            url: base + (params.size ? `?${params}` : ''),
            preserveScroll: true,
            preserveState: true,
        });
    }

    function dismiss() {
        drawer.close();

        if (document.activeElement === document.body) {
            heading.focus({ preventScroll: true });
        }

        select(null);
    }

    $effect(() => {
        const id = selected;

        if (id === null) {
            drawer.close();

            return;
        }

        drawer.showModal();
        detail = null;
        failed = false;

        if (!/^[1-9]\d*$/.test(id) || !Number.isSafeInteger(Number(id))) {
            failed = true;

            return;
        }

        const params = new URLSearchParams(query);
        params.delete('selected');
        const controller = new AbortController();
        fetch(`${base}/${id}?${params}`, {
            signal: controller.signal,
            headers: { Accept: 'application/json' },
            redirect: 'error',
        })
            .then(async (response) => {
                if (!response.ok) {
                    throw new Error();
                }

                const data = await response.json();

                if (data.id !== Number(id) || !data.changes) {
                    throw new Error();
                }

                if (!controller.signal.aborted) {
                    detail = data;
                }
            })
            .catch(() => {
                if (!controller.signal.aborted) {
                    failed = true;
                }
            });

        return () => controller.abort();
    });
</script>

<Workspace
    title="Audit log"
    description="Telusuri aktivitas dalam lingkup akses saat ini, filter modul atau aksi, dan periksa perubahan sebelum serta sesudah."
    eyebrow="LX / AUDIT TRAIL"
    backHref={base.replace('/logs', '')}
    backLabel="Kembali ke ringkasan"
>
    <div class="lx-work-panel space-y-3 p-5" data-workspace-enter>
        <p class="lx-work-eyebrow font-mono text-xs tracking-widest">
            AUDIT SCOPE
        </p>
        <h2 bind:this={heading} tabindex="-1" class="text-xl font-semibold">
            {full ? 'Governance' : 'Operasional'}
        </h2>
        <p class="text-sm text-muted-foreground">
            {logs.data.length} entri pada halaman ini. Gunakan filter untuk menelusuri
            catatan.
        </p>
    </div>
    <nav aria-label="Filter audit" class="flex flex-wrap gap-3">
        <Link
            href={base}
            aria-current={tab === 'all' ? 'page' : undefined}
            class="rounded border px-3 py-2 aria-[current=page]:bg-cyan-500/10 aria-[current=page]:font-bold"
            >All Logs</Link
        >
        {#if full}
            <Link
                href={`${base}?tab=superadmin`}
                aria-current={tab === 'superadmin' ? 'page' : undefined}
                class="rounded border px-3 py-2 aria-[current=page]:bg-cyan-500/10 aria-[current=page]:font-bold"
                >Superadmin</Link
            >
            {#each actors as staff (staff.id)}
                <Link
                    href={`${base}?tab=management&actor=${staff.id}`}
                    aria-current={tab === 'management' &&
                    Number(actor) === staff.id
                        ? 'page'
                        : undefined}
                    class="rounded border px-3 py-2 aria-[current=page]:bg-cyan-500/10 aria-[current=page]:font-bold"
                    >{staff.username}</Link
                >
            {/each}
        {/if}
    </nav>
    <form
        method="get"
        action={base}
        class="lx-work-panel flex flex-wrap items-end gap-3 p-5"
    >
        <input type="hidden" name="tab" value={tab} />
        {#if actor}<input type="hidden" name="actor" value={actor} />{/if}
        <label class="grid gap-1 text-sm"
            >Modul<Input
                name="module"
                value={filters.module ?? ''}
                maxlength={64}
            /></label
        >
        <label class="grid gap-1 text-sm"
            >Aksi<Input
                name="action"
                value={filters.action ?? ''}
                maxlength={80}
            /></label
        >
        <Button type="submit" variant="outline" class="min-h-11"
            >Terapkan filter</Button
        >
        {#if filters.module || filters.action}
            <Link
                href={tab === 'all'
                    ? base
                    : `${base}?tab=${tab}${actor ? `&actor=${actor}` : ''}`}
                class="inline-flex min-h-11 items-center text-sm text-[var(--nexus-cyan)] underline"
                >Reset filter</Link
            >
        {/if}
    </form>
    {#each logs.data as entry (entry.id)}
        <button
            type="button"
            aria-haspopup="dialog"
            onclick={() => select(entry.id)}
            class="lx-work-panel w-full min-w-0 p-5 text-left [overflow-wrap:anywhere] focus-visible:outline-2 motion-safe:active:scale-[0.98]"
        >
            <strong>{entry.actor_snapshot.username} · {entry.actor_role}</strong
            >
            — {entry.summary}
            <span class="mt-2 block text-xs text-muted-foreground"
                >{entry.module} / {entry.action} · {entry.created_at}</span
            >
        </button>
    {:else}<p>Belum ada entri audit pada filter ini.</p>{/each}
    <nav aria-label="Halaman audit" class="flex gap-4">
        {#if logs.prev_page_url}<Link
                href={logs.prev_page_url}
                class="underline">Sebelumnya</Link
            >{/if}
        {#if logs.next_page_url}<Link
                href={logs.next_page_url}
                class="underline">Berikutnya</Link
            >{/if}
    </nav>
    <dialog
        bind:this={drawer}
        aria-labelledby="audit-detail-title"
        oncancel={(event) => {
            event.preventDefault();
            dismiss();
        }}
        class="fixed inset-y-0 right-0 left-auto m-0 h-dvh max-h-dvh w-full max-w-lg overflow-y-auto overscroll-contain bg-background p-5 text-foreground shadow-xl backdrop:bg-black/60 [overflow-wrap:anywhere]"
    >
        <div class="flex items-center justify-between gap-3">
            <h2 id="audit-detail-title" class="text-xl font-semibold">
                Detail aktivitas
            </h2>
            <button
                type="button"
                onclick={dismiss}
                class="min-h-11 rounded border px-4 focus-visible:outline-2 motion-safe:active:scale-[0.97]"
                >Tutup</button
            >
        </div>
        {#if failed}
            <p role="alert">Entri tidak tersedia atau gagal dimuat.</p>
        {:else if detail}
            <p class="my-4">
                <strong
                    >{detail.actor_snapshot.username} · {detail.actor_role}</strong
                >
                — {detail.summary}
            </p>
            <p class="text-sm text-muted-foreground">
                {detail.module} / {detail.action} · {detail.created_at}
            </p>
            {#each [['Sebelum', detail.changes.before], ['Sesudah', detail.changes.after]] as change (change[0])}
                <h3 class="mt-5 font-semibold">{change[0]}</h3>
                <pre
                    class="rounded bg-muted p-3 text-xs whitespace-pre-wrap">{JSON.stringify(
                        change[1],
                        null,
                        2,
                    )}</pre>
            {/each}
        {:else}
            <p role="status">Memuat detail aktivitas…</p>
        {/if}
    </dialog>
</Workspace>
