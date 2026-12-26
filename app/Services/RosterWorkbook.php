<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/** Bounded XLSX I/O for the one-sheet roster template; formulas are never evaluated. */
class RosterWorkbook
{
    public const HEADERS = ['ign', 'pathway', 'status', 'publish_consent', 'username', 'account_uid', 'primary_role', 'secondary_roles', 'is_vehicle_user', 'vehicle_specialties', 'warfare_team', 'warfare_slot', 'warfare_squad', 'detonation_team', 'detonation_slot', 'operation_team', 'operation_slot'];

    private const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    public static function read(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            self::invalid();
        }
        try {
            $workbook = self::part($zip, 'xl/workbook.xml');
            $sheets = $workbook->query('/*[local-name()="workbook"]/*[local-name()="sheets"]/*[local-name()="sheet"]');
            if ($sheets->length < 1) {
                self::invalid('Gunakan satu sheet dari template roster.');
            }
            // Sheet "Roster" adalah sumber data; sheet lain (mis. "Petunjuk") diabaikan.
            $rosterSheet = null;
            foreach ($sheets as $candidate) {
                if (strcasecmp($candidate->getAttribute('name'), 'Roster') === 0) {
                    $rosterSheet = $candidate;

                    break;
                }
            }
            $rosterSheet ??= $sheets[0];
            $rid = $rosterSheet->getAttributeNS(self::REL, 'id');
            $rels = self::part($zip, 'xl/_rels/workbook.xml.rels');
            $sheetPath = null;
            foreach ($rels->query('/*/*[local-name()="Relationship"]') as $rel) {
                if ($rel->getAttribute('Id') === $rid && $rel->getAttribute('Type') === self::REL.'/worksheet' && $rel->getAttribute('TargetMode') !== 'External') {
                    $target = $rel->getAttribute('Target');
                    if (preg_match('~^(?:/xl/)?worksheets/[A-Za-z0-9_-]+\.xml$~D', $target)) {
                        $sheetPath = str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/'.$target;
                    }
                }
            }
            if (! $sheetPath) {
                self::invalid();
            }
            $strings = [];
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                $tree = self::part($zip, 'xl/sharedStrings.xml');
                foreach ($tree->query('/*/*[local-name()="si"]') as $item) {
                    $strings[] = self::text($tree, $item);
                }
            }
            $sheet = self::part($zip, $sheetPath);
            $rows = [];
            $nodes = $sheet->query('/*[local-name()="worksheet"]/*[local-name()="sheetData"]/*[local-name()="row"]');
            if ($nodes->length > 501) {
                self::invalid('Maksimum 500 baris data.');
            }
            $issues = [];
            foreach ($nodes as $node) {
                $r = (int) $node->getAttribute('r');
                if ($r < 1 || $r > 501 || isset($rows[$r])) {
                    self::invalid('Nomor baris tidak valid; gunakan template.');
                }
                $row = array_fill(0, count(self::HEADERS), '');
                $seen = [];
                foreach ($sheet->query('./*[local-name()="c"]', $node) as $cell) {
                    if (! preg_match('/^([A-Z])([1-9][0-9]*)$/D', $cell->getAttribute('r'), $matches) || (int) $matches[2] !== $r) {
                        self::invalid();
                    }
                    $i = ord($matches[1]) - 65;
                    if ($i >= count($row) || isset($seen[$i])) {
                        self::invalid('Kolom tidak sesuai template.');
                    }
                    $seen[$i] = true;
                    $key = 'rows.'.$r.'.'.self::HEADERS[$i];
                    if ($sheet->query('./*[local-name()="f"]', $cell)->length) {
                        $issues[$key] = 'Formula tidak diizinkan.';

                        continue;
                    }
                    $value = $sheet->evaluate('string(./*[local-name()="v"])', $cell);
                    $type = $cell->getAttribute('t');
                    $row[$i] = match ($type) {
                        'inlineStr' => self::text($sheet, $cell),
                        's' => ctype_digit($value) && isset($strings[(int) $value]) ? $strings[(int) $value] : self::invalid(),
                        '', 'n', 'str','b' => $value,
                        default => '',
                    };
                    if ($type === 'e') {
                        $issues[$key] = 'Sel Excel berisi error.';
                    }
                    if (strlen($row[$i]) > 2048) {
                        $issues[$key] = 'Nilai sel terlalu panjang.';
                    }
                    $row[$i] = trim($row[$i]);
                }
                $rows[$r] = $row;
            }
            if ($issues) {
                throw ValidationException::withMessages($issues);
            }
            if (($rows[1] ?? null) !== self::HEADERS) {
                self::invalid('Header tidak cocok dengan template roster.');
            }
            unset($rows[1]);

            return array_filter($rows, fn ($row) => array_filter($row, fn ($v) => $v !== '') !== []);
        } finally {
            $zip->close();
        }
    }

    private static function text(DOMXPath $tree, \DOMNode $node): string
    {
        $value = '';
        foreach ($tree->query('.//*[local-name()="t" and not(ancestor::*[local-name()="rPh"])]', $node) as $t) {
            $value .= $t->textContent;
        }

        return $value;
    }

    private static function part(ZipArchive $zip, string $name): DOMXPath
    {
        $stat = $zip->statName($name);
        if (! $stat || $stat['size'] > 4_000_000 || ! ($xml = $zip->getFromName($name, 4_000_001)) || preg_match('/<!\s*(?:DOCTYPE|ENTITY)/i', $xml) || str_contains($xml, "\0")) {
            self::invalid();
        }
        $doc = new DOMDocument;
        if (! @$doc->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING) || $doc->doctype !== null) {
            self::invalid();
        }

        return new DOMXPath($doc);
    }

    private static function invalid(string $message = 'Workbook XLSX tidak valid.'): never
    {
        throw ValidationException::withMessages(['workbook' => $message]);
    }

    public static function write(array $rows): string
    {
        $dir = storage_path('framework');
        if (! is_dir($dir)) {
            throw new \RuntimeException('Workbook temporary storage unavailable.');
        }
        $path = $dir.DIRECTORY_SEPARATOR.'roster-'.bin2hex(random_bytes(12)).'.xlsx';
        $zip = new ZipArchive;
        try {
            if ($zip->open($path, ZipArchive::CREATE) !== true) {
                throw new \RuntimeException('Cannot write XLSX.');
            }
            $package = 'http://schemas.openxmlformats.org/package/2006/relationships';
            $rel = self::REL;
            $ns = self::NS;
            $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
            $zip->addFromString('_rels/.rels', "<Relationships xmlns=\"$package\"><Relationship Id=\"rId1\" Type=\"$rel/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>");
            $zip->addFromString('xl/workbook.xml', "<workbook xmlns=\"$ns\" xmlns:r=\"$rel\"><sheets><sheet name=\"Roster\" sheetId=\"1\" r:id=\"rId1\"/><sheet name=\"Petunjuk\" sheetId=\"2\" r:id=\"rId2\"/></sheets></workbook>");
            $zip->addFromString('xl/_rels/workbook.xml.rels', "<Relationships xmlns=\"$package\"><Relationship Id=\"rId1\" Type=\"$rel/worksheet\" Target=\"worksheets/sheet1.xml\"/><Relationship Id=\"rId2\" Type=\"$rel/worksheet\" Target=\"worksheets/sheet2.xml\"/><Relationship Id=\"rId3\" Type=\"$rel/styles\" Target=\"styles.xml\"/></Relationships>");

            $zip->addFromString('xl/styles.xml', <<<XML
<styleSheet xmlns="$ns">
<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font></fonts>
<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF995500"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FF174360"/></patternFill></fill></fills>
<borders count="1"><border/></borders>
<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
<cellXfs count="5">
<xf xfId="0" numFmtId="0" fontId="0" fillId="0" borderId="0"/>
<xf xfId="0" fontId="1" fillId="2" applyFont="1" applyFill="1"/>
<xf xfId="0" fontId="1" fillId="3" applyFont="1" applyFill="1"/>
<xf xfId="0" numFmtId="49" applyNumberFormat="1"/>
<xf xfId="0" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>
</cellXfs>
<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>
</styleSheet>
XML);
            $slots = ['starter', 'substitute'];
            $options = ['B' => RosterData::PATHWAYS, 'C' => ['active', 'inactive'], 'D' => [0, 1], 'G' => RosterData::CLASSES, 'I' => [0, 1], 'L' => $slots, 'O' => $slots, 'Q' => $slots];
            $checks = '<dataValidations count="'.count($options).'">';
            foreach ($options as $letter => $values) {
                $choices = implode(',', $values);
                $checks .= '<dataValidation type="list" allowBlank="1" showErrorMessage="1" errorTitle="Pilihan tidak valid" error="Pilih nilai dari daftar." sqref="'.$letter.'2:'.$letter.'501"><formula1>"'.$choices.'"</formula1></dataValidation>';
            }
            $checks .= '</dataValidations>';

            // Sheet "Roster": header + lebar kolom agar mudah dibaca.
            $widths = [28, 18, 16, 22, 22, 26, 18, 26, 22, 32, 22, 20, 22, 24, 22, 24, 22];
            $cols = '<cols>';
            foreach ($widths as $i => $w) {
                $c = $i + 1;
                $cols .= "<col min=\"$c\" max=\"$c\" width=\"$w\" style=\"3\" customWidth=\"1\"/>";
            }
            $cols .= '</cols>';
            $xml = "<worksheet xmlns=\"$ns\"><sheetViews><sheetView workbookViewId=\"0\"><pane xSplit=\"1\" ySplit=\"1\" topLeftCell=\"B2\" activePane=\"bottomRight\" state=\"frozen\"/></sheetView></sheetViews>$cols<sheetData>";
            foreach ($rows as $i => $row) {
                $n = $i + 1;
                $xml .= "<row r=\"$n\">";
                foreach ($row as $j => $value) {
                    $cell = chr(65 + $j).$n;
                    $style = $n === 1 ? ($j < 3 ? 1 : 2) : 3;
                    $xml .= '<c s="'.$style.'" r="'.$cell.'" t="inlineStr"><is><t>'.htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
                }
                $xml .= '</row>';
            }
            $zip->addFromString('xl/worksheets/sheet1.xml', $xml.'</sheetData>'.$checks.'</worksheet>');

            // Sheet "Petunjuk": arahan pengisian; diabaikan saat impor.
            $capacityGuide = [];
            foreach (['warfare', 'detonation', 'operation'] as $division) {
                $quota = GovernanceRules::quota($division);
                $capacityGuide[] = ['Kapasitas per tim: '.ucfirst($division)." starter {$quota['starter']} / substitute {$quota['substitute']}."];
            }
            $guide = [
                ['TEMPLATE IMPOR ROSTER LUXURY ELITE'],
                [''],
                ['Isi data HANYA di sheet "Roster" mulai baris 2. Jangan mengubah baris 1 (header) dan jangan mengganti nama sheet "Roster".'],
                ['Sheet "Petunjuk" ini boleh dihapus atau dibiarkan — tidak dibaca sistem.'],
                [''],
                ['CONTOH · HANYA TIGA KOLOM WAJIB (A–C, WARNA COKELAT)'],
                ['A2 = NamaPemain   |   B2 = casual   |   C2 = active. Ganti NamaPemain dengan IGN asli. D–Q boleh kosong.'],
                ['Impor hanya menambah profil baru. Untuk memperbarui pemain, buka Kelola Roster. Akun login tidak dibuat.'],
                ['ATURAN UMUM'],
                ['Maksimum 500 baris data dan 5 MB per file. Tempel sebagai nilai tanpa formula. Gunakan daftar pilihan untuk kolom dengan opsi tetap.'],
                ['Pilihan jamak dipisah dengan tanda | (contoh: Medic|Recon). Tanpa spasi di sekitar tanda |.'],
                ['UID di kolom F sudah berformat teks. Pertahankan format ini agar angka 0 di depan tidak hilang (format sel: Text).'],
                [''],
                ['KOLOM WAJIB (tidak boleh kosong)'],
                ['ign — nama dalam game persis, unik, maksimum 100 karakter. Contoh: NamaPemain'],
                ['pathway — salah satu (huruf kecil): competitive / trial / casual'],
                ['status — salah satu: active / inactive'],
                [''],
                ['KOLOM OPSIONAL (boleh dikosongkan)'],
                ['publish_consent — kosong = tidak setuju. Isi 1 hanya bila anggota setuju datanya dipublikasikan di web.'],
                ['username — username akun LX (huruf kecil) yang BELUM memiliki profil, agar profil langsung terhubung ke akun itu. Kosongkan bila belum punya akun.'],
                ['account_uid — UID Delta Force (teks, unik, jaga angka 0 di depan).'],
                ['primary_role — salah satu: Assault / Engineer / Medic / Recon'],
                ['secondary_roles — maksimum 4 role, dipisah |. Pilihan sama dengan primary_role.'],
                ['is_vehicle_user — kosong = bukan. Isi 1 bila pengguna kendaraan.'],
                ['vehicle_specialties — hanya boleh diisi bila is_vehicle_user = 1. Maksimum 9, dipisah |. Pilihan: Lav G / Lav AA / FSV / MBT / LT / Amfiby / Assault Boat / Jet / Helicopter'],
                [''],
                ['PENEMPATAN TIM (opsional, tim harus sudah dibuat di dashboard)'],
                ['warfare_team / detonation_team / operation_team — nama tim persis seperti yang terdaftar.'],
                ['warfare_slot / detonation_slot / operation_slot — wajib diisi bila tim diisi: starter atau substitute'],
                ['Contoh Warfare: K2 = nama tim yang terdaftar, L2 = starter. Kosongkan K–M jika belum punya tim.'],
                ['warfare_squad — kode skuad, hanya untuk Warfare, maksimum 32 karakter.'],
                ...$capacityGuide,
                [''],
                ['GAMBAR / FOTO'],
                ['Foto avatar TIDAK diisi lewat Excel. Unggah foto melalui halaman roster di dashboard setelah impor selesai.'],
                [''],
                ['JIKA ADA KESALAHAN'],
                ['Validasi akan menampilkan nomor baris dan kolom yang bermasalah. Perbaiki, lalu validasi ulang sebelum menyimpan.'],
                ['Data hanya tersimpan setelah kamu menekan "Simpan semua baris" pada tahap pratinjau.'],
            ];
            $xml = "<worksheet xmlns=\"$ns\"><cols><col min=\"1\" max=\"1\" width=\"110\" customWidth=\"1\"/></cols><sheetData>";
            foreach ($guide as $i => $line) {
                $n = $i + 1;
                $text = htmlspecialchars((string) ($line[0] ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $heading = $text !== '' && mb_strtoupper($text) === $text;
                $style = $heading ? 2 : 4;
                $height = $text === '' ? 9 : ($heading ? 26 : 46);
                $xml .= '<row r="'.$n.'" ht="'.$height.'" customHeight="1"><c r="A'.$n.'" s="'.$style.'" t="inlineStr"><is><t>'.$text.'</t></is></c></row>';
            }
            $zip->addFromString('xl/worksheets/sheet2.xml', $xml.'</sheetData></worksheet>');
            $zip->close();

            return file_get_contents($path);
        } finally {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
}
