@extends('layouts.app')

@section('title', 'Barang UMKM')
@section('crumb', 'UMKM / Barang UMKM')

@section('content')
    <div class="page-head">
        <div>
            <h1>Barang UMKM</h1>
            <p class="page-head__sub">Stok barang dari pemasok UMKM. Harga modal rata-rata dihitung tertimbang dari setiap barang masuk; harga modal terakhir adalah harga beli pada barang masuk paling baru.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('umkm.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Daftar UMKM</a>
            @can('umkm.receipt')
                <a href="{{ route('umkm.receipts.create') }}" class="btn btn--primary"><x-icon name="download" /> Barang Masuk Baru</a>
            @endcan
        </div>
    </div>

    <div class="summary-row summary-row--3">
        <div class="summary-box">
            <div class="summary-box__label">Jumlah Barang (ditampilkan)</div>
            <div class="summary-box__value">{{ angka($produk->count()) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Total Stok</div>
            <div class="summary-box__value">{{ angka($totalStok, 2) }}</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Nilai Stok (harga modal rata-rata)</div>
            <div class="summary-box__value">{{ rupiah($totalNilaiStok) }}</div>
        </div>
    </div>

    <div class="card" style="margin-top: 16px;">
        <form method="GET" action="{{ route('umkm.products.index') }}" class="filter-bar">
            <div class="field">
                <label for="umkm">Pemasok UMKM</label>
                <select id="umkm" name="umkm" class="select">
                    <option value="0">Semua pemasok</option>
                    @foreach ($mitra as $u)
                        <option value="{{ $u->id }}" @selected($umkmId === $u->id)>{{ $u->nama_umkm }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field field--search">
                <label for="q">Cari</label>
                <div class="search-input"><x-icon name="search" /><input type="text" id="q" name="q" value="{{ $q }}" class="input" placeholder="Nama barang atau kategori"></div>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        @if ($produk->isEmpty())
            <div class="table-empty"><strong>Belum ada barang UMKM</strong>Barang bertambah otomatis saat mencatat barang masuk dari UMKM.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nama Barang</th>
                            <th>Pemasok</th>
                            <th class="num">Stok</th>
                            <th class="num">Harga Modal Terakhir</th>
                            <th class="num">Harga Modal Rata-rata</th>
                            <th class="num">Harga Jual</th>
                            <th class="num">Margin</th>
                            <th style="text-align:right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($produk as $p)
                            <tr>
                                <td>
                                    {{ $p->nama }}
                                    <span class="table__sub">{{ $p->kategori ?: 'Tanpa kategori' }} &middot; per {{ $p->satuan }}</span>
                                </td>
                                <td>{{ $p->umkm?->nama_umkm ?? '-' }}</td>
                                <td class="num"><strong>{{ angka($p->stok, 2) }}</strong> {{ $p->satuan }}</td>
                                <td class="num">{{ rupiah($p->harga_modal_terakhir) }}</td>
                                <td class="num">{{ rupiah($p->harga_modal_rata) }}</td>
                                <td class="num">{{ rupiah($p->harga_jual) }}</td>
                                <td class="num">
                                    <strong>{{ rupiah($p->margin()) }}</strong>
                                    <span class="table__sub">{{ angka($p->marginPersen(), 2) }}% dari modal rata-rata</span>
                                </td>
                                <td>
                                    <div class="table__actions" style="flex-wrap: wrap; gap: 6px;">
                                        @can('umkm.manage')
                                            <a href="{{ route('umkm.products.edit', $p) }}" class="btn btn--ghost btn--sm"><x-icon name="edit" /> Harga &amp; Opname</a>
                                        @endcan
                                        @if ($p->produkUnitUsaha)
                                            <span class="badge badge--sah" title="Sudah menjadi produk Unit Usaha">Unit Usaha: {{ $p->produkUnitUsaha->kode }}</span>
                                        @else
                                            @can('business.manage')
                                                <form method="POST" action="{{ route('umkm.products.to_business', $p) }}" style="display: flex; gap: 6px; align-items: center;">
                                                    @csrf
                                                    <select name="business_unit_id" class="select" style="width: auto;" required>
                                                        @foreach ($unit as $u)
                                                            <option value="{{ $u->id }}">{{ $u->kode }} — {{ $u->nama }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button type="submit" class="btn btn--primary btn--sm" title="Salin barang ini menjadi produk Unit Usaha agar bisa dijual lewat kasir"><x-icon name="cart" /> Jadikan Produk</button>
                                                </form>
                                            @endcan
                                        @endif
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
