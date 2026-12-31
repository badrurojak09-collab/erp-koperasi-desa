@extends('layouts.print')

@php
    $judul = trim((string) \App\Support\Pengaturan::get('kas_judul_arus_kas', '')) ?: 'LAPORAN ARUS KAS';
    $bendahara = trim((string) \App\Support\Pengaturan::get('kas_bendahara_nama', '')) ?: (\App\Support\Pengaturan::get('bendahara_nama', '') ?: 'Bendahara');
    $ketua = trim((string) \App\Support\Pengaturan::get('kas_ketua_nama', '')) ?: (\App\Support\Pengaturan::get('ketua_nama', '') ?: 'Ketua Koperasi');
    $tempat = \App\Support\Pengaturan::get('nama_desa') ? 'Desa '.\App\Support\Pengaturan::get('nama_desa') : \App\Support\Pengaturan::get('nama_koperasi');
@endphp

@section('title', $judul)
@section('kembali', route('cashbank.cashflow.index', ['periode' => $filter['mode'], 'bulan' => $filter['bulan'], 'tahun' => $filter['tahun']]))

@section('content')
    <div class="doc-title">
        <h1>{{ $judul }}</h1>
        <div class="doc-title__no">{{ $filter['label'] }}</div>
    </div>

    <table class="table-info">
        <tr><td class="label">Periode Laporan</td><td class="value">{{ tanggal_indo($data['dari']) }} s.d. {{ tanggal_indo($data['sampai']) }}</td></tr>
        <tr><td class="label">Kas Awal</td><td class="value">{{ rupiah($data['kas_awal']) }}</td></tr>
        <tr><td class="label">Total Penerimaan</td><td class="value">{{ rupiah($data['total_penerimaan']) }}</td></tr>
        <tr><td class="label">Total Pengeluaran</td><td class="value">{{ rupiah($data['total_pengeluaran']) }}</td></tr>
        <tr class="total"><td class="label">Kas Akhir</td><td class="value">{{ rupiah($data['kas_akhir']) }}</td></tr>
    </table>

    <h2 class="sub-judul">Penerimaan per Jenis Transaksi</h2>
    <table class="table">
        <thead><tr><th>Jenis Transaksi</th><th class="num">Jumlah Transaksi</th><th class="num">Jumlah</th></tr></thead>
        <tbody>
            @forelse ($data['kelompok_penerimaan'] as $k)
                <tr>
                    <td>{{ $k['label'] }}</td>
                    <td class="num">{{ angka($k['jumlah_transaksi']) }}</td>
                    <td class="num">{{ rupiah($k['jumlah']) }}</td>
                </tr>
            @empty
                <tr><td colspan="3" style="text-align:center;">Tidak ada penerimaan pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr><th colspan="2">Total Penerimaan</th><th class="num">{{ rupiah($data['total_penerimaan']) }}</th></tr>
        </tfoot>
    </table>

    <h2 class="sub-judul">Pengeluaran per Jenis Transaksi</h2>
    <table class="table">
        <thead><tr><th>Jenis Transaksi</th><th class="num">Jumlah Transaksi</th><th class="num">Jumlah</th></tr></thead>
        <tbody>
            @forelse ($data['kelompok_pengeluaran'] as $k)
                <tr>
                    <td>{{ $k['label'] }}</td>
                    <td class="num">{{ angka($k['jumlah_transaksi']) }}</td>
                    <td class="num">{{ rupiah($k['jumlah']) }}</td>
                </tr>
            @empty
                <tr><td colspan="3" style="text-align:center;">Tidak ada pengeluaran pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr><th colspan="2">Total Pengeluaran</th><th class="num">{{ rupiah($data['total_pengeluaran']) }}</th></tr>
        </tfoot>
    </table>

    <div class="saldo-box">
        <span>Kas Awal<br><strong>{{ rupiah($data['kas_awal']) }}</strong></span>
        <span>+ Penerimaan<br><strong>{{ rupiah($data['total_penerimaan']) }}</strong></span>
        <span>&minus; Pengeluaran<br><strong>{{ rupiah($data['total_pengeluaran']) }}</strong></span>
        <span style="text-align: right;">Kas Akhir<br><strong>{{ rupiah($data['kas_akhir']) }}</strong></span>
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
