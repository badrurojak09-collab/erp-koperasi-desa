<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Services\LoanService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LoanDisbursementController extends Controller
{
    public function __construct(protected LoanService $layanan) {}

    public function store(Request $request, Loan $loan): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'jumlah' => ['required', 'numeric', 'min:1', 'max:1000000000000'],
            'metode' => ['required', Rule::in(['tunai', 'transfer'])],
            'bukti' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal.required' => 'Tanggal pencairan wajib diisi.',
            'tanggal.date' => 'Tanggal pencairan tidak valid.',
            'jumlah.required' => 'Jumlah pencairan wajib diisi.',
            'jumlah.numeric' => 'Jumlah pencairan harus berupa angka.',
            'jumlah.min' => 'Jumlah pencairan minimal Rp 1.',
            'metode.required' => 'Pilih metode pencairan.',
            'metode.in' => 'Metode pencairan tidak dikenal.',
            'bukti.mimes' => 'Bukti pencairan harus PDF, JPG, atau PNG.',
            'bukti.max' => 'Ukuran bukti pencairan maksimal 2 MB.',
        ], [
            'metode' => 'metode pencairan',
            'bukti' => 'bukti pencairan',
        ]);

        if ($request->hasFile('bukti')) {
            $berkas = $request->file('bukti');
            $folder = public_path('uploads/pencairan');
            File::ensureDirectoryExists($folder, 0755);
            $nama = 'pencairan-'.now()->format('YmdHis').'-'.Str::lower(Str::random(6)).'.'.strtolower((string) $berkas->getClientOriginalExtension());
            $berkas->move($folder, $nama);
            $data['bukti_path'] = 'uploads/pencairan/'.$nama;
        }
        unset($data['bukti']);

        $pencairan = $this->layanan->catatPencairan($loan, $data, $request->user()->id);
        $pencairan->load('loan.member');

        ActivityLogger::catat(
            'catat_pencairan',
            'Mencatat pencairan '.$pencairan->nomor.' sebesar '.rupiah($pencairan->jumlah).' untuk pinjaman '.$loan->nomor_pinjaman.' ('.$pencairan->loan->member->nama.')',
            $pencairan,
        );

        return redirect()->route('loans.show', $loan)
            ->with('status', 'Pencairan '.$pencairan->nomor.' sebesar '.rupiah($pencairan->jumlah).' berhasil dicatat.');
    }
}
