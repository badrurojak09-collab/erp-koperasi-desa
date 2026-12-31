<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\LoanRestructuring;
use App\Services\LoanService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LoanRestructuringController extends Controller
{
    public function __construct(protected LoanService $layanan) {}

    public function store(Request $request, Loan $loan): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['nullable', 'date'],
            'tenor_bulan' => ['required', 'integer', 'min:1', 'max:120'],
            'jenis_bunga' => ['required', Rule::in(array_keys(Loan::daftarJenisBunga()))],
            'bunga_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ], [
            'tanggal.date' => 'Tanggal restrukturisasi tidak valid.',
            'tenor_bulan.required' => 'Tenor baru wajib diisi.',
            'tenor_bulan.integer' => 'Tenor baru harus berupa angka bulan.',
            'tenor_bulan.min' => 'Tenor baru minimal 1 bulan.',
            'tenor_bulan.max' => 'Tenor baru maksimal 120 bulan.',
            'jenis_bunga.required' => 'Pilih jenis bunga baru.',
            'jenis_bunga.in' => 'Jenis bunga baru tidak dikenal.',
            'bunga_persen.required' => 'Bunga baru wajib diisi.',
            'bunga_persen.numeric' => 'Bunga baru harus berupa angka.',
            'bunga_persen.min' => 'Bunga baru tidak boleh negatif.',
            'bunga_persen.max' => 'Bunga baru maksimal 100 persen per tahun.',
            'alasan.required' => 'Alasan restrukturisasi wajib diisi.',
            'alasan.min' => 'Alasan restrukturisasi minimal 5 karakter.',
        ], [
            'tenor_bulan' => 'tenor baru',
            'jenis_bunga' => 'jenis bunga baru',
            'bunga_persen' => 'bunga baru',
            'alasan' => 'alasan restrukturisasi',
        ]);

        $restrukturisasi = $this->layanan->ajukanRestrukturisasi($loan, $data, $request->user()->id);

        ActivityLogger::catat(
            'ajukan_restrukturisasi',
            'Mengajukan restrukturisasi pinjaman '.$loan->nomor_pinjaman.': tenor '.$restrukturisasi->tenor_lama.' → '.$restrukturisasi->tenor_baru.' bulan, bunga '.angka($restrukturisasi->bunga_lama, 2).'% → '.angka($restrukturisasi->bunga_baru, 2).'%',
            $restrukturisasi,
        );

        return redirect()->route('loans.show', $loan)
            ->with('status', 'Pengajuan restrukturisasi berhasil disimpan dan menunggu persetujuan ketua.');
    }

    public function setujui(Request $request, LoanRestructuring $restructuring): RedirectResponse
    {
        $restrukturisasi = $this->layanan->setujuiRestrukturisasi($restructuring, $request->user()->id);

        ActivityLogger::catat(
            'setujui_restrukturisasi',
            'Menyetujui restrukturisasi pinjaman '.$restrukturisasi->loan->nomor_pinjaman.' menjadi tenor '.$restrukturisasi->tenor_baru.' bulan dengan bunga '.angka($restrukturisasi->bunga_baru, 2).'%',
            $restrukturisasi,
        );

        return redirect()->route('loans.show', $restrukturisasi->loan_id)
            ->with('status', 'Restrukturisasi disetujui. Jadwal angsuran sudah dihitung ulang.');
    }

    public function tolak(Request $request, LoanRestructuring $restructuring): RedirectResponse
    {
        $data = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
            'alasan_penolakan.min' => 'Alasan penolakan minimal 5 karakter.',
        ], ['alasan_penolakan' => 'alasan penolakan']);

        $restrukturisasi = $this->layanan->tolakRestrukturisasi($restructuring, $data['alasan_penolakan'], $request->user()->id);

        ActivityLogger::catat(
            'tolak_restrukturisasi',
            'Menolak restrukturisasi pinjaman '.$restrukturisasi->loan->nomor_pinjaman.' dengan alasan: '.$restrukturisasi->alasan_penolakan,
            $restrukturisasi,
        );

        return redirect()->route('loans.show', $restrukturisasi->loan_id)
            ->with('status', 'Pengajuan restrukturisasi ditolak.');
    }
}
