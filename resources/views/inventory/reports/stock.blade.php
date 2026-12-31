@extends('layouts.app')

@section('title', 'Laporan Stok Barang Kantor')
@section('crumb', 'Inventaris Kantor / Laporan Stok')

@section('content')
    <div class="page-head">
        <div>
            <h1>Laporan Stok Barang Kantor</h1>
            <p class="page-head__sub">Daftar stok per kategori dengan penanda barang di bawah stok minimum. Ekspor CSV tersedia untuk pengolahan lanjutan.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('inventory.reports.stock.export', $filter) }}" class="btn btn--ghost"><x-icon name="download" /> Ekspor CSV</a>
            <a href="{{ route('inventory.reports.stock.print', $filter) }}" target="_blank" class="btn btn--primary"><x-icon name="printer" /> Cetak Laporan</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('inventory.reports.stock') }}" class="filter-bar">
            <div class="field">
                <label for="kategori">Kategori</label>
                <select id="kategori" name="kategori" class="select">
                    <option value="">Semua kategori</option>
                    @foreach ($kategoriList as $kode => $label)
                        <option value="{{ $kode }}" @selected($filter['kategori'] === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="rendah">Status Stok</label>
                <select id="rendah" name="rendah" class="select">
                    <option value="0" @selected(! $filter['rendah'])>Semua stok</option>
                    <option value="1" @selected($filter['rendah'])>Di bawah minimum</option>
                </select>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        <div class="summary-row summary-row--3" style="margin-bottom: 14px;">
            <div class="summary-box"><div class="summary-box__label">Jumlah Barang</div><div class="summary-box__value">{{ angka($ringkasan['jumlah_barang']) }}</div></div>
            <div class="summary-box"><div class="summary-box__label">Total Stok</div><div class="summary-box__value">{{ jumlah($ringkasan['total_stok']) }}</div></div>
            <div class="summary-box {{ $ringkasan['jumlah_rendah'] > 0 ? 'summary-box--danger' : 'summary-box--success' }}"><div class="summary-box__label">Stok di Bawah Minimum</div><div class="summary-box__value">{{ angka($ringkasan['jumlah_rendah']) }}</div></div>
        </div>

        @if ($items->isEmpty())
            <div class="table-empty"><strong>Tidak ada data stok</strong>Tidak ada barang sesuai filter.</div>
        @else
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
                        @foreach ($items as $item)
                            <tr>
                                <td class="nowrap">{{ $item->kode }}</td>
                                <td><a href="{{ route('inventory.items.show', $item) }}" class="table__name">{{ $item->nama }}</a></td>
                                <td>{{ $item->kategoriLabel() }}</td>
                                <td>{{ $item->satuan }}</td>
                                <td class="num"><strong class="{{ $item->stokRendah() ? 'text-danger' : '' }}">{{ jumlah($item->stok) }}</strong></td>
                                <td class="num">{{ jumlah($item->stok_minimum) }}</td>
                                <td><span class="badge badge--{{ $item->stokRendah() ? 'menunggu' : 'lunas' }}">{{ $item->stokRendah() ? 'Di Bawah Minimum' : 'Aman' }}</span></td>
                                <td>{{ $item->lokasi ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
