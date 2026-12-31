<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AssetTrip;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\AssetNumberGenerator;
use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AssetTripController extends Controller
{
    public function __construct(protected AccountingService $akuntansi) {}

    public function index(Request $request): View
    {
        $assetId = (int) $request->query('asset', 0);
        $driver = trim((string) $request->query('driver', ''));
        $status = (string) $request->query('status', '');
        $dari = (string) $request->query('dari', '');
        $sampai = (string) $request->query('sampai', '');

        $perjalanan = AssetTrip::query()
            ->with(['asset.category', 'creator'])
            ->when($assetId > 0, fn ($x) => $x->where('asset_id', $assetId))
            ->when($driver !== '', fn ($x) => $x->where('driver_nama', $driver))
            ->when(array_key_exists($status, AssetTrip::daftarStatus()), fn ($x) => $x->where('status', $status))
            ->when($dari !== '', fn ($x) => $x->whereDate('tanggal_keluar', '>=', $dari))
            ->when($sampai !== '', fn ($x) => $x->whereDate('tanggal_keluar', '<=', $sampai))
            ->orderByDesc('tanggal_keluar')
            ->orderByDesc('id')
            ->get();

        return view('assets.trips.index', [
            'perjalanan' => $perjalanan,
            'kendaraan' => Asset::query()->with('category')->orderBy('nama')->get(),
            'daftarDriver' => AssetTrip::query()->whereNotNull('driver_nama')->distinct()->orderBy('driver_nama')->pluck('driver_nama'),
            'assetId' => $assetId,
            'driver' => $driver,
            'status' => $status,
            'dari' => $dari,
            'sampai' => $sampai,
            'ringkasan' => [
                'total' => $perjalanan->count(),
                'jalan' => $perjalanan->where('status', 'jalan')->count(),
                'selesai' => $perjalanan->where('status', 'selesai')->count(),
                'jarak' => round((float) $perjalanan->sum(fn (AssetTrip $t) => $t->jarakTempuh()), 2),
                'biaya' => round((float) $perjalanan->sum('biaya'), 2),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        return view('assets.trips.create', [
            'kendaraan' => Asset::query()->with('category')->where('status', 'aktif')->orderBy('kode')->get(),
            'pengguna' => User::aktif()->orderBy('name')->get(),
            'assetAwal' => (int) $request->query('asset', 0),
            'ketuaDefault' => (string) Pengaturan::get('ketua_nama', ''),
            'managerDefault' => (string) Pengaturan::get('bendahara_nama', ''),
        ]);
    }

    public function store(Request $request, AssetNumberGenerator $nomor): RedirectResponse
    {
        $data = $this->validasi($request);
        $asset = Asset::query()->findOrFail($data['asset_id']);
        if ($asset->status !== 'aktif') {
            throw ValidationException::withMessages(['asset_id' => 'Aset '.$asset->nama.' tidak aktif dan tidak dapat dipakai untuk perjalanan.']);
        }

        $data = $this->hitungKm($data);
        $data['nomor'] = $nomor->suratJalan((int) substr((string) $data['tanggal_keluar'], 0, 4));
        $data['status'] = ! empty($data['tanggal_kembali']) ? 'selesai' : 'jalan';
        $data['selesai_at'] = $data['status'] === 'selesai' ? now() : null;
        $data['ketua_nama'] = filled($data['ketua_nama'] ?? null) ? trim((string) $data['ketua_nama']) : (string) Pengaturan::get('ketua_nama', '');
        $data['manager_nama'] = filled($data['manager_nama'] ?? null) ? trim((string) $data['manager_nama']) : null;
        $data['driver_nama'] = trim((string) $data['driver_nama']);
        $data['created_by'] = $request->user()->id;

        $trip = AssetTrip::create($data);
        if ($trip->isSelesai()) {
            $this->akuntansi->dariBiayaPerjalanan($trip);
        }
        ActivityLogger::catat('perjalanan_kendaraan', 'Surat jalan '.$trip->nomor.' untuk '.$asset->nama.' tujuan '.$trip->tujuan.' oleh '.$trip->driver_nama, $trip);

        return redirect()->route('assets.trips.show', $trip)->with('status', 'Perjalanan '.$trip->nomor.' berhasil dicatat'.($trip->isSelesai() ? '.' : ' dan berstatus di jalan.'));
    }

    public function show(AssetTrip $trip): View
    {
        $trip->load(['asset.category', 'creator']);

        return view('assets.trips.show', ['trip' => $trip]);
    }

    public function selesai(Request $request, AssetTrip $trip): RedirectResponse
    {
        if ($trip->isSelesai()) {
            throw ValidationException::withMessages(['trip' => 'Perjalanan '.$trip->nomor.' sudah berstatus selesai.']);
        }

        $data = $request->validate([
            'tanggal_kembali' => ['required', 'date', 'after_or_equal:'.$trip->tanggal_keluar->toDateString()],
            'jam_kembali' => ['required', 'date_format:H:i'],
            'km_kembali' => ['nullable', 'numeric', 'min:0'],
            'biaya' => ['nullable', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ], [
            'tanggal_kembali.required' => 'Tanggal kembali wajib diisi.',
            'tanggal_kembali.after_or_equal' => 'Tanggal kembali tidak boleh sebelum tanggal keluar.',
            'jam_kembali.required' => 'Jam kembali wajib diisi.',
            'jam_kembali.date_format' => 'Format jam kembali harus HH:MM, contoh 16:30.',
            'km_kembali.min' => 'KM setelah sampai tidak boleh negatif.',
            'biaya.min' => 'Biaya tidak boleh negatif.',
        ], [
            'tanggal_kembali' => 'tanggal kembali', 'jam_kembali' => 'jam kembali',
            'km_kembali' => 'KM setelah sampai', 'biaya' => 'biaya', 'keterangan' => 'keterangan',
        ]);

        if ($trip->km_berangkat !== null && $data['km_kembali'] !== null && (float) $data['km_kembali'] < (float) $trip->km_berangkat) {
            throw ValidationException::withMessages([
                'km_kembali' => 'KM setelah sampai ('.angka($data['km_kembali'], 2).') tidak boleh lebih kecil dari KM sebelum berangkat ('.angka($trip->km_berangkat, 2).').',
            ]);
        }

        $tanggalKembali = (string) $data['tanggal_kembali'];
        $jamKembali = (string) $data['jam_kembali'];
        if ($tanggalKembali === $trip->tanggal_keluar->toDateString() && $jamKembali < $trip->jam_keluar) {
            throw ValidationException::withMessages(['jam_kembali' => 'Jam kembali tidak boleh lebih awal dari jam keluar pada hari yang sama.']);
        }

        $jarak = $trip->jarak_tempuh;
        if ($data['km_kembali'] !== null && $trip->km_berangkat !== null) {
            $jarak = round((float) $data['km_kembali'] - (float) $trip->km_berangkat, 2);
        }

        $trip->update([
            'tanggal_kembali' => $tanggalKembali,
            'jam_kembali' => $jamKembali,
            'km_kembali' => $data['km_kembali'],
            'jarak_tempuh' => $jarak,
            'biaya' => $data['biaya'] ?? $trip->biaya,
            'keterangan' => filled($data['keterangan'] ?? null) ? trim((string) $data['keterangan']) : $trip->keterangan,
            'status' => 'selesai',
            'selesai_at' => now(),
        ]);

        $trip->refresh();
        $this->akuntansi->dariBiayaPerjalanan($trip);
        ActivityLogger::catat('selesai_perjalanan', 'Perjalanan '.$trip->nomor.' selesai. Jarak tempuh '.angka($trip->jarakTempuh(), 2).' km', $trip);

        return redirect()->route('assets.trips.show', $trip)->with('status', 'Perjalanan '.$trip->nomor.' telah ditandai selesai.');
    }

    public function suratJalan(AssetTrip $trip): View
    {
        $trip->load(['asset.category', 'creator']);

        return view('assets.trips.surat-jalan', ['trip' => $trip]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validasi(Request $request): array
    {
        $data = $request->validate([
            'asset_id' => ['required', 'exists:assets,id'],
            'tanggal_keluar' => ['required', 'date'],
            'jam_keluar' => ['required', 'date_format:H:i'],
            'tanggal_kembali' => ['nullable', 'date', 'after_or_equal:tanggal_keluar'],
            'jam_kembali' => ['nullable', 'date_format:H:i'],
            'tujuan' => ['required', 'string', 'max:150'],
            'keperluan' => ['required', 'string', 'max:500'],
            'driver_nama' => ['required', 'string', 'max:120'],
            'km_berangkat' => ['nullable', 'numeric', 'min:0'],
            'km_kembali' => ['nullable', 'numeric', 'min:0'],
            'biaya' => ['nullable', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'ketua_nama' => ['nullable', 'string', 'max:120'],
            'manager_nama' => ['nullable', 'string', 'max:120'],
        ], [
            'asset_id.required' => 'Pilih kendaraan atau aset.',
            'tanggal_keluar.required' => 'Tanggal keluar wajib diisi.',
            'jam_keluar.required' => 'Jam keluar wajib diisi.',
            'jam_keluar.date_format' => 'Format jam keluar harus HH:MM, contoh 08:00.',
            'tanggal_kembali.after_or_equal' => 'Tanggal kembali tidak boleh sebelum tanggal keluar.',
            'jam_kembali.date_format' => 'Format jam kembali harus HH:MM, contoh 16:30.',
            'tujuan.required' => 'Tujuan perjalanan wajib diisi.',
            'keperluan.required' => 'Tujuan penggunaan wajib diisi, contoh antar barang, ambil dana, rapat.',
            'driver_nama.required' => 'Nama driver wajib diisi.',
            'km_berangkat.min' => 'KM sebelum berangkat tidak boleh negatif.',
            'km_kembali.min' => 'KM setelah sampai tidak boleh negatif.',
            'biaya.min' => 'Biaya tidak boleh negatif.',
        ], [
            'asset_id' => 'kendaraan', 'tanggal_keluar' => 'tanggal keluar', 'jam_keluar' => 'jam keluar',
            'tanggal_kembali' => 'tanggal kembali', 'jam_kembali' => 'jam kembali', 'tujuan' => 'tujuan',
            'keperluan' => 'tujuan penggunaan', 'driver_nama' => 'driver', 'km_berangkat' => 'KM sebelum berangkat',
            'km_kembali' => 'KM setelah sampai', 'biaya' => 'biaya', 'keterangan' => 'keterangan',
            'ketua_nama' => 'nama ketua', 'manager_nama' => 'nama manager',
        ]);

        if (! empty($data['tanggal_kembali']) && empty($data['jam_kembali'])) {
            throw ValidationException::withMessages(['jam_kembali' => 'Jam kembali wajib diisi bila tanggal kembali diisi.']);
        }
        if (empty($data['tanggal_kembali']) && ! empty($data['jam_kembali'])) {
            throw ValidationException::withMessages(['tanggal_kembali' => 'Tanggal kembali wajib diisi bila jam kembali diisi.']);
        }
        if (! empty($data['tanggal_kembali']) && ($data['tanggal_kembali'] === $data['tanggal_keluar']) && ! empty($data['jam_kembali']) && $data['jam_kembali'] < $data['jam_keluar']) {
            throw ValidationException::withMessages(['jam_kembali' => 'Jam kembali tidak boleh lebih awal dari jam keluar pada hari yang sama.']);
        }

        return $this->hitungKm($data);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function hitungKm(array $data): array
    {
        $kmBerangkat = $data['km_berangkat'] ?? null;
        $kmKembali = $data['km_kembali'] ?? null;

        if ($kmBerangkat !== null && $kmKembali !== null && (float) $kmKembali < (float) $kmBerangkat) {
            throw ValidationException::withMessages([
                'km_kembali' => 'KM setelah sampai ('.angka($kmKembali, 2).') tidak boleh lebih kecil dari KM sebelum berangkat ('.angka($kmBerangkat, 2).').',
            ]);
        }

        $data['km_berangkat'] = $kmBerangkat !== null ? round((float) $kmBerangkat, 2) : null;
        $data['km_kembali'] = $kmKembali !== null ? round((float) $kmKembali, 2) : null;
        $data['jarak_tempuh'] = ($kmBerangkat !== null && $kmKembali !== null)
            ? round((float) $kmKembali - (float) $kmBerangkat, 2)
            : null;

        return $data;
    }
}
