<?php

namespace App\Http\Controllers;

use App\Models\IncomingLetter;
use App\Models\LetterTemplate;
use App\Models\LetterType;
use App\Models\OutgoingLetter;
use Illuminate\View\View;

class LetterController extends Controller
{
    public function index(): View
    {
        LetterType::pastikanDefault();
        LetterTemplate::pastikanDefault();

        return view('letters.index', [
            'ringkasan' => [
                'keluar' => OutgoingLetter::count(),
                'keluar_draf' => OutgoingLetter::where('status', 'draf')->count(),
                'keluar_ditandatangani' => OutgoingLetter::where('status', 'ditandatangani')->count(),
                'keluar_terkirim' => OutgoingLetter::where('status', 'terkirim')->count(),
                'keluar_diarsipkan' => OutgoingLetter::where('status', 'diarsipkan')->count(),
                'masuk' => IncomingLetter::count(),
                'masuk_baru' => IncomingLetter::where('status_disposisi', 'baru')->count(),
                'masuk_diproses' => IncomingLetter::where('status_disposisi', 'diproses')->count(),
                'masuk_selesai' => IncomingLetter::where('status_disposisi', 'selesai')->count(),
                'arsip_permanen' => OutgoingLetter::where('arsip_permanen', true)->count() + IncomingLetter::where('arsip_permanen', true)->count(),
            ],
            'keluarTerbaru' => OutgoingLetter::with('jenisSurat')->orderByDesc('tanggal_surat')->orderByDesc('id')->limit(5)->get(),
            'masukTerbaru' => IncomingLetter::with(['jenisSurat', 'disposisi.penerima'])->orderByDesc('tanggal_terima')->orderByDesc('id')->limit(5)->get(),
            'jumlahJenis' => LetterType::where('aktif', true)->count(),
            'jumlahTemplate' => LetterTemplate::where('aktif', true)->count(),
        ]);
    }
}
