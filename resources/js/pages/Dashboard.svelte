<script module lang="ts">
    import { dashboard } from '@/routes';

    export const layout = {
        breadcrumbs: [{ title: 'Lobby', href: dashboard() }],
    };
</script>

<script lang="ts">
    import { Link, page } from '@inertiajs/svelte';
    import ArrowUpRight from 'lucide-svelte/icons/arrow-up-right';
    import CalendarDays from 'lucide-svelte/icons/calendar-days';
    import ShieldCheck from 'lucide-svelte/icons/shield-check';
    import Swords from 'lucide-svelte/icons/swords';
    import Users from 'lucide-svelte/icons/users';
    import AppHead from '@/components/AppHead.svelte';
    import WorkspaceAction from '@/components/dashboard/WorkspaceAction.svelte';

    const role = $derived(page.props.auth.effectiveRole);
    const name = $derived(
        page.props.auth.viewAs ? null : page.props.auth.user?.name,
    );
    const roleLabel = $derived(
        role === 'superadmin'
            ? 'Superadmin'
            : role === 'management'
              ? 'Management'
              : 'Member',
    );
</script>

<AppHead title="Lobby — LX NEXUS" />

<div class="space-y-6">
    <!-- REF-01 Lobby Hero -->
    <section
        class="lx-nexus-panel relative isolate overflow-hidden p-5 sm:p-8"
        aria-labelledby="lobby-heading"
    >
        <img
            src="/images/logo-lx.png"
            alt=""
            class="pointer-events-none absolute right-4 bottom-2 -z-10 size-28 object-contain opacity-15 sm:right-8 sm:size-44 sm:opacity-25"
        />
        <p
            class="font-mono text-xs font-semibold tracking-[0.22em] text-[var(--nexus-gold)] uppercase"
        >
            WELCOME TO /// LX NEXUS
        </p>
        <h1
            id="lobby-heading"
            class="mt-2 text-3xl font-extrabold tracking-tight uppercase sm:text-5xl"
        >
            LUXURY ELITE
        </h1>
        <p
            class="mt-2 max-w-2xl text-sm leading-relaxed text-[var(--nexus-text-secondary)] sm:text-base"
        >
            {name ? `Selamat datang, ${name}. ` : 'Selamat datang di LX. '}
            Pantau jadwal komunitas, jelajahi roster resmi, dan akses ruang kerja
            sesuai hak akses Anda.
        </p>
    </section>

    <!-- Asymmetric 45:55 Lobby Grid -->
    <div class="grid gap-5 lg:grid-cols-12">
        <article
            class="lx-nexus-gold-frame flex flex-col justify-between gap-5 p-6 lg:col-span-5"
        >
            <div class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <span
                        class="font-mono text-xs font-semibold tracking-widest text-[var(--nexus-gold)] uppercase"
                    >
                        AGENDA KOMUNITAS
                    </span>
                    <CalendarDays
                        class="size-4 text-[var(--nexus-gold)]"
                        aria-hidden="true"
                    />
                </div>
                <h2 class="text-xl font-semibold sm:text-2xl">
                    Jadwal &amp; Latihan LX
                </h2>
                <p
                    class="text-sm leading-relaxed text-[var(--nexus-text-secondary)]"
                >
                    Lihat agenda resmi Luxury Elite, jadwal latihan divisi,
                    serta kalender kegiatan aktif secara langsung.
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                <Link
                    href="/calendar"
                    class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-[var(--nexus-gold)] px-5 py-2.5 text-sm font-semibold text-slate-950 transition-opacity hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.97]"
                >
                    <span>Buka Jadwal LX</span>
                    <ArrowUpRight class="size-4" />
                </Link>
                <Link
                    href="/roster"
                    class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-[var(--nexus-border)] bg-[var(--nexus-glass)] px-4 py-2.5 text-sm font-medium text-[var(--nexus-text)] transition-colors hover:border-[var(--nexus-cyan)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.97]"
                >
                    <Users class="size-4" />
                    <span>Roster Publik</span>
                </Link>
            </div>
        </article>

        <div class="grid gap-4 sm:grid-cols-2 lg:col-span-7">
            <article
                class="lx-nexus-panel flex flex-col justify-between gap-4 p-5"
            >
                <div class="space-y-2">
                    <p
                        class="font-mono text-xs tracking-widest text-[var(--nexus-cyan)] uppercase"
                    >
                        AKSES EFEKTIF
                    </p>
                    <h2 class="text-2xl font-semibold">{roleLabel}</h2>
                    <p class="text-sm text-[var(--nexus-text-secondary)]">
                        Navigasi dan modul mengikuti peran sesi aktif.
                    </p>
                </div>
                <Link
                    href="/settings/profile"
                    class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-[var(--nexus-cyan)] hover:underline"
                >
                    <span>Pengaturan akun</span>
                    <ArrowUpRight class="size-4" />
                </Link>
            </article>

            {#if role === 'management' || role === 'superadmin'}
                <article
                    class="lx-nexus-panel flex flex-col justify-between gap-4 p-5"
                >
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <p
                                class="font-mono text-xs tracking-widest text-[var(--nexus-gold)] uppercase"
                            >
                                COMMAND CENTER
                            </p>
                            <Swords
                                class="size-4 text-[var(--nexus-gold)]"
                                aria-hidden="true"
                            />
                        </div>
                        <h2 class="text-xl font-semibold">
                            Operasional Pengurus
                        </h2>
                        <p class="text-sm text-[var(--nexus-text-secondary)]">
                            Kelola roster, jadwal, akun member, impor Excel, dan
                            konten publik.
                        </p>
                    </div>
                    <Link
                        href="/management"
                        class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-[var(--nexus-gold)] hover:underline"
                    >
                        <span>Buka Command Center</span>
                        <ArrowUpRight class="size-4" />
                    </Link>
                </article>
            {:else}
                <article
                    class="lx-nexus-panel flex flex-col justify-between gap-4 p-5"
                >
                    <div class="space-y-2">
                        <p
                            class="font-mono text-xs tracking-widest text-[var(--nexus-gold)] uppercase"
                        >
                            PORTAL RESMI
                        </p>
                        <h2 class="text-xl font-semibold">
                            Luxury Elite Portal
                        </h2>
                        <p class="text-sm text-[var(--nexus-text-secondary)]">
                            Profil pengurus, sejarah tim, pencapaian, dan
                            partnership resmi.
                        </p>
                    </div>
                    <Link
                        href="/"
                        class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-[var(--nexus-cyan)] hover:underline"
                    >
                        <span>Lihat Portal Publik</span>
                        <ArrowUpRight class="size-4" />
                    </Link>
                </article>
            {/if}

            {#if role === 'superadmin'}
                <article
                    class="lx-nexus-panel flex flex-col justify-between gap-3 p-5 sm:col-span-2"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <ShieldCheck
                                    class="size-4 text-[var(--nexus-cyan)]"
                                    aria-hidden="true"
                                />
                                <span
                                    class="font-mono text-xs tracking-widest text-[var(--nexus-cyan)] uppercase"
                                >
                                    SYSTEM GOVERNANCE (OWNER)
                                </span>
                            </div>
                            <p
                                class="text-sm text-[var(--nexus-text-secondary)]"
                            >
                                Diagnostik sistem, Discord Center, dan kontrol
                                hak akses tingkat owner.
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <Link
                                href="/superadmin"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-[var(--nexus-border)] px-3.5 text-sm font-medium hover:border-[var(--nexus-cyan)]"
                            >
                                <span>Overview Governance</span>
                            </Link>
                            <Link
                                href="/superadmin/system"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-[var(--nexus-cyan)]/50 px-3.5 text-sm font-medium text-[var(--nexus-cyan)] hover:bg-[var(--nexus-cyan)]/10"
                            >
                                <span>Diagnostik Sistem</span>
                            </Link>
                        </div>
                    </div>
                </article>
            {/if}
        </div>
    </div>

    <!-- Scrim Center entry for management -->
    {#if role === 'management' || role === 'superadmin'}
        <article
            class="lx-nexus-panel min-w-0 space-y-3 p-5 sm:p-6"
            aria-labelledby="scrim-center-heading"
        >
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0 space-y-1">
                    <p
                        class="font-mono text-xs tracking-widest text-[var(--nexus-gold)] uppercase"
                    >
                        SCRIM CENTER
                    </p>
                    <h2
                        id="scrim-center-heading"
                        class="text-xl font-semibold sm:text-2xl"
                    >
                        Hasil, bukti, dan jadwal pertandingan
                    </h2>
                    <p
                        class="text-sm leading-relaxed text-[var(--nexus-text-secondary)]"
                    >
                        Buka daftar pertandingan untuk mencatat hasil dan
                        mengunggah bukti, atau lanjut ke papan negosiasi untuk
                        pesaing yang belum terjadwalkan.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Link
                        href="/management/scrims/records"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-lg bg-[var(--nexus-gold)] px-4 py-2.5 text-sm font-semibold text-slate-950 transition-opacity hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.97]"
                    >
                        <span>Buka Scrim Center</span>
                        <ArrowUpRight class="size-4" />
                    </Link>
                    <Link
                        href="/management/scrims"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-[var(--nexus-border)] px-4 py-2.5 text-sm font-medium text-[var(--nexus-text)] transition-colors hover:border-[var(--nexus-cyan)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--nexus-cyan)] motion-safe:active:scale-[0.97]"
                    >
                        Papan negosiasi
                    </Link>
                </div>
            </div>
        </article>
    {/if}

    <!-- Quick Navigation Grid -->
    <nav
        aria-label="Menu anggota"
        class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
    >
        <WorkspaceAction
            title="Jadwal LX"
            description="Lihat agenda latihan, scrim, dan kegiatan LX dalam kalender."
            href="/calendar"
        />
        <WorkspaceAction
            title="Roster LX"
            description="Jelajahi anggota dan divisi yang dipublikasikan."
            href="/roster"
        />
        <WorkspaceAction
            title="Portal komunitas"
            description="Lihat identitas, sejarah dan konten resmi Luxury Elite."
            href="/"
        />
        <WorkspaceAction
            title="Profil akun"
            description="Kelola informasi dasar akun dan profil roster pribadi."
            href="/settings/profile"
        />
        <WorkspaceAction
            title="Keamanan akun"
            description="Kelola password, 2FA, dan passkey."
            href="/settings/security"
        />
        <WorkspaceAction
            title="Tampilan"
            description="Pilih tema Gelap, Terang, atau mengikuti sistem."
            href="/settings/appearance"
        />
    </nav>
</div>
