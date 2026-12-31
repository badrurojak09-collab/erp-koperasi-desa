<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\SavingsCorrection;
use App\Models\SavingsTransaction;
use App\Services\SavingsService;
use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SavingsController extends Controller
{
    public function __construct(protected SavingsService $layanan) {}

    public function index(Request $request): View
    {
        $filter = $this->filterDari($request);
        $query = $this->queryFilter($filter);

        $ringkasanDasar = (clone $query)->where('status', 'sah');
        $totalSetoran = (float) (clone $ringkasanDasar)->whereNotIn('jenis', ['penarikan', 'penutupan'])->sum('jumlah');
        $totalPenarikan = (float) (clone $ringkasanDasar)->whereIn('jenis', ['penarikan', 'penutupan'])->sum('jumlah');

        $transaksi = $query->orderByDesc('tanggal')->orderByDesc('id')->paginate(15)->withQueryString();

        if ($filter['tanggal_mulai'] !== '' && $filter['tanggal_selesai'] !== '') {
            $labelPeriode = tanggal_indo($filter['tanggal_mulai']).' – '.tanggal_indo($filter['tanggal_selesai']);
        } elseif ($filter['tanggal_mulai'] !== '') {
            $labelPeriode = 'Sejak '.tanggal_indo($filter['tanggal_mulai']);
        } elseif ($filter['tanggal_selesai'] !== '') {
            $labelPeriode = 'Sampai '.tanggal_indo($filter['tanggal_selesai']);
        } else {
            $labelPeriode = 'Seluruh periode';
        }

        return view('savings.index', [
            'transaksi' => $transaksi,
            'filter' => $filter,
            'jenisOptions' => SavingsTransaction::daftarJenis(),
            'ringkasan' => [
                'setoran' => $totalSetoran,
                'penarikan' => $totalPenarikan,
                'bersih' => $totalSetoran - $totalPenarikan,
                'jumlah' => (clone $ringkasanDasar)->count(),
            ],
            'labelPeriode' => $labelPeriode,
            'totalSaldoSemua' => $this->layanan->totalSaldoSemua(),
            'jumlahMenunggu' => SavingsCorrection::query()->where('status', 'menunggu')->count(),
        ]);
    }

    public function create(Request $request): View
    {
        $anggota = Member::query()->orderBy('nama')->get(['id', 'nama', 'nomor_anggota', 'status']);

        $jenisManual = array_diff(array_keys(SavingsTransaction::daftarJenis()), ['penutupan']);
        $jenisTerpilih = (string) $request->query('jenis', old('jenis', 'sukarela'));
        if (! in_array($jenisTerpilih, $jenisManual, true)) {
            $jenisTerpilih = 'sukarela';
        }

        return view('savings.create', [
            'anggota' => $anggota,
            'anggotaTerpilih' => (int) old('member_id', $request->query('member_id')),
            'jenisTerpilih' => $jenisTerpilih,
            'nominalPokok' => Pengaturan::angka('simpanan_pokok'),
            'nominalWajib' => Pengaturan::angka('simpanan_wajib'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'jenis' => ['required', Rule::in(array_diff(array_keys(SavingsTransaction::daftarJenis()), ['penutupan']))],
            'jumlah' => ['required', 'numeric', 'min:1', 'max:1000000000000'],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'member_id.required' => 'Pilih anggota terlebih dahulu.',
            'member_id.exists' => 'Anggota tidak ditemukan.',
            'jenis.required' => 'Pilih jenis simpanan.',
            'jenis.in' => 'Jenis simpanan tidak dikenal.',
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.numeric' => 'Jumlah harus berupa angka.',
            'jumlah.min' => 'Jumlah minimal Rp 1.',
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'tanggal.date' => 'Tanggal transaksi tidak valid.',
            'keterangan.max' => 'Keterangan maksimal 255 karakter.',
        ], [
            'member_id' => 'anggota',
            'jenis' => 'jenis simpanan',
            'jumlah' => 'jumlah',
            'tanggal' => 'tanggal transaksi',
            'keterangan' => 'keterangan',
        ]);

        $transaksi = $this->layanan->catat($data, $request->user()->id);
        $transaksi->load('member');

        ActivityLogger::catat(
            'catat_simpanan',
            'Mencatat '.strtolower($transaksi->jenisLabel()).' '.rupiah($transaksi->jumlah).' untuk '.$transaksi->member->nama.' ('.$transaksi->nomor_transaksi.')',
            $transaksi,
        );

        return redirect()->route('savings.member', $transaksi->member_id)
            ->with('status', 'Transaksi '.$transaksi->nomor_transaksi.' berhasil dicatat.')
            ->with('transaksi_terakhir', $transaksi->id);
    }

    public function member(Request $request, Member $member): View
    {
        $filter = [
            'tanggal_mulai' => $this->tanggalValid($request->query('tanggal_mulai')),
            'tanggal_selesai' => $this->tanggalValid($request->query('tanggal_selesai')),
            'jenis' => array_key_exists((string) $request->query('jenis', ''), SavingsTransaction::daftarJenis())
                ? (string) $request->query('jenis')
                : '',
        ];

        // Riwayat berurutan terbaru lebih dulu, saldo Sukarela berjalan dihitung dari seluruh transaksi.
        $semua = $this->layanan->riwayatBerjalan($member)->reverse()->values();

        $tersaring = $semua->filter(function (SavingsTransaction $t) use ($filter) {
            if ($filter['jenis'] !== '' && $t->jenis !== $filter['jenis']) {
                return false;
            }

            $tanggal = $t->tanggal->toDateString();

            if ($filter['tanggal_mulai'] !== '' && $tanggal < $filter['tanggal_mulai']) {
                return false;
            }

            if ($filter['tanggal_selesai'] !== '' && $tanggal > $filter['tanggal_selesai']) {
                return false;
            }

            return true;
        })->values();

        $perHalaman = 15;
        $halaman = max(1, (int) $request->query('page', 1));

        $riwayat = new LengthAwarePaginator(
            $tersaring->forPage($halaman, $perHalaman)->values(),
            $tersaring->count(),
            $perHalaman,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        $transaksiTerakhir = null;
        if ($request->session()->has('transaksi_terakhir')) {
            $transaksiTerakhir = SavingsTransaction::with('member')->find($request->session()->get('transaksi_terakhir'));
        }

        return view('savings.member', [
            'anggota' => $member,
            'saldo' => $this->layanan->saldoMember($member),
            'riwayat' => $riwayat,
            'filter' => $filter,
            'jenisOptions' => SavingsTransaction::daftarJenis(),
            'transaksiTerakhir' => $transaksiTerakhir,
        ]);
    }

    public function print(SavingsTransaction $savings): View
    {
        $savings->load(['member', 'creator', 'koreksiDari', 'pengganti']);

        $berjalan = $this->layanan->riwayatBerjalan($savings->member);
        $baris = $berjalan->firstWhere('id', $savings->id);

        $koreksi = $savings->corrections()
            ->with(['pengaju', 'pemutus'])
            ->where('status', 'disetujui')
            ->first();

        return view('savings.print', [
            'transaksi' => $savings,
            'saldoSetelah' => $baris?->saldo_sukarela_setelah,
            'saldoSaatIni' => $this->layanan->saldoMember($savings->member),
            'koreksi' => $koreksi,
        ]);
    }

    public function wajibForm(Request $request): View
    {
        $anggotaAktif = Member::query()
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get(['id', 'nama', 'nomor_anggota', 'desa']);

        return view('savings.wajib', [
            'anggotaAktif' => $anggotaAktif,
            'nominalWajib' => Pengaturan::angka('simpanan_wajib'),
            'bulanIni' => now()->format('Y-m'),
            'pilihan' => old('pilihan', 'semua'),
            'anggotaTerpilih' => array_map('intval', (array) old('member_ids', [])),
            'hasil' => $request->session()->get('hasil_wajib'),
        ]);
    }

    public function wajibStore(Request $request): RedirectResponse
    {
        $request->validate([
            'bulan_mulai' => ['required', 'date_format:Y-m'],
            'jumlah_bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'pilihan' => ['required', Rule::in(['semua', 'terpilih'])],
            'member_ids' => ['required_if:pilihan,terpilih', 'array'],
            'member_ids.*' => ['integer', 'exists:members,id'],
        ], [
            'bulan_mulai.required' => 'Bulan mulai wajib dipilih.',
            'bulan_mulai.date_format' => 'Format bulan mulai tidak valid.',
            'jumlah_bulan.required' => 'Jumlah bulan wajib dipilih.',
            'jumlah_bulan.min' => 'Jumlah bulan minimal 1.',
            'jumlah_bulan.max' => 'Jumlah bulan maksimal 12.',
            'member_ids.required_if' => 'Pilih minimal satu anggota, atau pilih semua anggota aktif.',
            'member_ids.*.exists' => 'Ada anggota yang tidak ditemukan.',
        ], [
            'bulan_mulai' => 'bulan mulai',
            'jumlah_bulan' => 'jumlah bulan',
            'member_ids' => 'daftar anggota',
        ]);

        if ($request->input('pilihan') === 'semua') {
            $ids = Member::query()->where('status', 'aktif')->pluck('id')->all();
        } else {
            $ids = array_map('intval', (array) $request->input('member_ids', []));
        }

        if ($ids === []) {
            throw ValidationException::withMessages(['member_ids' => 'Tidak ada anggota aktif yang dapat dipilih.']);
        }

        $hasil = $this->layanan->catatWajibMassal(
            $ids,
            (string) $request->input('bulan_mulai'),
            (int) $request->input('jumlah_bulan'),
            $request->user()->id,
        );

        if ($hasil['berhasil'] > 0) {
            ActivityLogger::catat(
                'wajib_massal',
                'Mencatat simpanan wajib massal '.$hasil['berhasil'].' transaksi, total '.rupiah($hasil['total']).' ('.$hasil['dilewati'].' dilewati)',
            );
        }

        return redirect()->route('savings.wajib.form')
            ->with('status', $hasil['berhasil'] > 0
                ? 'Simpanan wajib berhasil dicatat: '.$hasil['berhasil'].' transaksi.'
                : 'Tidak ada transaksi baru yang dicatat.')
            ->with('hasil_wajib', $hasil);
    }

    /**
     * @return array{tanggal_mulai: string, tanggal_selesai: string, jenis: string, anggota: string, q: string}
     */
    protected function filterDari(Request $request): array
    {
        $jenis = (string) $request->query('jenis', '');

        return [
            'tanggal_mulai' => $this->tanggalValid($request->query('tanggal_mulai')),
            'tanggal_selesai' => $this->tanggalValid($request->query('tanggal_selesai')),
            'jenis' => array_key_exists($jenis, SavingsTransaction::daftarJenis()) ? $jenis : '',
            'anggota' => trim((string) $request->query('anggota', '')),
            'q' => trim((string) $request->query('q', '')),
        ];
    }

    /**
     * @param  array{tanggal_mulai: string, tanggal_selesai: string, jenis: string, anggota: string, q: string}  $filter
     */
    protected function queryFilter(array $filter): Builder
    {
        return SavingsTransaction::query()
            ->with(['member', 'creator'])
            ->when($filter['tanggal_mulai'] !== '', fn ($q) => $q->whereDate('tanggal', '>=', $filter['tanggal_mulai']))
            ->when($filter['tanggal_selesai'] !== '', fn ($q) => $q->whereDate('tanggal', '<=', $filter['tanggal_selesai']))
            ->when($filter['jenis'] !== '', fn ($q) => $q->where('jenis', $filter['jenis']))
            ->when($filter['anggota'] !== '', function ($q) use ($filter) {
                $cari = '%'.$filter['anggota'].'%';
                $q->whereHas('member', fn ($m) => $m->where('nama', 'like', $cari)->orWhere('nomor_anggota', 'like', $cari));
            })
            ->when($filter['q'] !== '', function ($q) use ($filter) {
                $cari = '%'.$filter['q'].'%';
                $q->where(fn ($w) => $w->where('nomor_transaksi', 'like', $cari)->orWhere('keterangan', 'like', $cari));
            });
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
