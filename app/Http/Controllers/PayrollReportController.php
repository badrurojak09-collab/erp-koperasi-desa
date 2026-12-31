<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\PayrollPeriod;
use App\Support\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PayrollReportController extends Controller
{
    public function index(Request $request): View
    {
        return view('payroll.reports.index', $this->dataLaporan($request));
    }

    public function print(Request $request): View
    {
        $koperasi = Pengaturan::semua();
        $data = $this->dataLaporan($request);

        return view('payroll.report-print', array_merge($data, [
            'koperasi' => $koperasi,
            'bendaharaNama' => trim((string) (Pengaturan::get('gaji_bendahara_nama') ?: ($koperasi['bendahara_nama'] ?? 'Bendahara Koperasi'))),
            'ketuaNama' => trim((string) (Pengaturan::get('gaji_ketua_nama') ?: ($koperasi['ketua_nama'] ?? 'Ketua Koperasi'))),
            'tanggalCetak' => now()->translatedFormat('d F Y'),
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    protected function dataLaporan(Request $request): array
    {
        $filter = [
            'tahun' => $request->filled('tahun') ? (int) $request->input('tahun') : null,
            'periode_id' => $request->filled('periode_id') ? (int) $request->input('periode_id') : null,
            'unit' => $request->filled('unit') ? trim((string) $request->input('unit')) : null,
            'jabatan' => $request->filled('jabatan') && array_key_exists((string) $request->input('jabatan'), Employee::daftarJabatan()) ? (string) $request->input('jabatan') : null,
            'status' => $request->filled('status') && array_key_exists((string) $request->input('status'), PayrollPeriod::daftarStatus()) ? (string) $request->input('status') : null,
        ];

        $daftarPeriode = PayrollPeriod::query()
            ->withCount('items')
            ->withSum('items', 'total_pendapatan')
            ->withSum('items', 'total_potongan')
            ->withSum('items', 'gaji_bersih')
            ->when($filter['tahun'], fn ($q, $v) => $q->where('tahun', $v))
            ->when($filter['periode_id'], fn ($q, $v) => $q->where('id', $v))
            ->when($filter['status'], fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('tahun')->orderByDesc('bulan')->get();

        $itemQuery = PayrollItem::query()
            ->with(['employee', 'periode'])
            ->whereHas('periode', function ($q) use ($filter) {
                $q->whereIn('status', ['final', 'dibayar'])
                    ->when($filter['tahun'], fn ($x, $v) => $x->where('tahun', $v))
                    ->when($filter['periode_id'], fn ($x, $v) => $x->where('id', $v))
                    ->when($filter['status'], fn ($x, $v) => $x->where('status', $v));
            })
            ->whereHas('employee', function ($q) use ($filter) {
                $q->when($filter['unit'], fn ($x, $v) => $x->where('unit', $v))
                    ->when($filter['jabatan'], fn ($x, $v) => $x->where('jabatan', $v));
            });

        $items = $itemQuery->orderBy('id')->get();

        $rekapUnit = $this->kelompokkan($items, fn ($item) => $item->employee?->unit ?: 'Tanpa Unit');
        $rekapJabatan = $this->kelompokkan($items, fn ($item) => $item->employee?->jabatanLabel() ?? 'Tanpa Jabatan');

        $itemTahunan = PayrollItem::query()
            ->with(['employee', 'periode'])
            ->whereHas('periode', function ($q) use ($filter) {
                $q->whereIn('status', ['final', 'dibayar'])
                    ->when($filter['status'], fn ($x, $v) => $x->where('status', $v));
            })
            ->whereHas('employee', function ($q) use ($filter) {
                $q->when($filter['unit'], fn ($x, $v) => $x->where('unit', $v))
                    ->when($filter['jabatan'], fn ($x, $v) => $x->where('jabatan', $v));
            })
            ->orderBy('id')->get();

        $perTahun = $itemTahunan
            ->groupBy(fn ($item) => (string) $item->periode?->tahun)
            ->map(function (Collection $rows, string $tahun) {
                return [
                    'tahun' => (int) $tahun,
                    'jumlah_periode' => $rows->pluck('payroll_period_id')->unique()->count(),
                    'jumlah_pegawai' => $rows->pluck('employee_id')->unique()->count(),
                    'total_pendapatan' => round((float) $rows->sum('total_pendapatan'), 2),
                    'total_potongan' => round((float) $rows->sum('total_potongan'), 2),
                    'gaji_bersih' => round((float) $rows->sum('gaji_bersih'), 2),
                ];
            })
            ->sortByDesc('tahun')->values();

        $daftarTahun = PayrollPeriod::query()->distinct()->orderByDesc('tahun')->pluck('tahun');
        $opsiPeriode = PayrollPeriod::query()->orderByDesc('tahun')->orderByDesc('bulan')->get();

        return [
            'filter' => $filter,
            'daftarPeriode' => $daftarPeriode,
            'items' => $items,
            'rekapUnit' => $rekapUnit,
            'rekapJabatan' => $rekapJabatan,
            'perTahun' => $perTahun,
            'daftarTahun' => $daftarTahun,
            'opsiPeriode' => $opsiPeriode,
            'daftarUnit' => Employee::query()->whereNotNull('unit')->where('unit', '!=', '')->distinct()->orderBy('unit')->pluck('unit'),
            'daftarJabatan' => Employee::daftarJabatan(),
            'ringkasan' => [
                'jumlah_item' => $items->count(),
                'jumlah_pegawai' => $items->pluck('employee_id')->unique()->count(),
                'total_pendapatan' => round((float) $items->sum('total_pendapatan'), 2),
                'total_potongan' => round((float) $items->sum('total_potongan'), 2),
                'gaji_bersih' => round((float) $items->sum('gaji_bersih'), 2),
            ],
        ];
    }

    /**
     * @param  callable(PayrollItem): string  $kunci
     * @return array<int, array<string, mixed>>
     */
    protected function kelompokkan(Collection $items, callable $kunci): array
    {
        return $items->groupBy($kunci)
            ->map(function (Collection $rows, string $nama) {
                return [
                    'nama' => $nama,
                    'jumlah_pegawai' => $rows->pluck('employee_id')->unique()->count(),
                    'jumlah_item' => $rows->count(),
                    'total_pendapatan' => round((float) $rows->sum('total_pendapatan'), 2),
                    'total_potongan' => round((float) $rows->sum('total_potongan'), 2),
                    'gaji_bersih' => round((float) $rows->sum('gaji_bersih'), 2),
                ];
            })
            ->sortBy('nama')
            ->values()
            ->all();
    }
}
