import type { workspaceIcons } from './workspaceIcons';

export type ModuleTab = { id: string; title: string; href: string };

type Module = {
    id: string;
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
    id: string,
    title: string,
    href: string,
    icon: Module['icon'],
    tabs: ModuleTab[] = [],
): Module {
    return { id, title, href, icon, tabs };
}

export function workspaceNavigation(
    role: string | null | undefined,
    url: string,
) {
    const path =
        new URL(url, 'https://lx.invalid').pathname.replace(/\/+$/, '') || '/';
    const admin = role === 'management' || role === 'superadmin';
    const area = role === 'superadmin' ? '/superadmin' : '/management';
    const lobby = module('lobby', 'Lobby', '/dashboard', 'LayoutGrid');
    const scrim = module('scrim', 'Scrim Center', '/scrims', 'Swords');
    const calendar = module(
        'calendar',
        'Jadwal LX',
        '/calendar',
        'CalendarDays',
    );
    const roster = module(
        'roster',
        'Roster',
        admin ? '/management/roster' : '/roster',
        'Users',
    );
    const people = [roster];
    const groups = [
        {
            label: 'Operations',
            items: [
                lobby,
                scrim,
                calendar,
                module(
                    'records',
                    'Battle Records',
                    '/battle-records',
                    'ChartColumn',
                ),
            ],
        },
        { label: 'People', items: people },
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
                'accounts',
                'Akun & Pengurus',
                `${area}/accounts`,
                'ClipboardList',
                [
                    {
                        id: 'accounts',
                        title: 'Akun',
                        href: `${area}/accounts`,
                    },
                    {
                        id: 'staff',
                        title: 'Pengurus',
                        href: '/management/staff',
                    },
                ],
            ),
        );
        groups.push(
            {
                label: 'Public Content',
                items: [
                    module(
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
                ],
            },
            {
                label: 'Governance',
                items: [
                    module(
                        'system',
                        'Sistem',
                        systemTabs[0].href,
                        'ShieldCheck',
                        systemTabs,
                    ),
                ],
            },
        );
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
        path,
        tabs: active?.tabs ?? [],
        activeTab: active && owner?.[2],
    };
}
