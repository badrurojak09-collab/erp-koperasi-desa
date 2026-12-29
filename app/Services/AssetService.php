<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetDepreciation;
use App\Models\AssetMutation;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Logika manajemen aset: penyusutan per periode (idempoten termasuk jurnal),
 * perbaikan, pindah lokasi, dan disposal aset.
 */
class AssetService
{
    public function __construct(protected AccountingService $akuntansi) {}

    /**
     * Jalankan penyusutan untuk satu periode (YYYY-MM) untuk semua aset aktif.
     * Idempoten: aset yang sudah punya baris penyusutan pada periode itu dilewati,
     * sehingga jurnalnya juga tidak dibuat ulang.
     *
     * @return array{periode: string, dibuat: int, dilewati: int, total_beban: float}
     */
    public function jalankanPenyusutan(string $periode, ?int $userId = null): array
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
            throw ValidationException::withMessages(['periode' => 'Format periode harus YYYY-MM, contoh 2026-12.']);
        }

        $awal = Carbon::createFromFormat('Y-m', $periode)->startOfMonth();
        $tanggal = $awal->copy()->endOfMonth()->toDateString();
        $this->akuntansi->pastikanPeriodeTerbuka($tanggal, 'Penyusutan aset');

        $dibuat = 0;
        $dilewati = 0;
        $totalBeban = 0.0;

        $assets = Asset::query()
            ->where('status', 'aktif')
            ->whereDate('tanggal_perolehan', '<=', $tanggal)
            ->orderBy('id')
            ->get();

        foreach ($assets as $asset) {
            if (AssetDepreciation::query()->where('asset_id', $asset->id)->where('periode', $periode)->exists()) {
                $dilewati++;

                continue;
            }

            $akumulasiLama = round((float) AssetDepreciation::query()->where('asset_id', $asset->id)->sum('beban'), 2);
            $nilaiBukuAwal = round((float) $asset->harga_perolehan - $akumulasiLama, 2);
            $sisaMaksimal = round($nilaiBukuAwal - (float) $asset->nilai_sisa, 2);
            if ($sisaMaksimal <= 0.005) {
                $dilewati++;

                continue;
            }

            $umurBulan = max(1, (int) $asset->umur_ekonomis * 12);
            if ($asset->metode === 'saldo_menurun') {
                $beban = round($nilaiBukuAwal * (2 / $umurBulan), 2);
            } else {
                $beban = round(((float) $asset->harga_perolehan - (float) $asset->nilai_sisa) / $umurBulan, 2);
            }

            $beban = round(min($beban, $sisaMaksimal), 2);
            if ($beban <= 0.005) {
                $dilewati++;

                continue;
            }

            DB::transaction(function () use ($asset, $periode, $tanggal, $beban, $akumulasiLama, $userId) {
                $dep = AssetDepreciation::create([
                    'asset_id' => $asset->id,
                    'periode' => $periode,
                    'tanggal' => $tanggal,
                    'beban' => $beban,
                    'akumulasi' => round($akumulasiLama + $beban, 2),
                    'nilai_buku' => round((float) $asset->harga_perolehan - $akumulasiLama - $beban, 2),
                    'created_by' => $userId,
                ]);

                $jurnal = $this->akuntansi->dariPenyusutanAset($dep);
                if ($jurnal) {
                    $dep->update(['journal_id' => $jurnal->id]);
                }
            });

            $dibuat++;
            $totalBeban += $beban;
        }

        return [
            'periode' => $periode,
            'dibuat' => $dibuat,
            'dilewati' => $dilewati,
            'total_beban' => round($totalBeban, 2),
        ];
    }

    /**
     * @param  array{tanggal: string, keterangan?: string|null, biaya?: mixed}  $data
     */
    public function perbaikan(Asset $asset, array $data, int $userId): AssetMutation
    {
        if ($asset->status !== 'aktif') {
            throw ValidationException::withMessages(['asset' => 'Hanya aset berstatus aktif yang dapat diperbaiki.']);
        }

        return DB::transaction(function () use ($asset, $data, $userId) {
            $biaya = round((float) ($data['biaya'] ?? 0), 2);
            if ($biaya <= 0) {
                throw ValidationException::withMessages(['biaya' => 'Biaya perbaikan harus lebih dari Rp 0.']);
            }

            $mutation = AssetMutation::create([
                'asset_id' => $asset->id,
                'tanggal' => $data['tanggal'],
                'jenis' => 'perbaikan',
                'keterangan' => blank($data['keterangan'] ?? null) ? null : trim((string) $data['keterangan']),
                'biaya' => $biaya,
                'created_by' => $userId,
            ]);

            $jurnal = $this->akuntansi->dariPerbaikanAset($mutation, $asset);
            if ($jurnal) {
                $mutation->update(['journal_id' => $jurnal->id]);
            }

            return $mutation->fresh(['asset', 'journal']);
        });
    }

    /**
     * @param  array{tanggal: string, keterangan?: string|null, lokasi_baru: string}  $data
     */
    public function pindahLokasi(Asset $asset, array $data, int $userId): AssetMutation
    {
        return DB::transaction(function () use ($asset, $data, $userId) {
            $mutation = AssetMutation::create([
                'asset_id' => $asset->id,
                'tanggal' => $data['tanggal'],
                'jenis' => 'pindah_lokasi',
                'keterangan' => blank($data['keterangan'] ?? null) ? null : trim((string) $data['keterangan']),
                'lokasi_baru' => trim((string) $data['lokasi_baru']),
                'created_by' => $userId,
            ]);
            $asset->update(['lokasi' => trim((string) $data['lokasi_baru'])]);

            return $mutation->fresh(['asset']);
        });
    }

    /**
     * Disposal / penghapusan aset: kurangi aset tetap & akumulasi penyusutan,
     * catat kas masuk nilai jual, dan selisih laba/rugi ke beban/pendapatan lain-lain.
     *
     * @param  array{tanggal: string, keterangan?: string|null, nilai_jual?: mixed}  $data
     */
    public function disposal(Asset $asset, array $data, int $userId): AssetMutation
    {
        if ($asset->status !== 'aktif') {
            throw ValidationException::withMessages(['asset' => 'Aset ini sudah tidak berstatus aktif.']);
        }

        return DB::transaction(function () use ($asset, $data, $userId) {
            $nilaiJual = round((float) ($data['nilai_jual'] ?? 0), 2);
            $akumulasi = round((float) AssetDepreciation::query()->where('asset_id', $asset->id)->sum('beban'), 2);

            $mutation = AssetMutation::create([
                'asset_id' => $asset->id,
                'tanggal' => $data['tanggal'],
                'jenis' => 'disposal',
                'keterangan' => blank($data['keterangan'] ?? null) ? null : trim((string) $data['keterangan']),
                'nilai_jual' => $nilaiJual,
                'created_by' => $userId,
            ]);

            $jurnal = $this->akuntansi->dariDisposalAset($mutation, $asset, $akumulasi);
            if ($jurnal) {
                $mutation->update(['journal_id' => $jurnal->id]);
            }

            $asset->update(['status' => $nilaiJual > 0 ? 'dijual' : 'dihapus']);

            return $mutation->fresh(['asset', 'journal']);
        });
    }
}
