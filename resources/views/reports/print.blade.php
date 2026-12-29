@extends('layouts.print')

@section('title', $judul)
@section('kembali', route('reports.' . $jenis, request()->query()))

@section('content')
    <div class="doc-title">
        <h1>{{ mb_strtoupper($judul) }}</h1>
        <div class="doc-title__no">
            @if ($jenis === 'simpanan' || $jenis === 'pinjaman')
                Periode {{ tanggal_indo($dari) }} s.d. {{ tanggal_indo($sampai) }}
            @elseif ($jenis === 'tunggakan')
                Jatuh tempo s.d. {{ tanggal_indo($sampai) }}
            @else
                Per {{ tanggal_indo(now()) }}
            @endif
        </div>
    </div>

    @include('reports.partials.' . $jenis)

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
