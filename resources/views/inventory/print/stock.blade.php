@extends('layouts.print')

@php
    use App\Support\Pengaturan;

    $judul = trim((string) Pengaturan::get('inventaris_judul_laporan_stok', '')) ?: 'LAPORAN STOK BARANG KANTOR';
    $bendahara = $penandatangan['bendahara'] ?? 'Bendahara';
    $ketua = $penandatangan['ketua'] ?? 'Ketua Koperasi';
    $tempat = $penandatangan['tempat'] ?? Pengaturan::get('nama_koperasi');
@endphp

@section('title', $judul)
@section('kembali', route('inventory.reports.stock', array_filter($filter, fn ($v) => $v !== '' && $v !== false && $v !== '0')))

@section('content')
    <div class="doc-title">
        <h1>{{ $judul }}</h1>
        <div class="doc-title__no">Per {{ tanggal_indo(now()) }}</div>
    </div>

    <table class="table-info">
        <tr><td class="label">Kategori</td><td class="value">{{ $filter['kategori'] !== '' ? ($kategoriList[$filter['kategori']] ?? $filter['kategori']) : 'Semua kategori' }}</td></tr>
        <tr><td class="label">Status Stok</td><td class="value">{{ $filter['rendah'] ? 'Hanya stok di bawah minimum' : 'Semua stok' }}</td></tr>
        <tr><td class="label">Jumlah Barang</td><td class="value">{{ angka($ringkasan['jumlah_barang']) }} barang &middot; total stok {{ jumlah($ringkasan['total_stok']) }} &middot; {{ angka($ringkasan['jumlah_rendah']) }} di bawah minimum</td></tr>
    </table>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Satuan</th>
                    <th class="num">Stok</th>
                    <th class="num">Stok Minimum</th>
                    <th>Status Stok</th>
                    <th>Lokasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td class="nowrap">{{ $item->kode }}</td>
                        <td>{{ $item->nama }}</td>
                        <td>{{ $item->kategoriLabel() }}</td>
                        <td>{{ $item->satuan }}</td>
                        <td class="num">{{ jumlah($item->stok) }}</td>
                        <td class="num">{{ jumlah($item->stok_minimum) }}</td>
                        <td>{{ $item->stokRendah() ? 'Di Bawah Minimum' : 'Aman' }}</td>
                        <td>{{ $item->lokasi ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;">Tidak ada data barang sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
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
