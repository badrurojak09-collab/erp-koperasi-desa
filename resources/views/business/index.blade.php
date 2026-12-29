@extends('layouts.app')

@section('title', 'Unit Usaha')
@section('crumb', 'Unit Usaha')

@section('content')
    <div class="page-head">
        <div>
            <h1>Unit Usaha</h1>
            <p class="page-head__sub">Kelola toko, sembako, penjualan, pembelian, stok, dan setoran kas unit usaha. Semua transaksi berjurnal otomatis.</p>
        </div>
        <div class="page-head__actions">
            @can('business.manage')
                <a href="{{ route('business.sales.create') }}" class="btn btn--primary"><x-icon name="plus" /> Penjualan Baru</a>
                <a href="{{ route('business.create') }}" class="btn btn--ghost"><x-icon name="business" /> Tambah Unit</a>
            @endcan
        </div>
    </div>

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Penjualan Hari Ini</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['penjualan_hari_ini']) }}</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Penjualan Bulan Ini</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['penjualan_bulan_ini']) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Jumlah Produk</div>
            <div class="summary-box__value">{{ angka($ringkasan['jumlah_produk']) }}</div>
        </div>
        <div class="summary-box {{ $ringkasan['stok_menipis'] > 0 ? 'summary-box--danger' : '' }}">
            <div class="summary-box__label">Stok Menipis</div>
            <div class="summary-box__value">{{ angka($ringkasan['stok_menipis']) }}</div>
        </div>
    </div>

    <div class="card" style="margin-top: 18px;">
        <div class="card__head">
            <div>
                <h2>Menu Unit Usaha</h2>
                <p>Akses cepat ke transaksi harian unit usaha.</p>
            </div>
        </div>
        <div class="btn-row">
            <a href="{{ route('business.sales.index') }}" class="btn btn--ghost"><x-icon name="reports" /> Penjualan</a>
            <a href="{{ route('business.purchases.index') }}" class="btn btn--ghost"><x-icon name="download" /> Pembelian</a>
            <a href="{{ route('business.products.index') }}" class="btn btn--ghost"><x-icon name="business" /> Produk &amp; Stok</a>
            <a href="{{ route('business.adjustments.index') }}" class="btn btn--ghost"><x-icon name="edit" /> Penyesuaian Stok</a>
            <a href="{{ route('business.deposits.index') }}" class="btn btn--ghost"><x-icon name="savings" /> Setoran Kas</a>
        </div>
    </div>

    <div class="card">
        <div class="card__head">
            <div>
                <h2>Daftar Unit Usaha</h2>
                <p>{{ $unit->count() }} unit terdaftar.</p>
            </div>
        </div>
        @if ($unit->isEmpty())
            <div class="table-empty"><strong>Belum ada unit usaha</strong>Tambahkan unit usaha pertama agar produk dan penjualan dapat dicatat.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Kode</th><th>Nama Unit</th><th>Jenis</th><th>Lokasi</th><th class="num">Produk</th><th class="num">Penjualan Sah</th><th>Status</th><th style="text-align:right;">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($unit as $u)
                            <tr>
                                <td><strong>{{ $u->kode }}</strong></td>
                                <td>{{ $u->nama }}<span class="table__sub">{{ $u->penanggung_jawab ?: '-' }}</span></td>
                                <td>{{ $u->jenisLabel() }}</td>
                                <td>{{ $u->lokasi ?: '-' }}</td>
                                <td class="num">{{ angka($u->products_count) }}</td>
                                <td class="num">{{ angka($u->sales_count) }} transaksi</td>
                                <td><span class="badge badge--{{ $u->aktif ? 'sah' : 'dibatalkan' }}">{{ $u->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td>
                                    <div class="table__actions">
                                        @can('business.manage')
                                            <a href="{{ route('business.edit', $u) }}" class="btn btn--ghost btn--sm"><x-icon name="edit" /> Ubah</a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
