@extends('layouts.app')

@section('title', 'Laporan Aset')
@section('crumb', 'Manajemen Aset / Laporan')

@section('content')
    <div class="page-head">
        <div>
            <h1>Laporan Aset Tetap</h1>
            <p class="page-head__sub">Ringkasan aset per kategori, nilai buku, penyusutan terakhir, dan mutasi sampai {{ tanggal_indo($sampai) }}.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('assets.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Daftar Aset</a>
            <a href="{{ route('assets.report.print', ['sampai' => $sampai]) }}" class="btn btn--primary" target="_blank" rel="noopener"><x-icon name="printer" /> Cetak Berkop</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('assets.report') }}" class="filter-bar">
            <div class="field">
                <label for="sampai">Per Tanggal</label>
                <input type="date" id="sampai" name="sampai" value="{{ $sampai }}" class="input">
            </div>
            <button type="submit" class="btn btn--primary">Tampilkan</button>
        </form>
        @include('assets.partials.laporan')
    </div>
@endsection
