@extends('layouts.app')

@section('title', 'Produk Unit Usaha')
@section('crumb', 'Unit Usaha / Produk')

@section('content')
    <div class="page-head">
        <div>
            <h1>Produk &amp; Stok</h1>
            <p class="page-head__sub">Daftar barang dagangan unit usaha beserta harga beli, harga jual, dan stok terkini.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('business.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Unit Usaha</a>
            @can('business.manage')
                <a href="{{ route('business.products.create') }}" class="btn btn--primary"><x-icon name="plus" /> Tambah Produk</a>
            @endcan
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('business.products.index') }}" class="filter-bar">
            <div class="field">
                <label for="unit">Unit Usaha</label>
                <select id="unit" name="unit" class="select">
                    <option value="0">Semua unit</option>
                    @foreach ($unit as $u)
                        <option value="{{ $u->id }}" @selected($unitId === $u->id)>{{ $u->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field field--search">
                <label for="q">Cari</label>
                <div class="search-input"><x-icon name="search" /><input type="text" id="q" name="q" value="{{ $q }}" class="input" placeholder="Kode atau nama produk"></div>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        @if ($produk->isEmpty())
            <div class="table-empty"><strong>Belum ada produk</strong>Tambahkan produk untuk unit usaha agar bisa dijual.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Kode</th><th>Nama Produk</th><th>Unit</th><th class="num">Harga Beli</th><th class="num">Harga Modal / HPP</th><th class="num">Harga Jual</th><th class="num">Stok</th><th>Status</th><th style="text-align:right;">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($produk as $p)
                            <tr>
                                <td><strong>{{ $p->kode }}</strong></td>
                                <td>{{ $p->nama }}<span class="table__sub">per {{ $p->satuan }} @if ($p->umkm_product_id) &middot; salinan barang UMKM @endif</span></td>
                                <td>{{ $p->unit?->nama ?? '-' }}</td>
                                <td class="num">{{ rupiah($p->harga_beli) }}</td>
                                <td class="num">{{ rupiah($p->hargaModalPakai()) }}</td>
                                <td class="num">{{ rupiah($p->harga_jual) }}</td>
                                <td class="num">
                                    {{ angka($p->stok, 2) }} {{ $p->satuan }}
                                    @if ($p->stokMenipis())<span class="badge badge--dibatalkan">Menipis</span>@endif
                                </td>
                                <td><span class="badge badge--{{ $p->aktif ? 'sah' : 'dibatalkan' }}">{{ $p->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td>
                                    <div class="table__actions">
                                        @can('business.manage')
                                            <a href="{{ route('business.products.edit', $p) }}" class="btn btn--ghost btn--sm"><x-icon name="edit" /> Ubah</a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $produk->links('partials.pagination') }}
        @endif
    </div>
@endsection
