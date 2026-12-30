@extends('layouts.print')

@section('title', 'Laporan UMKM')
@section('kembali', route('umkm.report', array_filter(['dari' => $dari, 'sampai' => $sampai, 'umkm' => $umkmId ?: null])))

@section('content')
    <div class="doc-title">
        <h1>LAPORAN UMKM BINAAN</h1>
        <div class="doc-title__no">Periode {{ tanggal_indo($dari) }} s.d. {{ tanggal_indo($sampai) }}</div>
    </div>

    @include('umkm.partials.laporan')

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">{{ \App\Support\Pengaturan::get('nama_desa') ? 'Desa '.\App\Support\Pengaturan::get('nama_desa') : \App\Support\Pengaturan::get('nama_koperasi') }}, {{ tanggal_indo(now()) }}</div>
        <div class="ttd-grid">
            <div>
                <div class="ttd__jabatan">Dibuat Oleh, Bendahara</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ \App\Support\Pengaturan::get('bendahara_nama') ?: 'Bendahara' }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Menyetujui, Ketua</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ \App\Support\Pengaturan::get('ketua_nama') ?: 'Ketua Koperasi' }}</div>
            </div>
        </div>
    </div>
@endsection
