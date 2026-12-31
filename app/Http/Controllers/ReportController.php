<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Models\SavingsTransaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public static function daftar(): array
    {
        return [
            'anggota' => ['judul' => 'Laporan Anggota', 'deskripsi' => 'Daftar anggota koperasi beserta status dan simpanannya.'],
            'simpanan' => ['judul' => 'Laporan Simpanan', 'deskripsi' => 'Mutasi simpanan pokok, wajib, sukarela, dan penarikan per periode.'],
            'pinjaman' => ['judul' => 'Laporan Pinjaman', 'deskripsi' => 'Daftar pinjaman anggota, pokok, sisa pokok, dan statusnya.'],
            'tunggakan' => ['judul' => 'Laporan Tunggakan', 'deskripsi' => 'Angsuran pinjaman yang terlambat beserta denda dan tunggakannya.'],
        ];
    }

    public function index(): View
    {
        return view('reports.index', ['daftar' => self::daftar()]);
    }

    public function anggota(Request $request): View
    {
        return view('reports.show', $this->siapkanAnggota($request));
    }

    public function anggotaCetak(Request $request): View
    {
        return view('reports.print', $this->siapkanAnggota($request));
    }

    public function simpanan(Request $request): View
    {
        return view('reports.show', $this->siapkanSimpanan($request));
    }

    public function simpananCetak(Request $request): View
    {
        return view('reports.print', $this->siapkanSimpanan($request));
    }

    public function pinjaman(Request $request): View
    {
        return view('reports.show', $this->siapkanPinjaman($request));
    }

    public function pinjamanCetak(Request $request): View
    {
        return view('reports.print', $this->siapkanPinjaman($request));
    }

    public function tunggakan(Request $request): View
    {
        return view('reports.show', $this->siapkanTunggakan($request));
    }

    public function tunggakanCetak(Request $request): View
    {
        return view('reports.print', $this->siapkanTunggakan($request));
    }

    protected function siapkanAnggota(Request $request): array
    {
        $status = (string) $request->query('status', '');
        $q = trim((string) $request->query('q', ''));

        $anggota = Member::query()
            ->withSum(['savingsTransactions as total_setoran' => fn ($x) => $x->where('status', 'sah')->whereNotIn('jenis', ['penarikan', 'penutupan'])], 'jumlah')
            ->withSum(['savingsTransactions as total_penarikan' => fn ($x) => $x->where('status', 'sah')->whereIn('jenis', ['penarikan', 'penutupan'])], 'jumlah')
            ->when(array_key_exists($status, ['aktif' => 1, 'nonaktif' => 1, 'keluar' => 1]), fn ($x) => $x->where('status', $status))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('nama', 'like', '%'.$q.'%')->orWhere('nomor_anggota', 'like', '%'.$q.'%')))
            ->orderBy('nomor_anggota')
            ->get();

        return [
            'jenis' => 'anggota',
            'judul' => 'Laporan Anggota',
            'daftar' => self::daftar(),
            'filter' => ['status' => $status, 'q' => $q],
            'anggota' => $anggota,
            'total' => $anggota->count(),
        ];
    }

    protected function siapkanSimpanan(Request $request): array
    {
        $dari = $this->tanggal($request->query('dari')) ?: now()->startOfMonth()->toDateString();
        $sampai = $this->tanggal($request->query('sampai')) ?: now()->toDateString();
        $jenis = (string) $request->query('jenis', '');

        $transaksi = SavingsTransaction::query()
            ->with('member')
            ->where('status', 'sah')
            ->when(in_array($jenis, ['pokok', 'wajib', 'sukarela', 'penarikan', 'penutupan'], true), fn ($x) => $x->where('jenis', $jenis))
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $masuk = round((float) $transaksi->whereNotIn('jenis', ['penarikan', 'penutupan'])->sum('jumlah'), 2);
        $keluar = round((float) $transaksi->whereIn('jenis', ['penarikan', 'penutupan'])->sum('jumlah'), 2);

        return [
            'jenis' => 'simpanan',
            'judul' => 'Laporan Simpanan',
            'daftar' => self::daftar(),
            'filter' => ['dari' => $dari, 'sampai' => $sampai, 'jenis' => $jenis],
            'dari' => $dari,
            'sampai' => $sampai,
            'transaksi' => $transaksi,
            'totalMasuk' => $masuk,
            'totalKeluar' => $keluar,
            'saldoBersih' => round($masuk - $keluar, 2),
            'perJenis' => $transaksi->groupBy('jenis')->map(fn ($g) => round((float) $g->sum('jumlah'), 2)),
        ];
    }

    protected function siapkanPinjaman(Request $request): array
    {
        $status = (string) $request->query('status', '');
        $dari = $this->tanggal($request->query('dari')) ?: now()->startOfYear()->toDateString();
        $sampai = $this->tanggal($request->query('sampai')) ?: now()->toDateString();

        $pinjaman = Loan::query()
            ->with('member')
            ->when($status !== '', fn ($x) => $x->where('status', $status))
            ->whereDate('tanggal_akad', '>=', $dari)
            ->whereDate('tanggal_akad', '<=', $sampai)
            ->orderBy('tanggal_akad')
            ->orderBy('id')
            ->get();

        return [
            'jenis' => 'pinjaman',
            'judul' => 'Laporan Pinjaman',
            'daftar' => self::daftar(),
            'filter' => ['status' => $status, 'dari' => $dari, 'sampai' => $sampai],
            'dari' => $dari,
            'sampai' => $sampai,
            'pinjaman' => $pinjaman,
            'totalPokok' => round((float) $pinjaman->sum('pokok'), 2),
            'totalSisa' => round((float) $pinjaman->sum('sisa_pokok'), 2),
            'statusLabel' => $pinjaman->countBy('status'),
        ];
    }

    protected function siapkanTunggakan(Request $request): array
    {
        $sampai = $this->tanggal($request->query('sampai')) ?: now()->toDateString();

        $angsuran = LoanInstallment::query()
            ->with(['loan.member'])
            ->where('status', 'terlambat')
            ->whereDate('tanggal_jatuh_tempo', '<=', $sampai)
            ->orderBy('tanggal_jatuh_tempo')
            ->get();

        $baris = $angsuran->map(function ($a) {
            $sisaPokok = round((float) $a->pokok - (float) $a->pokok_dibayar, 2);
            $sisaBunga = round((float) $a->bunga - (float) $a->bunga_dibayar, 2);
            $sisaDenda = round((float) $a->denda - (float) $a->denda_dibayar, 2);
            $hari = max(0, now()->diffInDays($a->tanggal_jatuh_tempo, false) * -1);

            return [
                'angsuran' => $a,
                'anggota' => $a->loan?->member,
                'nomor_pinjaman' => $a->loan?->nomor_pinjaman,
                'ke' => $a->ke,
                'jatuh_tempo' => $a->tanggal_jatuh_tempo,
                'hari_terlambat' => (int) max(0, now()->diffInDays($a->tanggal_jatuh_tempo, false) * -1),
                'sisa_pokok' => $sisaPokok,
                'sisa_bunga' => $sisaBunga,
                'sisa_denda' => $sisaDenda,
                'total_tunggakan' => round($sisaPokok + $sisaBunga + $sisaDenda, 2),
            ];
        })->sortByDesc('hari_terlambat')->values();

        return [
            'jenis' => 'tunggakan',
            'judul' => 'Laporan Tunggakan Pinjaman',
            'daftar' => self::daftar(),
            'filter' => ['sampai' => $sampai],
            'sampai' => $sampai,
            'tunggakan' => $baris,
            'totalTunggakan' => round((float) $baris->sum('total_tunggakan'), 2),
            'jumlahAnggota' => $baris->pluck('angsuran.loan_id')->unique()->count(),
        ];
    }

    protected function tanggal(mixed $nilai): string
    {
        $teks = trim((string) $nilai);
        if ($teks === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $teks)) {
            return '';
        }
        [$tahun, $bulan, $hari] = array_map('intval', explode('-', $teks));

        return checkdate($bulan, $hari, $tahun) ? $teks : '';
    }
}
