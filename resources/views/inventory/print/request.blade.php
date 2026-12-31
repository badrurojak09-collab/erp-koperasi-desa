@extends('layouts.print')

@php
    use App\Support\Pengaturan;

    $judul = trim((string) Pengaturan::get('inventaris_judul_permintaan', '')) ?: 'BUKTI PERMINTAAN BARANG';
    $bendahara = trim((string) (Pengaturan::get('inventaris_bendahara_nama') ?: Pengaturan::get('bendahara_nama', ''))) ?: 'Bendahara';
    $ketua = trim((string) (Pengaturan::get('inventaris_ketua_nama') ?: Pengaturan::get('ketua_nama', ''))) ?: 'Ketua Koperasi';
    $tempat = Pengaturan::get('nama_desa') ? 'Desa '.Pengaturan::get('nama_desa') : Pengaturan::get('nama_koperasi');
    $pemberi = $permintaan->penyetuju?->name ?? $bendahara;
@endphp

@section('title', $judul)
@section('kembali', route('inventory.requests.show', $permintaan))

@section('content')
    <div class="doc-title">
        <h1>{{ $judul }}</h1>
        <div class="doc-title__no">Nomor: {{ $permintaan->nomor }} &middot; Tanggal: {{ tanggal_indo($permintaan->tanggal) }}</div>
    </div>

    <table class="table-info">
        <tr><td class="label">Nomor Permintaan</td><td class="value">{{ $permintaan->nomor }}</td></tr>
        <tr><td class="label">Tanggal</td><td class="value">{{ tanggal_indo($permintaan->tanggal) }}</td></tr>
        <tr><td class="label">Unit / Bagian</td><td class="value">{{ $permintaan->unit }}</td></tr>
        <tr><td class="label">Pemohon</td><td class="value">{{ $permintaan->creator?->name ?? '-' }}</td></tr>
        <tr><td class="label">Barang</td><td class="value">{{ $permintaan->item?->kode }} — {{ $permintaan->item?->nama }}</td></tr>
        <tr><td class="label">Jumlah</td><td class="value">{{ jumlah($permintaan->jumlah) }} {{ $permintaan->item?->satuan }}</td></tr>
        <tr><td class="label">Keperluan</td><td class="value">{{ $permintaan->keperluan }}</td></tr>
        <tr><td class="label">Status</td><td class="value">{{ $permintaan->statusLabel() }}</td></tr>
        @if ($permintaan->status === 'ditolak')
            <tr><td class="label">Alasan Penolakan</td><td class="value">{{ $permintaan->alasan_penolakan ?: '-' }}</td></tr>
        @endif
        @if ($permintaan->status === 'diserahkan')
            <tr><td class="label">Diserahkan Kepada</td><td class="value">{{ $permintaan->nama_penerima ?: '-' }} pada {{ $permintaan->diserahkan_at ? tanggal_indo($permintaan->diserahkan_at) : '-' }}</td></tr>
        @endif
    </table>

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">{{ $tempat }}, {{ tanggal_indo(now()) }}</div>
        <div class="ttd-grid ttd-grid--3">
            <div>
                <div class="ttd__jabatan">Pemohon<br>{{ $permintaan->unit }}</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $permintaan->creator?->name ?? 'Pemohon' }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Pemberi<br>{{ $permintaan->status === 'ditolak' ? 'Menolak' : 'Menyetujui' }}</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $permintaan->status === 'diajukan' ? $bendahara : $pemberi }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Penerima Barang</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $permintaan->nama_penerima ?: '........................' }}</div>
            </div>
        </div>
    </div>
@endsection
