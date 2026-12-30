@extends('layouts.app')

@section('title', 'Laporan UMKM')
@section('crumb', 'UMKM / Laporan')

@section('content')
    <div class="page-head">
        <div>
            <h1>Laporan UMKM</h1>
            <p class="page-head__sub">Daftar UMKM, rekap barang masuk per periode, serta rekap utang dan pembayaran ke pemasok UMKM.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('umkm.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Daftar UMKM</a>
            <a href="{{ route('umkm.report.print', array_filter(['dari' => $dari, 'sampai' => $sampai, 'umkm' => $umkmId ?: null])) }}" class="btn btn--primary" target="_blank" rel="noopener"><x-icon name="printer" /> Cetak Laporan</a>
        </div>
    </div>

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Barang Masuk (periode)</div>
            <div class="summary-box__value">{{ rupiah($totalBarangMasuk) }}</div>
            <div class="summary-box__note">{{ angka($receipts->count()) }} transaksi</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Pembayaran (periode)</div>
            <div class="summary-box__value">{{ rupiah($totalPembayaran) }}</div>
            <div class="summary-box__note">{{ angka($pembayaran->count()) }} kwitansi</div>
        </div>
        <div class="summary-box summary-box--danger">
            <div class="summary-box__label">Sisa Utang s.d. {{ tanggal_indo($sampai) }}</div>
            <div class="summary-box__value">{{ rupiah($totalUtang) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">UMKM Terdaftar</div>
            <div class="summary-box__value">{{ angka($mitra->count()) }}</div>
        </div>
    </div>

    <div class="card" style="margin-top: 16px;">
        <form method="GET" action="{{ route('umkm.report') }}" class="filter-bar">
            <div class="field">
                <label for="dari">Dari Tanggal</label>
                <input type="date" id="dari" name="dari" value="{{ $dari }}" class="input">
            </div>
            <div class="field">
                <label for="sampai">Sampai Tanggal</label>
                <input type="date" id="sampai" name="sampai" value="{{ $sampai }}" class="input">
            </div>
            <div class="field">
                <label for="umkm">UMKM Pemasok</label>
                <select id="umkm" name="umkm" class="select">
                    <option value="0">Semua UMKM</option>
                    @foreach ($semuaMitra as $u)
                        <option value="{{ $u->id }}" @selected($umkmId === $u->id)>{{ $u->nama_umkm }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>
    </div>

    <div class="card" style="margin-top: 16px;">
        @include('umkm.partials.laporan')
    </div>
@endsection
