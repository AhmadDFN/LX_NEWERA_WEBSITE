<script module lang="ts">
    import { dashboard } from '@/routes';

    export const layout = {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    };
</script>

<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import Heading from '@/components/Heading.svelte';
    import { edit } from '@/routes/profile';
    import { index } from '@/routes/roster';
</script>

<AppHead title="Dashboard" />

<div class="flex flex-col gap-4 p-4">
    <Heading title="Dashboard" />
    <nav aria-label="Menu anggota" class="flex flex-wrap gap-4">
        <Link href={index()} class="underline">Lihat roster</Link>
        <Link href={edit()} class="underline">Pengaturan akun</Link>
    </nav>
</div>
