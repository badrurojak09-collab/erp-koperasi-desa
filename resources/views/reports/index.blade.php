@extends('layouts.app')

@section('title', 'Laporan Koperasi')
@section('crumb', 'Laporan')

@section('content')
    <div class="page-head">
        <div>
            <h1>Laporan &amp; RAT</h1>
            <p class="page-head__sub">Laporan anggota, simpanan, pinjaman, tunggakan, dan administrasi Rapat Anggota Tahunan. Semua laporan dapat dicetak berkop.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('reports.rat.index') }}" class="btn btn--primary"><x-icon name="calendar" /> Persiapan RAT</a>
            @can('accounting.view')
                <a href="{{ route('accounting.reports.index') }}" class="btn btn--ghost"><x-icon name="accounting" /> Laporan Keuangan</a>
            @endcan
        </div>
    </div>

    <div class="grid grid--2" style="align-items: start;">
        @foreach ($daftar as $jenis => $info)
            <div class="card">
                <div class="card__head">
                    <div>
                        <h2>{{ $info['judul'] }}</h2>
                        <p>{{ $info['deskripsi'] }}</p>
                    </div>
                </div>
                <div class="btn-row">
                    <a href="{{ route('reports.' . $jenis) }}" class="btn btn--primary"><x-icon name="eye" /> Tampilkan</a>
                    <a href="{{ route('reports.' . $jenis . '.print') }}" class="btn btn--ghost" target="_blank" rel="noopener"><x-icon name="printer" /> Cetak Berkop</a>
                </div>
            </div>
        @endforeach

        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Rapat Anggota Tahunan (RAT)</h2>
                    <p>Siapkan jadwal, tempat, dan status RAT per tahun buku beserta ringkasan pertanggungjawaban pengurus.</p>
                </div>
            </div>
            <div class="btn-row">
                <a href="{{ route('reports.rat.index') }}" class="btn btn--primary"><x-icon name="calendar" /> Kelola RAT</a>
            </div>
        </div>
    </div>
@endsection
