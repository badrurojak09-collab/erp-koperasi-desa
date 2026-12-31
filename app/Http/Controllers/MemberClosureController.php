<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\MemberClosure;
use App\Services\PenutupanService;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MemberClosureController extends Controller
{
    public function __construct(protected PenutupanService $layanan) {}

    public function review(Member $member): View
    {
        $member->load(['closures.creator', 'closures.pengaktif']);

        return view('members.closure', [
            'anggota' => $member,
            'ringkasan' => $this->layanan->ringkasan($member),
            'riwayat' => $member->closures,
        ]);
    }

    public function store(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'potongan' => ['nullable', 'numeric', 'min:0', 'max:1000000000000'],
            'potongan_keterangan' => ['nullable', 'string', 'max:255'],
            'metode' => ['required', Rule::in(['tunai', 'transfer'])],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'tanggal.required' => 'Tanggal penutupan wajib diisi.',
            'tanggal.date' => 'Tanggal penutupan tidak valid.',
            'potongan.numeric' => 'Potongan harus berupa angka.',
            'potongan.min' => 'Potongan tidak boleh negatif.',
            'metode.required' => 'Pilih metode pengembalian simpanan.',
            'metode.in' => 'Metode pengembalian tidak dikenal.',
            'alasan.required' => 'Alasan keluar wajib diisi.',
            'alasan.min' => 'Alasan keluar minimal 5 karakter.',
            'alasan.max' => 'Alasan keluar maksimal 1000 karakter.',
        ], [
            'potongan_keterangan' => 'keterangan potongan',
            'metode' => 'metode pengembalian',
            'alasan' => 'alasan keluar',
        ]);

        $closure = $this->layanan->tutup($member, $data, $request->user()->id);

        ActivityLogger::catat(
            'tutup_keanggotaan',
            'Menutup keanggotaan '.$member->nama.' ('.$member->nomor_anggota.') dengan '.$closure->nomor_penutupan.', simpanan dikembalikan '.rupiah($closure->total_dikembalikan),
            $member,
        );

        return redirect()->route('members.show', $member)
            ->with('status', 'Keanggotaan '.$member->nama.' berhasil ditutup. Nomor penutupan '.$closure->nomor_penutupan.'.')
            ->with('closure_terakhir', $closure->id);
    }

    public function cetak(Member $member, MemberClosure $closure): View
    {
        abort_unless($closure->member_id === $member->id, 404);

        $closure->load(['member', 'creator', 'savingsTransaction']);

        return view('members.closure-print', [
            'anggota' => $member,
            'penutupan' => $closure,
        ]);
    }

    public function aktifkan(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
        ], [
            'alasan.required' => 'Alasan aktivasi kembali wajib diisi.',
            'alasan.min' => 'Alasan aktivasi kembali minimal 5 karakter.',
            'alasan.max' => 'Alasan aktivasi kembali maksimal 1000 karakter.',
        ], ['alasan' => 'alasan aktivasi kembali']);

        $this->layanan->aktifkanKembali($member, $data['alasan'], $request->user()->id);

        ActivityLogger::catat(
            'aktifkan_kembali',
            'Mengaktifkan kembali anggota '.$member->nama.' ('.$member->nomor_anggota.') dengan alasan: '.trim($data['alasan']),
            $member,
        );

        return redirect()->route('members.show', $member)
            ->with('status', 'Anggota '.$member->nama.' berhasil diaktifkan kembali. Saldo simpanan dimulai dari Rp 0.');
    }
}
