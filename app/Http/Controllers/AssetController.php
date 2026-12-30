<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Services\AccountingService;
use App\Services\AssetNumberGenerator;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function __construct(protected AccountingService $akuntansi) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $kategoriId = (int) $request->query('kategori', 0);

        $aset = Asset::query()
            ->with('category')
            ->withSum('depreciations as total_penyusutan', 'beban')
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('nama', 'like', '%'.$q.'%')->orWhere('kode', 'like', '%'.$q.'%')))
            ->when(array_key_exists($status, Asset::daftarStatus()), fn ($x) => $x->where('status', $status))
            ->when($kategoriId > 0, fn ($x) => $x->where('asset_category_id', $kategoriId))
            ->orderBy('kode')
            ->get();

        return view('assets.index', [
            'aset' => $aset,
            'kategori' => AssetCategory::orderBy('kode')->get(),
            'q' => $q,
            'status' => $status,
            'kategoriId' => $kategoriId,
            'totalHarga' => (float) $aset->sum('harga_perolehan'),
            'totalPenyusutan' => (float) $aset->sum('total_penyusutan'),
        ]);
    }

    public function create(): View
    {
        return view('assets.form', [
            'aset' => new Asset(['status' => 'aktif', 'tanggal_perolehan' => now()->toDateString()]),
            'kategori' => AssetCategory::orderBy('kode')->get(),
        ]);
    }

    public function store(Request $request, AssetNumberGenerator $nomor): RedirectResponse
    {
        $data = $this->validasi($request);
        $data['nama'] = trim($data['nama']);

        $this->akuntansi->pastikanPeriodeTerbuka($data['tanggal_perolehan'], 'Perolehan aset');

        $data['kode'] = $nomor->berikutnya((int) substr($data['tanggal_perolehan'], 0, 4));
        $data['created_by'] = $request->user()->id;

        $aset = Asset::create($data);
        $this->akuntansi->dariPerolehanAset($aset);

        ActivityLogger::catat('tambah_aset', 'Menambah aset '.$aset->kode.' - '.$aset->nama.' senilai '.rupiah($aset->harga_perolehan), $aset);

        return redirect()->route('assets.show', $aset)->with('status', 'Aset '.$aset->nama.' berhasil ditambahkan. Jurnal perolehan aset dibuat otomatis.');
    }

    public function show(Asset $asset): View
    {
        $asset->load(['category', 'depreciations.journal', 'mutations.journal', 'creator']);
        $perjalanan = $asset->trips()->with('creator')->get();

        return view('assets.show', [
            'aset' => $asset,
            'akumulasi' => $asset->totalPenyusutan(),
            'nilaiBuku' => $asset->nilaiBuku(),
            'perjalanan' => $perjalanan,
            'totalJarak' => round((float) $perjalanan->sum(fn ($t) => $t->jarakTempuh()), 2),
            'perjalananTerakhir' => $perjalanan->first(),
        ]);
    }

    public function edit(Asset $asset): View
    {
        return view('assets.form', [
            'aset' => $asset,
            'kategori' => AssetCategory::orderBy('kode')->get(),
        ]);
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $data = $this->validasi($request);
        $data['nama'] = trim($data['nama']);
        $asset->update($data);

        ActivityLogger::catat('ubah_aset', 'Mengubah aset '.$asset->kode.' - '.$asset->nama, $asset);

        return redirect()->route('assets.show', $asset)->with('status', 'Aset '.$asset->nama.' berhasil diperbarui.');
    }

    protected function validasi(Request $request): array
    {
        $data = $request->validate([
            'asset_category_id' => ['required', 'exists:asset_categories,id'],
            'nama' => ['required', 'string', 'max:150'],
            'merek_tipe' => ['nullable', 'string', 'max:100'],
            'nomor_polisi' => ['nullable', 'string', 'max:30'],
            'tanggal_perolehan' => ['required', 'date'],
            'harga_perolehan' => ['required', 'numeric', 'min:1'],
            'nilai_sisa' => ['nullable', 'numeric', 'min:0'],
            'umur_ekonomis' => ['required', 'integer', 'min:1', 'max:50'],
            'metode' => ['required', 'in:garis_lurus,saldo_menurun'],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'penanggung_jawab' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'in:aktif,dijual,dihapus,rusak'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'asset_category_id.required' => 'Pilih kategori aset.',
            'harga_perolehan.min' => 'Harga perolehan harus lebih dari Rp 0.',
            'nilai_sisa.lte' => 'Nilai sisa tidak boleh melebihi harga perolehan.',
        ], [
            'asset_category_id' => 'kategori aset', 'nama' => 'nama aset', 'merek_tipe' => 'merek/tipe', 'nomor_polisi' => 'nomor polisi', 'tanggal_perolehan' => 'tanggal perolehan',
            'harga_perolehan' => 'harga perolehan', 'nilai_sisa' => 'nilai sisa', 'umur_ekonomis' => 'umur ekonomis',
            'metode' => 'metode penyusutan', 'lokasi' => 'lokasi', 'penanggung_jawab' => 'penanggung jawab', 'status' => 'status',
        ]);
        $data['nilai_sisa'] = $data['nilai_sisa'] ?? 0;
        if ((float) $data['nilai_sisa'] > (float) $data['harga_perolehan']) {
            throw ValidationException::withMessages(['nilai_sisa' => 'Nilai sisa tidak boleh melebihi harga perolehan.']);
        }

        return $data;
    }
}
