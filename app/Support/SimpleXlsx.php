<?php

namespace App\Support;

use RuntimeException;

/**
 * Pembaca dan penulis .xlsx sederhana tanpa pustaka tambahan (tanpa ekstensi zip).
 * Cukup untuk impor data hasil tes: membaca lembar pertama sebagai teks, dan membuat template.
 */
final class SimpleXlsx
{
    /**
     * Baca lembar pertama menjadi daftar baris (array string).
     *
     * @return list<list<string>>
     */
    public static function read(string $path): array
    {
        $files = self::unzip((string) file_get_contents($path));
        $shared = [];
        if (isset($files['xl/sharedStrings.xml'])) {
            $xml = self::xml($files['xl/sharedStrings.xml']);
            foreach ($xml->si as $si) {
                $shared[] = self::text($si);
            }
        }

        $sheet = self::firstSheetPath($files);
        if (! isset($files[$sheet])) {
            throw new RuntimeException('Lembar kerja tidak ditemukan di file Excel.');
        }

        $rows = [];
        $xml = self::xml($files[$sheet]);
        foreach ($xml->sheetData->row ?? [] as $row) {
            $line = [];
            $next = 0;
            foreach ($row->c as $c) {
                $col = isset($c['r']) ? self::colIndex((string) $c['r']) : $next;
                $type = (string) ($c['t'] ?? '');
                $v = match ($type) {
                    's' => $shared[(int) $c->v] ?? '',
                    'inlineStr' => self::text($c->is),
                    'b' => ((string) $c->v) === '1' ? 'TRUE' : 'FALSE',
                    default => (string) $c->v,
                };
                for ($i = count($line); $i < $col; $i++) {
                    $line[$i] = '';
                }
                $line[$col] = $v;
                $next = $col + 1;
            }
            $rows[] = array_values($line);
        }

        return $rows;
    }

    /**
     * Buat .xlsx dari beberapa lembar. Semua sel ditulis sebagai teks, kecuali angka bulat.
     *
     * @param array<string, list<list<string|int|null>>> $sheets nama lembar => baris
     */
    public static function write(array $sheets): string
    {
        $names = array_keys($sheets);
        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .implode('', array_map(fn ($i) => '<Override PartName="/xl/worksheets/sheet'.($i + 1).'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>', array_keys($names)))
                .'</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                .'</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'
                .implode('', array_map(fn ($i) => '<sheet name="'.self::esc($names[$i]).'" sheetId="'.($i + 1).'" r:id="rId'.($i + 1).'"/>', array_keys($names)))
                .'</sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .implode('', array_map(fn ($i) => '<Relationship Id="rId'.($i + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.($i + 1).'.xml"/>', array_keys($names)))
                .'</Relationships>',
        ];

        foreach (array_values($sheets) as $i => $rows) {
            $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
            foreach ($rows as $r => $row) {
                $xml .= '<row r="'.($r + 1).'">';
                foreach (array_values($row) as $c => $v) {
                    if ($v === null || $v === '') {
                        continue;
                    }
                    $ref = self::colName($c).($r + 1);
                    $xml .= is_int($v)
                        ? '<c r="'.$ref.'"><v>'.$v.'</v></c>'
                        : '<c r="'.$ref.'" t="inlineStr"><is><t xml:space="preserve">'.self::esc((string) $v).'</t></is></c>';
                }
                $xml .= '</row>';
            }
            $files['xl/worksheets/sheet'.($i + 1).'.xml'] = $xml.'</sheetData></worksheet>';
        }

        return self::zip($files);
    }

    // ------------------------------------------------------------------ xml

    private static function xml(string $s): \SimpleXMLElement
    {
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($s, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_COMPACT);
        libxml_use_internal_errors($prev);
        if ($xml === false) {
            throw new RuntimeException('Isi file Excel tidak bisa dibaca.');
        }

        return $xml;
    }

    /** Teks sel (termasuk teks kaya: beberapa <r><t>). */
    private static function text(?\SimpleXMLElement $node): string
    {
        if ($node === null) {
            return '';
        }
        if (isset($node->t)) {
            return (string) $node->t;
        }
        $out = '';
        foreach ($node->r ?? [] as $r) {
            $out .= (string) $r->t;
        }

        return $out;
    }

    /** @param array<string, string> $files */
    private static function firstSheetPath(array $files): string
    {
        if (! isset($files['xl/workbook.xml'], $files['xl/_rels/workbook.xml.rels'])) {
            return 'xl/worksheets/sheet1.xml';
        }
        $wb = self::xml($files['xl/workbook.xml']);
        $sheet = $wb->sheets->sheet[0] ?? null;
        if ($sheet === null) {
            return 'xl/worksheets/sheet1.xml';
        }
        $rid = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
        foreach (self::xml($files['xl/_rels/workbook.xml.rels'])->Relationship as $rel) {
            if ((string) $rel['Id'] === $rid) {
                $target = ltrim((string) $rel['Target'], '/');

                return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private static function colIndex(string $ref): int
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper($ref));
        $n = 0;
        foreach (str_split($letters) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return max(0, $n - 1);
    }

    private static function colName(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26).$s;
        }

        return $s;
    }

    private static function esc(string $s): string
    {
        $s = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $s) ?? '';

        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    // ------------------------------------------------------------------ zip

    /** @return array<string, string> nama file => isi */
    private static function unzip(string $data): array
    {
        $eocd = strrpos($data, "PK\x05\x06");
        if ($eocd === false || strlen($data) < $eocd + 22) {
            throw new RuntimeException('File bukan file Excel (.xlsx) yang sah.');
        }
        $e = unpack('vdisk/vcdisk/ventries/vtotal/Vsize/Voffset', substr($data, $eocd + 4, 16));
        $pos = $e['offset'];
        $out = [];
        for ($k = 0; $k < $e['total']; $k++) {
            if (substr($data, $pos, 4) !== "PK\x01\x02") {
                throw new RuntimeException('Struktur file Excel rusak.');
            }
            $h = unpack('vmethod/Vtime/Vcrc/Vcsize/Vusize/vnlen/velen/vclen/vdisk/viattr/Veattr/Vlocal', substr($data, $pos + 10, 36));
            $name = substr($data, $pos + 46, $h['nlen']);
            $pos += 46 + $h['nlen'] + $h['elen'] + $h['clen'];

            if (! str_ends_with($name, '.xml') && ! str_ends_with($name, '.rels')) {
                continue;
            }
            if ($h['usize'] > 50 * 1024 * 1024) {
                throw new RuntimeException('File Excel terlalu besar.');
            }
            $l = unpack('vnlen/velen', substr($data, $h['local'] + 26, 4));
            $raw = substr($data, $h['local'] + 30 + $l['nlen'] + $l['elen'], $h['csize']);
            $content = match ($h['method']) {
                0 => $raw,
                8 => @gzinflate($raw, 50 * 1024 * 1024),
                default => false,
            };
            if ($content === false) {
                throw new RuntimeException('File Excel memakai kompresi yang tidak didukung.');
            }
            $out[$name] = $content;
        }

        return $out;
    }

    /** @param array<string, string> $files */
    private static function zip(array $files): string
    {
        $body = '';
        $central = '';
        foreach ($files as $name => $content) {
            $comp = (string) gzdeflate($content, 6);
            $crc = crc32($content);
            $offset = strlen($body);
            $common = pack('vvvvvVVVvv', 20, 0x0800, 8, 0, 0x21, $crc, strlen($comp), strlen($content), strlen($name), 0);
            $body .= "PK\x03\x04".$common.$name.$comp;
            $central .= "PK\x01\x02".pack('v', 20).$common.pack('vvvVV', 0, 0, 0, 0, $offset).$name;
        }

        return $body.$central."PK\x05\x06".pack('vvvvVVv', 0, 0, count($files), count($files), strlen($central), strlen($body), 0);
    }
}
