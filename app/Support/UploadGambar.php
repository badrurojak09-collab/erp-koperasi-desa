<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * Penyimpanan gambar unggahan langsung ke public/uploads agar tidak
 * memerlukan symlink storage:link di cPanel.
 */
class UploadGambar
{
    protected const EKSTENSI_DIIZINKAN = ['jpg', 'jpeg', 'png', 'webp'];

    public static function simpan(UploadedFile $file, string $folder): string
    {
        $folder = trim($folder, '/');
        $tujuan = public_path('uploads/'.$folder);

        if (! is_dir($tujuan)) {
            @mkdir($tujuan, 0755, true);
        }

        $ext = strtolower((string) ($file->guessExtension() ?: $file->getClientOriginalExtension()));
        if (! in_array($ext, self::EKSTENSI_DIIZINKAN, true)) {
            $ext = strtolower((string) $file->getClientOriginalExtension());
        }
        if (! in_array($ext, self::EKSTENSI_DIIZINKAN, true)) {
            $ext = 'jpg';
        }

        $nama = $folder.'-'.date('YmdHis').'-'.bin2hex(random_bytes(6)).'.'.$ext;
        $file->move($tujuan, $nama);

        return 'uploads/'.$folder.'/'.$nama;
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
