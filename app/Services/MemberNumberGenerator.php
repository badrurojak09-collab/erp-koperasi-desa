<?php

namespace App\Services;

use App\Models\Member;
use Illuminate\Support\Facades\DB;

/**
 * Pembuat nomor anggota otomatis dengan format ANG-2026-0001.
 * Nomor urut dimulai dari 0001 setiap tahun (mengikuti tahun tanggal masuk).
 */
class MemberNumberGenerator
{
    public function prefix(int $tahun): string
    {
        return 'ANG-'.$tahun.'-';
    }

    /**
     * Ambil nomor berikutnya. Panggil di dalam transaksi database agar aman
     * dari dua petugas yang menyimpan bersamaan (lockForUpdate di MySQL).
     */
    public function berikutnya(int $tahun): string
    {
        $prefix = $this->prefix($tahun);

        $terakhir = Member::query()
            ->where('nomor_anggota', 'like', $prefix.'%')
            ->orderByDesc('nomor_anggota')
            ->lockForUpdate()
            ->value('nomor_anggota');

        $urut = 1;
        if ($terakhir) {
            $urut = (int) substr($terakhir, strlen($prefix)) + 1;
        }

        return $prefix.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }

    public function tahunUntuk(?string $tanggalMasuk): int
    {
        if (blank($tanggalMasuk)) {
            return (int) now()->year;
        }

        return (int) substr((string) $tanggalMasuk, 0, 4) ?: (int) now()->year;
    }

    /**
     * Buat anggota baru lengkap dengan nomor anggota di dalam satu transaksi.
     *
     * @param  array<string, mixed>  $data
     */
    public function buat(array $data): Member
    {
        return DB::transaction(function () use ($data) {
            $tahun = $this->tahunUntuk(isset($data['tanggal_masuk']) ? (string) $data['tanggal_masuk'] : null);
            $data['nomor_anggota'] = $this->berikutnya($tahun);

            return Member::create($data);
        });
    }
}
