<?php

namespace App\Http\Controllers;

use App\Models\UmkmGoodsReceipt;
use App\Models\UmkmPartner;
use App\Models\UmkmProduct;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UmkmController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $jenis = trim((string) $request->query('jenis', ''));

        $semua = UmkmPartner::query()->with('receipts.payments')->get();

        $mitra = $semua
            ->when($q !== '', fn ($c) => $c->filter(function (UmkmPartner $u) use ($q) {
                $teks = mb_strtolower(implode(' ', [$u->nama_umkm, $u->nama_pemilik, $u->alamat, $u->desa, $u->jenis_usaha, $u->no_hp]));

                return str_contains($teks, mb_strtolower($q));
            }))
            ->when(in_array($status, ['aktif', 'nonaktif'], true), fn ($c) => $c->filter(fn (UmkmPartner $u) => $status === 'aktif' ? $u->aktif : ! $u->aktif))
            ->when($jenis !== '', fn ($c) => $c->filter(fn (UmkmPartner $u) => $u->jenis_usaha === $jenis))
            ->values();

        $daftarJenis = $semua->pluck('jenis_usaha')->filter()->unique()->sort()->values();

        return view('umkm.index', [
            'mitra' => $mitra,
            'daftarJenis' => $daftarJenis,
            'q' => $q,
            'status' => $status,
            'jenis' => $jenis,
            'ringkasan' => [
                'total' => $semua->count(),
                'aktif' => $semua->where('aktif', true)->count(),
                'nonaktif' => $semua->where('aktif', false)->count(),
                'utang' => round((float) $semua->sum(fn (UmkmPartner $u) => $u->totalUtang()), 2),
                'barang' => UmkmProduct::count(),
                'transaksi' => UmkmGoodsReceipt::count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('umkm.form', ['umkm' => new UmkmPartner(['aktif' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $data['nama_umkm'] = trim($data['nama_umkm']);
        $data['nama_pemilik'] = trim($data['nama_pemilik']);
        $data['aktif'] = $request->boolean('aktif', true);
        $data['created_by'] = $request->user()->id;

        $umkm = UmkmPartner::create($data);
        ActivityLogger::catat('tambah_umkm', 'Menambah UMKM '.$umkm->nama_umkm.' (pemilik '.$umkm->nama_pemilik.')', $umkm);

        return redirect()->route('umkm.index')->with('status', 'UMKM '.$umkm->nama_umkm.' berhasil ditambahkan.');
    }

    public function edit(UmkmPartner $umkm): View
    {
        return view('umkm.form', ['umkm' => $umkm]);
    }

    public function update(Request $request, UmkmPartner $umkm): RedirectResponse
    {
        $data = $this->validasi($request);
        $data['nama_umkm'] = trim($data['nama_umkm']);
        $data['nama_pemilik'] = trim($data['nama_pemilik']);
        $data['aktif'] = $request->boolean('aktif');

        $umkm->update($data);
        ActivityLogger::catat('ubah_umkm', 'Mengubah UMKM '.$umkm->nama_umkm, $umkm);

        return redirect()->route('umkm.index')->with('status', 'UMKM '.$umkm->nama_umkm.' berhasil diperbarui.');
    }

    public function toggleStatus(UmkmPartner $umkm): RedirectResponse
    {
        $umkm->update(['aktif' => ! $umkm->aktif]);
        $label = $umkm->aktif ? 'diaktifkan' : 'dinonaktifkan';
        ActivityLogger::catat('status_umkm', 'UMKM '.$umkm->nama_umkm.' '.$label, $umkm);

        return redirect()->back()->with('status', 'UMKM '.$umkm->nama_umkm.' berhasil '.$label.'.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validasi(Request $request): array
    {
        return $request->validate([
            'nama_umkm' => ['required', 'string', 'max:150'],
            'nama_pemilik' => ['required', 'string', 'max:120'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'desa' => ['nullable', 'string', 'max:100'],
            'rt' => ['nullable', 'string', 'max:5'],
            'rw' => ['nullable', 'string', 'max:5'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'jenis_usaha' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'aktif' => ['nullable', 'boolean'],
        ], [
            'nama_umkm.required' => 'Nama UMKM wajib diisi.',
            'nama_pemilik.required' => 'Nama pemilik wajib diisi.',
        ], [
            'nama_umkm' => 'nama UMKM', 'nama_pemilik' => 'nama pemilik', 'alamat' => 'alamat',
            'desa' => 'desa', 'rt' => 'RT', 'rw' => 'RW', 'no_hp' => 'nomor HP',
            'jenis_usaha' => 'jenis usaha', 'keterangan' => 'keterangan',
        ]);
    }
}
