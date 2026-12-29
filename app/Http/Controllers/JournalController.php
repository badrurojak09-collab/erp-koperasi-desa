<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Journal;
use App\Models\PeriodClosing;
use App\Services\AccountingService;
use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class JournalController extends Controller
{
    public function __construct(protected AccountingService $akuntansi) {}

    public function index(Request $request): View
    {
        $filter = [
            'tanggal_mulai' => $this->tanggalValid($request->query('tanggal_mulai')),
            'tanggal_selesai' => $this->tanggalValid($request->query('tanggal_selesai')),
            'sumber' => array_key_exists((string) $request->query('sumber', ''), Journal::daftarSumber()) ? (string) $request->query('sumber') : '',
            'q' => trim((string) $request->query('q', '')),
        ];

        $jurnal = Journal::query()
            ->with('creator')
            ->withSum('lines as total_debit', 'debit')
            ->withSum('lines as total_kredit', 'kredit')
            ->withExists('jurnalBalik as sudah_dibalik')
            ->when($filter['tanggal_mulai'] !== '', fn ($q) => $q->whereDate('tanggal', '>=', $filter['tanggal_mulai']))
            ->when($filter['tanggal_selesai'] !== '', fn ($q) => $q->whereDate('tanggal', '<=', $filter['tanggal_selesai']))
            ->when($filter['sumber'] !== '', fn ($q) => $q->where('sumber', $filter['sumber']))
            ->when($filter['q'] !== '', function ($q) use ($filter) {
                $cari = '%'.$filter['q'].'%';
                $q->where(fn ($w) => $w->where('nomor', 'like', $cari)->orWhere('keterangan', 'like', $cari)->orWhere('referensi', 'like', $cari));
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('accounting.journals.index', [
            'jurnal' => $jurnal,
            'filter' => $filter,
            'sumberOptions' => Journal::daftarSumber(),
        ]);
    }

    public function show(Journal $journal): View
    {
        $journal->load(['lines.account', 'creator', 'jurnalAsal', 'jurnalBalik', 'jurnalBalik.creator']);

        return view('accounting.journals.show', [
            'jurnal' => $journal,
            'sudahDibalik' => $journal->jurnalBalik !== null,
        ]);
    }

    public function create(): View
    {
        return view('accounting.journals.create', [
            'akun' => Account::query()->where('is_active', true)->orderBy('kode')->get(),
            'barisAwal' => array_fill(0, 3, ['account_id' => '', 'debit' => '', 'kredit' => '', 'keterangan' => '']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'keterangan' => ['required', 'string', 'max:500'],
            'baris' => ['required', 'array', 'min:2'],
            'baris.*.account_id' => ['nullable', 'integer'],
            'baris.*.debit' => ['nullable', 'numeric', 'min:0'],
            'baris.*.kredit' => ['nullable', 'numeric', 'min:0'],
            'baris.*.keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal.required' => 'Tanggal jurnal wajib diisi.',
            'tanggal.date' => 'Tanggal jurnal tidak valid.',
            'keterangan.required' => 'Keterangan jurnal wajib diisi.',
            'baris.required' => 'Isi minimal dua baris jurnal.',
            'baris.min' => 'Jurnal membutuhkan minimal dua baris akun.',
            'baris.*.numeric' => 'Nilai debit/kredit harus berupa angka.',
            'baris.*.min' => 'Nilai debit/kredit tidak boleh negatif.',
        ], [
            'tanggal' => 'tanggal jurnal',
            'keterangan' => 'keterangan',
            'baris' => 'baris jurnal',
        ]);

        $jurnal = $this->akuntansi->jurnalManual($data, $request->user()->id);

        ActivityLogger::catat('jurnal_manual', 'Mencatat jurnal umum manual '.$jurnal->nomor.' sebesar '.rupiah($jurnal->totalDebit()), $jurnal);

        return redirect()->route('accounting.journals.show', $jurnal)
            ->with('status', 'Jurnal umum '.$jurnal->nomor.' berhasil disimpan.');
    }

    public function reverse(Request $request, Journal $journal): RedirectResponse
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'alasan.required' => 'Alasan pembalikan jurnal wajib diisi.',
            'alasan.min' => 'Alasan pembalikan minimal 3 karakter.',
            'alasan.max' => 'Alasan pembalikan maksimal 500 karakter.',
        ], ['alasan' => 'alasan']);

        $balik = $this->akuntansi->balikJurnal($journal, $data['alasan'], $request->user()->id);

        ActivityLogger::catat(
            'jurnal_balik',
            'Membuat jurnal balik '.$balik->nomor.' untuk jurnal '.$journal->nomor.' dengan alasan: '.$data['alasan'],
            $balik,
        );

        return redirect()->route('accounting.journals.show', $journal)
            ->with('status', 'Jurnal balik '.$balik->nomor.' berhasil dibuat.');
    }

    public function cashCreate(): View
    {
        return view('accounting.cash', [
            'akunKas' => Account::query()->where('is_kas', true)->where('is_active', true)->orderBy('kode')->get(),
            'akunLawan' => Account::query()->where('is_active', true)->where('is_kas', false)->orderBy('kode')->get(),
        ]);
    }

    public function cashStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', Rule::in(['masuk', 'keluar'])],
            'akun_kas_id' => ['required', 'integer', 'exists:accounts,id'],
            'akun_lawan_id' => ['required', 'integer', 'exists:accounts,id'],
            'jumlah' => ['required', 'numeric', 'min:1', 'max:1000000000000'],
            'keterangan' => ['required', 'string', 'max:255'],
        ], [
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.date' => 'Tanggal tidak valid.',
            'jenis.required' => 'Pilih jenis kas masuk atau keluar.',
            'jenis.in' => 'Jenis kas tidak dikenal.',
            'akun_kas_id.required' => 'Pilih akun kas atau bank.',
            'akun_kas_id.exists' => 'Akun kas/bank tidak ditemukan.',
            'akun_lawan_id.required' => 'Pilih akun lawan.',
            'akun_lawan_id.exists' => 'Akun lawan tidak ditemukan.',
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.numeric' => 'Jumlah harus berupa angka.',
            'jumlah.min' => 'Jumlah harus lebih dari Rp 0.',
            'keterangan.required' => 'Keterangan wajib diisi.',
            'keterangan.max' => 'Keterangan maksimal 255 karakter.',
        ], [
            'tanggal' => 'tanggal',
            'jenis' => 'jenis kas',
            'akun_kas_id' => 'akun kas/bank',
            'akun_lawan_id' => 'akun lawan',
            'jumlah' => 'jumlah',
            'keterangan' => 'keterangan',
        ]);

        $jurnal = $this->akuntansi->inputKas($data, $request->user()->id);

        ActivityLogger::catat(
            'input_kas',
            'Mencatat kas '.$data['jenis'].' '.rupiah($data['jumlah']).' — '.$data['keterangan'].' ('.$jurnal->nomor.')',
            $jurnal,
        );

        return redirect()->route('accounting.cashbook', ['dari' => $data['tanggal'], 'sampai' => now()->toDateString()])
            ->with('status', 'Transaksi kas berhasil dicatat pada jurnal '.$jurnal->nomor.'.');
    }

    public function closing(): View
    {
        $akunNeraca = Account::query()->whereIn('jenis', ['aset', 'kewajiban', 'ekuitas'])->where('is_active', true)->orderBy('kode')->get();
        $tahunBuku = (int) Pengaturan::get('tahun_buku', now()->year);

        return view('accounting.closing', [
            'penutupan' => PeriodClosing::with(['penutup', 'jurnalPenutup'])->orderByDesc('tahun')->get(),
            'akunNeraca' => $akunNeraca,
            'tahunBuku' => $tahunBuku,
            'sudahSaldoAwal' => Journal::query()->where('sumber', 'saldo_awal')->exists(),
            'jurnalSaldoAwal' => Journal::query()->with('lines.account')->where('sumber', 'saldo_awal')->latest('id')->first(),
            'tahunOptions' => PeriodClosing::query()->pluck('tahun')->all(),
        ]);
    }

    public function closingStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'tahun.required' => 'Tahun buku wajib diisi.',
            'tahun.between' => 'Tahun buku harus antara 2000 dan 2100.',
            'tanggal_mulai.required' => 'Tanggal mulai periode wajib diisi.',
            'tanggal_selesai.required' => 'Tanggal selesai periode wajib diisi.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ], [
            'tahun' => 'tahun buku',
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_selesai' => 'tanggal selesai',
            'catatan' => 'catatan',
        ]);

        $closing = $this->akuntansi->tutupBuku(
            (int) $data['tahun'],
            $data['tanggal_mulai'],
            $data['tanggal_selesai'],
            $data['catatan'] ?? null,
            $request->user()->id,
        );

        ActivityLogger::catat(
            'tutup_buku',
            'Menutup buku tahun '.$closing->tahun.' ('.$closing->tanggal_mulai->toDateString().' s.d. '.$closing->tanggal_selesai->toDateString().')',
            $closing,
        );

        return redirect()->route('accounting.closing.index')->with('status', 'Tahun buku '.$closing->tahun.' berhasil ditutup. Laba/rugi dipindahkan ke akun SHU dan periode dikunci.');
    }

    public function openingStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'saldo' => ['required', 'array'],
            'saldo.*.account_id' => ['nullable', 'integer'],
            'saldo.*.debit' => ['nullable', 'numeric', 'min:0'],
            'saldo.*.kredit' => ['nullable', 'numeric', 'min:0'],
        ], [
            'tanggal.required' => 'Tanggal saldo awal wajib diisi.',
            'tanggal.date' => 'Tanggal saldo awal tidak valid.',
            'saldo.required' => 'Isi saldo awal minimal satu akun.',
            'saldo.*.numeric' => 'Nilai saldo awal harus berupa angka.',
            'saldo.*.min' => 'Nilai saldo awal tidak boleh negatif.',
        ], [
            'tanggal' => 'tanggal saldo awal',
            'catatan' => 'catatan',
            'saldo' => 'saldo awal',
        ]);

        $baris = [];
        foreach ((array) $data['saldo'] as $row) {
            if (empty($row['account_id'])) {
                continue;
            }
            $debit = (float) ($row['debit'] ?? 0);
            $kredit = (float) ($row['kredit'] ?? 0);
            if ($debit <= 0 && $kredit <= 0) {
                continue;
            }
            $baris[] = ['account_id' => $row['account_id'], 'debit' => $debit, 'kredit' => $kredit];
        }

        if ($baris === []) {
            throw ValidationException::withMessages(['saldo' => 'Isi minimal satu akun dengan nilai debit atau kredit.']);
        }

        $jurnal = $this->akuntansi->simpanSaldoAwal($data['tanggal'], $baris, $request->user()->id, $data['catatan'] ?? null);

        ActivityLogger::catat('saldo_awal', 'Mencatat saldo awal pembukuan pada jurnal '.$jurnal->nomor, $jurnal);

        return redirect()->route('accounting.closing.index')->with('status', 'Saldo awal pembukuan berhasil dicatat pada jurnal '.$jurnal->nomor.'.');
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
