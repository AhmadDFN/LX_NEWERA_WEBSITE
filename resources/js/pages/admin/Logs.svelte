<script lang="ts">
    import { Link } from '@inertiajs/svelte';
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

<main class="mx-auto w-full max-w-4xl space-y-5 p-5 sm:p-8">
    <Link href={base.replace('/logs', '')} class="underline"
        >Kembali ke ringkasan</Link
    >
    <h1 class="text-2xl font-bold">Audit log</h1>
    <nav aria-label="Filter audit" class="flex flex-wrap gap-3">
        <Link
            href={base}
            aria-current={tab === 'all' ? 'page' : undefined}
            class="rounded border px-3 py-2 aria-[current=page]:font-bold"
            >All Logs</Link
        >
        {#if full}
            <Link
                href={`${base}?tab=superadmin`}
                aria-current={tab === 'superadmin' ? 'page' : undefined}
                class="rounded border px-3 py-2 aria-[current=page]:font-bold"
                >Superadmin</Link
            >
            {#each actors as staff (staff.id)}
                <Link
                    href={`${base}?tab=management&actor=${staff.id}`}
                    aria-current={tab === 'management' &&
                    Number(actor) === staff.id
                        ? 'page'
                        : undefined}
                    class="rounded border px-3 py-2 aria-[current=page]:font-bold"
                    >{staff.username}</Link
                >
            {/each}
        {/if}
    </nav>
    <form method="get" action={base} class="flex flex-wrap items-end gap-3">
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
        <Button type="submit" variant="outline">Terapkan filter</Button>
    </form>
    {#each logs.data as entry (entry.id)}
        <details class="min-w-0 rounded-lg border p-4">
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
</main>
