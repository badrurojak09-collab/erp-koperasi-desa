<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\PayrollPayment;
use App\Models\PayrollPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur penggajian: hitung gaji massal, simpan rincian, finalisasi yang
 * mengunci periode, dan pembayaran per pegawai atau massal. Jurnal dicatat
 * lewat AccountingService dan tidak dobel saat proses diulang.
 */
class PayrollService
{
    public function __construct(protected AccountingService $akuntansi) {}

    /**
     * Hitung ulang draf rincian gaji untuk seluruh pegawai aktif.
     */
    public function hitung(PayrollPeriod $periode, ?int $userId = null): int
    {
        if (! $periode->isDraf()) {
            throw ValidationException::withMessages([
                'periode' => 'Periode '.$periode->nama().' sudah dikunci ('.$periode->statusLabel().') dan tidak dapat dihitung ulang.',
            ]);
        }

        return DB::transaction(function () use ($periode, $userId) {
            $periode->items()->delete();

            $pegawai = Employee::query()->where('status', 'aktif')->orderBy('nama')->get();
            $jumlah = 0;

            foreach ($pegawai as $orang) {
                $this->buatItem($periode, $orang);
                $jumlah++;
            }

            $periode->update([
                'dihitung_oleh' => $userId,
                'dihitung_at' => now(),
            ]);

            return $jumlah;
        });
    }

    /**
     * Susun satu rincian gaji dari data pegawai dan komponen aktifnya.
     */
    public function buatItem(PayrollPeriod $periode, Employee $pegawai): PayrollItem
    {
        $gajiPokok = round((float) $pegawai->gaji_pokok, 2);
        $pendapatan = [['nama' => 'Gaji Pokok', 'jenis' => 'pokok', 'nominal' => $gajiPokok]];
        $potongan = [];

        $komponen = $pegawai->components()->where('aktif', true)->orderBy('id')->get();
        foreach ($komponen as $k) {
            $nominal = round((float) $k->nominal, 2);
            if ($nominal <= 0) {
                continue;
            }
            if ($k->jenis === 'potongan') {
                $potongan[] = ['nama' => $k->nama, 'nominal' => $nominal];
            } else {
                $pendapatan[] = [
                    'nama' => $k->nama,
                    'jenis' => $k->jenis === 'tunjangan_tetap' ? 'tetap' : 'tidak_tetap',
                    'nominal' => $nominal,
                ];
            }
        }

        $total = $this->hitungTotal($gajiPokok, $pendapatan, $potongan);

        return PayrollItem::create([
            'payroll_period_id' => $periode->id,
            'employee_id' => $pegawai->id,
            'gaji_pokok' => $gajiPokok,
            'total_tunjangan_tetap' => $total['tunjangan_tetap'],
            'total_tunjangan_tidak_tetap' => $total['tunjangan_tidak_tetap'],
            'total_pendapatan' => $total['total_pendapatan'],
            'total_potongan' => $total['total_potongan'],
            'gaji_bersih' => $total['gaji_bersih'],
            'rincian_pendapatan' => $pendapatan,
            'rincian_potongan' => $potongan,
        ]);
    }

    /**
     * Perbarui rincian gaji satu pegawai selama periode masih draf.
     *
     * @param  array{gaji_pokok: mixed, tunjangan_tetap?: array, tunjangan_tidak_tetap?: array, potongan?: array, catatan?: mixed}  $data
     */
    public function perbaruiItem(PayrollItem $item, array $data): PayrollItem
    {
        $item->loadMissing('periode');
        if (! $item->periode->isDraf()) {
            throw ValidationException::withMessages([
                'rincian' => 'Rincian gaji terkunci karena periode sudah final atau dibayar.',
            ]);
        }

        $gajiPokok = round((float) $data['gaji_pokok'], 2);
        if ($gajiPokok <= 0) {
            throw ValidationException::withMessages(['gaji_pokok' => 'Gaji pokok wajib lebih dari Rp 0.']);
        }

        $pendapatan = [['nama' => 'Gaji Pokok', 'jenis' => 'pokok', 'nominal' => $gajiPokok]];
        foreach (['tunjangan_tetap' => 'tetap', 'tunjangan_tidak_tetap' => 'tidak_tetap'] as $kunci => $jenis) {
            foreach ((array) ($data[$kunci] ?? []) as $row) {
                $nama = trim((string) ($row['nama'] ?? ''));
                $nominal = round((float) ($row['nominal'] ?? 0), 2);
                if ($nama === '' || $nominal <= 0) {
                    continue;
                }
                $pendapatan[] = ['nama' => $nama, 'jenis' => $jenis, 'nominal' => $nominal];
            }
        }

        $potongan = [];
        foreach ((array) ($data['potongan'] ?? []) as $row) {
            $nama = trim((string) ($row['nama'] ?? ''));
            $nominal = round((float) ($row['nominal'] ?? 0), 2);
            if ($nama === '' || $nominal <= 0) {
                continue;
            }
            $potongan[] = ['nama' => $nama, 'nominal' => $nominal];
        }

        $total = $this->hitungTotal($gajiPokok, $pendapatan, $potongan);

        $item->update([
            'gaji_pokok' => $gajiPokok,
            'total_tunjangan_tetap' => $total['tunjangan_tetap'],
            'total_tunjangan_tidak_tetap' => $total['tunjangan_tidak_tetap'],
            'total_pendapatan' => $total['total_pendapatan'],
            'total_potongan' => $total['total_potongan'],
            'gaji_bersih' => $total['gaji_bersih'],
            'rincian_pendapatan' => $pendapatan,
            'rincian_potongan' => $potongan,
            'catatan' => filled($data['catatan'] ?? null) ? trim((string) $data['catatan']) : null,
        ]);

        return $item->fresh(['employee', 'periode']);
    }

    /**
     * Finalisasi periode: kunci rincian dan catat jurnal beban gaji/tunjangan
     * terhadap utang gaji.
     */
    public function finalisasi(PayrollPeriod $periode, int $userId, ?string $catatan = null): PayrollPeriod
    {
        if (! $periode->isDraf()) {
            throw ValidationException::withMessages([
                'periode' => 'Periode '.$periode->nama().' sudah pernah difinalisasi.',
            ]);
        }
        if ($periode->items()->count() === 0) {
            throw ValidationException::withMessages([
                'periode' => 'Hitung gaji terlebih dahulu sebelum finalisasi.',
            ]);
        }

        return DB::transaction(function () use ($periode, $userId, $catatan) {
            $periode->update([
                'status' => 'final',
                'catatan' => blank($catatan) ? $periode->catatan : trim((string) $catatan),
                'difinalisasi_oleh' => $userId,
                'difinalisasi_at' => now(),
            ]);

            $this->akuntansi->dariFinalisasiGaji($periode->fresh('items'), $userId);

            return $periode->fresh(['items.employee']);
        });
    }

    /**
     * Catat pembayaran satu pegawai. Pembayaran ulang atau edit memperbarui
     * catatan pembayaran yang sama dan jurnalnya, tanpa membuat jurnal baru.
     *
     * @param  array{tanggal: mixed, metode: mixed, catatan?: mixed}  $data
     */
    public function catatPembayaran(PayrollItem $item, array $data, int $userId): PayrollPayment
    {
        $item->loadMissing(['periode', 'employee']);
        $periode = $item->periode;

        if (! in_array($periode->status, ['final', 'dibayar'], true)) {
            throw ValidationException::withMessages([
                'periode' => 'Finalisasi periode terlebih dahulu sebelum mencatat pembayaran gaji.',
            ]);
        }

        return DB::transaction(function () use ($item, $periode, $data, $userId) {
            $tanggal = (string) $data['tanggal'];
            $metode = (string) $data['metode'];
            $catatan = filled($data['catatan'] ?? null) ? trim((string) $data['catatan']) : null;

            $payment = PayrollPayment::query()->where('payroll_item_id', $item->id)->first();
            if ($payment) {
                $payment->update([
                    'tanggal' => $tanggal,
                    'metode' => $metode,
                    'catatan' => $catatan,
                ]);
            } else {
                $payment = PayrollPayment::create([
                    'payroll_period_id' => $periode->id,
                    'payroll_item_id' => $item->id,
                    'nomor' => $this->nomorPembayaran($periode),
                    'tanggal' => $tanggal,
                    'metode' => $metode,
                    'jumlah' => round((float) $item->gaji_bersih, 2),
                    'catatan' => $catatan,
                    'created_by' => $userId,
                ]);
            }

            $item->update([
                'dibayar' => true,
                'tanggal_bayar' => $tanggal,
                'metode_pembayaran' => $metode,
                'catatan_pembayaran' => $catatan,
                'dibayar_oleh' => $userId,
                'dibayar_at' => now(),
            ]);

            $this->akuntansi->dariPembayaranGaji($payment->fresh(['item.employee', 'periode']));
            $this->sinkronStatus($periode->fresh());

            return $payment->fresh(['item.employee', 'periode']);
        });
    }

    /**
     * Bayar massal semua rincian yang belum dibayar. Rincian yang sudah dibayar
     * dilewati sehingga pembayaran berulang tidak membuat jurnal dobel.
     *
     * @param  array{tanggal: mixed, metode: mixed, catatan?: mixed}  $data
     */
    public function bayarMassal(PayrollPeriod $periode, array $data, int $userId): int
    {
        if (! in_array($periode->status, ['final', 'dibayar'], true)) {
            throw ValidationException::withMessages([
                'periode' => 'Finalisasi periode terlebih dahulu sebelum mencatat pembayaran gaji.',
            ]);
        }

        $items = $periode->items()->where('dibayar', false)->with('employee')->orderBy('id')->get();
        $jumlah = 0;

        foreach ($items as $item) {
            $this->catatPembayaran($item, $data, $userId);
            $jumlah++;
        }

        return $jumlah;
    }

    public function nomorPembayaran(PayrollPeriod $periode): string
    {
        $prefix = 'PG-'.$periode->tahun.str_pad((string) $periode->bulan, 2, '0', STR_PAD_LEFT).'-';
        $urut = PayrollPayment::query()->where('payroll_period_id', $periode->id)->count() + 1;

        do {
            $nomor = $prefix.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
            $urut++;
        } while (PayrollPayment::query()->where('nomor', $nomor)->exists());

        return $nomor;
    }

    /**
     * @return array{tunjangan_tetap: float, tunjangan_tidak_tetap: float, total_pendapatan: float, total_potongan: float, gaji_bersih: float}
     */
    public function hitungTotal(float $gajiPokok, array $pendapatan, array $potongan): array
    {
        $tetap = 0.0;
        $tidakTetap = 0.0;
        foreach ($pendapatan as $row) {
            if (($row['jenis'] ?? '') === 'tetap') {
                $tetap += (float) ($row['nominal'] ?? 0);
            } elseif (($row['jenis'] ?? '') === 'tidak_tetap') {
                $tidakTetap += (float) ($row['nominal'] ?? 0);
            }
        }
        $totalPendapatan = round($gajiPokok + $tetap + $tidakTetap, 2);
        $totalPotongan = round(array_sum(array_map(fn ($r) => (float) ($r['nominal'] ?? 0), $potongan)), 2);

        return [
            'tunjangan_tetap' => round($tetap, 2),
            'tunjangan_tidak_tetap' => round($tidakTetap, 2),
            'total_pendapatan' => $totalPendapatan,
            'total_potongan' => $totalPotongan,
            'gaji_bersih' => round($totalPendapatan - $totalPotongan, 2),
        ];
    }

    protected function sinkronStatus(PayrollPeriod $periode): void
    {
        if ($periode->status === 'draf') {
            return;
        }
        $adaItem = $periode->items()->exists();
        $belum = $periode->items()->where('dibayar', false)->exists();

        if ($adaItem && ! $belum) {
            $periode->update(['status' => 'dibayar']);
        }
    }
}
