<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetMutation;
use App\Services\AssetService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssetMutationController extends Controller
{
    public function __construct(protected AssetService $layanan) {}

    public function index(): View
    {
        return view('assets.mutations.index', [
            'mutasi' => AssetMutation::query()->with(['asset', 'journal', 'creator'])->orderByDesc('tanggal')->orderByDesc('id')->paginate(20),
            'aset' => Asset::query()->where('status', 'aktif')->orderBy('kode')->get(),
            'jenis' => AssetMutation::daftarJenis(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'jenis' => ['required', 'in:perbaikan,pindah_lokasi,disposal'],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'biaya' => ['nullable', 'numeric', 'min:1'],
            'lokasi_baru' => ['nullable', 'string', 'max:150'],
            'nilai_jual' => ['nullable', 'numeric', 'min:0'],
        ], [
            'biaya.min' => 'Biaya perbaikan harus lebih dari Rp 0.',
        ], [
            'asset_id' => 'aset', 'jenis' => 'jenis mutasi', 'tanggal' => 'tanggal', 'biaya' => 'biaya',
            'lokasi_baru' => 'lokasi baru', 'nilai_jual' => 'nilai jual',
        ]);

        $aset = Asset::findOrFail($data['asset_id']);
        $userId = $request->user()->id;

        $mutasi = match ($data['jenis']) {
            'perbaikan' => $this->layanan->perbaikan($aset, $data, $userId),
            'pindah_lokasi' => $this->layanan->pindahLokasi($aset, array_merge($data, ['lokasi_baru' => $data['lokasi_baru'] ?? '']), $userId),
            'disposal' => $this->layanan->disposal($aset, $data, $userId),
        };

        $aksi = match ($data['jenis']) {
            'perbaikan' => 'perbaikan_aset',
            'pindah_lokasi' => 'pindah_aset',
            default => 'disposal_aset',
        };
        ActivityLogger::catat($aksi, $mutasi->jenisLabel().' aset '.$aset->kode.' - '.$aset->nama, $mutasi);

        return redirect()->route('assets.show', $aset)->with('status', $mutasi->jenisLabel().' untuk aset '.$aset->nama.' berhasil dicatat.');
    }
}
