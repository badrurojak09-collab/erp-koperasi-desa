<?php

namespace App\Services;

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\LoanPayment;
use App\Models\Member;
use App\Models\User;
use App\Support\Pengaturan;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aturan bisnis pinjaman: simulasi, pengajuan, persetujuan berjenjang,
 * jadwal angsuran (flat/efektif), pembayaran, denda, pelunasan dipercepat,
 * dan pembatalan/koreksi pembayaran.
 */
class LoanService
{
    public function __construct(protected LoanNumberGenerator $nomor) {}

    /**
     * Hitung simulasi jadwal angsuran tanpa menyimpan apa pun.
     *
     * @return array{angsuran: array<int, array{ke: int, tanggal: string, pokok: float, bunga: float, total: float}>, total_pokok: float, total_bunga: float, total_bayar: float, angsuran_per_bulan: float}
     */
    public function simulasi(float $pokok, int $tenor, string $jenisBunga, float $bungaPersen, CarbonInterface|string $tanggalMulai): array
    {
        $pokok = round($pokok, 2);
        $persen = round($bungaPersen, 2);
        $mulai = Carbon::parse($tanggalMulai)->startOfDay();
        $baris = [];

        if ($jenisBunga === 'efektif') {
            $r = $persen / 100 / 12;
            $angsuran = $r > 0 ? $pokok * $r / (1 - pow(1 + $r, -$tenor)) : $pokok / $tenor;
            $sisa = $pokok;

            for ($ke = 1; $ke <= $tenor; $ke++) {
                $bunga = round($sisa * $r, 2);
                $p = $ke === $tenor ? round($sisa, 2) : round($angsuran - $bunga, 2);
                if ($p > $sisa) {
                    $p = round($sisa, 2);
                }
                $total = round($p + $bunga, 2);
                $sisa = round($sisa - $p, 2);

                $baris[] = [
                    'ke' => $ke,
                    'tanggal' => $mulai->copy()->addMonths($ke)->toDateString(),
                    'pokok' => $p,
                    'bunga' => $bunga,
                    'total' => $total,
                ];
            }
        } else {
            $pokokBulan = round($pokok / $tenor, 2);
            $totalBungaFlat = round($pokok * ($persen / 100) * ($tenor / 12), 2);
            $bungaBulan = round($totalBungaFlat / $tenor, 2);

            for ($ke = 1; $ke <= $tenor; $ke++) {
                $p = $ke === $tenor ? round($pokok - $pokokBulan * ($tenor - 1), 2) : $pokokBulan;
                $b = $ke === $tenor ? round($totalBungaFlat - $bungaBulan * ($tenor - 1), 2) : $bungaBulan;

                $baris[] = [
                    'ke' => $ke,
                    'tanggal' => $mulai->copy()->addMonths($ke)->toDateString(),
                    'pokok' => $p,
                    'bunga' => $b,
                    'total' => round($p + $b, 2),
                ];
            }
        }

        $totalPokok = round(array_sum(array_column($baris, 'pokok')), 2);
        $totalBunga = round(array_sum(array_column($baris, 'bunga')), 2);

        return [
            'angsuran' => $baris,
            'total_pokok' => $totalPokok,
            'total_bunga' => $totalBunga,
            'total_bayar' => round($totalPokok + $totalBunga, 2),
            'angsuran_per_bulan' => $baris[0]['total'] ?? 0.0,
        ];
    }

    /**
     * Catat pengajuan pinjaman baru (status diajukan).
     *
     * @param  array<string, mixed>  $data
     */
    public function ajukan(array $data, int $userId): Loan
    {
        return DB::transaction(function () use ($data, $userId) {
            $member = Member::query()->lockForUpdate()->findOrFail($data['member_id']);

            if ($member->status !== 'aktif') {
                throw ValidationException::withMessages(['member_id' => 'Pengajuan pinjaman hanya untuk anggota berstatus aktif.']);
            }

            $pokok = round((float) $data['pokok'], 2);
            $tenor = (int) $data['tenor_bulan'];
            $persen = round((float) $data['bunga_persen'], 2);
            $jenisBunga = $data['jenis_bunga'] ?? 'flat';
            $tanggal = Carbon::parse($data['tanggal_pengajuan'])->toDateString();

            if (! array_key_exists($jenisBunga, Loan::daftarJenisBunga())) {
                throw ValidationException::withMessages(['jenis_bunga' => 'Jenis bunga tidak dikenal.']);
            }
            if ($pokok <= 0) {
                throw ValidationException::withMessages(['pokok' => 'Jumlah pinjaman harus lebih dari Rp 0.']);
            }
            if ($tenor < 1 || $tenor > 120) {
                throw ValidationException::withMessages(['tenor_bulan' => 'Tenor harus antara 1 sampai 120 bulan.']);
            }
            if ($persen < 0 || $persen > 100) {
                throw ValidationException::withMessages(['bunga_persen' => 'Bunga harus antara 0 sampai 100 persen per tahun.']);
            }

            $nomor = $this->nomor->nomorPinjaman((int) substr($tanggal, 0, 4));

            return Loan::create([
                'member_id' => $member->id,
                'nomor_pinjaman' => $nomor,
                'pokok' => $pokok,
                'bunga_persen' => $persen,
                'jenis_bunga' => $jenisBunga,
                'tenor_bulan' => $tenor,
                'sisa_pokok' => 0,
                'total_bunga' => 0,
                'total_bayar' => 0,
                'status' => 'diajukan',
                'tanggal_pengajuan' => $tanggal,
                'tanggal_akad' => $tanggal,
                'tujuan' => trim((string) ($data['tujuan'] ?? '')),
                'agunan' => blank($data['agunan'] ?? null) ? null : trim((string) $data['agunan']),
                'agunan_path' => $data['agunan_path'] ?? null,
                'keterangan' => blank($data['keterangan'] ?? null) ? null : trim((string) $data['keterangan']),
                'created_by' => $userId,
                'diajukan_oleh' => $userId,
            ]);
        });
    }

    /**
     * Pemeriksaan pengajuan oleh bendahara.
     */
    public function periksa(Loan $loan, int $userId, ?string $catatan = null): Loan
    {
        return DB::transaction(function () use ($loan, $userId, $catatan) {
            $trx = Loan::query()->lockForUpdate()->findOrFail($loan->id);

            if (! $trx->bisaDiperiksa()) {
                throw ValidationException::withMessages(['umum' => 'Hanya pengajuan berstatus Diajukan yang dapat diperiksa.']);
            }

            $trx->update([
                'status' => 'diperiksa',
                'diperiksa_oleh' => $userId,
                'diperiksa_at' => now(),
                'catatan_pemeriksaan' => blank($catatan) ? null : trim((string) $catatan),
            ]);

            return $trx->fresh();
        });
    }

    /**
     * Setujui pengajuan, buat jadwal angsuran otomatis, dan jadikan pinjaman berjalan.
     */
    public function setujui(Loan $loan, CarbonInterface|string $tanggalMulai, int $userId, ?string $catatan = null): Loan
    {
        return DB::transaction(function () use ($loan, $tanggalMulai, $userId, $catatan) {
            $trx = Loan::query()->lockForUpdate()->findOrFail($loan->id);

            $boleh = $trx->status === 'diperiksa' || ($trx->status === 'diajukan' && $this->penggunaBolehLewatiPemeriksaan($userId));
            if (! $boleh) {
                throw ValidationException::withMessages(['umum' => 'Pengajuan belum diperiksa bendahara atau sudah diputuskan sebelumnya.']);
            }

            $mulai = Carbon::parse($tanggalMulai)->startOfDay();
            $hasil = $this->simulasi((float) $trx->pokok, (int) $trx->tenor_bulan, (string) $trx->jenis_bunga, (float) $trx->bunga_persen, $mulai);

            foreach ($hasil['angsuran'] as $baris) {
                $trx->installments()->create([
                    'ke' => $baris['ke'],
                    'tanggal_jatuh_tempo' => $baris['tanggal'],
                    'pokok' => $baris['pokok'],
                    'bunga' => $baris['bunga'],
                    'total' => $baris['total'],
                    'status' => 'belum',
                ]);
            }

            $trx->update([
                'status' => 'berjalan',
                'tanggal_mulai' => $mulai->toDateString(),
                'tanggal_akad' => $mulai->toDateString(),
                'sisa_pokok' => $trx->pokok,
                'total_bunga' => $hasil['total_bunga'],
                'total_bayar' => $hasil['total_bayar'],
                'disetujui_oleh' => $userId,
                'disetujui_at' => now(),
                'diputuskan_oleh' => $userId,
                'diputuskan_at' => now(),
                'catatan_pemeriksaan' => $trx->catatan_pemeriksaan ?? (blank($catatan) ? null : trim((string) $catatan)),
            ]);

            $trx = $trx->fresh(['installments']);
            app(AccountingService::class)->dariPencairanPinjaman($trx);

            return $trx;
        });
    }

    /**
     * Tolak pengajuan dengan alasan.
     */
    public function tolak(Loan $loan, string $alasan, int $userId): Loan
    {
        if (trim($alasan) === '') {
            throw ValidationException::withMessages(['alasan' => 'Alasan penolakan wajib diisi.']);
        }

        return DB::transaction(function () use ($loan, $alasan, $userId) {
            $trx = Loan::query()->lockForUpdate()->findOrFail($loan->id);

            $boleh = in_array($trx->status, ['diperiksa', 'diajukan'], true);
            if (! $boleh || ($trx->status === 'diajukan' && ! $this->penggunaBolehLewatiPemeriksaan($userId))) {
                throw ValidationException::withMessages(['umum' => 'Pengajuan belum diperiksa bendahara atau sudah diputuskan sebelumnya.']);
            }

            $trx->update([
                'status' => 'ditolak',
                'alasan_penolakan' => trim($alasan),
                'diputuskan_oleh' => $userId,
                'diputuskan_at' => now(),
            ]);

            return $trx->fresh();
        });
    }

    /**
     * Super admin boleh menyetujui/menolak langsung dari status diajukan.
     */
    protected function penggunaBolehLewatiPemeriksaan(int $userId): bool
    {
        $pengguna = User::find($userId);

        return $pengguna?->role === 'super_admin';
    }

    /**
     * Hari keterlambatan (tidak negatif) dari jatuh tempo sampai tanggal tertentu.
     */
    public function hariTerlambat(CarbonInterface $jatuhTempo, CarbonInterface|string $tanggal): int
    {
        $a = Carbon::parse($jatuhTempo)->startOfDay()->timestamp;
        $b = Carbon::parse($tanggal)->startOfDay()->timestamp;

        return max(0, (int) floor(($b - $a) / 86400));
    }

    /**
     * Tarif denda per hari dari Pengaturan (persen per bulan atau nominal per hari).
     */
    public function hitungDenda(LoanInstallment $angsuran, int $hariTerlambat): float
    {
        if ($hariTerlambat <= 0) {
            return 0.0;
        }

        $tipe = (string) Pengaturan::get('denda_keterlambatan_tipe', 'persen');

        if ($tipe === 'nominal') {
            $nominal = (float) Pengaturan::angka('denda_keterlambatan_nominal');

            return round($nominal * $hariTerlambat, 2);
        }

        $persen = (float) Pengaturan::angka('denda_keterlambatan_persen');
        $dasar = (float) $angsuran->pokok + (float) $angsuran->bunga;

        return round($dasar * ($persen / 100) * ($hariTerlambat / 30), 2);
    }

    /**
     * Denda berjalan sebuah angsuran pada tanggal tertentu.
     * Angsuran yang pokok+bunganya sudah lunas memakai denda yang dibekukan saat pelunasan angsuran.
     */
    public function dendaBerjalan(LoanInstallment $angsuran, CarbonInterface|string $tanggal): float
    {
        if ($angsuran->lunasPokokBunga()) {
            return round((float) $angsuran->denda, 2);
        }

        $hari = $this->hariTerlambat($angsuran->tanggal_jatuh_tempo, $tanggal);

        return round(max((float) $angsuran->denda, $this->hitungDenda($angsuran, $hari)), 2);
    }

    /**
     * Status angsuran yang ditampilkan (memperhitungkan tanggal hari ini).
     */
    public function statusEfektif(LoanInstallment $angsuran): string
    {
        if ($angsuran->lunasPokokBunga()) {
            return 'lunas';
        }

        $due = Carbon::parse($angsuran->tanggal_jatuh_tempo)->startOfDay();
        $today = Carbon::today();

        return $due->lt($today) ? 'terlambat' : 'belum';
    }

    /**
     * Sisa denda yang belum dibayar untuk satu angsuran.
     */
    public function dendaOutstanding(LoanInstallment $angsuran, CarbonInterface|string $tanggal): float
    {
        return round(max(0, $this->dendaBerjalan($angsuran, $tanggal) - (float) $angsuran->denda_dibayar), 2);
    }

    /**
     * Hitung pelunasan dipercepat: sisa pokok + bunga berjalan + denda tertunggak.
     *
     * @return array{sisa_pokok: float, bunga_berjalan: float, denda: float, total: float, hari: int}
     */
    public function hitungPelunasan(Loan $loan, CarbonInterface|string $tanggal): array
    {
        $tanggal = Carbon::parse($tanggal)->startOfDay();
        $sisaPokok = round((float) $loan->sisa_pokok, 2);
        $installments = $loan->installments()->orderBy('ke')->get();

        $denda = 0.0;
        $acuan = $loan->tanggal_mulai
            ? Carbon::parse($loan->tanggal_mulai)->startOfDay()
            : Carbon::parse($loan->tanggal_akad)->startOfDay();

        foreach ($installments as $ins) {
            $denda += $this->dendaOutstanding($ins, $tanggal);
            if ($ins->lunasPokokBunga()) {
                $acuan = Carbon::parse($ins->tanggal_jatuh_tempo)->startOfDay();
            }
        }

        $hari = $this->hariTerlambat($acuan, $tanggal);
        $hari = min(30, $hari);
        $bungaBerjalan = round($sisaPokok * ((float) $loan->bunga_persen / 100) / 12 * ($hari / 30), 2);
        $denda = round($denda, 2);

        return [
            'sisa_pokok' => $sisaPokok,
            'bunga_berjalan' => $bungaBerjalan,
            'denda' => $denda,
            'total' => round($sisaPokok + $bungaBerjalan + $denda, 2),
            'hari' => $hari,
        ];
    }

    /**
     * @return array{pokok_bunga: float, denda: float, total: float}
     */
    public function sisaKewajiban(Loan $loan, CarbonInterface|string $tanggal): array
    {
        $tanggal = Carbon::parse($tanggal)->startOfDay();
        $pokokBunga = 0.0;
        $denda = 0.0;

        foreach ($loan->installments()->orderBy('ke')->get() as $ins) {
            $pokokBunga += $ins->sisaPokokBunga();
            $denda += $this->dendaOutstanding($ins, $tanggal);
        }

        $pokokBunga = round($pokokBunga, 2);
        $denda = round($denda, 2);

        return [
            'pokok_bunga' => $pokokBunga,
            'denda' => $denda,
            'total' => round($pokokBunga + $denda, 2),
        ];
    }

    /**
     * Catat pembayaran angsuran penuh/sebagian atau pelunasan dipercepat.
     *
     * @param  array{jenis: string, tanggal_bayar: string, jumlah?: int|float|string|null, keterangan?: string|null}  $data
     */
    public function catatPembayaran(Loan $loan, array $data, int $userId): LoanPayment
    {
        return DB::transaction(function () use ($loan, $data, $userId) {
            $trx = Loan::query()->lockForUpdate()->findOrFail($loan->id);

            if ($trx->status !== 'berjalan') {
                throw ValidationException::withMessages(['umum' => 'Pembayaran hanya dapat dicatat untuk pinjaman berstatus Berjalan.']);
            }

            $installments = $trx->installments()->orderBy('ke')->lockForUpdate()->get();
            if ($installments->isEmpty()) {
                throw ValidationException::withMessages(['umum' => 'Pinjaman ini belum memiliki jadwal angsuran.']);
            }

            $jenis = (string) ($data['jenis'] ?? 'angsuran');
            if (! array_key_exists($jenis, LoanPayment::daftarJenis())) {
                throw ValidationException::withMessages(['jenis' => 'Jenis pembayaran tidak dikenal.']);
            }

            $tanggal = Carbon::parse($data['tanggal_bayar'])->startOfDay();
            $jumlahInput = $data['jumlah'] ?? null;

            if ($jenis === 'pelunasan') {
                $hit = $this->hitungPelunasan($trx, $tanggal);
                $total = $hit['total'];

                if ($jumlahInput !== null && $jumlahInput !== '') {
                    $jumlah = round((float) $jumlahInput, 2);
                    if ($jumlah > $total + 0.01) {
                        throw ValidationException::withMessages(['jumlah' => 'Jumlah bayar melebihi total pelunasan ('.rupiah($total).').']);
                    }
                    if ($jumlah < $total - 0.01) {
                        throw ValidationException::withMessages(['jumlah' => 'Jumlah pelunasan harus sama dengan total pelunasan ('.rupiah($total).').']);
                    }
                } else {
                    $jumlah = $total;
                }

                if ($jumlah <= 0) {
                    throw ValidationException::withMessages(['umum' => 'Tidak ada sisa kewajiban yang perlu dilunasi.']);
                }

                $snapshot = [];
                foreach ($installments as $ins) {
                    $dendaNow = $this->dendaBerjalan($ins, $tanggal);
                    $snapshot[] = [
                        'id' => $ins->id,
                        'status' => $ins->status,
                        'pokok_dibayar' => (float) $ins->pokok_dibayar,
                        'bunga_dibayar' => (float) $ins->bunga_dibayar,
                        'denda' => (float) $ins->denda,
                        'denda_dibayar' => (float) $ins->denda_dibayar,
                    ];

                    $ins->update([
                        'denda' => $dendaNow,
                        'denda_dibayar' => $dendaNow,
                        'pokok_dibayar' => (float) $ins->pokok,
                        'status' => 'lunas',
                    ]);
                }

                $rincian = [
                    'jenis' => 'pelunasan',
                    'snapshot' => $snapshot,
                    'sisa_pokok' => $hit['sisa_pokok'],
                    'bunga_berjalan' => $hit['bunga_berjalan'],
                    'denda' => $hit['denda'],
                    'hari_bunga' => $hit['hari'],
                ];

                $trx->update(['sisa_pokok' => 0, 'status' => 'lunas']);

                $payment = LoanPayment::create([
                    'loan_id' => $trx->id,
                    'nomor_kwitansi' => $this->nomor->nomorKwitansi((int) $tanggal->year),
                    'tanggal_bayar' => $tanggal->toDateString(),
                    'jenis' => 'pelunasan',
                    'jumlah' => $jumlah,
                    'pokok_dibayar' => $hit['sisa_pokok'],
                    'bunga_dibayar' => $hit['bunga_berjalan'],
                    'denda_dibayar' => $hit['denda'],
                    'keterangan' => blank($data['keterangan'] ?? null) ? null : trim((string) $data['keterangan']),
                    'rincian' => $rincian,
                    'status' => 'sah',
                    'created_by' => $userId,
                ]);

                app(AccountingService::class)->dariPembayaranPinjaman($payment->setRelation('loan', $trx));

                return $payment;
            }

            // Pembayaran angsuran penuh atau sebagian.
            $pokokBunga = 0.0;
            $dendaTotal = 0.0;
            foreach ($installments as $ins) {
                $pokokBunga += $ins->sisaPokokBunga();
                $dendaTotal += $this->dendaOutstanding($ins, $tanggal);
            }
            $maks = round($pokokBunga + $dendaTotal, 2);

            if ($jumlahInput === null || $jumlahInput === '') {
                throw ValidationException::withMessages(['jumlah' => 'Jumlah bayar wajib diisi.']);
            }

            $jumlah = round((float) $jumlahInput, 2);
            if ($jumlah <= 0) {
                throw ValidationException::withMessages(['jumlah' => 'Jumlah bayar harus lebih dari Rp 0.']);
            }
            if ($jumlah > $maks + 0.01) {
                throw ValidationException::withMessages(['jumlah' => 'Jumlah bayar melebihi sisa kewajiban ('.rupiah($maks).').']);
            }

            $sisa = $jumlah;
            $alokasi = [];

            // 1) Denda tertunggak dilunasi lebih dulu (angsuran paling lama lebih dulu).
            foreach ($installments as $ins) {
                if ($sisa <= 0.001) {
                    break;
                }
                $dendaNow = $this->dendaBerjalan($ins, $tanggal);
                $dendaSisa = round(max(0, $dendaNow - (float) $ins->denda_dibayar), 2);
                if ($dendaSisa <= 0) {
                    continue;
                }

                $bayar = round(min($sisa, $dendaSisa), 2);
                $ins->denda = $dendaNow;
                $ins->denda_dibayar = round((float) $ins->denda_dibayar + $bayar, 2);
                $sisa = round($sisa - $bayar, 2);
                $alokasi[] = ['installment_id' => $ins->id, 'ke' => $ins->ke, 'denda' => $bayar, 'bunga' => 0.0, 'pokok' => 0.0];
            }

            // 2) Bunga lalu pokok, mulai dari angsuran paling lama.
            foreach ($installments as $ins) {
                $bungaSisa = round(max(0, (float) $ins->bunga - (float) $ins->bunga_dibayar), 2);
                $pokokSisa = round(max(0, (float) $ins->pokok - (float) $ins->pokok_dibayar), 2);
                $bungaBayar = 0.0;
                $pokokBayar = 0.0;

                if ($sisa > 0.001 && $bungaSisa > 0) {
                    $bungaBayar = round(min($sisa, $bungaSisa), 2);
                    $ins->bunga_dibayar = round((float) $ins->bunga_dibayar + $bungaBayar, 2);
                    $sisa = round($sisa - $bungaBayar, 2);
                }
                if ($sisa > 0.001 && $pokokSisa > 0) {
                    $pokokBayar = round(min($sisa, $pokokSisa), 2);
                    $ins->pokok_dibayar = round((float) $ins->pokok_dibayar + $pokokBayar, 2);
                    $sisa = round($sisa - $pokokBayar, 2);
                }

                if ($bungaBayar > 0 || $pokokBayar > 0) {
                    $alokasi[] = ['installment_id' => $ins->id, 'ke' => $ins->ke, 'denda' => 0.0, 'bunga' => $bungaBayar, 'pokok' => $pokokBayar];
                }

                if ($ins->lunasPokokBunga()) {
                    $ins->denda = round(max((float) $ins->denda, $this->dendaBerjalan($ins, $tanggal)), 2);
                    $ins->status = 'lunas';
                } else {
                    $ins->status = Carbon::parse($ins->tanggal_jatuh_tempo)->startOfDay()->lt(now()->startOfDay()) ? 'terlambat' : 'belum';
                }

                $ins->save();
            }

            $pokokTotal = round(array_sum(array_column($alokasi, 'pokok')), 2);
            $bungaTotal = round(array_sum(array_column($alokasi, 'bunga')), 2);
            $dendaTotalDibayar = round(array_sum(array_column($alokasi, 'denda')), 2);

            $sisaPokokBaru = round((float) $trx->sisa_pokok - $pokokTotal, 2);
            if ($sisaPokokBaru < 0.005) {
                $sisaPokokBaru = 0.0;
            }

            $semuaLunas = $trx->installments()->get()->every(fn (LoanInstallment $i) => $i->lunasPokokBunga());

            $trx->update([
                'sisa_pokok' => $sisaPokokBaru,
                'status' => ($sisaPokokBaru <= 0.01 && $semuaLunas) ? 'lunas' : 'berjalan',
            ]);

            $payment = LoanPayment::create([
                'loan_id' => $trx->id,
                'nomor_kwitansi' => $this->nomor->nomorKwitansi((int) $tanggal->year),
                'tanggal_bayar' => $tanggal->toDateString(),
                'jenis' => 'angsuran',
                'jumlah' => $jumlah,
                'pokok_dibayar' => $pokokTotal,
                'bunga_dibayar' => $bungaTotal,
                'denda_dibayar' => $dendaTotalDibayar,
                'keterangan' => blank($data['keterangan'] ?? null) ? null : trim((string) $data['keterangan']),
                'rincian' => ['jenis' => 'angsuran', 'alokasi' => $alokasi],
                'status' => 'sah',
                'created_by' => $userId,
            ]);

            app(AccountingService::class)->dariPembayaranPinjaman($payment->setRelation('loan', $trx));

            return $payment;
        });
    }

    /**
     * Batalkan / koreksi pembayaran. Riwayat tidak dihapus, hanya berstatus dibatalkan
     * dan alokasi angsuran dikembalikan seperti semula.
     */
    public function batalkanPembayaran(LoanPayment $payment, string $alasan, int $userId): LoanPayment
    {
        if (trim($alasan) === '') {
            throw ValidationException::withMessages(['alasan' => 'Alasan pembatalan wajib diisi.']);
        }

        return DB::transaction(function () use ($payment, $alasan, $userId) {
            $bayar = LoanPayment::query()->lockForUpdate()->findOrFail($payment->id);

            if (! $bayar->isSah()) {
                throw ValidationException::withMessages(['umum' => 'Pembayaran ini sudah dibatalkan sebelumnya.']);
            }

            $trx = Loan::query()->lockForUpdate()->findOrFail($bayar->loan_id);
            $rincian = $bayar->rincian ?? [];

            if ($bayar->jenis === 'pelunasan') {
                foreach ($rincian['snapshot'] ?? [] as $baris) {
                    LoanInstallment::query()
                        ->where('id', $baris['id'])
                        ->where('loan_id', $trx->id)
                        ->update([
                            'status' => $baris['status'],
                            'pokok_dibayar' => $baris['pokok_dibayar'],
                            'bunga_dibayar' => $baris['bunga_dibayar'],
                            'denda' => $baris['denda'],
                            'denda_dibayar' => $baris['denda_dibayar'],
                        ]);
                }
                $sisaPokokBaru = round((float) $trx->sisa_pokok + (float) $bayar->pokok_dibayar, 2);
            } else {
                foreach ($rincian['alokasi'] ?? [] as $baris) {
                    $ins = LoanInstallment::query()
                        ->where('id', $baris['installment_id'])
                        ->where('loan_id', $trx->id)
                        ->lockForUpdate()
                        ->first();

                    if (! $ins) {
                        continue;
                    }

                    $ins->pokok_dibayar = round(max(0, (float) $ins->pokok_dibayar - (float) $baris['pokok']), 2);
                    $ins->bunga_dibayar = round(max(0, (float) $ins->bunga_dibayar - (float) $baris['bunga']), 2);
                    $ins->denda_dibayar = round(max(0, (float) $ins->denda_dibayar - (float) $baris['denda']), 2);
                    $ins->status = $ins->lunasPokokBunga()
                        ? 'lunas'
                        : (Carbon::parse($ins->tanggal_jatuh_tempo)->startOfDay()->lt(now()->startOfDay()) ? 'terlambat' : 'belum');
                    $ins->save();
                }
                $sisaPokokBaru = round((float) $trx->sisa_pokok + (float) $bayar->pokok_dibayar, 2);
            }

            $semuaLunas = $trx->installments()->get()->every(fn (LoanInstallment $i) => $i->lunasPokokBunga());

            $trx->update([
                'sisa_pokok' => $sisaPokokBaru,
                'status' => ($sisaPokokBaru <= 0.01 && $semuaLunas) ? 'lunas' : 'berjalan',
            ]);

            $bayar->update([
                'status' => 'dibatalkan',
                'alasan_pembatalan' => trim($alasan),
                'dibatalkan_oleh' => $userId,
                'dibatalkan_at' => now(),
            ]);
            app(AccountingService::class)->balikPembayaranPinjaman($bayar, $alasan, $userId);

            return $bayar->fresh();
        });
    }

    /**
     * Ringkasan pinjaman untuk halaman daftar dan dasbor.
     *
     * @return array{pinjaman_berjalan: int, sisa_pokok: float, tunggakan: float, denda: float, jatuh_tempo_bulan_ini: float, pengajuan_menunggu: int, total_dicairkan: float}
     */
    public function ringkasan(): array
    {
        $today = Carbon::today();
        $awalBulan = now()->startOfMonth()->startOfDay();
        $akhirBulan = now()->endOfMonth()->startOfDay();

        $berjalan = Loan::query()->where('status', 'berjalan');
        $sisaPokok = (float) (clone $berjalan)->sum('sisa_pokok');
        $jumlahBerjalan = (clone $berjalan)->count();

        $tunggakan = 0.0;
        $denda = 0.0;
        $jatuhTempoBulanIni = 0.0;

        $daftarAngsuran = LoanInstallment::query()
            ->whereHas('loan', fn ($q) => $q->where('status', 'berjalan'))
            ->get();

        foreach ($daftarAngsuran as $ins) {
            $sisa = $ins->sisaPokokBunga();
            $due = Carbon::parse($ins->tanggal_jatuh_tempo)->startOfDay();

            if ($sisa > 0.01 && $due->lt($today)) {
                $tunggakan += $sisa;
            }
            $denda += $this->dendaOutstanding($ins, $today);
            if ($sisa > 0.01 && $due->between($awalBulan, $akhirBulan)) {
                $jatuhTempoBulanIni += $sisa;
            }
        }

        return [
            'pinjaman_berjalan' => $jumlahBerjalan,
            'sisa_pokok' => round($sisaPokok, 2),
            'tunggakan' => round($tunggakan, 2),
            'denda' => round($denda, 2),
            'jatuh_tempo_bulan_ini' => round($jatuhTempoBulanIni, 2),
            'pengajuan_menunggu' => Loan::query()->whereIn('status', ['diajukan', 'diperiksa'])->count(),
            'total_dicairkan' => (float) Loan::query()->whereIn('status', ['berjalan', 'lunas'])->sum('pokok'),
        ];
    }
}
