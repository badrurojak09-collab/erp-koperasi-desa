@extends('layouts.print')

@section('title', ($pengalihan->isPengembalian() ? 'Tanda Terima Penyerahan Agunan ' : 'Berita Acara Pengalihan Agunan ') . $agunan->nama)
@section('kembali', route('loans.show', $pengalihan->dari_loan_id ?: $agunan->loan_id))

@section('content')
    @php
        $koperasi = \App\Support\Pengaturan::semua();
        $asal = $pengalihan->dariLoan;
        $tujuan = $pengalihan->keLoan;
    @endphp
    <div class="doc-title">
        <h1>{{ $pengalihan->isPengembalian() ? 'TANDA TERIMA PENYERAHAN AGUNAN' : 'BERITA ACARA PENGALIHAN AGUNAN' }}</h1>
        <div class="doc-title__no">Nomor: {{ $pengalihan->isPengembalian() ? 'TT-AGN-'.str_pad((string) $pengalihan->id, 5, '0', STR_PAD_LEFT) : 'BA-AGN-'.str_pad((string) $pengalihan->id, 5, '0', STR_PAD_LEFT) }}</div>
    </div>

    <p style="margin-top: 0;">
        @if ($pengalihan->isPengembalian())
            Yang bertanda tangan di bawah ini menerangkan bahwa agunan berikut telah diserahkan kembali kepada anggota karena pinjaman telah lunas.
        @else
            Yang bertanda tangan di bawah ini menerangkan bahwa agunan berikut telah dialihkan dari pinjaman asal ke pinjaman tujuan dengan persetujuan para pihak.
        @endif
    </p>

    <table class="table-info">
        <tbody>
            <tr><td class="label">Nama Agunan</td><td class="value"><strong>{{ $agunan->nama }}</strong></td></tr>
            <tr><td class="label">Jenis Agunan</td><td class="value">{{ $agunan->jenis ?: '-' }}</td></tr>
            <tr><td class="label">Estimasi Nilai</td><td class="value">{{ rupiah($agunan->estimasi_nilai) }}</td></tr>
            <tr><td class="label">Nomor Bukti</td><td class="value">{{ $agunan->nomor_bukti ?: '-' }}</td></tr>
            <tr><td class="label">Keterangan</td><td class="value">{{ $agunan->keterangan ?: '-' }}</td></tr>
            <tr><td class="label">Tanggal</td><td class="value">{{ tanggal_indo($pengalihan->tanggal) }}</td></tr>
            <tr>
                <td class="label">Pinjaman Asal</td>
                <td class="value">
                    {{ $asal?->nomor_pinjaman ?? '-' }} — {{ $asal?->member?->nama ?? '-' }} ({{ $asal?->member?->nomor_anggota ?? '-' }})
                    <span class="kecil">Status: {{ $asal?->statusLabel() ?? '-' }}</span>
                </td>
            </tr>
            @if (! $pengalihan->isPengembalian())
                <tr>
                    <td class="label">Pinjaman Tujuan</td>
                    <td class="value">
                        {{ $tujuan?->nomor_pinjaman ?? '-' }} — {{ $tujuan?->member?->nama ?? '-' }} ({{ $tujuan?->member?->nomor_anggota ?? '-' }})
                        <span class="kecil">Status: {{ $tujuan?->statusLabel() ?? '-' }}</span>
                    </td>
                </tr>
            @endif
            <tr><td class="label">Alasan</td><td class="value">{{ $pengalihan->alasan }}</td></tr>
            @if ($pengalihan->catatan)
                <tr><td class="label">Catatan</td><td class="value">{{ $pengalihan->catatan }}</td></tr>
            @endif
            @if ($pengalihan->isPengembalian())
                <tr><td class="label">Diterima Oleh</td><td class="value">{{ $agunan->diterima_oleh ?: '-' }}</td></tr>
            @endif
            <tr><td class="label">Petugas</td><td class="value">{{ $pengalihan->petugas?->name ?? '-' }}</td></tr>
        </tbody>
    </table>

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">{{ $koperasi['desa'] ?? '' }}, {{ tanggal_indo($pengalihan->tanggal) }}</div>
        <div class="ttd-grid ttd-grid--3">
            <div>
                <div class="ttd__jabatan">{{ $pengalihan->isPengembalian() ? 'Anggota / Penerima' : 'Anggota Pemilik Agunan' }}</div>
                <div class="ttd__ruang"></div>
                <span class="ttd__nama">{{ $pengalihan->isPengembalian() ? ($agunan->diterima_oleh ?: '................................') : ($asal?->member?->nama ?? '................................') }}</span>
            </div>
            <div>
                <div class="ttd__jabatan">Bendahara</div>
                <div class="ttd__ruang"></div>
                <span class="ttd__nama">{{ $koperasi['bendahara_nama'] ?? '................................' }}</span>
            </div>
            <div>
                <div class="ttd__jabatan">Ketua Koperasi</div>
                <div class="ttd__ruang"></div>
                <span class="ttd__nama">{{ $koperasi['ketua_nama'] ?? '................................' }}</span>
            </div>
        </div>
    </div>
@endsection
