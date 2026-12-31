<?php

namespace App\Http\Controllers;

use App\Services\CashBankService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CashFlowController extends Controller
{
    public function __construct(protected CashBankService $kas) {}

    public function index(Request $request): View
    {
        $filter = $this->filter($request);
        $data = $this->kas->laporanArusKas($filter['dari'], $filter['sampai']);

        return view('cashbank.cashflow', [
            'data' => $data,
            'filter' => $filter,
        ]);
    }

    public function print(Request $request): View
    {
        $filter = $this->filter($request);
        $data = $this->kas->laporanArusKas($filter['dari'], $filter['sampai']);

        return view('cashbank.print.cashflow', [
            'data' => $data,
            'filter' => $filter,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function filter(Request $request): array
    {
        $mode = strtolower(trim((string) $request->query('periode', $request->query('mode', 'bulan'))));
        $mode = str_starts_with($mode, 'tahun') ? 'tahun' : 'bulan';

        $tahun = (int) $request->query('tahun', now()->year);
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) now()->year;
        }
        $bulan = (int) $request->query('bulan', now()->month);
        if ($bulan < 1 || $bulan > 12) {
            $bulan = (int) now()->month;
        }

        $dariQuery = $this->tanggalValid($request->query('dari'));
        $sampaiQuery = $this->tanggalValid($request->query('sampai'));

        if ($dariQuery && $sampaiQuery) {
            if ($dariQuery > $sampaiQuery) {
                [$dariQuery, $sampaiQuery] = [$sampaiQuery, $dariQuery];
            }
            $dari = $dariQuery;
            $sampai = $sampaiQuery;
            $label = 'Periode '.tanggal_indo($dari).' s.d. '.tanggal_indo($sampai);
        } elseif ($mode === 'tahun') {
            $dari = $tahun.'-01-01';
            $sampai = $tahun.'-12-31';
            $label = 'Tahun '.$tahun;
        } else {
            $awal = Carbon::create($tahun, $bulan, 1);
            $dari = $awal->toDateString();
            $sampai = $awal->copy()->endOfMonth()->toDateString();
            $label = 'Bulan '.bulan_tahun_indo($awal);
        }

        return [
            'mode' => $mode,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'dari' => $dari,
            'sampai' => $sampai,
            'label' => $label,
            'dari_input' => $dari,
            'sampai_input' => $sampai,
        ];
    }

    protected function tanggalValid(mixed $nilai): ?string
    {
        if (! $nilai) {
            return null;
        }
        try {
            return Carbon::parse((string) $nilai)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
