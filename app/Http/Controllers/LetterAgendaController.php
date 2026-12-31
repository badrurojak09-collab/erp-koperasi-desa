<?php

namespace App\Http\Controllers;

use App\Models\IncomingLetter;
use App\Models\OutgoingLetter;
use App\Models\User;
use App\Support\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LetterAgendaController extends Controller
{
    public function index(Request $request): View
    {
        $tahun = (int) $request->query('tahun', (int) Pengaturan::get('tahun_buku', now()->year));
        $data = $this->rekap($tahun);

        return view('letters.agenda.index', array_merge($data, [
            'tahunOptions' => $this->tahunOptions(),
        ]));
    }

    public function print(Request $request): View
    {
        $tahun = (int) $request->query('tahun', (int) Pengaturan::get('tahun_buku', now()->year));
        $data = $this->rekap($tahun);
        $ketua = User::query()->where('role', 'ketua')->where('is_active', true)->orderBy('name')->first();

        return view('letters.agenda.print', array_merge($data, [
            'ketuaNama' => $ketua?->name ?? (string) Pengaturan::get('ketua_nama', ''),
            'tempat' => (string) (Pengaturan::get('desa') ?: Pengaturan::get('kabupaten') ?: Pengaturan::get('nama_koperasi')),
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    protected function rekap(int $tahun): array
    {
        $tahun = $tahun >= 2000 && $tahun <= 2100 ? $tahun : (int) now()->year;

        $keluar = OutgoingLetter::query()->where('tahun', $tahun)->get(['id', 'tanggal_surat']);
        $masuk = IncomingLetter::query()->where('tahun', $tahun)->get(['id', 'tanggal_terima']);

        $namaBulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        $bulan = [];
        for ($m = 1; $m <= 12; $m++) {
            $jKeluar = $keluar->filter(fn ($s) => (int) $s->tanggal_surat?->month === $m)->count();
            $jMasuk = $masuk->filter(fn ($s) => (int) $s->tanggal_terima?->month === $m)->count();
            $bulan[$m] = [
                'bulan' => $namaBulan[$m],
                'keluar' => $jKeluar,
                'masuk' => $jMasuk,
                'jumlah' => $jKeluar + $jMasuk,
            ];
        }

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'totalKeluar' => $keluar->count(),
            'totalMasuk' => $masuk->count(),
            'total' => $keluar->count() + $masuk->count(),
        ];
    }

    /**
     * @return array<int, int>
     */
    protected function tahunOptions(): array
    {
        return OutgoingLetter::query()->distinct()->pluck('tahun')
            ->merge(IncomingLetter::query()->distinct()->pluck('tahun'))
            ->merge([(int) now()->year, (int) Pengaturan::get('tahun_buku', now()->year)])
            ->map(fn ($t) => (int) $t)->unique()->sortDesc()->values()->all();
    }
}
