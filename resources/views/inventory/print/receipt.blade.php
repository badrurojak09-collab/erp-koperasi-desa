@extends('layouts.print')

@php
    use App\Support\Pengaturan;

    $judul = trim((string) Pengaturan::get('inventaris_judul_terima', '')) ?: 'BUKTI TERIMA BARANG';
    $bendahara = trim((string) (Pengaturan::get('inventaris_bendahara_nama') ?: Pengaturan::get('bendahara_nama', ''))) ?: 'Bendahara';
    $ketua = trim((string) (Pengaturan::get('inventaris_ketua_nama') ?: Pengaturan::get('ketua_nama', ''))) ?: 'Ketua Koperasi';
    $tempat = Pengaturan::get('nama_desa') ? 'Desa '.Pengaturan::get('nama_desa') : Pengaturan::get('nama_koperasi');
@endphp

@section('title', $judul)
@section('kembali', route('inventory.requests.show', $permintaan))

@section('content')
    <div class="doc-title">
        <h1>{{ $judul }}</h1>
        <div class="doc-title__no">Nomor Permintaan: {{ $permintaan->nomor }} &middot; Tanggal Terima: {{ tanggal_indo($permintaan->diserahkan_at ?? now()) }}</div>
    </div>

    <table class="table-info">
        <tr><td class="label">Nomor Permintaan</td><td class="value">{{ $permintaan->nomor }}</td></tr>
        <tr><td class="label">Unit / Bagian</td><td class="value">{{ $permintaan->unit }}</td></tr>
        <tr><td class="label">Pemohon</td><td class="value">{{ $permintaan->creator?->name ?? '-' }}</td></tr>
        <tr><td class="label">Barang</td><td class="value">{{ $permintaan->item?->kode }} — {{ $permintaan->item?->nama }}</td></tr>
        <tr><td class="label">Jumlah Diterima</td><td class="value"><strong>{{ jumlah($permintaan->jumlah) }} {{ $permintaan->item?->satuan }}</strong></td></tr>
        <tr><td class="label">Keperluan</td><td class="value">{{ $permintaan->keperluan }}</td></tr>
        <tr><td class="label">Status</td><td class="value">{{ $permintaan->statusLabel() }}</td></tr>
        <tr><td class="label">Penerima</td><td class="value">{{ $permintaan->nama_penerima ?: '-' }}</td></tr>
        <tr><td class="label">Diserahkan Oleh</td><td class="value">{{ $permintaan->penyerah?->name ?? '-' }}</td></tr>
    </table>

    <div class="surat-isi">
        <p>Dengan ini menyatakan bahwa barang tersebut di atas telah diterima dalam keadaan baik dan jumlah sesuai untuk keperluan <strong>{{ $permintaan->unit }}</strong>.</p>
    </div>

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">{{ $tempat }}, {{ tanggal_indo($permintaan->diserahkan_at ?? now()) }}</div>
        <div class="ttd-grid ttd-grid--3">
            <div>
                <div class="ttd__jabatan">Pemohon<br>{{ $permintaan->unit }}</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $permintaan->creator?->name ?? 'Pemohon' }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Penerima Barang</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $permintaan->nama_penerima ?: '........................' }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Yang Menyerahkan<br>Bendahara / Petugas</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $permintaan->penyerah?->name ?? $bendahara }}</div>
            </div>
        </div>
    </div>
@endsection
