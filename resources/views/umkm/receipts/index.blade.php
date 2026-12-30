@extends('layouts.app')

@section('title', 'Barang Masuk UMKM')
@section('crumb', 'UMKM / Barang Masuk')

@section('content')
    <div class="page-head">
        <div>
            <h1>Barang Masuk dari UMKM</h1>
            <p class="page-head__sub">Dokumen penerimaan barang dari pemasok UMKM dengan nomor otomatis BM-{{ now()->year }}-000001. Stok barang UMKM bertambah dan jurnal Persediaan otomatis dibuat.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('umkm.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Daftar UMKM</a>
            @can('umkm.receipt')
                <a href="{{ route('umkm.receipts.create') }}" class="btn btn--primary"><x-icon name="plus" /> Barang Masuk Baru</a>
            @endcan
        </div>
    </div>

    <div class="summary-row summary-row--3">
        <div class="summary-box">
            <div class="summary-box__label">Transaksi (ditampilkan)</div>
            <div class="summary-box__value">{{ angka($receipts->count()) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Total Nilai Barang Masuk</div>
            <div class="summary-box__value">{{ rupiah($totalNilai) }}</div>
        </div>
        <div class="summary-box summary-box--danger">
            <div class="summary-box__label">Sisa Utang (ditampilkan)</div>
            <div class="summary-box__value">{{ rupiah($totalSisa) }}</div>
        </div>
    </div>

    <div class="card" style="margin-top: 16px;">
        <form method="GET" action="{{ route('umkm.receipts.index') }}" class="filter-bar">
            <div class="field">
                <label for="umkm">UMKM Pemasok</label>
                <select id="umkm" name="umkm" class="select">
                    <option value="0">Semua UMKM</option>
                    @foreach ($mitra as $u)
                        <option value="{{ $u->id }}" @selected($umkmId === $u->id)>{{ $u->nama_umkm }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status Bayar</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\UmkmGoodsReceipt::daftarStatus() as $kode => $label)
                        <option value="{{ $kode }}" @selected($status === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="dari">Dari Tanggal</label>
                <input type="date" id="dari" name="dari" value="{{ $dari }}" class="input">
            </div>
            <div class="field">
                <label for="sampai">Sampai Tanggal</label>
                <input type="date" id="sampai" name="sampai" value="{{ $sampai }}" class="input">
            </div>
            <div class="field field--search">
                <label for="q">Cari</label>
                <div class="search-input"><x-icon name="search" /><input type="text" id="q" name="q" value="{{ $q }}" class="input" placeholder="Nomor BM atau nama UMKM"></div>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        @if ($receipts->isEmpty())
            <div class="table-empty"><strong>Belum ada barang masuk</strong>Catat barang masuk dari UMKM agar stok dan utang pemasok tercatat.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Nomor</th><th>Tanggal</th><th>UMKM Pemasok</th><th class="num">Item</th><th class="num">Total</th><th class="num">Dibayar</th><th class="num">Sisa</th><th>Status</th><th style="text-align:right;">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @php
                            $badgeStatus = ['lunas' => 'lunas', 'sebagian' => 'menunggu', 'belum_bayar' => 'dibatalkan'];
                        @endphp
                        @foreach ($receipts as $r)
                            @php $statusBayar = $r->status(); @endphp
                            <tr>
                                <td><a href="{{ route('umkm.receipts.show', $r) }}" class="table__name">{{ $r->nomor }}</a></td>
                                <td class="nowrap">{{ tanggal_indo($r->tanggal) }}</td>
                                <td>{{ $r->umkm?->nama_umkm ?? '-' }}<span class="table__sub">{{ $r->umkm?->nama_pemilik }}</span></td>
                                <td class="num">{{ angka($r->items_count ?? $r->items->count()) }}</td>
                                <td class="num">{{ rupiah($r->total) }}</td>
                                <td class="num">{{ rupiah($r->paidTotal()) }}</td>
                                <td class="num"><strong>{{ rupiah($r->sisa()) }}</strong></td>
                                <td><span class="badge badge--{{ $badgeStatus[$statusBayar] ?? 'menunggu' }}">{{ $r->statusLabel() }}</span></td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('umkm.receipts.show', $r) }}" class="btn btn--ghost btn--sm"><x-icon name="eye" /> Detail</a>
                                        <a href="{{ route('umkm.receipts.tanda_terima', $r) }}" class="btn btn--ghost btn--sm" target="_blank" rel="noopener"><x-icon name="printer" /> Tanda Terima</a>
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
