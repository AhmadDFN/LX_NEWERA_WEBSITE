<script lang="ts">
    import { Link } from '@inertiajs/svelte';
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
        changes: { before: unknown; after: unknown };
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
        <h2 class="text-xl font-semibold">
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
        <details class="lx-work-panel min-w-0 p-5">
            <summary class="cursor-pointer"
                ><strong
                    >{entry.actor_snapshot.username} · {entry.actor_role}</strong
                >
                — {entry.summary}</summary
            >
            <p class="my-2 text-xs text-muted-foreground">
                {entry.module} / {entry.action} ·
                <time datetime={entry.created_at}>{entry.created_at}</time>
            </p>
            <div class="grid gap-3 sm:grid-cols-2">
                <div class="min-w-0">
                    <h2 class="font-semibold">Before</h2>
                    <pre
                        class="overflow-auto rounded bg-muted p-2 text-xs">{JSON.stringify(
                            entry.changes.before,
                            null,
                            2,
                        )}</pre>
                </div>
                <div class="min-w-0">
                    <h2 class="font-semibold">After</h2>
                    <pre
                        class="overflow-auto rounded bg-muted p-2 text-xs">{JSON.stringify(
                            entry.changes.after,
                            null,
                            2,
                        )}</pre>
                </div>
            </div>
        </details>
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
</Workspace>
