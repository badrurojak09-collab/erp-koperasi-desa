@extends('layouts.print')

@section('title', $judul)
@section('kembali', route('accounting.reports.show', array_merge(['jenis' => $jenis], array_filter(['dari' => $dari, 'sampai' => $sampai, 'akun_id' => ($jenis === 'buku-besar' ? $akun_id : null)]))))

@section('content')
    <div class="doc-title">
        <h1>{{ mb_strtoupper($judul) }}</h1>
        <div class="doc-title__no">
            @if ($jenis === 'neraca')
                Per {{ tanggal_indo($sampai) }}
            @else
                Periode {{ tanggal_indo($dari) }} s.d. {{ tanggal_indo($sampai) }}
            @endif
        </div>
    </div>

    @include('accounting.partials.' . $jenis)

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">{{ \App\Support\Pengaturan::get('nama_desa') ? 'Desa '.\App\Support\Pengaturan::get('nama_desa') : \App\Support\Pengaturan::get('nama_koperasi') }}, {{ tanggal_indo(now()) }}</div>
        <div class="ttd-grid">
            <div>
                <div class="ttd__jabatan">Dibuat Oleh, Bendahara</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ auth()->user()?->name ?? 'Bendahara' }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Menyetujui, Ketua</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ \App\Support\Pengaturan::get('nama_ketua') ?: 'Ketua Koperasi' }}</div>
            </div>
        </div>
    </div>
@endsection
