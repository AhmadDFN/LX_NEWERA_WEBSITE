import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
const source = path => readFileSync(`resources/js/${path}`, 'utf8');

test('Discord hold removes workspace destinations', () => {
    for (const p of ['components/AppSidebar.svelte','pages/admin/Overview.svelte','layouts/app/AppNexusLayout.svelte']) {
        assert.equal(source(p).includes('/superadmin/discord'), false, p);
    }
});
test('Calendar publication controls respect the hold', async () => {
    for (const p of ['EventEditor','ScrimEventDrawer']) {
        assert.ok(source(`components/calendar/${p}.svelte`).includes('{#if discordPublicationEnabled &&'));
    }

    const policy = await import('../../resources/js/lib/workspace-policy.ts');
    assert.equal(policy.discordPublicationEnabled, false);
});
test('Preview permits navigation, exit and logout but not writes', async () => {
    assert.ok(source('components/ViewAsBanner.svelte').includes('Hanya baca'));
    const { previewAllows } = await import('../../resources/js/lib/workspace-policy.ts');

    for (const [method, path, expected] of [['get','/dashboard',true],['delete','/view-as',true],['post','/logout',true],['post','/view-as',false],['patch','/settings/profile',false],['delete','/management/players/1',false]]) {
        assert.equal(previewAllows(method, path), expected);
    }
});
