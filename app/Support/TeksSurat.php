<?php

namespace App\Support;

/**
 * Pembersih dan pemformat teks surat. Hanya menerima tag sederhana:
 * p, br, strong, b, em, i, ul, ol, li, blockquote. Atribut dibuang.
 */
class TeksSurat
{
    public const TAG_DIIZINKAN = '<p><br><strong><b><em><i><ul><ol><li><blockquote>';

    public static function bersihkan(?string $html): string
    {
        $html = (string) $html;
        $html = str_replace(["\r\n", "\r"], "\n", $html);
        $html = trim($html);

        if ($html === '') {
            return '';
        }

        // Teks polos tanpa tag: ubah baris baru menjadi <br>.
        if (! preg_match('/<(p|br|ul|ol|li|strong|b|em|i|blockquote)\b/i', $html)) {
            return nl2br(e($html), false);
        }

        // Buang seluruh atribut pada tag yang diizinkan.
        $html = preg_replace('/<(p|br|strong|b|em|i|ul|ol|li|blockquote)\b[^>]*>/i', '<$1>', $html) ?? '';
        $html = preg_replace('/<\/(p|strong|b|em|i|ul|ol|li|blockquote)\s*>/i', '</$1>', $html) ?? '';
        $html = strip_tags($html, self::TAG_DIIZINKAN);

        return trim($html);
    }

    public static function kosong(?string $html): bool
    {
        $teks = trim(str_replace(["\xc2\xa0", "\u{00A0}"], ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return $teks === '';
    }

    public static function teks(?string $html): string
    {
        return trim(html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * @param  array<string, string>  $data
     */
    public static function gantiPlaceholder(?string $html, array $data): string
    {
        $cari = [];
        $ganti = [];
        foreach ($data as $kunci => $nilai) {
            $cari[] = '{'.$kunci.'}';
            $ganti[] = (string) $nilai;
        }

        return str_replace($cari, $ganti, (string) $html);
    }
}
