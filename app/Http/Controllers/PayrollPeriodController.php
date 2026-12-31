<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\PayrollItem;
use App\Models\PayrollPayment;
use App\Models\PayrollPeriod;
use App\Services\PayrollService;
use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayrollPeriodController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->only(['tahun', 'status']);
        $query = PayrollPeriod::query()
            ->withCount('items')
            ->withSum('items', 'total_pendapatan')
            ->withSum('items', 'total_potongan')
            ->withSum('items', 'gaji_bersih')
            ->withCount(['items as dibayar_count' => fn ($q) => $q->where('dibayar', true)]);

        if (! empty($filter['tahun'])) {
            $query->where('tahun', (int) $filter['tahun']);
        }
        if (! empty($filter['status']) && array_key_exists($filter['status'], PayrollPeriod::daftarStatus())) {
            $query->where('status', $filter['status']);
        }

        $tahunTersedia = PayrollPeriod::query()->distinct()->orderByDesc('tahun')->pluck('tahun');
        $tahunBuku = (int) Pengaturan::get('tahun_buku', now()->year);
        if (! $tahunTersedia->contains($tahunBuku)) {
            $tahunTersedia = $tahunTersedia->push($tahunBuku)->sortDesc()->values();
        }

        return view('payroll.periods.index', [
            'periode' => $query->orderByDesc('tahun')->orderByDesc('bulan')->paginate(10)->withQueryString(),
            'filter' => $filter,
            'tahunTersedia' => $tahunTersedia,
            'ringkasan' => [
                'total' => PayrollPeriod::count(),
                'draf' => PayrollPeriod::where('status', 'draf')->count(),
                'final' => PayrollPeriod::where('status', 'final')->count(),
                'dibayar' => PayrollPeriod::where('status', 'dibayar')->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('payroll.periods.form', [
            'bulanDefault' => (int) now()->month,
            'tahunDefault' => (int) Pengaturan::get('tahun_buku', now()->year),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tahun = (int) $request->input('tahun');
        $data = $request->validate([
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'bulan.required' => 'Bulan wajib dipilih.',
            'bulan.between' => 'Bulan tidak valid.',
            'tahun.required' => 'Tahun wajib diisi.',
            'tahun.between' => 'Tahun tidak valid.',
        ], [
            'bulan' => 'bulan',
            'tahun' => 'tahun',
            'catatan' => 'catatan',
        ]);

        $bentrok = PayrollPeriod::query()
            ->where('bulan', (int) $data['bulan'])
            ->where('tahun', $tahun)
            ->exists();
        if ($bentrok) {
            throw ValidationException::withMessages([
                'bulan' => 'Periode '.(PayrollPeriod::daftarBulan()[(int) $data['bulan']] ?? $data['bulan']).' '.$tahun.' sudah ada.',
            ]);
        }

        $periode = PayrollPeriod::create([
            'bulan' => (int) $data['bulan'],
            'tahun' => $tahun,
            'status' => 'draf',
            'catatan' => filled($data['catatan'] ?? null) ? trim((string) $data['catatan']) : null,
            'created_by' => auth()->id(),
        ]);

        ActivityLogger::catat('buat_periode_gaji', 'Membuat periode penggajian '.$periode->nama(), $periode);

        return redirect()->route('payroll.periods.show', $periode)->with('status', 'Periode penggajian '.$periode->nama().' berhasil dibuat. Klik Hitung Gaji untuk membuat draf rincian.');
    }

    public function show(PayrollPeriod $periode): View
    {
        $periode->load(['items.employee', 'items.payment', 'penghitung', 'pemfinalisasi']);
        $items = $periode->items;
        $paymentIds = $items->pluck('payment')->filter()->pluck('id')->all();

        $jurnal = Journal::query()
            ->with(['lines.account'])
            ->where('sumber', 'penggajian')
            ->where(function ($q) use ($periode, $paymentIds) {
                $q->where(function ($sub) use ($periode) {
                    $sub->where('referensi_type', $periode->getMorphClass())->where('referensi_id', $periode->id);
                })->orWhere(function ($sub) use ($paymentIds) {
                    $sub->where('referensi_type', (new PayrollPayment)->getMorphClass())->whereIn('referensi_id', $paymentIds ?: [0]);
                });
            })
            ->orderBy('tanggal')->orderBy('id')->get();

        return view('payroll.periods.show', [
            'periode' => $periode,
            'items' => $items,
            'jurnal' => $jurnal,
            'ringkasan' => [
                'jumlah' => $items->count(),
                'dibayar' => $items->where('dibayar', true)->count(),
                'pendapatan' => round((float) $items->sum('total_pendapatan'), 2),
                'potongan' => round((float) $items->sum('total_potongan'), 2),
                'bersih' => round((float) $items->sum('gaji_bersih'), 2),
            ],
        ]);
    }

    public function hitung(PayrollPeriod $periode, PayrollService $service): RedirectResponse
    {
        $jumlah = $service->hitung($periode, auth()->id());
        ActivityLogger::catat('hitung_gaji', 'Menghitung gaji periode '.$periode->nama().' untuk '.$jumlah.' pegawai aktif', $periode);

        $pesan = $jumlah > 0
            ? 'Berhasil menghitung draf gaji untuk '.$jumlah.' pegawai aktif.'
            : 'Tidak ada pegawai aktif. Tambahkan atau aktifkan pegawai terlebih dahulu.';

        return redirect()->route('payroll.periods.show', $periode)->with('status', $pesan);
    }

    public function finalize(Request $request, PayrollPeriod $periode, PayrollService $service): RedirectResponse
    {
        $data = $request->validate(['catatan' => ['nullable', 'string', 'max:255']]);
        $service->finalisasi($periode, auth()->id(), $data['catatan'] ?? null);
        ActivityLogger::catat('finalisasi_gaji', 'Memfinalisasi gaji periode '.$periode->nama(), $periode);

        return redirect()->route('payroll.periods.show', $periode)->with('status', 'Periode '.$periode->nama().' berhasil difinalisasi dan dikunci. Jurnal beban gaji sudah dicatat.');
    }

    public function editItem(PayrollPeriod $periode, PayrollItem $item): View
    {
        $this->pastikanItem($periode, $item);
        if (! $periode->isDraf()) {
            throw ValidationException::withMessages(['rincian' => 'Rincian gaji terkunci karena periode sudah final atau dibayar.']);
        }
        $item->load(['employee', 'periode']);

        $rincian = collect($item->rincian_pendapatan ?? []);
        $tetap = $rincian->where('jenis', 'tetap')->values();
        $tidakTetap = $rincian->where('jenis', 'tidak_tetap')->values();

        return view('payroll.periods.item', [
            'periode' => $periode,
            'item' => $item,
            'tunjanganTetap' => $tetap,
            'tunjanganTidakTetap' => $tidakTetap,
            'potongan' => collect($item->rincian_potongan ?? [])->values(),
        ]);
    }

    public function updateItem(Request $request, PayrollPeriod $periode, PayrollItem $item, PayrollService $service): RedirectResponse
    {
        $this->pastikanItem($periode, $item);

        $data = $request->validate([
            'gaji_pokok' => ['required', 'numeric', 'gt:0'],
            'tunjangan_tetap' => ['nullable', 'array'],
            'tunjangan_tetap.*.nama' => ['nullable', 'string', 'max:100'],
            'tunjangan_tetap.*.nominal' => ['nullable', 'numeric', 'min:0'],
            'tunjangan_tidak_tetap' => ['nullable', 'array'],
            'tunjangan_tidak_tetap.*.nama' => ['nullable', 'string', 'max:100'],
            'tunjangan_tidak_tetap.*.nominal' => ['nullable', 'numeric', 'min:0'],
            'potongan' => ['nullable', 'array'],
            'potongan.*.nama' => ['nullable', 'string', 'max:100'],
            'potongan.*.nominal' => ['nullable', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'gaji_pokok.required' => 'Gaji pokok wajib diisi.',
            'gaji_pokok.gt' => 'Gaji pokok wajib lebih dari Rp 0.',
        ], [
            'gaji_pokok' => 'gaji pokok',
            'tunjangan_tetap.*.nama' => 'nama tunjangan tetap',
            'tunjangan_tetap.*.nominal' => 'nominal tunjangan tetap',
            'tunjangan_tidak_tetap.*.nama' => 'nama tunjangan tidak tetap',
            'tunjangan_tidak_tetap.*.nominal' => 'nominal tunjangan tidak tetap',
            'potongan.*.nama' => 'nama potongan',
            'potongan.*.nominal' => 'nominal potongan',
            'catatan' => 'catatan',
        ]);

        $service->perbaruiItem($item, $data);
        ActivityLogger::catat('ubah_item_gaji', 'Mengubah rincian gaji '.$item->employee?->nama.' periode '.$periode->nama(), $item);

        return redirect()->route('payroll.periods.show', $periode)->with('status', 'Rincian gaji '.($item->employee?->nama ?? 'pegawai').' berhasil diperbarui.');
    }

    public function payItem(Request $request, PayrollPeriod $periode, PayrollItem $item, PayrollService $service): RedirectResponse
    {
        $this->pastikanItem($periode, $item);
        $data = $this->validasiPembayaran($request);
        $sudah = $item->dibayar;
        $payment = $service->catatPembayaran($item, $data, auth()->id());
        ActivityLogger::catat('bayar_gaji', ($sudah ? 'Memperbarui pembayaran gaji ' : 'Membayar gaji ').($item->employee?->nama ?? 'pegawai').' periode '.$periode->nama().' ('.$payment->nomor.')', $item);

        return redirect()->route('payroll.periods.show', $periode)->with('status', 'Pembayaran gaji '.($item->employee?->nama ?? 'pegawai').' berhasil '.($sudah ? 'diperbarui' : 'dicatat').'.');
    }

    public function payMassal(Request $request, PayrollPeriod $periode, PayrollService $service): RedirectResponse
    {
        $data = $this->validasiPembayaran($request);
        $jumlah = $service->bayarMassal($periode, $data, auth()->id());

        if ($jumlah === 0) {
            return redirect()->route('payroll.periods.show', $periode)->with('info', 'Semua rincian gaji sudah dibayar. Tidak ada pembayaran baru dan tidak ada jurnal dobel.');
        }

        ActivityLogger::catat('bayar_gaji_massal', 'Membayar massal gaji periode '.$periode->nama().' untuk '.$jumlah.' pegawai', $periode);

        return redirect()->route('payroll.periods.show', $periode)->with('status', 'Pembayaran massal berhasil untuk '.$jumlah.' pegawai.');
    }

    public function destroy(PayrollPeriod $periode): RedirectResponse
    {
        if (! $periode->isDraf()) {
            throw ValidationException::withMessages(['periode' => 'Periode final atau dibayar tidak dapat dihapus.']);
        }
        $nama = $periode->nama();
        $periode->delete();
        ActivityLogger::catat('hapus_periode_gaji', 'Menghapus periode gaji '.$nama);

        return redirect()->route('payroll.periods.index')->with('status', 'Periode '.$nama.' berhasil dihapus.');
    }

    public function slip(PayrollPeriod $periode, PayrollItem $item): View
    {
        $this->pastikanItem($periode, $item);
        $item->load(['employee', 'periode']);

        return view('payroll.slip-print', array_merge($this->dataPenandatangan(), [
            'item' => $item,
            'periode' => $periode,
        ]));
    }

    public function recap(PayrollPeriod $periode): View
    {
        $periode->load(['items.employee']);

        return view('payroll.recap-print', array_merge($this->dataPenandatangan(), [
            'periode' => $periode,
            'items' => $periode->items,
            'totals' => [
                'gaji_pokok' => round((float) $periode->items->sum('gaji_pokok'), 2),
                'tunjangan_tetap' => round((float) $periode->items->sum('total_tunjangan_tetap'), 2),
                'tunjangan_tidak_tetap' => round((float) $periode->items->sum('total_tunjangan_tidak_tetap'), 2),
                'pendapatan' => round((float) $periode->items->sum('total_pendapatan'), 2),
                'potongan' => round((float) $periode->items->sum('total_potongan'), 2),
                'bersih' => round((float) $periode->items->sum('gaji_bersih'), 2),
            ],
        ]));
    }

    public function exportCsv(PayrollPeriod $periode): StreamedResponse
    {
        $periode->load(['items.employee']);
        $items = $periode->items;
        $namaFile = 'rekap-gaji-'.$periode->tahun.'-'.str_pad((string) $periode->bulan, 2, '0', STR_PAD_LEFT).'.csv';

        ActivityLogger::catat('ekspor_rekap_gaji', 'Mengekspor rekap gaji periode '.$periode->nama(), $periode);

        return response()->streamDownload(function () use ($items) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['No', 'Nama', 'NIP', 'Jabatan', 'Unit', 'Gaji Pokok', 'Tunjangan Tetap', 'Tunjangan Tidak Tetap', 'Total Pendapatan', 'Potongan', 'Gaji Bersih', 'Status Bayar', 'Tanggal Bayar', 'Metode']);
            $no = 1;
            foreach ($items as $item) {
                $p = $item->employee;
                fputcsv($out, [
                    $no++,
                    $p?->nama ?? '-',
                    $p?->nip ?? '-',
                    $p?->jabatanLabel() ?? '-',
                    $p?->unit ?? '-',
                    number_format((float) $item->gaji_pokok, 0, ',', ''),
                    number_format((float) $item->total_tunjangan_tetap, 0, ',', ''),
                    number_format((float) $item->total_tunjangan_tidak_tetap, 0, ',', ''),
                    number_format((float) $item->total_pendapatan, 0, ',', ''),
                    number_format((float) $item->total_potongan, 0, ',', ''),
                    number_format((float) $item->gaji_bersih, 0, ',', ''),
                    $item->statusBayarLabel(),
                    $item->tanggal_bayar?->format('Y-m-d') ?? '-',
                    $item->metodeLabel(),
                ]);
            }
            fputcsv($out, ['Total', '', '', '', '', number_format((float) $items->sum('gaji_pokok'), 0, ',', ''), number_format((float) $items->sum('total_tunjangan_tetap'), 0, ',', ''), number_format((float) $items->sum('total_tunjangan_tidak_tetap'), 0, ',', ''), number_format((float) $items->sum('total_pendapatan'), 0, ',', ''), number_format((float) $items->sum('total_potongan'), 0, ',', ''), number_format((float) $items->sum('gaji_bersih'), 0, ',', ''), '', '', '']);
            fclose($out);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validasiPembayaran(Request $request): array
    {
        return $request->validate([
            'tanggal' => ['required', 'date'],
            'metode' => ['required', Rule::in(array_keys(PayrollPayment::daftarMetode()))],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal.required' => 'Tanggal pembayaran wajib diisi.',
            'metode.required' => 'Metode pembayaran wajib dipilih.',
            'metode.in' => 'Metode pembayaran harus tunai atau transfer.',
        ], [
            'tanggal' => 'tanggal pembayaran',
            'metode' => 'metode pembayaran',
            'catatan' => 'catatan pembayaran',
        ]);
    }

    protected function pastikanItem(PayrollPeriod $periode, PayrollItem $item): void
    {
        abort_unless((int) $item->payroll_period_id === (int) $periode->id, 404);
    }

    /**
     * @return array<string, mixed>
     */
    protected function dataPenandatangan(): array
    {
        $koperasi = Pengaturan::semua();

        return [
            'koperasi' => $koperasi,
            'bendaharaNama' => trim((string) (Pengaturan::get('gaji_bendahara_nama') ?: ($koperasi['bendahara_nama'] ?? 'Bendahara Koperasi'))),
            'ketuaNama' => trim((string) (Pengaturan::get('gaji_ketua_nama') ?: ($koperasi['ketua_nama'] ?? 'Ketua Koperasi'))),
            'judulSlip' => (string) (Pengaturan::get('gaji_judul_slip') ?: 'SLIP GAJI PEGAWAI'),
            'judulRekap' => (string) (Pengaturan::get('gaji_judul_rekap') ?: 'REKAP GAJI PEGAWAI'),
            'tanggalCetak' => Carbon::now()->translatedFormat('d F Y'),
        ];
    }
}
