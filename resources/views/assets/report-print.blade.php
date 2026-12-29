@extends('layouts.print')

@section('title', 'Laporan Aset Tetap')
@section('kembali', route('assets.report', ['sampai' => $sampai]))

@section('content')
    <div class="doc-title">
        <h1>LAPORAN ASET TETAP</h1>
        <div class="doc-title__no">Per {{ tanggal_indo($sampai) }}</div>
    </div>

    @include('assets.partials.laporan')

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">{{ \App\Support\Pengaturan::get('nama_desa') ? 'Desa '.\App\Support\Pengaturan::get('nama_desa') : \App\Support\Pengaturan::get('nama_koperasi') }}, {{ tanggal_indo(now()) }}</div>
        <div class="ttd-grid">
            <div>
                <div class="ttd__jabatan">Dibuat Oleh, Bendahara</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ \App\Support\Pengaturan::get('nama_bendahara') ?: 'Bendahara' }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Menyetujui, Ketua</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ \App\Support\Pengaturan::get('nama_ketua') ?: 'Ketua Koperasi' }}</div>
            </div>
        </div>
    </div>
@endsection
