@extends('layouts.print')

@php
    $judul = trim((string) \App\Support\Pengaturan::get('kas_judul_rekonsiliasi', '')) ?: 'LEMBAR REKONSILIASI BANK';
    $bendahara = trim((string) \App\Support\Pengaturan::get('kas_bendahara_nama', '')) ?: (\App\Support\Pengaturan::get('bendahara_nama', '') ?: 'Bendahara');
    $ketua = trim((string) \App\Support\Pengaturan::get('kas_ketua_nama', '')) ?: (\App\Support\Pengaturan::get('ketua_nama', '') ?: 'Ketua Koperasi');
    $tempat = \App\Support\Pengaturan::get('nama_desa') ? 'Desa '.\App\Support\Pengaturan::get('nama_desa') : \App\Support\Pengaturan::get('nama_koperasi');
    $set = $rekonsiliasi->account?->cashSetting;
@endphp

@section('title', $judul)
@section('kembali', route('cashbank.reconciliations.index', ['account_id' => $rekonsiliasi->account_id]))

@section('content')
    <div class="doc-title">
        <h1>{{ $judul }}</h1>
        <div class="doc-title__no">Nomor: {{ $rekonsiliasi->nomor }} &middot; Tanggal Rekonsiliasi: {{ tanggal_indo($rekonsiliasi->tanggal) }}</div>
    </div>

    <table class="table-info">
        <tr><td class="label">Nomor Rekonsiliasi</td><td class="value">{{ $rekonsiliasi->nomor }}</td></tr>
        <tr><td class="label">Akun Kas / Bank</td><td class="value">{{ $rekonsiliasi->account?->kode }} — {{ $rekonsiliasi->account?->nama }}</td></tr>
        @if ($set && ($set->bank || $set->nomor_rekening))
            <tr>
                <td class="label">Rekening</td>
                <td class="value">{{ $set->bank }} {{ $set->nomor_rekening }}@if ($set->nama_pemilik) &middot; a.n. {{ $set->nama_pemilik }}@endif</td>
            </tr>
        @endif
        <tr><td class="label">Tanggal Rekonsiliasi</td><td class="value">{{ tanggal_indo($rekonsiliasi->tanggal) }}</td></tr>
        <tr><td class="label">Tanggal Rekening Koran</td><td class="value">{{ $rekonsiliasi->tanggal_rekening_koran ? tanggal_indo($rekonsiliasi->tanggal_rekening_koran) : '-' }}</td></tr>
        <tr><td class="label">Status</td><td class="value">{{ $rekonsiliasi->statusLabel() }}@if ($rekonsiliasi->penyelesai) &middot; diselesaikan oleh {{ $rekonsiliasi->penyelesai->name }} ({{ $rekonsiliasi->diselesaikan_at ? tanggal_indo($rekonsiliasi->diselesaikan_at) : '-' }})@endif</td></tr>
    </table>

    <table class="table">
        <thead>
            <tr>
                <th>Uraian</th>
                <th class="num">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Saldo menurut buku kas / bank</td>
                <td class="num">{{ rupiah($rekonsiliasi->saldo_buku) }}</td>
            </tr>
            <tr>
                <td>Saldo menurut rekening bank (rekening koran)</td>
                <td class="num">{{ rupiah($rekonsiliasi->saldo_bank) }}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <th>Selisih (Saldo Buku &minus; Saldo Bank)</th>
                <th class="num">{{ rupiah($rekonsiliasi->selisih) }}</th>
            </tr>
        </tfoot>
    </table>

    <div class="saldo-box">
        <span>Saldo Buku<br><strong>{{ rupiah($rekonsiliasi->saldo_buku) }}</strong></span>
        <span>Saldo Bank<br><strong>{{ rupiah($rekonsiliasi->saldo_bank) }}</strong></span>
        <span style="text-align: right;">Selisih<br><strong>{{ rupiah($rekonsiliasi->selisih) }}</strong></span>
    </div>

    <div class="catatan {{ (float) $rekonsiliasi->selisih == 0.0 ? 'catatan--info' : '' }}">
        <strong>Catatan Penjelasan:</strong><br>
        {{ $rekonsiliasi->catatan ?: 'Tidak ada catatan.' }}
    </div>

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">{{ $tempat }}, {{ tanggal_indo(now()) }}</div>
        <div class="ttd-grid">
            <div>
                <div class="ttd__jabatan">Bendahara</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $bendahara }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Mengetahui, Ketua</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $ketua }}</div>
            </div>
        </div>
    </div>
@endsection
