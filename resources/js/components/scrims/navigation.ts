import { page } from '@inertiajs/svelte';
const base = '/management/scrims';
const paths = {
    overview: '/scrims',
    negotiation: base,
    matches: base + '/records',
    records: base + '/records',
    builder: base + '/builder',
};
export type Section = keyof typeof paths;
export function context() {
    return new URLSearchParams(page.url.split('?')[1]);
}
export function scrimLink(section: Section, id?: number, from?: Section) {
    const current = context();
    const params = new URLSearchParams();

    for (const key of ['division', 'q', 'page']) {
        const value = current.get(key);

        if (value) {
            params.set(key, value);
        }
    }

    if (section === 'matches') {
        params.set('tab', 'matches');
    }

    if (from) {
        params.set('from', from);
    }

    if (id && section !== 'builder') {
        params.set('match', String(id));
    }

    const path =
        section === 'builder' && id ? `${base}/${id}/builder` : paths[section];

    return params.size ? `${path}?${params}` : path;
}
export function backSection(): Section {
    const from = context().get('from');

    return from === 'matches' || from === 'records' || from === 'negotiation'
        ? from
        : 'overview';
}
