<?php

namespace App\Http\Controllers;

use App\Models\WaMessage;
use App\Services\NotifikasiService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(protected NotifikasiService $layanan) {}

    public function index(Request $request): View
    {
        $jenis = (string) $request->query('jenis', '');
        if (! array_key_exists($jenis, NotifikasiService::daftarJenis())) {
            $jenis = '';
        }

        $filter = [
            'jenis' => $jenis,
            'tanggal_mulai' => $this->tanggalValid($request->query('tanggal_mulai')),
            'tanggal_selesai' => $this->tanggalValid($request->query('tanggal_selesai')),
        ];

        $query = WaMessage::query()
            ->with(['member', 'loan', 'installment', 'penanda'])
            ->when($filter['jenis'] !== '', fn ($q) => $q->where('jenis', $filter['jenis']))
            ->when($filter['tanggal_mulai'] !== '', fn ($q) => $q->whereDate('tanggal', '>=', $filter['tanggal_mulai']))
            ->when($filter['tanggal_selesai'] !== '', fn ($q) => $q->whereDate('tanggal', '<=', $filter['tanggal_selesai']));

        $pesan = (clone $query)->orderByDesc('tanggal')->orderByDesc('id')->paginate(15)->withQueryString();

        return view('notifications.index', [
            'pesan' => $pesan,
            'filter' => $filter,
            'jenisOptions' => NotifikasiService::daftarJenis(),
            'ringkasan' => [
                'total' => (clone $query)->count(),
                'antre' => (clone $query)->where('status', 'antre')->count(),
                'terkirim' => (clone $query)->where('status', 'terkirim')->count(),
                'semua_antre' => $this->layanan->jumlahAntre(),
            ],
            'waAktifPengingat' => $this->layanan->aktifUntuk('angsuran_jatuh_tempo'),
        ]);
    }

    public function pengingat(Request $request): RedirectResponse
    {
        $hasil = $this->layanan->buatPengingatMassal();

        if ($hasil['nonaktif']) {
            return redirect()->route('notifications.index')->withErrors(['umum' => $hasil['pesan']]);
        }

        if ($hasil['dibuat'] > 0) {
            ActivityLogger::catat(
                'buat_pengingat_wa',
                'Membuat '.$hasil['dibuat'].' pengingat WhatsApp angsuran jatuh tempo ('.$hasil['dilewati'].' dilewati)',
            );
        }

        return redirect()->route('notifications.index')->with('status', $hasil['pesan']);
    }

    public function tandaiTerkirim(Request $request, WaMessage $waMessage): RedirectResponse
    {
        $pesan = $this->layanan->tandaiTerkirim($waMessage, $request->user()->id);

        ActivityLogger::catat(
            'tandai_wa_terkirim',
            'Menandai pesan WhatsApp '.$pesan->jenisLabel().' untuk '.$pesan->nama_penerima.' sebagai terkirim',
            $pesan,
        );

        return redirect()->route('notifications.index')->with('status', 'Pesan WhatsApp untuk '.$pesan->nama_penerima.' ditandai terkirim.');
    }

    protected function tanggalValid(mixed $nilai): string
    {
        $teks = trim((string) $nilai);
        if ($teks === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $teks)) {
            return '';
        }

        [$tahun, $bulan, $hari] = array_map('intval', explode('-', $teks));

        return checkdate($bulan, $hari, $tahun) ? $teks : '';
    }
}
