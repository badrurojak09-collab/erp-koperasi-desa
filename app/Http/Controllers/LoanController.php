<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\Member;
use App\Services\LoanService;
use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function __construct(protected LoanService $layanan) {}

    public function index(Request $request): View
    {
        $filter = $this->filterDari($request);
        $query = $this->queryFilter($filter);
        $pinjaman = $query->with(['member', 'creator'])->orderByDesc('tanggal_pengajuan')->orderByDesc('id')->paginate(15)->withQueryString();

        return view('loans.index', [
            'pinjaman' => $pinjaman,
            'filter' => $filter,
            'statusOptions' => Loan::daftarStatus(),
            'ringkasan' => $this->layanan->ringkasan(),
        ]);
    }

    public function create(Request $request): View
    {
        $anggota = Member::query()->where('status', 'aktif')->orderBy('nama')->get(['id', 'nama', 'nomor_anggota', 'desa']);

        return view('loans.create', [
            'anggota' => $anggota,
            'anggotaTerpilih' => (int) old('member_id', $request->query('member_id')),
            'bungaDefault' => Pengaturan::angka('bunga_pinjaman_default'),
            'jenisBungaOptions' => Loan::daftarJenisBunga(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'pokok' => ['required', 'numeric', 'min:1000', 'max:1000000000000'],
            'tenor_bulan' => ['required', 'integer', 'min:1', 'max:120'],
            'jenis_bunga' => ['required', Rule::in(array_keys(Loan::daftarJenisBunga()))],
            'bunga_persen' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tanggal_pengajuan' => ['required', 'date'],
            'tujuan' => ['required', 'string', 'max:255'],
            'agunan' => ['nullable', 'string', 'max:1000'],
            'agunan_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'member_id.required' => 'Pilih anggota terlebih dahulu.',
            'member_id.exists' => 'Anggota tidak ditemukan.',
            'pokok.required' => 'Jumlah pinjaman wajib diisi.',
            'pokok.numeric' => 'Jumlah pinjaman harus berupa angka.',
            'pokok.min' => 'Jumlah pinjaman minimal Rp 1.000.',
            'tenor_bulan.required' => 'Tenor wajib diisi.',
            'tenor_bulan.integer' => 'Tenor harus berupa angka bulan.',
            'tenor_bulan.min' => 'Tenor minimal 1 bulan.',
            'tenor_bulan.max' => 'Tenor maksimal 120 bulan.',
            'jenis_bunga.required' => 'Pilih jenis bunga.',
            'jenis_bunga.in' => 'Jenis bunga tidak dikenal.',
            'bunga_persen.numeric' => 'Bunga harus berupa angka.',
            'bunga_persen.min' => 'Bunga tidak boleh negatif.',
            'bunga_persen.max' => 'Bunga maksimal 100 persen per tahun.',
            'tanggal_pengajuan.required' => 'Tanggal pengajuan wajib diisi.',
            'tanggal_pengajuan.date' => 'Tanggal pengajuan tidak valid.',
            'tujuan.required' => 'Tujuan pinjaman wajib diisi.',
            'tujuan.max' => 'Tujuan maksimal 255 karakter.',
            'agunan_file.mimes' => 'Berkas agunan harus PDF, JPG, atau PNG.',
            'agunan_file.max' => 'Ukuran berkas agunan maksimal 2 MB.',
        ], [
            'member_id' => 'anggota',
            'tenor_bulan' => 'tenor',
            'jenis_bunga' => 'jenis bunga',
            'bunga_persen' => 'bunga',
            'tanggal_pengajuan' => 'tanggal pengajuan',
            'agunan_file' => 'berkas agunan',
        ]);

        if ($data['bunga_persen'] === null || $data['bunga_persen'] === '') {
            $data['bunga_persen'] = Pengaturan::angka('bunga_pinjaman_default');
        }

        if ($request->hasFile('agunan_file')) {
            $berkas = $request->file('agunan_file');
            $folder = public_path('uploads/agunan');
            File::ensureDirectoryExists($folder, 0755);
            $nama = 'agunan-'.now()->format('YmdHis').'-'.Str::lower(Str::random(6)).'.'.strtolower((string) $berkas->getClientOriginalExtension());
            $berkas->move($folder, $nama);
            $data['agunan_path'] = 'uploads/agunan/'.$nama;
        }
        unset($data['agunan_file']);

        $pinjaman = $this->layanan->ajukan($data, $request->user()->id);
        $pinjaman->load('member');

        ActivityLogger::catat(
            'ajukan_pinjaman',
            'Mengajukan pinjaman '.$pinjaman->nomor_pinjaman.' '.rupiah($pinjaman->pokok).' untuk '.$pinjaman->member->nama.' ('.$pinjaman->tenor_bulan.' bulan, '.strtolower($pinjaman->jenisBungaLabels()).')',
            $pinjaman,
        );

        return redirect()->route('loans.show', $pinjaman)
            ->with('status', 'Pengajuan pinjaman '.$pinjaman->nomor_pinjaman.' berhasil disimpan dan menunggu pemeriksaan bendahara.');
    }

    public function simulasi(Request $request): View
    {
        $input = [
            'jumlah' => trim((string) $request->query('jumlah', '')),
            'tenor_bulan' => (int) $request->query('tenor_bulan', 12),
            'jenis_bunga' => (string) $request->query('jenis_bunga', 'flat'),
            'bunga_persen' => trim((string) $request->query('bunga_persen', (string) Pengaturan::angka('bunga_pinjaman_default'))),
            'tanggal_mulai' => trim((string) $request->query('tanggal_mulai', now()->toDateString())),
        ];

        if (! array_key_exists($input['jenis_bunga'], Loan::daftarJenisBunga())) {
            $input['jenis_bunga'] = 'flat';
        }
        if ($input['tenor_bulan'] < 1 || $input['tenor_bulan'] > 120) {
            $input['tenor_bulan'] = 12;
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $input['tanggal_mulai'])) {
            $input['tanggal_mulai'] = now()->toDateString();
        }

        $hasil = null;
        if ($input['jumlah'] !== '' && is_numeric($input['jumlah']) && (float) $input['jumlah'] > 0 && is_numeric($input['bunga_persen'])) {
            $hasil = $this->layanan->simulasi(
                (float) $input['jumlah'],
                $input['tenor_bulan'],
                $input['jenis_bunga'],
                (float) $input['bunga_persen'],
                $input['tanggal_mulai'],
            );
        }

        return view('loans.simulasi', [
            'input' => $input,
            'hasil' => $hasil,
            'jenisBungaOptions' => Loan::daftarJenisBunga(),
            'bungaDefault' => Pengaturan::angka('bunga_pinjaman_default'),
        ]);
    }

    public function show(Loan $loan): View
    {
        $loan->load([
            'member', 'creator', 'pengaju', 'pemeriksa', 'penyetuju', 'pemutus',
            'disbursements.creator', 'collaterals.transfers.petugas', 'collaterals.transfers.dariLoan.member', 'collaterals.transfers.keLoan.member',
            'restructurings.pengaju', 'restructurings.pemutus',
        ]);

        $pinjamanTujuan = Loan::query()
            ->with('member')
            ->whereIn('status', ['disetujui', 'berjalan'])
            ->where('id', '!=', $loan->id)
            ->orderByDesc('tanggal_pengajuan')
            ->get();

        $installments = $loan->installments()->get();
        $anggaran = $installments->map(function (LoanInstallment $ins) {
            return [
                'model' => $ins,
                'status' => $this->layanan->statusEfektif($ins),
                'denda' => $this->layanan->dendaBerjalan($ins, now()),
                'denda_outstanding' => $this->layanan->dendaOutstanding($ins, now()),
            ];
        });

        $pembayaran = $loan->payments()->with(['creator', 'pembatal'])->get();
        $dibayarSah = $pembayaran->where('status', 'sah');

        return view('loans.show', [
            'pinjaman' => $loan,
            'jadwal' => $anggaran,
            'pembayaran' => $pembayaran,
            'ringkasanBayar' => [
                'pokok' => (float) $dibayarSah->sum('pokok_dibayar'),
                'bunga' => (float) $dibayarSah->sum('bunga_dibayar'),
                'denda' => (float) $dibayarSah->sum('denda_dibayar'),
            ],
            'sisaKewajiban' => $this->layanan->sisaKewajiban($loan, now()),
            'pelunasan' => $this->layanan->hitungPelunasan($loan, now()),
            'pinjamanTujuan' => $pinjamanTujuan,
        ]);
    }

    public function kartu(Loan $loan): View
    {
        $loan->load(['member', 'penyetuju']);

        $jadwal = $loan->installments()->get()->map(fn (LoanInstallment $ins) => [
            'model' => $ins,
            'status' => $this->layanan->statusEfektif($ins),
            'denda' => $this->layanan->dendaBerjalan($ins, now()),
        ]);

        $pembayaran = $loan->payments()->with('creator')->where('status', 'sah')->get();

        return view('loans.kartu', [
            'pinjaman' => $loan,
            'jadwal' => $jadwal,
            'pembayaran' => $pembayaran,
        ]);
    }

    public function periksa(Request $request, Loan $loan): RedirectResponse
    {
        $data = $request->validate([
            'catatan_pemeriksaan' => ['nullable', 'string', 'max:500'],
        ], [
            'catatan_pemeriksaan.max' => 'Catatan pemeriksaan maksimal 500 karakter.',
        ], ['catatan_pemeriksaan' => 'catatan pemeriksaan']);

        $pinjaman = $this->layanan->periksa($loan, $request->user()->id, $data['catatan_pemeriksaan'] ?? null);
        $pinjaman->load('member');

        ActivityLogger::catat(
            'periksa_pinjaman',
            'Memeriksa pengajuan pinjaman '.$pinjaman->nomor_pinjaman.' ('.$pinjaman->member->nama.') dan meneruskannya kepada ketua',
            $pinjaman,
        );

        return redirect()->route('loans.show', $pinjaman)->with('status', 'Pengajuan '.$pinjaman->nomor_pinjaman.' sudah diperiksa dan menunggu persetujuan ketua.');
    }

    public function setujui(Request $request, Loan $loan): RedirectResponse
    {
        $data = $request->validate([
            'tanggal_mulai' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'mode_pencairan' => ['nullable', Rule::in(['penuh', 'bertahap'])],
            'metode_pencairan' => ['nullable', Rule::in(['tunai', 'transfer'])],
        ], [
            'tanggal_mulai.required' => 'Tanggal mulai angsuran wajib diisi.',
            'tanggal_mulai.date' => 'Tanggal mulai angsuran tidak valid.',
            'mode_pencairan.in' => 'Mode pencairan tidak dikenal.',
            'metode_pencairan.in' => 'Metode pencairan tidak dikenal.',
        ], [
            'tanggal_mulai' => 'tanggal mulai',
            'catatan' => 'catatan',
            'mode_pencairan' => 'mode pencairan',
            'metode_pencairan' => 'metode pencairan',
        ]);

        $mode = $data['mode_pencairan'] ?? 'penuh';
        $metode = $data['metode_pencairan'] ?? 'tunai';

        $pinjaman = $this->layanan->setujui($loan, $data['tanggal_mulai'], $request->user()->id, $data['catatan'] ?? null, $mode, $metode);
        $pinjaman->load('member');

        ActivityLogger::catat(
            'setujui_pinjaman',
            'Menyetujui pinjaman '.$pinjaman->nomor_pinjaman.' ('.$pinjaman->member->nama.') senilai '.rupiah($pinjaman->pokok).' dengan '.$pinjaman->tenor_bulan.' angsuran (pencairan '.$mode.')',
            $pinjaman,
        );

        $pesan = $mode === 'bertahap'
            ? 'Pinjaman '.$pinjaman->nomor_pinjaman.' disetujui. Silakan catat pencairan pinjaman (penuh atau bertahap). Jadwal angsuran dibuat dari jumlah yang dicairkan.'
            : 'Pinjaman '.$pinjaman->nomor_pinjaman.' disetujui. Jadwal angsuran otomatis sudah dibuat dan pencairan penuh tercatat.';

        return redirect()->route('loans.show', $pinjaman)->with('status', $pesan);
    }

    public function tolak(Request $request, Loan $loan): RedirectResponse
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan.required' => 'Alasan penolakan wajib diisi.',
            'alasan.min' => 'Alasan penolakan minimal 5 karakter.',
            'alasan.max' => 'Alasan penolakan maksimal 500 karakter.',
        ], ['alasan' => 'alasan penolakan']);

        $pinjaman = $this->layanan->tolak($loan, $data['alasan'], $request->user()->id);
        $pinjaman->load('member');

        ActivityLogger::catat(
            'tolak_pinjaman',
            'Menolak pengajuan pinjaman '.$pinjaman->nomor_pinjaman.' ('.$pinjaman->member->nama.') dengan alasan: '.$pinjaman->alasan_penolakan,
            $pinjaman,
        );

        return redirect()->route('loans.show', $pinjaman)->with('status', 'Pengajuan pinjaman '.$pinjaman->nomor_pinjaman.' ditolak.');
    }

    public function installments(Request $request): View
    {
        $filter = [
            'status' => array_key_exists((string) $request->query('status', ''), ['belum' => '', 'lunas' => '', 'terlambat' => ''])
                ? (string) $request->query('status')
                : '',
            'anggota' => trim((string) $request->query('anggota', '')),
            'tanggal_mulai' => $this->tanggalValid($request->query('tanggal_mulai')),
            'tanggal_selesai' => $this->tanggalValid($request->query('tanggal_selesai')),
            'q' => trim((string) $request->query('q', '')),
        ];

        $query = $this->queryAngsuran($filter);
        $semua = (clone $query)->with(['loan.member'])->orderBy('tanggal_jatuh_tempo')->orderBy('id')->get();

        $today = Carbon::today();
        $awalBulan = now()->startOfMonth()->startOfDay();
        $akhirBulan = now()->endOfMonth()->startOfDay();
        $ringkasan = ['tunggakan' => 0.0, 'denda' => 0.0, 'jatuh_tempo_bulan_ini' => 0.0, 'terlambat' => 0];

        foreach ($semua as $ins) {
            $status = $this->layanan->statusEfektif($ins);
            if ($status === 'terlambat') {
                $ringkasan['terlambat']++;
                $ringkasan['tunggakan'] += $ins->sisaPokokBunga();
            }
            $ringkasan['denda'] += $this->layanan->dendaOutstanding($ins, $today);
            $due = Carbon::parse($ins->tanggal_jatuh_tempo)->startOfDay();
            if ($status !== 'lunas' && $due->between($awalBulan, $akhirBulan)) {
                $ringkasan['jatuh_tempo_bulan_ini'] += $ins->sisaPokokBunga();
            }
        }

        $angsuran = $query->with(['loan.member'])->orderBy('tanggal_jatuh_tempo')->orderBy('id')->paginate(15)->withQueryString();

        return view('loans.installments', [
            'angsuran' => $angsuran,
            'filter' => $filter,
            'ringkasan' => [
                'tunggakan' => round($ringkasan['tunggakan'], 2),
                'denda' => round($ringkasan['denda'], 2),
                'jatuh_tempo_bulan_ini' => round($ringkasan['jatuh_tempo_bulan_ini'], 2),
                'terlambat' => $ringkasan['terlambat'],
            ],
            'statusOptions' => LoanInstallment::daftarStatus(),
        ]);
    }

    /**
     * @return array{tanggal_mulai: string, tanggal_selesai: string, status: string, anggota: string, q: string}
     */
    protected function filterDari(Request $request): array
    {
        $status = (string) $request->query('status', '');

        return [
            'tanggal_mulai' => $this->tanggalValid($request->query('tanggal_mulai')),
            'tanggal_selesai' => $this->tanggalValid($request->query('tanggal_selesai')),
            'status' => array_key_exists($status, Loan::daftarStatus()) ? $status : '',
            'anggota' => trim((string) $request->query('anggota', '')),
            'q' => trim((string) $request->query('q', '')),
        ];
    }

    /**
     * @param  array{tanggal_mulai: string, tanggal_selesai: string, status: string, anggota: string, q: string}  $filter
     */
    protected function queryFilter(array $filter): Builder
    {
        return Loan::query()
            ->when($filter['tanggal_mulai'] !== '', fn ($q) => $q->whereDate('tanggal_pengajuan', '>=', $filter['tanggal_mulai']))
            ->when($filter['tanggal_selesai'] !== '', fn ($q) => $q->whereDate('tanggal_pengajuan', '<=', $filter['tanggal_selesai']))
            ->when($filter['status'] !== '', fn ($q) => $q->where('status', $filter['status']))
            ->when($filter['anggota'] !== '', function ($q) use ($filter) {
                $cari = '%'.$filter['anggota'].'%';
                $q->whereHas('member', fn ($m) => $m->where('nama', 'like', $cari)->orWhere('nomor_anggota', 'like', $cari));
            })
            ->when($filter['q'] !== '', function ($q) use ($filter) {
                $cari = '%'.$filter['q'].'%';
                $q->where(fn ($w) => $w->where('nomor_pinjaman', 'like', $cari)->orWhere('tujuan', 'like', $cari));
            });
    }

    /**
     * @param  array{status: string, anggota: string, tanggal_mulai: string, tanggal_selesai: string, q: string}  $filter
     */
    protected function queryAngsuran(array $filter): Builder
    {
        return LoanInstallment::query()
            ->whereHas('loan', function ($q) {
                $q->whereIn('status', ['berjalan', 'lunas']);
            })
            ->when($filter['status'] === 'lunas', fn ($q) => $q->whereRaw('(pokok_dibayar + bunga_dibayar) >= (total - 0.01)'))
            ->when($filter['status'] === 'terlambat', function ($q) {
                $q->whereRaw('(pokok_dibayar + bunga_dibayar) < (total - 0.01)')
                    ->whereDate('tanggal_jatuh_tempo', '<', Carbon::today()->toDateString());
            })
            ->when($filter['status'] === 'belum', function ($q) {
                $q->whereRaw('(pokok_dibayar + bunga_dibayar) < (total - 0.01)')
                    ->whereDate('tanggal_jatuh_tempo', '>=', Carbon::today()->toDateString());
            })
            ->when($filter['tanggal_mulai'] !== '', fn ($q) => $q->whereDate('tanggal_jatuh_tempo', '>=', $filter['tanggal_mulai']))
            ->when($filter['tanggal_selesai'] !== '', fn ($q) => $q->whereDate('tanggal_jatuh_tempo', '<=', $filter['tanggal_selesai']))
            ->when($filter['anggota'] !== '', function ($q) use ($filter) {
                $cari = '%'.$filter['anggota'].'%';
                $q->whereHas('loan.member', fn ($m) => $m->where('nama', 'like', $cari)->orWhere('nomor_anggota', 'like', $cari));
            })
            ->when($filter['q'] !== '', function ($q) use ($filter) {
                $cari = '%'.$filter['q'].'%';
                $q->whereHas('loan', fn ($l) => $l->where('nomor_pinjaman', 'like', $cari));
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
