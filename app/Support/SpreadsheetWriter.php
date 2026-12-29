<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Penulis berkas CSV dan XLSX ringan tanpa pustaka tambahan.
 * XLSX dibuat dari XML SpreadsheetML minimal dan dikemas dengan ZipArchive.
 */
class SpreadsheetWriter
{
    public static function csv(array $baris): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            throw new RuntimeException('Tidak dapat membuat berkas CSV.');
        }

        // BOM UTF-8 agar Excel membaca huruf non-ASCII dengan benar.
        fwrite($handle, "\xEF\xBB\xBF");

        foreach ($baris as $row) {
            fputcsv($handle, array_map(fn ($v) => $v === null ? '' : (string) $v, $row), ',', '"', '');
        }

        rewind($handle);
        $isi = stream_get_contents($handle);
        fclose($handle);

        return (string) $isi;
    }

    public static function xlsx(array $baris, string $namaSheet = 'Data'): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip belum aktif. Gunakan format CSV.');
        }

        $namaSheet = preg_replace('/[\\\\\/\?\*\[\]:]+/', ' ', $namaSheet) ?: 'Data';
        $namaSheet = mb_substr(trim($namaSheet), 0, 31);

        $sheetData = '';
        foreach (array_values($baris) as $i => $row) {
            $noBaris = $i + 1;
            $sel = '';
            foreach (array_values($row) as $j => $nilai) {
                $teks = $nilai === null ? '' : (string) $nilai;
                if ($teks === '') {
                    continue;
                }
                $ref = self::namaKolom($j).$noBaris;
                $gaya = $noBaris === 1 ? ' s="1"' : '';
                $sel .= '<c r="'.$ref.'" t="inlineStr"'.$gaya.'><is><t xml:space="preserve">'
                    .self::xml($teks).'</t></is></c>';
            }
            if ($sel !== '') {
                $sheetData .= '<row r="'.$noBaris.'">'.$sel.'</row>';
            }
        }

        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                .'</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                .'</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                .'<sheets><sheet name="'.self::xml($namaSheet).'" sheetId="1" r:id="rId1"/></sheets>'
                .'</workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                .'</Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
                .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
                .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
                .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                .'<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
                .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
                .'</styleSheet>',
            'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<sheetData>'.$sheetData.'</sheetData></worksheet>',
        ];

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        if ($tmp === false) {
            throw new RuntimeException('Tidak dapat membuat berkas XLSX sementara.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmp);
            throw new RuntimeException('Tidak dapat membuka arsip XLSX.');
        }

        foreach ($files as $nama => $isi) {
            $zip->addFromString($nama, $isi);
        }
        $zip->close();

        $hasil = file_get_contents($tmp);
        @unlink($tmp);

        return (string) $hasil;
    }

    public static function namaKolom(int $index): string
    {
        $nama = '';
        $index++;
        while ($index > 0) {
            $sisa = ($index - 1) % 26;
            $nama = chr(65 + $sisa).$nama;
            $index = intdiv($index - 1, 26);
        }

        return $nama;
    }

    protected static function xml(string $teks): string
    {
        return htmlspecialchars($teks, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
