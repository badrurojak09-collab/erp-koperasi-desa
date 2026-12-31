<?php

namespace App\Services;

use App\Models\IncomingLetter;
use App\Models\LetterType;
use App\Models\OutgoingLetter;
use App\Support\Pengaturan;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Nomor surat keluar dan nomor agenda surat masuk otomatis.
 * Nomor urut dihitung per jenis (surat keluar) dan per tahun.
 */
class PersuratanNumberGenerator
{
    /**
     * @return array{nomor: string, nomor_urut: int, tahun: int, kode_klasifikasi: string|null}
     */
    public function suratKeluar(LetterType $jenis, CarbonInterface|string $tanggal): array
    {
        $carbon = $tanggal instanceof CarbonInterface ? $tanggal : Carbon::parse($tanggal);
        $tahun = (int) $carbon->year;

        $terakhir = OutgoingLetter::query()
            ->where('jenis', $jenis->kode)
            ->where('tahun', $tahun)
            ->lockForUpdate()
            ->max('nomor_urut');
        $urut = ((int) $terakhir) + 1;

        $format = (string) Pengaturan::get('format_nomor_surat', config('persuratan.format_nomor_surat'));
        $nomor = $this->format($format, $this->dataFormat($jenis, $carbon, $urut));
        // Hindari bentrok bila dua jenis memakai kode klasifikasi yang sama.
        $percobaan = 0;
        while (OutgoingLetter::query()->where('nomor', $nomor)->exists() && $percobaan < 1000) {
            $urut++;
            $nomor = $this->format($format, $this->dataFormat($jenis, $carbon, $urut));
            $percobaan++;
        }

        return [
            'nomor' => $nomor,
            'nomor_urut' => $urut,
            'tahun' => $tahun,
            'kode_klasifikasi' => $jenis->kode_klasifikasi,
        ];
    }

    /**
     * @return array{nomor_agenda: string, nomor_urut: int, tahun: int}
     */
    public function agendaMasuk(CarbonInterface|string $tanggal, ?LetterType $jenis = null): array
    {
        $carbon = $tanggal instanceof CarbonInterface ? $tanggal : Carbon::parse($tanggal);
        $tahun = (int) $carbon->year;

        $terakhir = IncomingLetter::query()
            ->where('tahun', $tahun)
            ->lockForUpdate()
            ->max('nomor_urut');
        $urut = ((int) $terakhir) + 1;

        $format = (string) Pengaturan::get('format_agenda_masuk', config('persuratan.format_agenda_masuk'));
        $nomor = $this->format($format, $this->dataFormat($jenis, $carbon, $urut, true));
        $percobaan = 0;
        while (IncomingLetter::query()->where('nomor_agenda', $nomor)->exists() && $percobaan < 1000) {
            $urut++;
            $nomor = $this->format($format, $this->dataFormat($jenis, $carbon, $urut, true));
            $percobaan++;
        }

        return ['nomor_agenda' => $nomor, 'nomor_urut' => $urut, 'tahun' => $tahun];
    }

    /**
     * @return array<string, string>
     */
    protected function dataFormat(?LetterType $jenis, CarbonInterface $carbon, int $urut, bool $masuk = false): array
    {
        return [
            'nomor' => str_pad((string) $urut, 3, '0', STR_PAD_LEFT),
            'nomor_4' => str_pad((string) $urut, 4, '0', STR_PAD_LEFT),
            'kode' => (string) ($jenis?->kode_klasifikasi ?: ($masuk ? 'AG' : '000')),
            'kode_jenis' => (string) ($jenis?->kode ?? ($masuk ? 'masuk' : 'surat')),
            'jenis' => $masuk ? 'SURAT MASUK' : mb_strtoupper((string) ($jenis?->nama ?? 'SURAT')),
            'romawi' => self::romawi($carbon->month),
            'bulan' => str_pad((string) $carbon->month, 2, '0', STR_PAD_LEFT),
            'tahun' => (string) $carbon->year,
        ];
    }

    /**
     * @param  array<string, string>  $data
     */
    public function format(string $format, array $data): string
    {
        $format = trim($format) !== '' ? trim($format) : '{nomor}/{kode}/{romawi}/{tahun}';
        $cari = [];
        $ganti = [];
        foreach ($data as $kunci => $nilai) {
            $cari[] = '{'.$kunci.'}';
            $ganti[] = (string) $nilai;
        }

        return trim(str_replace($cari, $ganti, $format));
    }

    public static function romawi(int $bulan): string
    {
        return [
            1 => 'I', 'II', 'III', 'IV', 'V', 'VI',
            'VII', 'VIII', 'IX', 'X', 'XI', 'XII',
        ][$bulan] ?? (string) $bulan;
    }
}
