@extends('layouts.app')

@section('title', 'UMKM Binaan')
@section('crumb', 'UMKM / Daftar UMKM')

@section('content')
    <div class="page-head">
        <div>
            <h1>UMKM Binaan</h1>
            <p class="page-head__sub">Daftar UMKM dan pemasok binaan koperasi beserta sisa utang dan barang masuknya.</p>
        </div>
        <div class="page-head__actions">
            @can('umkm.report')
                <a href="{{ route('umkm.report') }}" class="btn btn--ghost"><x-icon name="reports" /> Laporan UMKM</a>
            @endcan
            @can('umkm.receipt')
                <a href="{{ route('umkm.receipts.create') }}" class="btn btn--ghost"><x-icon name="download" /> Barang Masuk Baru</a>
            @endcan
            @can('umkm.manage')
                <a href="{{ route('umkm.create') }}" class="btn btn--primary"><x-icon name="plus" /> Tambah UMKM</a>
            @endcan
        </div>
    </div>

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">UMKM Aktif</div>
            <div class="summary-box__value">{{ angka($ringkasan['aktif']) }}</div>
            <div class="summary-box__note">{{ angka($ringkasan['nonaktif']) }} nonaktif dari {{ angka($ringkasan['total']) }} UMKM</div>
        </div>
        <div class="summary-box summary-box--danger">
            <div class="summary-box__label">Total Utang ke UMKM</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['utang']) }}</div>
            <div class="summary-box__note">Sisa yang belum dibayar koperasi</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Barang UMKM</div>
            <div class="summary-box__value">{{ angka($ringkasan['barang']) }}</div>
            <div class="summary-box__note">Item stok dari pemasok UMKM</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Transaksi Barang Masuk</div>
            <div class="summary-box__value">{{ angka($ringkasan['transaksi']) }}</div>
            <div class="summary-box__note">Dokumen BM terdaftar</div>
        </div>
    </div>

    <div class="card" style="margin-top: 16px;">
        <form method="GET" action="{{ route('umkm.index') }}" class="filter-bar">
            <div class="field">
                <label for="jenis">Jenis Usaha</label>
                <select id="jenis" name="jenis" class="select">
                    <option value="">Semua jenis usaha</option>
                    @foreach ($daftarJenis as $j)
                        <option value="{{ $j }}" @selected($jenis === $j)>{{ $j }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div class="field field--search">
                <label for="q">Cari</label>
                <div class="search-input"><x-icon name="search" /><input type="text" id="q" name="q" value="{{ $q }}" class="input" placeholder="Nama UMKM, pemilik, desa, HP"></div>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        @if ($mitra->isEmpty())
            <div class="table-empty"><strong>Belum ada UMKM</strong>Tambahkan UMKM binaan atau ubah filter pencarian.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nama UMKM</th>
                            <th>Alamat / Desa</th>
                            <th>Jenis Usaha</th>
                            <th>Kontak</th>
                            <th class="num">Transaksi</th>
                            <th class="num">Sisa Utang</th>
                            <th>Status</th>
                            <th style="text-align:right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($mitra as $u)
                            <tr>
                                <td>
                                    <a href="{{ route('umkm.receipts.index', ['umkm' => $u->id]) }}" class="table__name">{{ $u->nama_umkm }}</a>
                                    <span class="table__sub">Pemilik: {{ $u->nama_pemilik }}</span>
                                </td>
                                <td>
                                    {{ $u->alamat ?: '-' }}
                                    <span class="table__sub">{{ $u->desa ? 'Desa '.$u->desa : '' }}@if ($u->rt || $u->rw) &middot; RT {{ $u->rt ?: '-' }} / RW {{ $u->rw ?: '-' }}@endif</span>
                                </td>
                                <td>{{ $u->jenis_usaha ?: '-' }}</td>
                                <td>{{ $u->no_hp ?: '-' }}</td>
                                <td class="num">{{ angka($u->receipts->count()) }} transaksi<span class="table__sub">{{ angka($u->products->count()) }} barang</span></td>
                                <td class="num">
                                    <strong>{{ rupiah($u->totalUtang()) }}</strong>
                                    <span class="table__sub">Belanja {{ rupiah($u->totalBelanja()) }}</span>
                                </td>
                                <td><span class="badge badge--{{ $u->aktif ? 'sah' : 'dibatalkan' }}">{{ $u->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td>
                                    <div class="table__actions">
                                        @can('umkm.manage')
                                            <a href="{{ route('umkm.edit', $u) }}" class="btn btn--ghost btn--sm"><x-icon name="edit" /> Ubah</a>
                                            <form method="POST" action="{{ route('umkm.status', $u) }}">
                                                @csrf
                                                <button type="submit" class="btn btn--ghost btn--sm" data-confirm-button="{{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }} UMKM {{ $u->nama_umkm }}?">
                                                    {{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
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
