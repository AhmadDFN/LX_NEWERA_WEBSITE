export type Placement = {
    division_id: number;
    division: string | null;
    team_id: number;
    team: string | null;
    slot: string;
    squad_code: string | null;
};
export type Row = {
    id: number;
    ign: string;
    avatarUrl: string | null;
    pathway: string;
    status: string;
    staff: boolean;
    title: string | null;
    publish_consent: boolean | null;
    uid: string | null;
    province: string | null;
    city: string | null;
    primary_role: string | null;
    placements: Placement[];
};
export type Team = {
    id: number;
    name: string;
    starters: number;
    substitutes: number;
    squads?: string[];
};
export type Division = {
    id: number;
    slug: string;
    name: string;
    teams: Team[];
};
export type Capacities = Record<
    string,
    { starter: number; substitute: number }
>;

export const slotNames: Record<string, string> = {
    starter: 'Starter',
    substitute: 'Cadangan',
};
export const pathwayTones: Record<string, string> = {
    competitive: 'cyan',
    trial: 'amber',
};
export const divisionTone = (slug: string | null) =>
    slug === 'operation' ? 'gold' : 'cyan';
export const quotaLabel = (capacities: Capacities, slug: string) =>
    capacities[slug]
        ? `${capacities[slug].starter}+${capacities[slug].substitute}`
        : '';
