<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    let {
        area,
        pathways = {},
        divisions = [],
        recruitmentOpen = false,
        recent = [],
    }: {
        area: 'management' | 'superadmin';
        pathways?: Record<string, number>;
        divisions?: { id: number; name: string; active_count: number }[];
        recruitmentOpen?: boolean;
        recent?: { id: number; summary: string; created_at: string }[];
    } = $props();
    const role = $derived(page.props.auth.effectiveRole);
</script>

<main class="mx-auto w-full max-w-4xl space-y-6 p-5 sm:p-8">
    <h1 class="text-2xl font-bold">
        {area === 'superadmin' ? 'System Governance' : 'Command Overview'}
    </h1>
    <nav aria-label="Operasi admin" class="flex flex-wrap gap-4">
        <Link href={`/${area}/accounts`} class="underline"
            >{area === 'superadmin'
                ? 'Staff & Privilege Governance'
                : 'Akun member'}</Link
        >
        <Link href={`/${area}/logs`} class="underline">Audit log</Link>
        {#if area === 'management'}
            <Link href="/management/players" class="underline"
                >Roster dan tim</Link
            >
            <Link href="/management/roster/import" class="underline"
                >Impor Excel</Link
            >
            <Link href="/management/settings" class="underline">Rekrutmen</Link>
        {:else}
            <Link href="/superadmin/system" class="underline"
                >Diagnostik dan feature flags</Link
            >
        {/if}
        {#if role === 'superadmin'}
            <Link href="/management" class="underline">Command Overview</Link>
        {/if}
    </nav>
    {#if area === 'management'}
        <section class="space-y-3 rounded-lg border p-4">
            <h2 class="font-semibold">Roster aktif</h2>
            <dl class="grid gap-2 text-sm sm:grid-cols-3">
                {#each ['competitive', 'trial', 'casual'] as pathway (pathway)}<div
                    >
                        <dt class="capitalize">{pathway}</dt>
                        <dd class="text-xl font-semibold">
                            {pathways[pathway] ?? 0}
                        </dd>
                    </div>{/each}
                {#each divisions as division (division.id)}<div>
                        <dt>{division.name}</dt>
                        <dd class="text-xl font-semibold">
                            {division.active_count}
                        </dd>
                    </div>{/each}
            </dl>
            <p>Rekrutmen: {recruitmentOpen ? 'Buka' : 'Tutup'}</p>
        </section>
        <section class="space-y-2">
            <h2 class="font-semibold">Aktivitas operasional terbaru</h2>
            {#each recent as entry (entry.id)}<Link
                    class="block underline"
                    href={`/management/logs/${entry.id}`}>{entry.summary}</Link
                >{:else}<p class="text-muted-foreground">
                    Belum ada aktivitas tercatat.
                </p>{/each}
        </section>
    {/if}
    <div aria-label="View As" class="flex flex-wrap gap-3">
        {#if role === 'superadmin'}
            <Link
                as="button"
                method="post"
                href="/view-as"
                data={{ role: 'management' }}
                class="rounded-lg border px-4 py-2">View As: Management</Link
            >
        {/if}
        {#if role === 'superadmin' || role === 'management'}
            <Link
                as="button"
                method="post"
                href="/view-as"
                data={{ role: 'user' }}
                class="rounded-lg border px-4 py-2">View As: User</Link
            >
        {/if}
    </div>
</main>
