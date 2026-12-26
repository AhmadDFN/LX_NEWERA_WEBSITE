import type { workspaceIcons } from './workspaceIcons';

function link(
    id: string,
    title: string,
    href: string,
    icon: keyof typeof workspaceIcons,
) {
    return { id, title, href, icon };
}

export function workspaceNavigation(
    role: string | null | undefined,
    url: string,
) {
    const current = new URL(url, 'https://lx.invalid');
    const path = current.pathname.replace(/\/+$/, '') || '/';
    const lobby = link('lobby', 'Lobby', '/dashboard', 'LayoutGrid');
    const scrim = link('scrim', 'Scrim Center', '/scrims', 'Swords');
    const calendar = link('calendar', 'Jadwal LX', '/calendar', 'CalendarDays');
    const roster = link('roster', 'Roster', '/roster', 'Users');
    const primary = [lobby, scrim, calendar, roster];
    const operations = [
        lobby,
        scrim,
        calendar,
        link(
            'records',
            'Battle Records & WR',
            '/battle-records',
            'ChartColumn',
        ),
    ];
    const people = [roster];
    const groups = [
        { label: 'Operations', items: operations },
        { label: 'People', items: people },
    ];

    if (role === 'management' || role === 'superadmin') {
        operations.push(
            link('command', 'Management', '/management', 'ClipboardList'),
            link(
                'matches',
                'Pertandingan',
                '/management/scrims/records?tab=matches',
                'ClipboardList',
            ),
            link(
                'media',
                'Hasil Media & VOD',
                '/management/scrims/records',
                'History',
            ),
            link('audit', 'Audit Operasional', '/management/logs', 'History'),
        );
        people.push(
            link(
                'manage-roster',
                'Roster & Tim',
                '/management/roster',
                'Users',
            ),
            link('members', 'Akun Member', '/management/accounts', 'Users'),
            link(
                'import',
                'Impor Roster XLSX',
                '/management/roster/import',
                'ClipboardList',
            ),
            link('staff', 'Pengurus LX', '/management/staff', 'Users'),
        );
        groups.push({
            label: 'Public Content',
            items: [
                link('public', 'Konten Publik', '/management/content', 'Globe'),
                link(
                    'recruit',
                    'Rekrutmen',
                    '/management/settings',
                    'RadioTower',
                ),
                link(
                    'alliance',
                    'LX Alliance',
                    '/management/alliance/campaigns',
                    'Handshake',
                ),
            ],
        });
    }

    if (role === 'superadmin') {
        groups.push({
            label: 'Governance',
            items: [
                link(
                    'gov-overview',
                    'Ringkasan Sistem',
                    '/superadmin',
                    'ShieldCheck',
                ),
                link(
                    'system',
                    'System Governance',
                    '/superadmin/system',
                    'ShieldCheck',
                ),
                link(
                    'gov-accounts',
                    'Akun & Hak Akses',
                    '/superadmin/accounts',
                    'Users',
                ),
                link(
                    'gov-content',
                    'Konten Owner',
                    '/superadmin/content',
                    'Globe',
                ),
                link(
                    'gov-logs',
                    'Audit Governance',
                    '/superadmin/logs',
                    'History',
                ),
            ],
        });
    }

    groups.push({
        label: 'Personal',
        items: [
            link('account', 'Profil', '/settings/profile', 'Users'),
            link('security', 'Keamanan', '/settings/security', 'ShieldCheck'),
            link('appearance', 'Tampilan', '/settings/appearance', 'Settings'),
            link('portal', 'Kunjungi Website', '/', 'Globe'),
        ],
    });
    const target = path
        .replace(/^\/management\/(scrims|calendar)(?=\/|$)/, '/$1')
        .replace(
            /^\/management\/(players|teams)(?=\/|$)/,
            '/management/roster',
        );
    const active = groups
        .flatMap((group) => group.items)
        .filter((item) => {
            const [href, query] = item.href.split('?');

            if (query && current.searchParams.get('tab') !== 'matches') {
                return false;
            }

            const route = href.startsWith('/management/scrims/')
                ? path
                : target;

            return route === href || route.startsWith(`${href}/`);
        })
        .sort((a, b) => b.href.length - a.href.length)[0]?.id;

    return { groups, primary, active, path };
}
