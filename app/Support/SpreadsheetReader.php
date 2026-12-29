<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;
use InvalidArgumentException;
use ZipArchive;

/**
 * Pembaca berkas CSV dan XLSX ringan tanpa pustaka tambahan.
 */
class SpreadsheetReader
{
    protected const NS_MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    /**
     * Baca berkas menjadi baris-baris sel (array of array of string).
     *
     * @return array<int, array<int, string>>
     */
    public static function baca(string $path, string $namaAsli = ''): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new InvalidArgumentException('Berkas tidak dapat dibaca.');
        }

        $ext = strtolower(pathinfo($namaAsli !== '' ? $namaAsli : $path, PATHINFO_EXTENSION));
        $kepala = (string) file_get_contents($path, false, null, 0, 2);

        if ($ext === 'xlsx' || $kepala === 'PK') {
            return self::bacaXlsx($path);
        }

        if (in_array($ext, ['csv', 'txt', ''], true)) {
            return self::bacaCsv($path);
        }

        throw new InvalidArgumentException('Format berkas tidak didukung. Gunakan XLSX atau CSV.');
    }

    /**
     * @return array<int, array<int, string>>
     */
    protected static function bacaCsv(string $path): array
    {
        $isi = (string) file_get_contents($path);
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi) ?? $isi;

        if ($isi === '') {
            return [];
        }

        if (! mb_check_encoding($isi, 'UTF-8')) {
            $isi = mb_convert_encoding($isi, 'UTF-8', 'Windows-1252');
        }

        $barisPertama = strtok($isi, "\r\n") ?: '';
        $delimiter = ',';
        $hitungan = [',' => substr_count($barisPertama, ','), ';' => substr_count($barisPertama, ';'), "\t" => substr_count($barisPertama, "\t")];
        arsort($hitungan);
        $delimiter = (string) array_key_first($hitungan);
        if ($hitungan[$delimiter] === 0) {
            $delimiter = ',';
        }

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $isi);
        rewind($handle);

        $hasil = [];
        while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            if ($row === [null]) {
                continue;
            }
            $hasil[] = array_map(fn ($v) => $v === null ? '' : trim((string) $v), $row);
        }
        fclose($handle);

        return $hasil;
    }

    /**
     * @return array<int, array<int, string>>
     */
    protected static function bacaXlsx(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new InvalidArgumentException('Ekstensi PHP zip belum aktif. Gunakan format CSV.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new InvalidArgumentException('Berkas XLSX tidak dapat dibuka.');
        }

        try {
            $shared = [];
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($sharedXml !== false) {
                $dom = self::dom($sharedXml);
                $xp = new DOMXPath($dom);
                $xp->registerNamespace('m', self::NS_MAIN);
                foreach ($xp->query('//m:si') as $si) {
                    $teks = '';
                    foreach ($xp->query('.//m:t', $si) as $t) {
                        $teks .= $t->textContent;
                    }
                    $shared[] = $teks;
                }
            }

            $sheetPath = self::sheetPertama($zip, $zip->getFromName('xl/workbook.xml'), $zip->getFromName('xl/_rels/workbook.xml.rels'));
            $sheetXml = $zip->getFromName($sheetPath);
            if ($sheetXml === false) {
                // Coba lokasi umum lainnya.
                foreach (['xl/worksheets/sheet1.xml', 'xl/worksheets/Sheet1.xml'] as $kandidat) {
                    $coba = $zip->getFromName($kandidat);
                    if ($coba !== false) {
                        $sheetXml = $coba;
                        break;
                    }
                }
            }
        } finally {
            $zip->close();
        }

        if (! is_string($sheetXml) || $sheetXml === '') {
            throw new InvalidArgumentException('Lembar kerja XLSX tidak ditemukan.');
        }

        $dom = self::dom($sheetXml);
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('m', self::NS_MAIN);

        $hasil = [];
        foreach ($xp->query('//m:sheetData/m:row') as $rowNode) {
            $sel = [];
            $kolomOtomatis = 0;
            /** @var DOMElement $c */
            foreach ($xp->query('m:c', $rowNode) as $c) {
                $ref = $c->getAttribute('r');
                $idx = $ref !== '' ? self::indexKolom($ref) : $kolomOtomatis;
                $kolomOtomatis = $idx + 1;

                $tipe = $c->getAttribute('t');
                $nilai = '';
                if ($tipe === 'inlineStr') {
                    foreach ($xp->query('.//m:t', $c) as $t) {
                        $nilai .= $t->textContent;
                    }
                } elseif ($tipe === 's') {
                    $v = $xp->query('m:v', $c)->item(0);
                    $nilai = $v !== null ? ($shared[(int) $v->textContent] ?? '') : '';
                } else {
                    $v = $xp->query('m:v', $c)->item(0);
                    $nilai = $v !== null ? $v->textContent : '';
                }

                while (count($sel) < $idx) {
                    $sel[] = '';
                }
                $sel[$idx] = trim($nilai);
            }

            if (array_filter($sel, fn ($v) => $v !== '') !== []) {
                $hasil[] = $sel;
            }
        }

        return $hasil;
    }

    protected static function sheetPertama(ZipArchive $zip, string|false $workbookXml, string|false $relsXml): string
    {
        $default = 'xl/worksheets/sheet1.xml';
        if (! is_string($workbookXml) || ! is_string($relsXml)) {
            return $default;
        }

        $dom = self::dom($workbookXml);
        $xp = new DOMXPath($dom);
        $xp->registerNamespace('m', self::NS_MAIN);
        $xp->registerNamespace('r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $sheet = $xp->query('//m:sheets/m:sheet')->item(0);
        if (! $sheet instanceof DOMElement) {
            return $default;
        }
        $rid = $sheet->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
        if ($rid === '') {
            return $default;
        }

        $relsDom = self::dom($relsXml);
        $relXp = new DOMXPath($relsDom);
        foreach ($relXp->query('//*[local-name()="Relationship"]') as $rel) {
            if ($rel instanceof DOMElement && $rel->getAttribute('Id') === $rid) {
                $target = ltrim($rel->getAttribute('Target'), '/');
                if (str_starts_with($target, 'xl/')) {
                    return $target;
                }
                if (str_starts_with($target, '/')) {
                    return ltrim($target, '/');
                }

                return 'xl/'.$target;
            }
        }

        return $default;
    }

    protected static function dom(string $xml): DOMDocument
    {
        $dom = new DOMDocument;
        $sebelumnya = libxml_use_internal_errors(true);
        $ok = $dom->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($sebelumnya);

        if (! $ok) {
            throw new InvalidArgumentException('Isi berkas XLSX tidak valid.');
        }

        return $dom;
    }

    protected static function indexKolom(string $ref): int
    {
        preg_match('/^([A-Z]+)/i', $ref, $m);
        $huruf = strtoupper($m[1] ?? 'A');
        $index = 0;
        foreach (str_split($huruf) as $h) {
            $index = $index * 26 + (ord($h) - 64);
        }

        return $index - 1;
    }
}
