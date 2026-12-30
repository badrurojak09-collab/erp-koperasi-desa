@extends('layouts.app')

@section('title', 'Manajemen Aset')
@section('crumb', 'Manajemen Aset')

@section('content')
    <div class="page-head">
        <div>
            <h1>Manajemen Aset</h1>
            <p class="page-head__sub">Daftar aset tetap koperasi, penyusutan garis lurus dan saldo menurun, mutasi, dan laporan aset.</p>
        </div>
        <div class="page-head__actions">
            @can('assets.manage')
                <a href="{{ route('assets.create') }}" class="btn btn--primary"><x-icon name="plus" /> Tambah Aset</a>
            @endcan
            <a href="{{ route('assets.report') }}" class="btn btn--ghost"><x-icon name="reports" /> Laporan Aset</a>
        </div>
    </div>

    <div class="summary-row summary-row--3">
        <div class="summary-box">
            <div class="summary-box__label">Harga Perolehan (ditampilkan)</div>
            <div class="summary-box__value">{{ rupiah($totalHarga) }}</div>
        </div>
        <div class="summary-box summary-box--danger">
            <div class="summary-box__label">Akumulasi Penyusutan</div>
            <div class="summary-box__value">{{ rupiah($totalPenyusutan) }}</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Nilai Buku</div>
            <div class="summary-box__value">{{ rupiah($totalHarga - $totalPenyusutan) }}</div>
        </div>
    </div>

    <div class="card" style="margin-top: 16px;">
        <div class="btn-row">
            <a href="{{ route('assets.categories.index') }}" class="btn btn--ghost"><x-icon name="settings" /> Kategori Aset</a>
            <a href="{{ route('assets.depreciations.index') }}" class="btn btn--ghost"><x-icon name="calendar" /> Penyusutan per Periode</a>
            <a href="{{ route('assets.mutations.index') }}" class="btn btn--ghost"><x-icon name="edit" /> Mutasi (Perbaikan, Pindah, Disposal)</a>
            <a href="{{ route('assets.report') }}" class="btn btn--ghost"><x-icon name="reports" /> Laporan &amp; Cetak</a>
            @can('assets.trips.view')
                <a href="{{ route('assets.trips.index') }}" class="btn btn--ghost"><x-icon name="map-pin" /> Riwayat Perjalanan Kendaraan</a>
            @endcan
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('assets.index') }}" class="filter-bar">
            <div class="field">
                <label for="kategori">Kategori</label>
                <select id="kategori" name="kategori" class="select">
                    <option value="0">Semua kategori</option>
                    @foreach ($kategori as $k)
                        <option value="{{ $k->id }}" @selected($kategoriId === $k->id)>{{ $k->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\Asset::daftarStatus() as $kode => $label)
                        <option value="{{ $kode }}" @selected($status === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field field--search">
                <label for="q">Cari</label>
                <div class="search-input"><x-icon name="search" /><input type="text" id="q" name="q" value="{{ $q }}" class="input" placeholder="Kode atau nama aset"></div>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        @if ($aset->isEmpty())
            <div class="table-empty"><strong>Belum ada aset</strong>Tambahkan aset tetap koperasi agar dapat disusutkan dan dilaporkan.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Kode</th><th>Nama Aset</th><th>Kategori</th><th>Perolehan</th><th class="num">Harga</th><th class="num">Akumulasi</th><th class="num">Nilai Buku</th><th>Status</th><th style="text-align:right;">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($aset as $a)
                            <tr>
                                <td><a href="{{ route('assets.show', $a) }}" class="table__name">{{ $a->kode }}</a></td>
                                <td>{{ $a->nama }}<span class="table__sub">{{ $a->metodeLabel() }} &middot; {{ $a->umur_ekonomis }} th</span></td>
                                <td>{{ $a->category?->nama ?? '-' }}</td>
                                <td class="nowrap">{{ tanggal_indo($a->tanggal_perolehan) }}</td>
                                <td class="num">{{ rupiah($a->harga_perolehan) }}</td>
                                <td class="num">{{ rupiah($a->total_penyusutan ?? 0) }}</td>
                                <td class="num"><strong>{{ rupiah((float) $a->harga_perolehan - (float) ($a->total_penyusutan ?? 0)) }}</strong></td>
                                <td><span class="badge badge--{{ $a->status === 'aktif' ? 'sah' : 'dibatalkan' }}">{{ $a->statusLabel() }}</span></td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('assets.show', $a) }}" class="btn btn--ghost btn--sm"><x-icon name="eye" /> Detail</a>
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
