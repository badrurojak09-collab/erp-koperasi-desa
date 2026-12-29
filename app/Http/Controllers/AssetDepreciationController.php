<?php

namespace App\Http\Controllers;

use App\Models\AssetDepreciation;
use App\Services\AssetService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssetDepreciationController extends Controller
{
    public function __construct(protected AssetService $layanan) {}

    public function index(Request $request): View
    {
        $periode = (string) $request->query('periode', now()->format('Y-m'));

        $penyusutan = AssetDepreciation::query()
            ->with(['asset', 'journal'])
            ->when($periode !== '', fn ($q) => $q->where('periode', $periode))
            ->orderByDesc('periode')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('assets.depreciations.index', [
            'penyusutan' => $penyusutan,
            'periode' => $periode,
            'totalBeban' => (float) AssetDepreciation::when($periode !== '', fn ($q) => $q->where('periode', $periode))->sum('beban'),
        ]);
    }

    public function jalankan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'periode' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
        ], [
            'periode.required' => 'Periode penyusutan wajib diisi.',
            'periode.regex' => 'Format periode harus YYYY-MM, contoh 2026-12.',
        ], ['periode' => 'periode']);

        $hasil = $this->layanan->jalankanPenyusutan($data['periode'], $request->user()->id);

        ActivityLogger::catat(
            'jalankan_penyusutan',
            'Menjalankan penyusutan aset periode '.$hasil['periode'].': '.$hasil['dibuat'].' aset, total beban '.rupiah($hasil['total_beban']),
        );

        $pesan = $hasil['dibuat'] > 0
            ? 'Penyusutan periode '.$hasil['periode'].' selesai: '.$hasil['dibuat'].' aset disusutkan, total beban '.rupiah($hasil['total_beban']).'.'
            : 'Tidak ada penyusutan baru untuk periode '.$hasil['periode'].' (sudah pernah dijalankan atau aset sudah habis umur).';

        return redirect()->route('assets.depreciations.index', ['periode' => $hasil['periode']])->with('status', $pesan);
    }
}
