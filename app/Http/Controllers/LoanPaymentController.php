<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\LoanInstallment;
use App\Models\LoanPayment;
use App\Services\LoanService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LoanPaymentController extends Controller
{
    public function __construct(protected LoanService $layanan) {}

    public function create(Request $request, Loan $loan): View|RedirectResponse
    {
        if ($loan->status !== 'berjalan') {
            return redirect()->route('loans.show', $loan)
                ->withErrors(['umum' => 'Pembayaran hanya dapat dicatat untuk pinjaman berstatus Berjalan.']);
        }

        $loan->load('member');
        $tanggal = $request->query('tanggal_bayar', now()->toDateString());
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $tanggal)) {
            $tanggal = now()->toDateString();
        }

        $jadwal = $loan->installments()->get()->map(fn (LoanInstallment $ins) => [
            'model' => $ins,
            'status' => $this->layanan->statusEfektif($ins),
            'denda' => $this->layanan->dendaBerjalan($ins, now()),
            'denda_outstanding' => $this->layanan->dendaOutstanding($ins, now()),
        ]);

        return view('loans.payment', [
            'pinjaman' => $loan,
            'jadwal' => $jadwal,
            'sisaKewajiban' => $this->layanan->sisaKewajiban($loan, now()),
            'pelunasan' => $this->layanan->hitungPelunasan($loan, now()),
            'tanggalDefault' => $tanggal,
        ]);
    }

    public function store(Request $request, Loan $loan): RedirectResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(LoanPayment::daftarJenis()))],
            'tanggal_bayar' => ['required', 'date'],
            'jumlah' => ['nullable', 'numeric', 'min:0', 'max:1000000000000'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'jenis.required' => 'Pilih jenis pembayaran.',
            'jenis.in' => 'Jenis pembayaran tidak dikenal.',
            'tanggal_bayar.required' => 'Tanggal bayar wajib diisi.',
            'tanggal_bayar.date' => 'Tanggal bayar tidak valid.',
            'jumlah.numeric' => 'Jumlah bayar harus berupa angka.',
            'jumlah.min' => 'Jumlah bayar tidak boleh negatif.',
            'keterangan.max' => 'Keterangan maksimal 255 karakter.',
        ], [
            'jenis' => 'jenis pembayaran',
            'tanggal_bayar' => 'tanggal bayar',
            'jumlah' => 'jumlah bayar',
        ]);

        $pembayaran = $this->layanan->catatPembayaran($loan, $data, $request->user()->id);
        $loan->refresh();
        $pembayaran->load(['loan.member']);

        ActivityLogger::catat(
            'catat_pembayaran',
            'Mencatat '.strtolower($pembayaran->jenisLabel()).' '.$pembayaran->nomor_kwitansi.' sebesar '.rupiah($pembayaran->jumlah).' untuk pinjaman '.$loan->nomor_pinjaman.' ('.$pembayaran->loan->member->nama.')',
            $pembayaran,
        );

        return redirect()->route('loans.show', $loan)
            ->with('status', 'Pembayaran '.$pembayaran->nomor_kwitansi.' berhasil dicatat.')
            ->with('pembayaran_terakhir', $pembayaran->id);
    }

    public function kwitansi(LoanPayment $payment): View
    {
        $payment->load(['loan.member', 'creator', 'pembatal', 'loan.installments']);

        return view('loans.kwitansi', [
            'pembayaran' => $payment,
            'pinjaman' => $payment->loan,
        ]);
    }

    public function batalkan(Request $request, LoanPayment $payment): RedirectResponse
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan.min' => 'Alasan pembatalan minimal 5 karakter.',
            'alasan.max' => 'Alasan pembatalan maksimal 500 karakter.',
        ], ['alasan' => 'alasan pembatalan']);

        $bayar = $this->layanan->batalkanPembayaran($payment, $data['alasan'], $request->user()->id);
        $bayar->load('loan.member');

        ActivityLogger::catat(
            'batalkan_pembayaran',
            'Membatalkan pembayaran '.$bayar->nomor_kwitansi.' (pinjaman '.$bayar->loan->nomor_pinjaman.', '.$bayar->loan->member->nama.') dengan alasan: '.$bayar->alasan_pembatalan,
            $bayar,
        );

        return redirect()->route('loans.show', $bayar->loan_id)->with('status', 'Pembayaran '.$bayar->nomor_kwitansi.' telah dibatalkan. Riwayat tetap tersimpan.');
    }
}
