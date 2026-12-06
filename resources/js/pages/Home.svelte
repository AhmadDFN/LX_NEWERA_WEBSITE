<script lang="ts">
    import CommunitySection from '@/components/public/CommunitySection.svelte';
    import HeroSection from '@/components/public/HeroSection.svelte';
    import LegacyTimeline from '@/components/public/LegacyTimeline.svelte';
    import ManagementSection from '@/components/public/ManagementSection.svelte';
    import type { ManagementProfile } from '@/components/public/ManagementSection.svelte';
    import StandbyModules from '@/components/public/StandbyModules.svelte';

    type Member = { ign: string; avatarUrl: string | null };
    type Props = {
        recruitmentOpen: boolean;
        recruitmentUrl: string | null;
        rosterPreview: Member[];
        management: {
            leader: ManagementProfile | null;
            members: ManagementProfile[];
        };
        legacy: { id: number; phase: string; title: string; body: string }[];
        achievements: { title: string; source?: string }[];
        upcomingEvents: { title: string; date: string }[];
        sponsors: { name: string; logoUrl?: string }[];
    };

    let {
        recruitmentOpen,
        recruitmentUrl,
        rosterPreview,
        management,
        legacy,
        achievements,
        upcomingEvents,
        sponsors,
    }: Props = $props();
</script>

<svelte:head>
    <title>Luxury Elite | Delta Force</title>
    <meta
        name="description"
        content="Luxury Elite, komunitas Delta Force yang bergerak sebagai satu kesatuan."
    />
</svelte:head>

<main>
    <HeroSection {recruitmentOpen} {recruitmentUrl} />
    <CommunitySection />
    <ManagementSection
        leader={management.leader}
        members={management.members}
    />
    <LegacyTimeline {legacy} {achievements} />
    <StandbyModules {rosterPreview} {upcomingEvents} {sponsors} />
</main>
