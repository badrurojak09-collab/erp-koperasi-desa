@extends('layouts.app')

@section('title', 'Master Barang Kantor')
@section('crumb', 'Inventaris Kantor / Master Barang')

@section('content')
    <div class="page-head">
        <div>
            <h1>Master Barang Kantor</h1>
            <p class="page-head__sub">Daftar barang ATK, perlengkapan, elektronik, dan lainnya. Penanda merah berarti stok di bawah minimum.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('inventory.reports.stock') }}" class="btn btn--ghost"><x-icon name="reports" /> Laporan Stok</a>
            @can('inventory.manage')
                <a href="{{ route('inventory.items.create') }}" class="btn btn--primary"><x-icon name="plus" /> Tambah Barang</a>
            @endcan
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif
    @if (session('status'))
        <div class="alert alert--success" role="status"><x-icon name="check" /><div>{{ session('status') }}</div></div>
    @endif

    <div class="card">
        <form method="GET" action="{{ route('inventory.items.index') }}" class="filter-bar">
            <div class="field field--search">
                <label for="q">Cari Barang</label>
                <div class="search-input">
                    <x-icon name="search" />
                    <input type="text" id="q" name="q" value="{{ $filter['q'] }}" class="input" placeholder="Kode, nama, atau lokasi">
                </div>
            </div>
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

        <div class="alert alert--info" style="margin-bottom: 12px;">
            <x-icon name="alert" />
            <div><strong>{{ angka($jumlahRendah) }} barang</strong> memiliki stok di bawah minimum.</div>
        </div>

        @if ($items->isEmpty())
            <div class="table-empty"><strong>Belum ada barang</strong>Tidak ada barang kantor sesuai filter.</div>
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
                            <th class="num">Minimum</th>
                            <th>Lokasi</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr>
                                <td class="nowrap"><span class="table__name">{{ $item->kode }}</span></td>
                                <td><a href="{{ route('inventory.items.show', $item) }}" class="table__name">{{ $item->nama }}</a></td>
                                <td><span class="badge badge--{{ $item->kategoriBadge() }}">{{ $item->kategoriLabel() }}</span></td>
                                <td>{{ $item->satuan }}</td>
                                <td class="num">
                                    <strong class="{{ $item->stokRendah() ? 'text-danger' : '' }}">{{ jumlah($item->stok) }}</strong>
                                    @if ($item->stokRendah())
                                        <span class="table__sub"><span class="badge badge--menunggu">Stok Menipis</span></span>
                                    @endif
                                </td>
                                <td class="num">{{ jumlah($item->stok_minimum) }}</td>
                                <td>{{ $item->lokasi ?: '-' }}</td>
                                <td><span class="badge badge--{{ $item->is_active ? 'aktif' : 'nonaktif' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('inventory.items.show', $item) }}" class="btn btn--ghost btn--sm">Riwayat</a>
                                        @can('inventory.manage')
                                            <a href="{{ route('inventory.items.edit', $item) }}" class="btn btn--ghost btn--sm"><x-icon name="edit" /> Ubah</a>
                                            <form method="POST" action="{{ route('inventory.items.destroy', $item) }}" onsubmit="return confirm('Hapus barang {{ $item->nama }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn--ghost btn--sm"><x-icon name="trash" /></button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $items->links('partials.pagination') }}
        @endif
    </div>
@endsection
