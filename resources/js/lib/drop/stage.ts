import type { Group, Vector3 } from 'three';
import type { Cue } from './sound';

export const GOLD = '#fde68a';
export const FACTION_COLORS = ['#22d3ee', '#facc15', '#a78bfa', '#34d399'];
export const factionColor = (faction: number) =>
    FACTION_COLORS[faction % FACTION_COLORS.length];

/** What a scene may use. The film owns it; scenes only add to a timeline. */
export type RadarShot =
    | 'init'
    | 'scan'
    | 'identified'
    | 'flight'
    | 'bay'
    | 'jump'
    | 'impact'
    | 'land'
    | 'complete'
    | null;
export type Stage = {
    radar: boolean;
    shot: (shot: RadarShot) => void;
    /** Thrown away before the next film. */
    cast: Group;
    font: string;
    aspect: number;
    /** From the middle of the board to its outer pads. */
    reach: number;
    lite: boolean;
    eye: Vector3;
    look: Vector3;
    boardEye: Vector3;
    lens: { fov: number; roll: number; shake: number };
    phase: (text: string) => void;
    /** `seconds` only matters for the sounds that fill a scene. */
    sound: (cue: Cue, seconds?: number) => void;
    /** Runs before each picture, for a camera that moves with something. */
    follow: (step: (() => void) | null) => void;
    /** All team names, only one, or none with null. */
    teams: (only?: number | null) => void;
    /** A short fade to black with a change in the middle. */
    cut: (timeline: gsap.core.Timeline, at: number, change: () => void) => void;
};
