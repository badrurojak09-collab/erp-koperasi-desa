<?php

namespace App\Services;

use App\Models\Member;
use App\Models\SavingsCorrection;
use App\Models\SavingsTransaction;
use App\Support\Pengaturan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Aturan bisnis simpanan: pencatatan setoran/penarikan, saldo per jenis,
 * simpanan wajib massal, serta pengajuan dan persetujuan koreksi.
 *
 * Saldo hanya menghitung transaksi berstatus "sah". Transaksi yang dibatalkan
 * atau dikoreksi tetap tersimpan sebagai riwayat, tetapi tidak dihitung.
 */
class SavingsService
{
    public function __construct(protected SavingsNumberGenerator $nomor) {}

    /**
     * Saldo anggota per jenis simpanan (hanya transaksi sah).
     *
     * @return array{pokok: float, wajib: float, sukarela: float, total: float}
     */
    public function saldoMember(Member $member): array
    {
        $baris = SavingsTransaction::query()
            ->where('member_id', $member->id)
            ->where('status', 'sah')
            ->selectRaw('jenis, COALESCE(SUM(jumlah), 0) AS total')
            ->groupBy('jenis')
            ->pluck('total', 'jenis');

        $pokok = (float) ($baris['pokok'] ?? 0);
        $wajib = (float) ($baris['wajib'] ?? 0);
        $sukarela = (float) ($baris['sukarela'] ?? 0) - (float) ($baris['penarikan'] ?? 0);

        // Transaksi penutupan mengimbangi saldo lama sehingga saldo setelah anggota keluar menjadi 0.
        $penutupan = SavingsTransaction::query()
            ->where('member_id', $member->id)
            ->where('jenis', 'penutupan')
            ->where('status', 'sah')
            ->get(['rincian', 'jumlah']);

        foreach ($penutupan as $trx) {
            $rincian = $trx->rincian ?? [];
            $pokok -= (float) ($rincian['pokok'] ?? 0);
            $wajib -= (float) ($rincian['wajib'] ?? 0);
            $sukarela -= (float) ($rincian['sukarela'] ?? 0);
        }

        $pokok = max(0.0, round($pokok, 2));
        $wajib = max(0.0, round($wajib, 2));
        $sukarela = max(0.0, round($sukarela, 2));

        return [
            'pokok' => $pokok,
            'wajib' => $wajib,
            'sukarela' => $sukarela,
            'total' => $pokok + $wajib + $sukarela,
        ];
    }

    /**
     * Total saldo simpanan seluruh anggota (hanya transaksi sah).
     */
    public function totalSaldoSemua(): float
    {
        return (float) SavingsTransaction::query()
            ->where('status', 'sah')
            ->selectRaw("COALESCE(SUM(CASE WHEN jenis IN ('penarikan','penutupan') THEN -jumlah ELSE jumlah END), 0) AS total")
            ->value('total');
    }

    /**
     * Catat satu transaksi simpanan (setoran atau penarikan).
     *
     * @param  array{member_id: int|string, jenis: string, jumlah: int|float|string, tanggal: string, keterangan?: string|null}  $data
     */
    public function catat(array $data, ?int $userId = null): SavingsTransaction
    {
        return DB::transaction(function () use ($data, $userId) {
            // Kunci baris anggota agar dua transaksi bersamaan tidak membuat saldo minus.
            $member = Member::query()->lockForUpdate()->findOrFail($data['member_id']);

            if ($member->status === 'keluar') {
                throw ValidationException::withMessages([
                    'member_id' => 'Anggota '.$member->nama.' sudah keluar dan tidak dapat membuat transaksi simpanan baru.',
                ]);
            }

            $jenis = (string) $data['jenis'];
            $jumlah = round((float) $data['jumlah'], 2);

            if (! array_key_exists($jenis, SavingsTransaction::daftarJenis()) || $jenis === 'penutupan') {
                throw ValidationException::withMessages(['jenis' => 'Jenis simpanan tidak dikenal.']);
            }

            if ($jumlah <= 0) {
                throw ValidationException::withMessages(['jumlah' => 'Jumlah harus lebih dari Rp 0.']);
            }

            if ($jenis === 'pokok') {
                $penutupanTerakhir = SavingsTransaction::query()
                    ->where('member_id', $member->id)
                    ->where('jenis', 'penutupan')
                    ->where('status', 'sah')
                    ->max('id');

                $sudahAda = SavingsTransaction::query()
                    ->where('member_id', $member->id)
                    ->where('jenis', 'pokok')
                    ->where('status', 'sah')
                    ->when($penutupanTerakhir, fn ($q) => $q->where('id', '>', $penutupanTerakhir))
                    ->exists();

                if ($sudahAda) {
                    throw ValidationException::withMessages([
                        'jenis' => 'Simpanan pokok untuk anggota ini sudah tercatat. Simpanan pokok hanya dibayar sekali.',
                    ]);
                }
            }

            if ($jenis === 'penarikan') {
                $saldo = $this->saldoMember($member);
                if ($jumlah > $saldo['sukarela'] + 0.001) {
                    throw ValidationException::withMessages([
                        'jumlah' => 'Penarikan melebihi saldo Simpanan Sukarela anggota (saldo saat ini '.rupiah($saldo['sukarela']).').',
                    ]);
                }
            }

            $tanggal = Carbon::parse($data['tanggal'])->toDateString();
            $nomor = $this->nomor->berikutnya((int) substr($tanggal, 0, 4));

            $transaksi = SavingsTransaction::create([
                'nomor_transaksi' => $nomor,
                'member_id' => $member->id,
                'jenis' => $jenis,
                'jumlah' => $jumlah,
                'tanggal' => $tanggal,
                'keterangan' => blank($data['keterangan'] ?? null) ? null : trim((string) $data['keterangan']),
                'status' => 'sah',
                'created_by' => $userId,
            ]);

            app(AccountingService::class)->dariSimpanan($transaksi->setRelation('member', $member));

            $saldoBaru = $this->saldoMember($member);
            $jenisNotif = $jenis === 'penarikan' ? 'penarikan' : 'simpanan_masuk';
            app(NotifikasiService::class)->buatPesan($jenisNotif, $member, [
                'jumlah' => rupiah($jumlah),
                'tanggal' => tanggal_indo($tanggal),
                'sisa' => rupiah($saldoBaru['total']),
            ], $transaksi->nomor_transaksi);

            return $transaksi;
        });
    }

    /**
     * Catat simpanan wajib bulanan untuk banyak anggota dan banyak bulan sekaligus.
     * Anggota yang sudah tercatat pada bulan tersebut dilewati (tidak dobel).
     *
     * @param  array<int, int|string>  $memberIds
     * @return array{berhasil: int, dilewati: int, total: float, nominal: float, rincian: array<int, array{status: string, pesan: string}>}
     */
    public function catatWajibMassal(array $memberIds, string $bulanMulai, int $jumlahBulan, ?int $userId = null): array
    {
        try {
            $mulai = Carbon::createFromFormat('!Y-m', $bulanMulai)->startOfMonth();
        } catch (Throwable) {
            throw ValidationException::withMessages(['bulan_mulai' => 'Format bulan mulai tidak valid.']);
        }

        if ($jumlahBulan < 1 || $jumlahBulan > 12) {
            throw ValidationException::withMessages(['jumlah_bulan' => 'Jumlah bulan harus antara 1 sampai 12.']);
        }

        $nominal = (float) Pengaturan::angka('simpanan_wajib');
        if ($nominal <= 0) {
            throw ValidationException::withMessages(['umum' => 'Nominal simpanan wajib belum diatur di Pengaturan.']);
        }

        $members = Member::query()->whereIn('id', $memberIds)->orderBy('nama')->get();
        if ($members->isEmpty()) {
            throw ValidationException::withMessages(['member_ids' => 'Pilih minimal satu anggota.']);
        }

        $berhasil = 0;
        $dilewati = 0;
        $total = 0.0;
        $rincian = [];

        foreach ($members as $member) {
            if ($member->status !== 'aktif') {
                $dilewati++;
                $rincian[] = ['status' => 'dilewati', 'pesan' => $member->nama.' ('.$member->nomor_anggota.') — bukan anggota aktif, dilewati.'];

                continue;
            }

            for ($b = 0; $b < $jumlahBulan; $b++) {
                $bulan = $mulai->copy()->addMonths($b);
                $label = bulan_tahun_indo($bulan);

                $sudahTercatat = SavingsTransaction::query()
                    ->where('member_id', $member->id)
                    ->where('jenis', 'wajib')
                    ->where('status', 'sah')
                    ->whereBetween('tanggal', [
                        $bulan->copy()->startOfMonth()->toDateString(),
                        $bulan->copy()->endOfMonth()->toDateString(),
                    ])
                    ->exists();

                if ($sudahTercatat) {
                    $dilewati++;
                    $rincian[] = ['status' => 'dilewati', 'pesan' => $member->nama.' — simpanan wajib '.$label.' sudah tercatat, dilewati.'];

                    continue;
                }

                try {
                    $tanggal = $bulan->copy()->day(min(10, $bulan->daysInMonth))->toDateString();
                    $this->catat([
                        'member_id' => $member->id,
                        'jenis' => 'wajib',
                        'jumlah' => $nominal,
                        'tanggal' => $tanggal,
                        'keterangan' => 'Simpanan wajib '.$label,
                    ], $userId);

                    $berhasil++;
                    $total += $nominal;
                } catch (Throwable $e) {
                    $dilewati++;
                    $rincian[] = ['status' => 'gagal', 'pesan' => $member->nama.' — '.$label.': '.$e->getMessage()];
                }
            }
        }

        return [
            'berhasil' => $berhasil,
            'dilewati' => $dilewati,
            'total' => $total,
            'nominal' => $nominal,
            'rincian' => $rincian,
            'bulan_mulai' => $mulai->format('Y-m'),
            'jumlah_bulan' => $jumlahBulan,
        ];
    }

    /**
     * Riwayat transaksi anggota berurutan naik, dilengkapi saldo Sukarela berjalan.
     *
     * @return Collection<int, SavingsTransaction>
     */
    public function riwayatBerjalan(Member $member): Collection
    {
        $riwayat = SavingsTransaction::query()
            ->where('member_id', $member->id)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $saldoSukarela = 0.0;
        foreach ($riwayat as $trx) {
            if ($trx->status === 'sah') {
                if ($trx->jenis === 'sukarela') {
                    $saldoSukarela += (float) $trx->jumlah;
                } elseif ($trx->jenis === 'penarikan') {
                    $saldoSukarela -= (float) $trx->jumlah;
                } elseif ($trx->jenis === 'penutupan') {
                    $saldoSukarela = max(0, $saldoSukarela - (float) ($trx->rincian['sukarela'] ?? 0));
                }
            }
            $trx->setAttribute('saldo_sukarela_setelah', $saldoSukarela);
        }

        return $riwayat;
    }

    /**
     * Ajukan pembatalan atau koreksi transaksi. Belum mengubah saldo sampai disetujui.
     *
     * @param  array{jumlah?: int|float|string, tanggal?: string, keterangan?: string|null}  $dataBaru
     */
    public function ajukanKoreksi(SavingsTransaction $transaksi, string $tipe, string $alasan, array $dataBaru, int $userId): SavingsCorrection
    {
        if (! array_key_exists($tipe, SavingsCorrection::daftarTipe())) {
            throw ValidationException::withMessages(['tipe' => 'Tipe koreksi tidak dikenal.']);
        }

        if (trim($alasan) === '') {
            throw ValidationException::withMessages(['alasan' => 'Alasan wajib diisi.']);
        }

        return DB::transaction(function () use ($transaksi, $tipe, $alasan, $dataBaru, $userId) {
            $trx = SavingsTransaction::query()->lockForUpdate()->findOrFail($transaksi->id);

            if ($trx->status !== 'sah') {
                throw ValidationException::withMessages(['umum' => 'Hanya transaksi berstatus sah yang dapat dikoreksi atau dibatalkan.']);
            }

            $menunggu = SavingsCorrection::query()
                ->where('savings_transaction_id', $trx->id)
                ->where('status', 'menunggu')
                ->exists();

            if ($menunggu) {
                throw ValidationException::withMessages(['umum' => 'Transaksi ini masih memiliki pengajuan koreksi yang menunggu persetujuan.']);
            }

            $payload = null;
            if ($tipe === 'koreksi') {
                $jumlah = round((float) ($dataBaru['jumlah'] ?? $trx->jumlah), 2);
                if ($jumlah <= 0) {
                    throw ValidationException::withMessages(['jumlah' => 'Jumlah hasil koreksi harus lebih dari Rp 0.']);
                }
                if (blank($dataBaru['tanggal'] ?? null)) {
                    throw ValidationException::withMessages(['tanggal' => 'Tanggal hasil koreksi wajib diisi.']);
                }
                $tanggal = Carbon::parse($dataBaru['tanggal'])->toDateString();
                $keterangan = blank($dataBaru['keterangan'] ?? null) ? null : trim((string) $dataBaru['keterangan']);

                $payload = [
                    'jumlah' => $jumlah,
                    'tanggal' => $tanggal,
                    'keterangan' => $keterangan,
                ];
            }

            return SavingsCorrection::create([
                'savings_transaction_id' => $trx->id,
                'tipe' => $tipe,
                'alasan' => trim($alasan),
                'data_baru' => $payload,
                'status' => 'menunggu',
                'diajukan_oleh' => $userId,
            ]);
        });
    }

    /**
     * Setujui koreksi/pembatalan lalu terapkan. Transaksi asal tidak dihapus.
     */
    public function setujuiKoreksi(SavingsCorrection $koreksi, int $userId, ?string $catatan = null): void
    {
        DB::transaction(function () use ($koreksi, $userId, $catatan) {
            $k = SavingsCorrection::query()->lockForUpdate()->findOrFail($koreksi->id);

            if ($k->status !== 'menunggu') {
                throw ValidationException::withMessages(['koreksi' => 'Pengajuan ini sudah diputuskan sebelumnya.']);
            }

            $trx = SavingsTransaction::query()->lockForUpdate()->findOrFail($k->savings_transaction_id);

            if ($trx->status !== 'sah') {
                throw ValidationException::withMessages(['koreksi' => 'Transaksi asal sudah tidak berstatus sah.']);
            }

            Member::query()->lockForUpdate()->findOrFail($trx->member_id);

            if ($k->tipe === 'pembatalan') {
                $this->pastikanSaldoSukarelaAman($trx->member_id, $trx->id, null);
                $trx->update(['status' => 'dibatalkan']);
                app(AccountingService::class)->balikSimpanan($trx, $k->alasan, $userId);
            } else {
                $baru = $k->data_baru ?? [];
                $jumlah = round((float) ($baru['jumlah'] ?? $trx->jumlah), 2);
                if ($jumlah <= 0) {
                    throw ValidationException::withMessages(['koreksi' => 'Jumlah hasil koreksi harus lebih dari Rp 0.']);
                }

                $tanggal = Carbon::parse($baru['tanggal'] ?? $trx->tanggal)->toDateString();
                $this->pastikanSaldoSukarelaAman($trx->member_id, $trx->id, [
                    'jenis' => $trx->jenis,
                    'jumlah' => $jumlah,
                ]);

                $keterangan = trim((string) ($baru['keterangan'] ?? $trx->keterangan ?? ''));
                $keterangan = trim($keterangan.' [Koreksi dari '.$trx->nomor_transaksi.']');
                $keterangan = mb_substr($keterangan, 0, 255);

                $trx->update(['status' => 'dikoreksi']);
                $akuntansi = app(AccountingService::class);
                $akuntansi->balikSimpanan($trx, $k->alasan, $userId);

                $nomor = $this->nomor->berikutnya((int) substr($tanggal, 0, 4));
                $pengganti = SavingsTransaction::create([
                    'nomor_transaksi' => $nomor,
                    'member_id' => $trx->member_id,
                    'jenis' => $trx->jenis,
                    'jumlah' => $jumlah,
                    'tanggal' => $tanggal,
                    'keterangan' => $keterangan,
                    'status' => 'sah',
                    'koreksi_dari_id' => $trx->id,
                    'created_by' => $userId,
                ]);
                $akuntansi->dariSimpanan($pengganti);
            }

            $k->update([
                'status' => 'disetujui',
                'diputuskan_oleh' => $userId,
                'diputuskan_at' => now(),
                'catatan_keputusan' => blank($catatan) ? null : trim((string) $catatan),
            ]);
        });
    }

    public function tolakKoreksi(SavingsCorrection $koreksi, int $userId, ?string $catatan = null): void
    {
        DB::transaction(function () use ($koreksi, $userId, $catatan) {
            $k = SavingsCorrection::query()->lockForUpdate()->findOrFail($koreksi->id);

            if ($k->status !== 'menunggu') {
                throw ValidationException::withMessages(['koreksi' => 'Pengajuan ini sudah diputuskan sebelumnya.']);
            }

            $k->update([
                'status' => 'ditolak',
                'diputuskan_oleh' => $userId,
                'diputuskan_at' => now(),
                'catatan_keputusan' => blank($catatan) ? null : trim((string) $catatan),
            ]);
        });
    }

    /**
     * Pastikan perubahan tidak membuat saldo Sukarela anggota menjadi negatif.
     *
     * @param  array{jenis: string, jumlah: float}|null  $tambahan
     */
    protected function pastikanSaldoSukarelaAman(int $memberId, ?int $kecualiId, ?array $tambahan): void
    {
        $dasar = SavingsTransaction::query()
            ->where('member_id', $memberId)
            ->where('status', 'sah')
            ->when($kecualiId, fn ($q) => $q->where('id', '!=', $kecualiId));

        $sukarela = (float) (clone $dasar)->where('jenis', 'sukarela')->sum('jumlah');
        $penarikan = (float) (clone $dasar)->where('jenis', 'penarikan')->sum('jumlah');
        $saldo = $sukarela - $penarikan;

        if ($tambahan !== null) {
            if ($tambahan['jenis'] === 'sukarela') {
                $saldo += $tambahan['jumlah'];
            } elseif ($tambahan['jenis'] === 'penarikan') {
                $saldo -= $tambahan['jumlah'];
            }
        }

        if ($saldo < -0.001) {
            throw ValidationException::withMessages([
                'koreksi' => 'Koreksi atau pembatalan ditolak karena saldo Simpanan Sukarela anggota akan menjadi negatif ('.rupiah($saldo).').',
            ]);
        }
    }
}
