<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Journal;
use App\Models\PeriodClosing;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class AccountingController extends Controller
{
    public function __construct(protected AccountingService $akuntansi) {}

    public static function daftarLaporan(): array
    {
        return [
            'buku-besar' => 'Buku Besar',
            'neraca-saldo' => 'Neraca Saldo',
            'laba-rugi' => 'Laporan Laba Rugi',
            'neraca' => 'Neraca',
            'perubahan-ekuitas' => 'Laporan Perubahan Ekuitas',
        ];
    }

    public function index(): View
    {
        $ringkasan = $this->akuntansi->ringkasan();
        $jumlahAkun = Account::count();
        $jumlahJurnal = Journal::count();
        $jurnalTerbaru = Journal::with('creator')->latest('tanggal')->latest('id')->limit(6)->get();
        $periodeTutup = PeriodClosing::with('penutup')->orderByDesc('tahun')->limit(3)->get();

        return view('accounting.index', compact('ringkasan', 'jumlahAkun', 'jumlahJurnal', 'jurnalTerbaru', 'periodeTutup'));
    }

    public function cashbook(Request $request): View
    {
        $filter = $this->filterKas($request);
        $data = $this->akuntansi->bukuKas($filter['akun_id'], $filter['dari'], $filter['sampai'], $filter['q']);

        $halaman = max(1, (int) $request->query('page', 1));
        $perHalaman = 25;
        $baris = new LengthAwarePaginator(
            $data['baris']->forPage($halaman, $perHalaman)->values(),
            $data['baris']->count(),
            $perHalaman,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('accounting.cashbook', array_merge($data, ['filter' => $filter, 'angsuran' => $baris, 'baris' => $baris]));
    }

    public function cashbookPrint(Request $request): View
    {
        $filter = $this->filterKas($request);
        $data = $this->akuntansi->bukuKas($filter['akun_id'], $filter['dari'], $filter['sampai'], $filter['q']);

        return view('accounting.print.kas', array_merge($data, ['filter' => $filter]));
    }

    public function reports(): View
    {
        return view('accounting.reports_index', [
            'daftar' => self::daftarLaporan(),
            'dari' => now()->startOfMonth()->toDateString(),
            'sampai' => now()->toDateString(),
            'akun' => Account::query()->where('is_active', true)->orderBy('kode')->get(),
        ]);
    }

    public function report(Request $request, string $jenis): View
    {
        $data = $this->siapkanLaporan($jenis, $request);

        return view('accounting.report', $data);
    }

    public function reportPrint(Request $request, string $jenis): View
    {
        $data = $this->siapkanLaporan($jenis, $request);

        return view('accounting.print.laporan', $data);
    }

    /**
     * @return array<string, mixed>
     */
    protected function siapkanLaporan(string $jenis, Request $request): array
    {
        $daftar = self::daftarLaporan();
        abort_unless(array_key_exists($jenis, $daftar), 404);

        $dari = $this->tanggalValid($request->query('dari')) ?: now()->startOfMonth()->toDateString();
        $sampai = $this->tanggalValid($request->query('sampai')) ?: now()->toDateString();
        if ($dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $akunList = Account::query()->where('is_active', true)->orderBy('kode')->get();
        $data = [
            'jenis' => $jenis,
            'judul' => $daftar[$jenis],
            'dari' => $dari,
            'sampai' => $sampai,
            'akun' => $akunList,
            'akun_id' => (int) $request->query('akun_id', 0),
            'laporan' => null,
        ];

        if ($jenis === 'buku-besar') {
            $akun = $akunList->firstWhere('id', $data['akun_id']) ?? $akunList->firstWhere('kode', AccountingService::KAS) ?? $akunList->first();
            abort_unless($akun, 404, 'Belum ada akun aktif.');
            $data['akunTerpilih'] = $akun;
            $data['akun_id'] = $akun->id;
            $data['laporan'] = $this->akuntansi->bukuBesar($akun, $dari, $sampai);
        } elseif ($jenis === 'neraca-saldo') {
            $data['laporan'] = $this->akuntansi->neracaSaldo($dari, $sampai);
        } elseif ($jenis === 'laba-rugi') {
            $data['laporan'] = $this->akuntansi->labaRugi($dari, $sampai);
        } elseif ($jenis === 'neraca') {
            $data['laporan'] = $this->akuntansi->neraca($sampai);
        } elseif ($jenis === 'perubahan-ekuitas') {
            $data['laporan'] = $this->akuntansi->perubahanEkuitas($dari, $sampai);
        }

        return $data;
    }

    /**
     * @return array{akun_id: int|null, dari: string, sampai: string, q: string}
     */
    protected function filterKas(Request $request): array
    {
        $akunId = (int) $request->query('akun_id', 0);

        return [
            'akun_id' => $akunId > 0 ? $akunId : null,
            'dari' => $this->tanggalValid($request->query('dari')) ?: now()->startOfMonth()->toDateString(),
            'sampai' => $this->tanggalValid($request->query('sampai')) ?: now()->toDateString(),
            'q' => trim((string) $request->query('q', '')),
        ];
    }

    protected function tanggalValid(mixed $nilai): string
    {
        $teks = trim((string) $nilai);
        if ($teks === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $teks)) {
            return '';
        }
        [$tahun, $bulan, $hari] = array_map('intval', explode('-', $teks));

        return checkdate($bulan, $hari, $tahun) ? $teks : '';
    }
}
