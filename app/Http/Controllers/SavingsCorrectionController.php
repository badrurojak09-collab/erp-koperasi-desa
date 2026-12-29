<?php

namespace App\Http\Controllers;

use App\Models\SavingsCorrection;
use App\Models\SavingsTransaction;
use App\Services\SavingsService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SavingsCorrectionController extends Controller
{
    public function __construct(protected SavingsService $layanan) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        if (! array_key_exists($status, SavingsCorrection::daftarStatus())) {
            $status = '';
        }

        $koreksi = SavingsCorrection::query()
            ->with(['transaction.member', 'transaction.creator', 'pengaju', 'pemutus'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE WHEN status = 'menunggu' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('savings.corrections', [
            'koreksi' => $koreksi,
            'filter' => ['status' => $status],
            'statusOptions' => SavingsCorrection::daftarStatus(),
            'jumlahMenunggu' => SavingsCorrection::query()->where('status', 'menunggu')->count(),
        ]);
    }

    public function create(SavingsTransaction $savings): View
    {
        $savings->load(['member', 'creator']);

        $tidakBisa = null;
        if ($savings->status !== 'sah') {
            $tidakBisa = 'Transaksi ini sudah berstatus '.strtolower($savings->statusLabel()).' sehingga tidak dapat dikoreksi atau dibatalkan lagi.';
        } elseif ($savings->correctionMenunggu()) {
            $tidakBisa = 'Transaksi ini masih memiliki pengajuan koreksi yang menunggu persetujuan ketua.';
        }

        return view('savings.correct', [
            'transaksi' => $savings,
            'tidakBisa' => $tidakBisa,
            'tipeOptions' => SavingsCorrection::daftarTipe(),
        ]);
    }

    public function store(Request $request, SavingsTransaction $savings): RedirectResponse
    {
        $data = $request->validate([
            'tipe' => ['required', Rule::in(array_keys(SavingsCorrection::daftarTipe()))],
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
            'jumlah' => ['nullable', 'required_if:tipe,koreksi', 'numeric', 'min:1', 'max:1000000000000'],
            'tanggal' => ['nullable', 'required_if:tipe,koreksi', 'date'],
            'keterangan' => ['nullable', 'string', 'max:200'],
        ], [
            'tipe.required' => 'Pilih tipe koreksi.',
            'tipe.in' => 'Tipe koreksi tidak dikenal.',
            'alasan.required' => 'Alasan wajib diisi.',
            'alasan.min' => 'Alasan minimal 5 karakter.',
            'alasan.max' => 'Alasan maksimal 500 karakter.',
            'jumlah.required_if' => 'Jumlah baru wajib diisi untuk koreksi data.',
            'jumlah.numeric' => 'Jumlah baru harus berupa angka.',
            'jumlah.min' => 'Jumlah baru minimal Rp 1.',
            'tanggal.required_if' => 'Tanggal baru wajib diisi untuk koreksi data.',
            'tanggal.date' => 'Tanggal baru tidak valid.',
            'keterangan.max' => 'Keterangan baru maksimal 200 karakter.',
        ], [
            'tipe' => 'tipe koreksi',
            'alasan' => 'alasan',
            'jumlah' => 'jumlah baru',
            'tanggal' => 'tanggal baru',
            'keterangan' => 'keterangan baru',
        ]);

        $dataBaru = $data['tipe'] === 'koreksi'
            ? ['jumlah' => $data['jumlah'], 'tanggal' => $data['tanggal'], 'keterangan' => $data['keterangan'] ?? null]
            : [];

        $koreksi = $this->layanan->ajukanKoreksi($savings, $data['tipe'], $data['alasan'], $dataBaru, $request->user()->id);
        $savings->load('member');

        ActivityLogger::catat(
            'ajukan_koreksi',
            'Mengajukan '.strtolower($koreksi->tipeLabel()).' transaksi '.$savings->nomor_transaksi.' ('.$savings->member->nama.') dengan alasan: '.$koreksi->alasan,
            $savings,
        );

        return redirect()->route('savings.corrections.index')
            ->with('status', 'Pengajuan '.strtolower($koreksi->tipeLabel()).' transaksi '.$savings->nomor_transaksi.' tersimpan dan menunggu persetujuan ketua.');
    }

    public function approve(Request $request, SavingsCorrection $correction): RedirectResponse
    {
        $data = $request->validate([
            'catatan_keputusan' => ['nullable', 'string', 'max:500'],
        ], [
            'catatan_keputusan.max' => 'Catatan keputusan maksimal 500 karakter.',
        ], ['catatan_keputusan' => 'catatan keputusan']);

        $this->layanan->setujuiKoreksi($correction, $request->user()->id, $data['catatan_keputusan'] ?? null);

        $correction->load('transaction.member');
        $transaksi = $correction->transaction;

        ActivityLogger::catat(
            'setujui_koreksi',
            'Menyetujui '.strtolower($correction->tipeLabel()).' transaksi '.$transaksi->nomor_transaksi.' ('.$transaksi->member->nama.')',
            $correction,
        );

        return redirect()->route('savings.corrections.index')
            ->with('status', 'Pengajuan '.strtolower($correction->tipeLabel()).' transaksi '.$transaksi->nomor_transaksi.' disetujui dan sudah diterapkan.');
    }

    public function reject(Request $request, SavingsCorrection $correction): RedirectResponse
    {
        $data = $request->validate([
            'catatan_keputusan' => ['nullable', 'string', 'max:500'],
        ], [
            'catatan_keputusan.max' => 'Catatan keputusan maksimal 500 karakter.',
        ], ['catatan_keputusan' => 'catatan keputusan']);

        $this->layanan->tolakKoreksi($correction, $request->user()->id, $data['catatan_keputusan'] ?? null);

        $correction->load('transaction.member');
        $transaksi = $correction->transaction;

        ActivityLogger::catat(
            'tolak_koreksi',
            'Menolak '.strtolower($correction->tipeLabel()).' transaksi '.$transaksi->nomor_transaksi.' ('.$transaksi->member->nama.')',
            $correction,
        );

        return redirect()->route('savings.corrections.index')
            ->with('status', 'Pengajuan '.strtolower($correction->tipeLabel()).' transaksi '.$transaksi->nomor_transaksi.' ditolak. Transaksi asal tidak berubah.');
    }
}
