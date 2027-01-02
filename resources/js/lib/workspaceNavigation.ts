import type { workspaceIcons } from './workspaceIcons';

export type ModuleTab = { id: string; title: string; href: string };

type Module = {
    id: string;
    code: string;
    title: string;
    href: string;
    icon: keyof typeof workspaceIcons;
    tabs: ModuleTab[];
};

// Every workspace address belongs to one module, whichever role area it uses.
const owners: [prefix: string, module: string, tab?: string][] = [
    ['/dashboard', 'lobby'],
    ['/scrims', 'scrim'],
    ['/management/scrims', 'scrim'],
    ['/calendar', 'calendar'],
    ['/management/calendar', 'calendar'],
    ['/battle-records', 'records'],
    ['/roster', 'roster'],
    ['/management/roster', 'roster'],
    ['/management/players', 'roster'],
    ['/management/accounts', 'accounts', 'accounts'],
    ['/superadmin/accounts', 'accounts', 'accounts'],
    ['/management/staff', 'accounts', 'staff'],
    ['/management/content', 'public', 'content'],
    ['/superadmin/content', 'public', 'content'],
    ['/management/settings', 'public', 'recruitment'],
    ['/management/alliance', 'public', 'alliance'],
    ['/superadmin/system', 'system', 'settings'],
    ['/management/logs', 'system', 'audit'],
    ['/superadmin/logs', 'system', 'audit'],
];

function module(
    code: string,
    id: string,
    title: string,
    href: string,
    icon: Module['icon'],
    tabs: ModuleTab[] = [],
): Module {
    return { id, code, title, href, icon, tabs };
}

export function workspaceNavigation(
    role: string | null | undefined,
    url: string,
) {
    const location = new URL(url, 'https://lx.invalid');
    const path = location.pathname.replace(/\/+$/, '') || '/';
    const admin = role === 'management' || role === 'superadmin';
    const area = role === 'superadmin' ? '/superadmin' : '/management';
    const lobby = module(
        '01',
        'lobby',
        'Lobby & Command Hub',
        '/dashboard',
        'LayoutGrid',
    );
    const scrim = module(
        '02',
        'scrim',
        'Scrim Center & RSVP',
        '/scrims',
        'Swords',
    );
    const calendar = module(
        '03',
        'calendar',
        'Jadwal LX (WIB)',
        '/calendar',
        'CalendarDays',
    );
    const roster = module(
        '05',
        'roster',
        'Anggota & Tim',
        admin ? '/management/roster' : '/roster',
        'Users',
    );
    const people = [roster];
    const groups = [
        { label: 'Core Hub', items: [lobby] },
        {
            label: 'Operations',
            items: [
                scrim,
                calendar,
                module(
                    '04',
                    'records',
                    'Battle Records & WR',
                    '/battle-records',
                    'ChartColumn',
                ),
            ],
        },
        { label: 'People & Roster', items: people },
    ];

    if (admin) {
        const audit = { id: 'audit', title: 'Audit', href: `${area}/logs` };
        const systemTabs =
            role === 'superadmin'
                ? [
                      {
                          id: 'settings',
                          title: 'Pengaturan',
                          href: '/superadmin/system',
                      },
                      audit,
                  ]
                : [audit];

        people.push(
            module(
                '06',
                'accounts',
                'Akun & Profil Pengurus',
                `${area}/accounts`,
                'ClipboardList',
                [
                    {
                        id: 'accounts',
                        title:
                            role === 'superadmin'
                                ? 'Akun Login'
                                : 'Akun Anggota',
                        href: `${area}/accounts`,
                    },
                    ...(role === 'superadmin'
                        ? [
                              {
                                  id: 'staff-accounts',
                                  title: 'Akun Pengurus',
                                  href: '/superadmin/accounts?role=management',
                              },
                          ]
                        : []),
                    {
                        id: 'staff',
                        title: 'Profil Pengurus',
                        href: '/management/staff',
                    },
                ],
            ),
        );
        groups.push({
            label: 'Public & Governance',
            items: [
                module(
                    '07',
                    'public',
                    'Konten Publik',
                    '/management/content',
                    'Globe',
                    [
                        {
                            id: 'content',
                            title: 'Konten',
                            href: '/management/content',
                        },
                        {
                            id: 'recruitment',
                            title: 'Rekrutmen',
                            href: '/management/settings',
                        },
                        {
                            id: 'alliance',
                            title: 'LX Alliance',
                            href: '/management/alliance/campaigns',
                        },
                    ],
                ),
                module(
                    '08',
                    'system',
                    'Sistem',
                    systemTabs[0].href,
                    'ShieldCheck',
                    systemTabs,
                ),
            ],
        });
    }

    const owner = owners.find(
        ([prefix]) => path === prefix || path.startsWith(`${prefix}/`),
    );
    const active = groups
        .flatMap((group) => group.items)
        .find((item) => item.id === owner?.[1]);

    return {
        groups,
        primary: [lobby, scrim, calendar, roster],
        active: active?.id,
        module: active,
        path,
        tabs: active?.tabs ?? [],
        activeTab:
            active &&
            (role === 'superadmin' &&
            path === '/superadmin/accounts' &&
            location.searchParams.get('role') === 'management'
                ? 'staff-accounts'
                : owner?.[2]),
    };
}
