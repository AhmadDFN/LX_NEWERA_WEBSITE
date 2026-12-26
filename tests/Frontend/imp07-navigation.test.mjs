import assert from 'node:assert/strict';
import test from 'node:test';
import { workspaceNavigation } from '../../resources/js/lib/workspaceNavigation.ts';

test('effective role filters groups, destinations and mobile shortcuts', () => {
    for (const role of ['user', 'management', 'superadmin']) {
        const { groups, primary } = workspaceNavigation(role, '/dashboard');
        const links = groups.flatMap((group) =>
            group.items.map((item) => item.href),
        );
        assert.deepEqual(
            primary.map((item) => item.href),
            ['/dashboard', '/scrims', '/calendar', '/roster'],
        );
        assert.equal(new Set(links).size, links.length);
        assert.ok(!links.some((link) => link.includes('discord')));
        assert.equal(
            links.some((link) => link.startsWith('/superadmin')),
            role === 'superadmin',
        );
        assert.equal(
            links.some((link) => link.startsWith('/management')),
            role !== 'user',
        );

        if (role === 'user') {
            continue;
        }

        const urls = (label) =>
            groups
                .find((group) => group.label === label)
                .items.map((item) => item.href);
        assert.ok(urls('People').includes('/management/accounts'));
        assert.ok(urls('People').includes('/management/roster/import'));
        assert.deepEqual(urls('Public Content'), [
            '/management/content',
            '/management/settings',
            '/management/alliance/campaigns',
        ]);
    }
});

test('exact workspace owns nested routes and record tabs', () => {
    for (const [url, id] of Object.entries({
        '/management/roster/import/?page=1': 'import',
        '/management/players': 'manage-roster',
        '/management/scrims/records?tab=matches#top': 'matches',
        '/management/scrims/records': 'media',
        '/management/calendar': 'calendar',
        '/superadmin/system': 'system',
        '/settings/security': 'security',
        '/management/logs?entry=2': 'audit',
    })) {
        assert.equal(workspaceNavigation('superadmin', url).active, id);
    }
});
