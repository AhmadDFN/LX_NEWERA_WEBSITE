import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { compile } from 'svelte/compiler';

for (const [page, action] of [
    ['auth/Login', /masuk dengan kata sandi dan kode 2FA/i],
    ['settings/Security', /konfirmasi 2FA.*keluar.*masuk kembali/i],
]) {
    test(`${page}: panduan akses pengurus`, () => {
        const source = readFileSync(`resources/js/pages/${page}.svelte`, 'utf8');
        compile(source, { filename: `${page}.svelte` });
        const copy = source.split('</script>').at(-1).replace(/\s+/g, ' ');
        assert.match(copy, /Management dan Superadmin/i);
        assert.match(copy, /verifikasi email.*Profil/i);
        assert.match(copy, /passkey saja tidak cukup/i);
        assert.match(copy, action);
    });
}
