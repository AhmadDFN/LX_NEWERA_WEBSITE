import {
    allTeams,
    emptyDraft,
    LIMITS,
    nameKey,
    parseNames,
    reserves,
    restoreDraft,
    shuffle,
    tidy,
} from './draft';
import type { Draft, Mode, Player, Team } from './draft';

const STORAGE_KEY = 'lx-draft-v1';

/** One draft in this browser. Nothing here is sent to the server. */
export class DraftSession {
    draft = $state.raw<Draft>(emptyDraft());
    mode = $state<Mode>('balanced');
    last = $state.raw<{ player: Player; team: Team } | null>(null);
    notice = $state('');
    duplicates = $state.raw<{ name: string; pro: boolean }[]>([]);
    saved = $state(true);

    readonly reserves = $derived(reserves(this.draft));
    readonly teams = $derived(allTeams(this.draft));
    readonly pros = $derived(
        this.draft.players.filter((player) => player.pro).length,
    );

    load() {
        try {
            this.draft =
                restoreDraft(localStorage.getItem(STORAGE_KEY)) ?? emptyDraft();
        } catch {
            this.saved = false;
        }
    }

    update(change: Partial<Draft>) {
        this.draft = tidy({ ...this.draft, ...change });

        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(this.draft));
            this.saved = true;
        } catch {
            this.saved = false;
        }
    }

    #nextId(items: { id: number }[]) {
        return Math.max(0, ...items.map((item) => item.id)) + 1;
    }

    addText(text: string, forcePro = false) {
        const known = this.draft.players.map((player) => nameKey(player.name));
        const fresh: { name: string; pro: boolean }[] = [];
        const duplicates: { name: string; pro: boolean }[] = [];

        for (const entry of parseNames(text, forcePro)) {
            (known.includes(nameKey(entry.name)) ? duplicates : fresh).push(
                entry,
            );
            known.push(nameKey(entry.name));
        }

        this.add(fresh);
        this.duplicates = duplicates;
    }

    add(entries: { name: string; pro: boolean }[]) {
        const room = LIMITS.players - this.draft.players.length;
        const added = entries.slice(0, room);
        const first = this.#nextId(this.draft.players);
        this.update({
            players: [
                ...this.draft.players,
                ...added.map((entry, index) => ({
                    id: first + index,
                    ...entry,
                })),
            ],
        });
        this.notice =
            `${added.length} pemain ditambahkan.` +
            (added.length < entries.length
                ? ` ${entries.length - added.length} nama tidak masuk karena batasnya ${LIMITS.players} pemain.`
                : '');
    }

    addDuplicates() {
        const entries = this.duplicates;
        this.duplicates = [];
        this.add(entries);
    }

    togglePro(id: number) {
        this.update({
            players: this.draft.players.map((player) =>
                player.id === id ? { ...player, pro: !player.pro } : player,
            ),
        });
    }

    removePlayer(id: number) {
        this.update({
            players: this.draft.players.filter((player) => player.id !== id),
        });
    }

    shufflePlayers() {
        this.update({ players: shuffle(this.draft.players) });
        this.notice = 'Urutan nama dikocok.';
    }

    clearPlayers() {
        this.last = null;
        this.duplicates = [];
        this.update({ players: [] });
        this.notice = 'Semua nama dihapus dari perangkat ini.';
    }

    renameFaction(id: number, name: string) {
        this.update({
            factions: this.draft.factions.map((faction) =>
                faction.id === id ? { ...faction, name } : faction,
            ),
        });
    }

    editTeam(id: number, change: Partial<Team>) {
        this.update({
            factions: this.draft.factions.map((faction) => ({
                ...faction,
                teams: faction.teams.map((team) =>
                    team.id === id ? { ...team, ...change } : team,
                ),
            })),
        });
    }

    addTeam(factionId: number) {
        const id = this.#nextId(this.teams);
        this.update({
            factions: this.draft.factions.map((faction) =>
                faction.id === factionId
                    ? {
                          ...faction,
                          teams: [
                              ...faction.teams,
                              { id, name: `Tim ${id}`, slots: 4 },
                          ],
                      }
                    : faction,
            ),
        });
    }

    removeTeam(id: number) {
        this.update({
            factions: this.draft.factions.map((faction) => ({
                ...faction,
                teams: faction.teams.filter((team) => team.id !== id),
            })),
        });
    }

    addFaction() {
        const id = this.#nextId(this.draft.factions);
        this.update({
            factions: [
                ...this.draft.factions,
                { id, name: `Fraksi ${id}`, teams: [] },
            ],
        });
        this.addTeam(id);
    }

    removeFaction(id: number) {
        this.update({
            factions: this.draft.factions.filter(
                (faction) => faction.id !== id,
            ),
        });
    }

    resetTeams() {
        this.last = null;
        this.update({
            factions: emptyDraft().factions,
            seats: {},
            leaders: {},
        });
        this.notice = 'Tim kembali ke 2 fraksi, masing-masing 5 tim berisi 4.';
    }

    /** Deals the teams over the factions again; every faction keeps its number. */
    shuffleTeams() {
        const teams = shuffle(this.teams);
        this.update({
            factions: this.draft.factions.map((faction) => ({
                ...faction,
                teams: teams.splice(0, faction.teams.length),
            })),
        });
        this.notice = 'Posisi tim diacak.';
    }

    seat(player: Player, team: Team) {
        this.last = { player, team };
        this.update({ seats: { ...this.draft.seats, [player.id]: team.id } });
    }

    unseat(id: number) {
        const seats = { ...this.draft.seats };
        delete seats[id];
        this.update({ seats });
    }

    clearSeats() {
        this.last = null;
        this.update({ seats: {}, leaders: {} });
    }

    toggleLeader(team: Team, player: Player) {
        const leaders = { ...this.draft.leaders };

        if (leaders[team.id] === player.id) {
            delete leaders[team.id];
        } else {
            leaders[team.id] = player.id;
        }

        this.update({ leaders });
    }
}
