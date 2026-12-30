@extends('layouts.print')

@section('title', 'Surat Jalan ' . $trip->nomor)
@section('kembali', route('assets.trips.show', $trip))

@section('content')
    @php
        $aset = $trip->asset;
    @endphp
    <div class="doc-title">
        <h1>SURAT JALAN</h1>
        <div class="doc-title__no">Nomor: {{ $trip->nomor }} &middot; {{ tanggal_indo($trip->tanggal_keluar) }}</div>
    </div>

    <table class="table-info">
        <tr><td class="label">Tanggal</td><td class="value">{{ tanggal_indo($trip->tanggal_keluar) }} pukul {{ $trip->jam_keluar }}</td></tr>
        <tr><td class="label">Kendaraan</td><td class="value">{{ $aset?->nama ?? '-' }}<span class="kecil">Kode aset: {{ $aset?->kode ?? '-' }} &middot; Kategori: {{ $aset?->category?->nama ?? '-' }}</span></td></tr>
        <tr><td class="label">Merek / Tipe</td><td class="value">{{ $aset?->merek_tipe ?: '-' }}</td></tr>
        <tr><td class="label">Nomor Polisi</td><td class="value">{{ $aset?->nomor_polisi ?: '-' }}</td></tr>
        <tr><td class="label">Driver</td><td class="value">{{ $trip->driver_nama }}</td></tr>
        <tr><td class="label">Tujuan</td><td class="value">{{ $trip->tujuan }}</td></tr>
        <tr><td class="label">Tujuan Penggunaan</td><td class="value">{{ $trip->keperluan }}</td></tr>
        <tr><td class="label">Jam Keluar</td><td class="value">{{ $trip->jam_keluar }}</td></tr>
        @if ($trip->km_berangkat !== null)
            <tr><td class="label">KM Berangkat</td><td class="value">{{ angka($trip->km_berangkat, 2) }} km</td></tr>
        @endif
        @if ($trip->isSelesai())
            <tr><td class="label">Kembali</td><td class="value">{{ tanggal_indo($trip->tanggal_kembali) }} pukul {{ $trip->jam_kembali }}</td></tr>
        @endif
        @if ($trip->km_kembali !== null)
            <tr><td class="label">KM Setelah Sampai</td><td class="value">{{ angka($trip->km_kembali, 2) }} km</td></tr>
        @endif
        @if ($trip->km_berangkat !== null && $trip->km_kembali !== null)
            <tr><td class="label">Jarak Tempuh</td><td class="value">{{ angka($trip->jarakTempuh(), 2) }} km</td></tr>
        @endif
        @if ($trip->biaya !== null)
            <tr><td class="label">Biaya Perjalanan</td><td class="value">{{ rupiah($trip->biaya) }}</td></tr>
        @endif
        <tr><td class="label">Keterangan</td><td class="value">{{ $trip->keterangan ?: '-' }}</td></tr>
    </table>

    <div class="saldo-box">
        <span>
            Status Perjalanan<br>
            <strong>{{ $trip->statusLabel() }}</strong>
        </span>
        <span style="text-align: right;">
            Jarak Tempuh<br>
            <strong>{{ ($trip->km_berangkat !== null && $trip->km_kembali !== null) ? angka($trip->jarakTempuh(), 2).' km' : '-' }}</strong>
        </span>
    </div>

    <p class="hint">Surat jalan ini dibawa selama perjalanan dan wajib diperlihatkan kepada petugas yang berwenang. Kendaraan yang membawa barang harus sesuai dengan tujuan penggunaan di atas.</p>

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">{{ \App\Support\Pengaturan::get('nama_desa') ? 'Desa '.\App\Support\Pengaturan::get('nama_desa') : \App\Support\Pengaturan::get('nama_koperasi') }}, {{ tanggal_indo($trip->tanggal_keluar) }}</div>
        <div class="ttd-grid ttd-grid--3">
            <div>
                <div class="ttd__jabatan">Mengetahui,<br>Ketua Koperasi</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $trip->ketuaNama() }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Manager</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $trip->managerNama() }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Driver</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $trip->driver_nama }}</div>
            </div>
        </div>
    </div>
@endsection
