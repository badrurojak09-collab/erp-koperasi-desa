@extends('layouts.app')

@section('title', 'Laporan Arus Kas')
@section('crumb', 'Kas & Bank / Arus Kas')

@section('content')
    <div class="page-head">
        <div>
            <h1>Laporan Arus Kas</h1>
            <p class="page-head__sub">Kas awal, total penerimaan, total pengeluaran, dan kas akhir per bulan atau per tahun, dikelompokkan per jenis transaksi jurnal.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('cashbank.cashflow.print', $filter) }}" target="_blank" class="btn btn--primary"><x-icon name="printer" /> Cetak Laporan</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('cashbank.cashflow.index') }}" class="filter-bar">
            <div class="field">
                <label for="periode">Periode</label>
                <select id="periode" name="periode" class="select">
                    <option value="bulan" @selected($filter['mode'] === 'bulan')>Bulanan</option>
                    <option value="tahun" @selected($filter['mode'] === 'tahun')>Tahunan</option>
                </select>
            </div>
            <div class="field">
                <label for="bulan">Bulan</label>
                <select id="bulan" name="bulan" class="select">
                    @foreach ([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'] as $angkaBulan => $namaBulan)
                        <option value="{{ $angkaBulan }}" @selected((int) $filter['bulan'] === $angkaBulan)>{{ $namaBulan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="tahun">Tahun</label>
                <input type="number" id="tahun" name="tahun" value="{{ $filter['tahun'] }}" class="input" min="2000" max="2100" step="1">
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>
        <p class="hint">Periode laporan: <strong>{{ $filter['label'] }}</strong></p>

        <div class="summary-row summary-row--4" style="margin: 14px 0;">
            <div class="summary-box"><div class="summary-box__label">Kas Awal</div><div class="summary-box__value">{{ rupiah($data['kas_awal']) }}</div></div>
            <div class="summary-box summary-box--success"><div class="summary-box__label">Total Penerimaan</div><div class="summary-box__value">{{ rupiah($data['total_penerimaan']) }}</div></div>
            <div class="summary-box"><div class="summary-box__label">Total Pengeluaran</div><div class="summary-box__value">{{ rupiah($data['total_pengeluaran']) }}</div></div>
            <div class="summary-box summary-box--success"><div class="summary-box__label">Kas Akhir</div><div class="summary-box__value">{{ rupiah($data['kas_akhir']) }}</div></div>
        </div>

        <h2 class="sub-judul">Penerimaan per Jenis Transaksi</h2>
        @if (count($data['kelompok_penerimaan']) === 0)
            <div class="table-empty"><strong>Tidak ada penerimaan</strong>Tidak ada mutasi kas masuk pada periode ini.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Jenis Transaksi</th><th class="num">Jumlah Transaksi</th><th class="num">Jumlah</th></tr></thead>
                    <tbody>
                        @foreach ($data['kelompok_penerimaan'] as $k)
                            <tr>
                                <td>{{ $k['label'] }}</td>
                                <td class="num">{{ angka($k['jumlah_transaksi']) }}</td>
                                <td class="num">{{ rupiah($k['jumlah']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr><th colspan="2">Total Penerimaan</th><th class="num">{{ rupiah($data['total_penerimaan']) }}</th></tr>
                    </tfoot>
                </table>
            </div>
        @endif

        <h2 class="sub-judul" style="margin-top: 20px;">Pengeluaran per Jenis Transaksi</h2>
        @if (count($data['kelompok_pengeluaran']) === 0)
            <div class="table-empty"><strong>Tidak ada pengeluaran</strong>Tidak ada mutasi kas keluar pada periode ini.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Jenis Transaksi</th><th class="num">Jumlah Transaksi</th><th class="num">Jumlah</th></tr></thead>
                    <tbody>
                        @foreach ($data['kelompok_pengeluaran'] as $k)
                            <tr>
                                <td>{{ $k['label'] }}</td>
                                <td class="num">{{ angka($k['jumlah_transaksi']) }}</td>
                                <td class="num">{{ rupiah($k['jumlah']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr><th colspan="2">Total Pengeluaran</th><th class="num">{{ rupiah($data['total_pengeluaran']) }}</th></tr>
                    </tfoot>
                </table>
            </div>
        @endif

        <div class="saldo-box" style="margin-top: 16px;">
            <span>Kas Awal<br><strong>{{ rupiah($data['kas_awal']) }}</strong></span>
            <span>+ Penerimaan<br><strong>{{ rupiah($data['total_penerimaan']) }}</strong></span>
            <span>&minus; Pengeluaran<br><strong>{{ rupiah($data['total_pengeluaran']) }}</strong></span>
            <span style="text-align: right;">Kas Akhir<br><strong>{{ rupiah($data['kas_akhir']) }}</strong></span>
        </div>
    </div>
@endsection
