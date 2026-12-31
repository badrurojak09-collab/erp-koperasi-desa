<?php

namespace App\Services;

use App\Models\Loan;
use App\Models\Member;
use App\Models\MemberClosure;
use App\Models\SavingsTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Penutupan keanggotaan (anggota keluar) dan aktivasi kembali.
 * Semua simpanan dikembalikan (setelah potongan opsional), pinjaman harus lunas/ditolak,
 * dan saldo simpanan setelah aktivasi kembali dimulai dari 0 (transaksi penutupan mengimbangi saldo lama).
 */
class PenutupanService
{
    public function __construct(protected SavingsNumberGenerator $nomorSimpanan) {}

    public function nomorPenutupan(int $tahun): string
    {
        $prefix = 'TUT-'.$tahun.'-';
        $terakhir = MemberClosure::query()
            ->where('nomor_penutupan', 'like', $prefix.'%')
            ->orderByDesc('nomor_penutupan')
            ->lockForUpdate()
            ->value('nomor_penutupan');

        $urut = $terakhir ? (int) substr($terakhir, strlen($prefix)) + 1 : 1;

        return $prefix.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @return array{saldo: array{pokok: float, wajib: float, sukarela: float, total: float}, pinjaman_belum_lunas: mixed, bisa_ditutup: bool}
     */
    public function ringkasan(Member $member): array
    {
        $saldo = app(SavingsService::class)->saldoMember($member);
        $belumLunas = $member->loans()
            ->whereNotIn('status', ['lunas', 'ditolak'])
            ->orderBy('nomor_pinjaman')
            ->get();

        return [
            'saldo' => $saldo,
            'pinjaman_belum_lunas' => $belumLunas,
            'bisa_ditutup' => $member->status === 'aktif' && $belumLunas->isEmpty(),
        ];
    }

    /**
     * @param  array{tanggal: string, potongan?: int|float|string|null, potongan_keterangan?: string|null, metode?: string|null, alasan: string}  $data
     */
    public function tutup(Member $member, array $data, int $userId): MemberClosure
    {
        return DB::transaction(function () use ($member, $data, $userId) {
            $anggota = Member::query()->lockForUpdate()->findOrFail($member->id);

            if ($anggota->status !== 'aktif') {
                throw ValidationException::withMessages([
                    'umum' => 'Anggota ini tidak berstatus aktif sehingga tidak dapat ditutup keanggotaannya.',
                ]);
            }

            $belumLunas = Loan::query()
                ->where('member_id', $anggota->id)
                ->whereNotIn('status', ['lunas', 'ditolak'])
                ->orderBy('nomor_pinjaman')
                ->get();

            if ($belumLunas->isNotEmpty()) {
                $daftar = $belumLunas->map(fn (Loan $l) => $l->nomor_pinjaman.' ('.$l->statusLabel().', sisa '.rupiah($l->sisa_pokok).')')->implode(', ');

                throw ValidationException::withMessages([
                    'umum' => 'Keanggotaan belum dapat ditutup karena masih ada pinjaman yang belum lunas: '.$daftar.'. Lunasi atau tolak pinjaman tersebut terlebih dahulu.',
                ]);
            }

            $alasan = trim((string) ($data['alasan'] ?? ''));
            if (mb_strlen($alasan) < 5) {
                throw ValidationException::withMessages(['alasan' => 'Alasan keluar wajib diisi minimal 5 karakter.']);
            }

            $metode = (string) ($data['metode'] ?? 'tunai');
            if (! in_array($metode, ['tunai', 'transfer'], true)) {
                throw ValidationException::withMessages(['metode' => 'Metode pengembalian tidak dikenal.']);
            }

            $saldo = app(SavingsService::class)->saldoMember($anggota);
            $totalSimpanan = round((float) $saldo['total'], 2);
            $potongan = round((float) ($data['potongan'] ?? 0), 2);

            if ($potongan < 0) {
                throw ValidationException::withMessages(['potongan' => 'Potongan tidak boleh negatif.']);
            }
            if ($potongan > $totalSimpanan + 0.001) {
                throw ValidationException::withMessages([
                    'potongan' => 'Potongan melebihi total simpanan anggota ('.rupiah($totalSimpanan).').',
                ]);
            }

            $dikembalikan = round($totalSimpanan - $potongan, 2);
            $tanggal = Carbon::parse($data['tanggal'])->toDateString();
            $nomor = $this->nomorPenutupan((int) substr($tanggal, 0, 4));

            $transaksi = null;
            if ($totalSimpanan > 0.001) {
                $transaksi = SavingsTransaction::create([
                    'nomor_transaksi' => $this->nomorSimpanan->berikutnya((int) substr($tanggal, 0, 4)),
                    'member_id' => $anggota->id,
                    'jenis' => 'penutupan',
                    'jumlah' => $totalSimpanan,
                    'tanggal' => $tanggal,
                    'keterangan' => 'Penutupan simpanan '.$nomor.($potongan > 0 ? ' (potongan '.rupiah($potongan).')' : ''),
                    'rincian' => [
                        'pokok' => round((float) $saldo['pokok'], 2),
                        'wajib' => round((float) $saldo['wajib'], 2),
                        'sukarela' => round((float) $saldo['sukarela'], 2),
                        'total' => $totalSimpanan,
                        'potongan' => $potongan,
                        'dikembalikan' => $dikembalikan,
                    ],
                    'status' => 'sah',
                    'created_by' => $userId,
                ]);
            }

            $closure = MemberClosure::create([
                'member_id' => $anggota->id,
                'nomor_penutupan' => $nomor,
                'tanggal' => $tanggal,
                'total_simpanan' => $totalSimpanan,
                'total_potongan' => $potongan,
                'total_dikembalikan' => $dikembalikan,
                'rincian_simpanan' => [
                    'pokok' => round((float) $saldo['pokok'], 2),
                    'wajib' => round((float) $saldo['wajib'], 2),
                    'sukarela' => round((float) $saldo['sukarela'], 2),
                ],
                'potongan_keterangan' => blank($data['potongan_keterangan'] ?? null) ? null : trim((string) $data['potongan_keterangan']),
                'metode' => $metode,
                'alasan' => $alasan,
                'savings_transaction_id' => $transaksi?->id,
                'created_by' => $userId,
            ]);

            if ($transaksi) {
                $closure->setRelation('member', $anggota);
                $closure->setRelation('savingsTransaction', $transaksi);
                app(AccountingService::class)->dariPenutupanSimpanan($closure);
            }

            $anggota->update([
                'status' => 'keluar',
                'tanggal_keluar' => $tanggal,
                'alasan_keluar' => $alasan,
            ]);

            app(NotifikasiService::class)->buatPesan('penutupan_simpanan', $anggota, [
                'jumlah' => rupiah($dikembalikan),
                'tanggal' => tanggal_indo($tanggal),
                'sisa' => rupiah(0),
            ], 'TUT-'.$closure->nomor_penutupan);

            return $closure->fresh(['member', 'savingsTransaction', 'creator']);
        });
    }

    /**
     * Aktifkan kembali anggota keluar/nonaktif. Saldo simpanan baru dimulai dari 0.
     */
    public function aktifkanKembali(Member $member, string $alasan, int $userId): Member
    {
        $alasan = trim($alasan);
        if (mb_strlen($alasan) < 5) {
            throw ValidationException::withMessages(['alasan' => 'Alasan aktivasi kembali wajib diisi minimal 5 karakter.']);
        }

        return DB::transaction(function () use ($member, $alasan, $userId) {
            $anggota = Member::query()->lockForUpdate()->findOrFail($member->id);

            if (! in_array($anggota->status, ['keluar', 'nonaktif'], true)) {
                throw ValidationException::withMessages(['umum' => 'Hanya anggota berstatus keluar atau nonaktif yang dapat diaktifkan kembali.']);
            }

            $closure = $anggota->closures()->whereNull('dibuka_kembali_at')->first();
            if ($closure) {
                $closure->update([
                    'dibuka_kembali_at' => now(),
                    'alasan_aktivasi' => $alasan,
                    'diaktifkan_oleh' => $userId,
                ]);
            }

            $anggota->update([
                'status' => 'aktif',
                'tanggal_keluar' => null,
                'alasan_keluar' => null,
            ]);

            return $anggota->fresh();
        });
    }
}
