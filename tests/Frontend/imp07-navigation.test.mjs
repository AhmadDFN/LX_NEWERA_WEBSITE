import assert from 'node:assert/strict';
import test from 'node:test';
import { workspaceNavigation } from '../../resources/js/lib/workspaceNavigation.ts';

const modules = (role) =>
    workspaceNavigation(role, '/dashboard').groups.flatMap((g) => g.items);

test('every role gets one destination per job', () => {
    assert.deepEqual(modules('user').map((m) => m.id),
        ['lobby', 'scrim', 'calendar', 'records', 'roster']);

    for (const role of ['management', 'superadmin']) {
        assert.deepEqual(modules(role).map((m) => m.id),
            ['lobby', 'scrim', 'calendar', 'records', 'roster', 'accounts', 'public', 'system']);
        assert.equal(new Set(modules(role).map((m) => m.href)).size, 8);
    }

    const href = (role, id) => modules(role).find((m) => m.id === id).href;
    assert.equal(href('user', 'roster'), '/roster');
    assert.equal(href('management', 'roster'), '/management/roster');
    assert.equal(href('management', 'accounts'), '/management/accounts');
    assert.equal(href('superadmin', 'accounts'), '/superadmin/accounts');
    assert.equal(href('management', 'system'), '/management/logs');
    assert.equal(href('superadmin', 'system'), '/superadmin/system');
    assert.ok(!modules('management').some((m) => m.href.startsWith('/superadmin')));
    assert.ok(!modules('superadmin').some((m) => m.href.includes('discord')));
});

test('modules are numbered and grouped like the approved mockup', () => {
    const groups = workspaceNavigation('superadmin', '/dashboard').groups;
    assert.deepEqual(groups.map((g) => g.label),
        ['Core Hub', 'Operations', 'People & Roster', 'Public & Governance']);
    assert.deepEqual(groups.flatMap((g) => g.items).map((m) => `${m.code} ${m.title}`), [
        '01 Lobby & Command Hub', '02 Scrim Center & RSVP', '03 Jadwal LX (WIB)',
        '04 Battle Records & WR', '05 Anggota & Tim', '06 Akun & Profil Pengurus',
        '07 Konten Publik', '08 Sistem']);
    assert.deepEqual(modules('user').map((m) => m.code), ['01', '02', '03', '04', '05']);
});

test('old addresses keep exactly one active module and tab', () => {
    for (const [url, module, tab] of [
        ['/management/scrims/records?tab=matches', 'scrim', undefined],
        ['/management/scrims/12/builder', 'scrim', undefined],
        ['/management/calendar', 'calendar', undefined],
        ['/roster', 'roster', undefined],
        ['/management/players', 'roster', undefined],
        ['/management/roster/import/?page=1', 'roster', undefined],
        ['/management/accounts', 'accounts', 'accounts'],
        ['/superadmin/accounts?page=2', 'accounts', 'accounts'],
        ['/management/staff', 'accounts', 'staff'],
        ['/superadmin/accounts?role=management', 'accounts', 'staff-accounts'],
        ['/superadmin/content', 'public', 'content'],
        ['/management/settings', 'public', 'recruitment'],
        ['/management/alliance/campaigns', 'public', 'alliance'],
        ['/management/logs?entry=2', 'system', 'audit'],
        ['/superadmin/logs', 'system', 'audit'],
        ['/superadmin/system', 'system', 'settings'],
        ['/settings/security', undefined, undefined],
    ]) {
        const result = workspaceNavigation('superadmin', url);
        assert.equal(result.active, module, url);
        assert.equal(result.activeTab, tab, url);
    }

    assert.deepEqual(workspaceNavigation('management', '/management/logs').tabs.map((t) => t.id), ['audit']);
    assert.deepEqual(workspaceNavigation('superadmin', '/superadmin/logs').tabs.map((t) => t.id), ['settings', 'audit']);
});
