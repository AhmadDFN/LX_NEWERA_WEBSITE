import assert from 'node:assert/strict';
import test from 'node:test';
import { emptyDraft, LIMITS, nameKey } from '../../resources/js/lib/draft.ts';
import {
    previewCsv,
    resultsCsv,
    template,
} from '../../resources/js/lib/draftFiles.ts';

const preview = (text, players = []) =>
    previewCsv(text, players, LIMITS, nameKey);
test('CSV handles UTF-8, embedded separators, quote escapes and optional Pro', () => {
    const rows = preview(template + '"José, ""A""",Pro\r\n東京,\r\n');
    assert.deepEqual(
        rows.map((r) => [r.name, r.pro, r.reason]),
        [
            ['José, "A"', true, ''],
            ['東京', false, ''],
        ],
    );
    assert.equal(preview('Nama;Tipe\nA;pro')[0].pro, true);
    assert.equal(preview('B\tNormal')[0].name, 'B');
    assert.throws(() => preview(template), /Belum/);
});
test('CSV from a spreadsheet keeps its players', () => {
    const read = (text) => preview(text).map((r) => [r.name, r.pro, r.reason]);
    const expected = [
        ['Andi', true, ''],
        ['Budi', false, ''],
    ];
    // Empty cells at the end of a row are not extra columns.
    assert.deepEqual(
        read('Nama;Tipe;;\nAndi;Pro;;\nBudi;;;\n;;;\n').slice(0, 2),
        expected,
    );
    // The template opened as one column, then filled in either way.
    assert.deepEqual(read('"Nama,Tipe";\nAndi;Pro\nBudi;\n'), expected);
    assert.deepEqual(
        read('"Nama,Tipe";\n"Andi,Pro";\n"Budi,Normal";\n'),
        expected,
    );
    // Without that header a comma stays part of the name.
    assert.deepEqual(
        read('Nama;Tipe\n"Andi, B";Pro\n"Budi, C";\n').map((r) => r[0]),
        ['Andi, B', 'Budi, C'],
    );
});
test('CSV records rejected lines, keeps existing names and respects capacity', () => {
    const players = Array.from({ length: 199 }, (_, id) => ({
        id,
        name: 'P' + id,
        pro: false,
    }));
    const rows = preview(
        'p1\n,pro\na,b,c\n"bad\n' +
            'z'.repeat(41) +
            '\nPemain,maybe\nSatu\nsatu\nDua',
        players,
    );
    assert.deepEqual(
        rows.map((r) => r.reason),
        [
            'Nama duplikat',
            'Nama kosong',
            'Lebih dari dua kolom',
            'Tanda kutip salah',
            'Nama terlalu panjang',
            'Tipe tidak dikenal',
            '',
            'Nama duplikat',
            'Daftar penuh',
        ],
    );
    assert.equal(players.length, 199);
    assert.throws(() => preview('a\n'.repeat(1001)), /1.000/);
});
test('CSV protects spreadsheet cells, marks leader and reserves and hides Pro on request', () => {
    const draft = emptyDraft();
    draft.players = [
        { id: 1, name: '=1+2', pro: true },
        { id: 2, name: '"A",B', pro: false },
    ];
    draft.seats[1] = 1;
    draft.leaders[1] = 1;
    draft.factions[0].teams[0].name = ' @cmd';
    const csv = resultsCsv(draft, false);
    assert.ok(csv.includes(`"' @cmd","'=1+2","Ya"`));
    assert.ok(csv.includes('"Cadangan","""A"",B"'));
    assert.doesNotMatch(csv, /Tipe|Pro|Normal/);
    assert.match(resultsCsv(draft, true), /"Pro"/);
});

test('quoted single-column templates keep types without adding the heading', () => {
    const rows = preview('"Nama,Tipe"\n"A,Pro"\n"B,Normal"');
    assert.deepEqual(
        rows.map((r) => [r.name, r.pro]),
        [
            ['A', true],
            ['B', false],
        ],
    );
    assert.throws(() => preview('"Nama,Tipe"'), /Belum/);
});
test('a name-only heading infers separator from the data outside quotes', () => {
    for (const sep of [';', '\t', ',']) {
        const rows = preview(
            'Nama\n\n"A, B"' + sep + 'Pro\nC' + sep + 'Normal',
        );
        assert.deepEqual(
            rows.map((r) => [r.name, r.pro]),
            [
                ['A, B', true],
                ['C', false],
            ],
        );
    }

    assert.equal(preview('Nama\n"A; B"')[0].name, 'A; B');
});
