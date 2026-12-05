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
            if ($sheets->length !== 1) {
                self::invalid('Gunakan satu sheet dari template roster.');
            }
            $rid = $sheets[0]->getAttributeNS(self::REL, 'id');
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
            $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
            $zip->addFromString('_rels/.rels', "<Relationships xmlns=\"$package\"><Relationship Id=\"rId1\" Type=\"$rel/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>");
            $zip->addFromString('xl/workbook.xml', "<workbook xmlns=\"$ns\" xmlns:r=\"$rel\"><sheets><sheet name=\"Roster\" sheetId=\"1\" r:id=\"rId1\"/></sheets></workbook>");
            $zip->addFromString('xl/_rels/workbook.xml.rels', "<Relationships xmlns=\"$package\"><Relationship Id=\"rId1\" Type=\"$rel/worksheet\" Target=\"worksheets/sheet1.xml\"/></Relationships>");
            $xml = "<worksheet xmlns=\"$ns\"><sheetData>";
            foreach ($rows as $i => $row) {
                $n = $i + 1;
                $xml .= "<row r=\"$n\">";
                foreach ($row as $j => $value) {
                    $cell = chr(65 + $j).$n;
                    $xml .= '<c r="'.$cell.'" t="inlineStr"><is><t>'.htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
                }
                $xml .= '</row>';
            }
            $zip->addFromString('xl/worksheets/sheet1.xml', $xml.'</sheetData></worksheet>');
            $zip->close();

            return file_get_contents($path);
        } finally {
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
}
