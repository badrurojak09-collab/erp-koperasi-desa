<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\LoanCollateral;
use App\Models\LoanCollateralTransfer;
use App\Services\LoanService;
use App\Support\ActivityLogger;
use App\Support\UploadGambar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoanCollateralController extends Controller
{
    public function __construct(protected LoanService $layanan) {}

    public function store(Request $request, Loan $loan): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['nullable', 'string', 'max:50'],
            'estimasi_nilai' => ['nullable', 'numeric', 'min:0', 'max:1000000000000'],
            'nomor_bukti' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'nama.required' => 'Nama agunan wajib diisi.',
            'nama.max' => 'Nama agunan maksimal 150 karakter.',
            'estimasi_nilai.numeric' => 'Estimasi nilai harus berupa angka.',
            'estimasi_nilai.min' => 'Estimasi nilai tidak boleh negatif.',
            'foto.image' => 'Foto agunan harus berupa gambar.',
            'foto.mimes' => 'Foto agunan harus berformat JPG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto agunan maksimal 2 MB.',
        ], [
            'estimasi_nilai' => 'estimasi nilai',
            'nomor_bukti' => 'nomor bukti',
            'foto' => 'foto agunan',
        ]);

        if ($request->hasFile('foto')) {
            $data['foto_path'] = UploadGambar::simpan($request->file('foto'), 'agunan');
        }
        unset($data['foto']);

        $agunan = $this->layanan->tambahAgunan($loan, $data, $request->user()->id);

        ActivityLogger::catat(
            'tambah_agunan',
            'Menambah agunan '.$agunan->nama.' pada pinjaman '.$loan->nomor_pinjaman.' senilai '.rupiah($agunan->estimasi_nilai),
            $loan,
        );

        return redirect()->route('loans.show', $loan)->with('status', 'Agunan '.$agunan->nama.' berhasil ditambahkan.');
    }

    public function alihkan(Request $request, LoanCollateral $collateral): RedirectResponse
    {
        $data = $request->validate([
            'loan_tujuan_id' => ['required', 'integer', 'exists:loans,id'],
            'tanggal' => ['nullable', 'date'],
            'alasan' => ['required', 'string', 'min:3', 'max:500'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'loan_tujuan_id.required' => 'Pilih pinjaman tujuan pengalihan.',
            'loan_tujuan_id.exists' => 'Pinjaman tujuan tidak ditemukan.',
            'tanggal.date' => 'Tanggal pengalihan tidak valid.',
            'alasan.required' => 'Alasan pengalihan wajib diisi.',
            'alasan.min' => 'Alasan pengalihan minimal 3 karakter.',
        ], [
            'loan_tujuan_id' => 'pinjaman tujuan',
            'alasan' => 'alasan pengalihan',
        ]);

        $tujuan = Loan::findOrFail($data['loan_tujuan_id']);
        $transfer = $this->layanan->alihkanAgunan($collateral, $tujuan, $data, $request->user()->id);
        $asal = $transfer->dariLoan;

        ActivityLogger::catat(
            'alihkan_agunan',
            'Mengalihkan agunan '.$collateral->nama.' dari pinjaman '.($asal?->nomor_pinjaman ?? '-').' ke '.$tujuan->nomor_pinjaman.' dengan alasan: '.$transfer->alasan,
            $collateral,
        );

        return redirect()->route('loans.show', $tujuan)
            ->with('status', 'Agunan '.$collateral->nama.' berhasil dialihkan ke pinjaman '.$tujuan->nomor_pinjaman.'.')
            ->with('pengalihan_terakhir', $transfer->id);
    }

    public function kembalikan(Request $request, LoanCollateral $collateral): RedirectResponse
    {
        $data = $request->validate([
            'tanggal_kembali' => ['nullable', 'date'],
            'diterima_oleh' => ['required', 'string', 'max:150'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'tanggal_kembali.date' => 'Tanggal pengembalian tidak valid.',
            'diterima_oleh.required' => 'Nama penerima agunan wajib diisi.',
            'diterima_oleh.max' => 'Nama penerima maksimal 150 karakter.',
        ], ['tanggal_kembali' => 'tanggal pengembalian', 'diterima_oleh' => 'penerima agunan']);

        $transfer = $this->layanan->kembalikanAgunan($collateral, [
            'tanggal' => $data['tanggal_kembali'] ?? null,
            'diterima_oleh' => $data['diterima_oleh'],
            'catatan' => $data['catatan'] ?? null,
        ], $request->user()->id);

        $loanId = $collateral->loan_id;

        ActivityLogger::catat(
            'kembalikan_agunan',
            'Mengembalikan agunan '.$collateral->nama.' kepada '.$data['diterima_oleh'],
            $collateral,
        );

        return redirect()->route('loans.show', $loanId)
            ->with('status', 'Agunan '.$collateral->nama.' telah dikembalikan kepada '.$data['diterima_oleh'].'.')
            ->with('pengalihan_terakhir', $transfer->id);
    }

    public function cetak(LoanCollateral $collateral, LoanCollateralTransfer $transfer): View
    {
        abort_unless($transfer->loan_collateral_id === $collateral->id, 404);

        $collateral->load(['loan.member']);
        $transfer->load(['collateral.loan.member', 'dariLoan.member', 'keLoan.member', 'petugas']);

        return view('loans.collateral-print', [
            'agunan' => $collateral,
            'pengalihan' => $transfer,
        ]);
    }
}
