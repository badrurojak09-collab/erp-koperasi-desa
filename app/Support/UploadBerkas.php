<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * Penyimpanan berkas administrasi (PDF, gambar, dokumen) di public/uploads.
 */
class UploadBerkas
{
    protected const EKSTENSI_DIIZINKAN = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx'];

    public static function simpan(UploadedFile $file, string $folder): array
    {
        $folder = trim($folder, '/');
        $tujuan = public_path('uploads/'.$folder);

        if (! is_dir($tujuan)) {
            @mkdir($tujuan, 0755, true);
        }

        $ext = strtolower((string) ($file->getClientOriginalExtension() ?: $file->guessExtension()));
        if (! in_array($ext, self::EKSTENSI_DIIZINKAN, true)) {
            $ext = 'bin';
        }

        $nama = $folder.'-'.date('YmdHis').'-'.bin2hex(random_bytes(6)).'.'.$ext;
        $namaAsli = mb_substr($file->getClientOriginalName(), 0, 200);
        $file->move($tujuan, $nama);

        return ['path' => 'uploads/'.$folder.'/'.$nama, 'nama' => $namaAsli];
    }

    public static function hapus(?string $path): void
    {
        if (! $path || ! str_starts_with($path, 'uploads/')) {
            return;
        }

        $penuh = public_path($path);
        if (is_file($penuh)) {
            @unlink($penuh);
        }
    }
}
