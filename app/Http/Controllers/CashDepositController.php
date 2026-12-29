<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\CashDeposit;
use App\Services\BusinessService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashDepositController extends Controller
{
    public function __construct(protected BusinessService $layanan) {}

    public function index(): View
    {
        return view('business.deposits.index', [
            'setoran' => CashDeposit::query()->with(['unit', 'creator'])->orderByDesc('tanggal')->orderByDesc('id')->paginate(20),
            'unit' => BusinessUnit::where('aktif', true)->orderBy('kode')->get(),
            'total' => (float) CashDeposit::where('status', 'sah')->sum('jumlah'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'business_unit_id' => ['required', 'exists:business_units,id'],
            'tanggal' => ['required', 'date'],
            'jumlah' => ['required', 'numeric', 'min:1'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'jumlah.min' => 'Jumlah setoran harus lebih dari Rp 0.',
        ], [
            'business_unit_id' => 'unit usaha', 'tanggal' => 'tanggal', 'jumlah' => 'jumlah', 'keterangan' => 'keterangan',
        ]);

        $deposit = $this->layanan->setoran($data, $request->user()->id);

        ActivityLogger::catat('setoran_unit_usaha', 'Setoran kas unit usaha '.$deposit->nomor.' sebesar '.rupiah($deposit->jumlah), $deposit);

        return redirect()->route('business.deposits.index')->with('status', 'Setoran '.$deposit->nomor.' berhasil dicatat. Jurnal Bank bertambah dan Kas berkurang otomatis.');
    }
}
