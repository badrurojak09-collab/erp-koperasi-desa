@extends('layouts.app')

@section('title', 'Pembayaran Pemasok UMKM')
@section('crumb', 'UMKM / Pembayaran')

@section('content')
    <div class="page-head">
        <div>
            <h1>Pembayaran ke Pemasok UMKM</h1>
            <p class="page-head__sub">Sisa utang per UMKM dan per transaksi barang masuk dihitung otomatis. Pembayaran sebagian atau penuh dicatat dari halaman detail barang masuk.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('umkm.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Daftar UMKM</a>
            <a href="{{ route('umkm.receipts.index') }}" class="btn btn--ghost"><x-icon name="download" /> Barang Masuk</a>
            @can('umkm.report')
                <a href="{{ route('umkm.report') }}" class="btn btn--ghost"><x-icon name="reports" /> Laporan UMKM</a>
            @endcan
        </div>
    </div>

    <div class="summary-row summary-row--3">
        <div class="summary-box summary-box--danger">
            <div class="summary-box__label">Total Utang ke UMKM</div>
            <div class="summary-box__value">{{ rupiah($totalUtang) }}</div>
            <div class="summary-box__note">Sisa seluruh transaksi yang belum lunas</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Total Pembayaran (filter)</div>
            <div class="summary-box__value">{{ rupiah($totalDibayar) }}</div>
            <div class="summary-box__note">{{ angka($pembayaran->count()) }} kwitansi</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Transaksi Masih Bersisa</div>
            <div class="summary-box__value">{{ angka($receipts->count()) }}</div>
            <div class="summary-box__note">Barang masuk yang belum lunas</div>
        </div>
    </div>

    <div class="card" style="margin-top: 16px;">
        <form method="GET" action="{{ route('umkm.payments.index') }}" class="filter-bar">
            <div class="field">
                <label for="umkm">UMKM Pemasok</label>
                <select id="umkm" name="umkm" class="select">
                    <option value="0">Semua UMKM</option>
                    @foreach ($semuaMitra as $u)
                        <option value="{{ $u->id }}" @selected($umkmId === $u->id)>{{ $u->nama_umkm }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="dari">Pembayaran Dari Tanggal</label>
                <input type="date" id="dari" name="dari" value="{{ $dari }}" class="input">
            </div>
            <div class="field">
                <label for="sampai">Sampai Tanggal</label>
                <input type="date" id="sampai" name="sampai" value="{{ $sampai }}" class="input">
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>
    </div>

    <div class="card" style="margin-top: 16px;">
        <div class="card__head"><div><h2>Sisa Utang per UMKM</h2><p>Akumulasi seluruh transaksi barang masuk dari setiap UMKM.</p></div></div>
        @if ($mitra->isEmpty())
            <div class="table-empty"><strong>Belum ada data UMKM</strong>Data utang tampil setelah UMKM dan barang masuk dicatat.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>UMKM</th><th>Pemilik</th><th>Kontak</th><th class="num">Transaksi</th><th class="num">Total Belanja</th><th class="num">Sudah Dibayar</th><th class="num">Sisa Utang</th></tr></thead>
                    <tbody>
                        @foreach ($mitra as $u)
                            @php
                                $belanja = $u->totalBelanja();
                                $utang = $u->totalUtang();
                            @endphp
                            <tr>
                                <td><a href="{{ route('umkm.receipts.index', ['umkm' => $u->id]) }}" class="table__name">{{ $u->nama_umkm }}</a></td>
                                <td>{{ $u->nama_pemilik }}</td>
                                <td>{{ $u->no_hp ?: '-' }}</td>
                                <td class="num">{{ angka($u->receipts->count()) }}</td>
                                <td class="num">{{ rupiah($belanja) }}</td>
                                <td class="num">{{ rupiah($belanja - $utang) }}</td>
                                <td class="num"><strong>{{ rupiah($utang) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="4">Jumlah</th>
                            <th class="num">{{ rupiah($mitra->sum(fn ($u) => $u->totalBelanja())) }}</th>
                            <th class="num">{{ rupiah($mitra->sum(fn ($u) => $u->totalBelanja() - $u->totalUtang())) }}</th>
                            <th class="num">{{ rupiah($totalUtang) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>

    <div class="card" style="margin-top: 16px;">
        <div class="card__head"><div><h2>Sisa Utang per Transaksi Barang Masuk</h2><p>Transaksi yang belum lunas. Klik nomor untuk membuka detail dan mencatat pembayaran.</p></div></div>
        @if ($receipts->isEmpty())
            <div class="table-empty"><strong>Tidak ada utang transaksi</strong>Semua transaksi barang masuk pada filter ini sudah lunas.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Nomor Barang Masuk</th><th>Tanggal</th><th>UMKM</th><th class="num">Total</th><th class="num">Dibayar</th><th class="num">Sisa</th><th>Status</th></tr></thead>
                    <tbody>
                        @php $badgeStatus = ['lunas' => 'lunas', 'sebagian' => 'menunggu', 'belum_bayar' => 'dibatalkan']; @endphp
                        @foreach ($receipts as $r)
                            @php $statusBayar = $r->status(); @endphp
                            <tr>
                                <td><a href="{{ route('umkm.receipts.show', $r) }}" class="table__name">{{ $r->nomor }}</a></td>
                                <td class="nowrap">{{ tanggal_indo($r->tanggal) }}</td>
                                <td>{{ $r->umkm?->nama_umkm ?? '-' }}</td>
                                <td class="num">{{ rupiah($r->total) }}</td>
                                <td class="num">{{ rupiah($r->paidTotal()) }}</td>
                                <td class="num"><strong>{{ rupiah($r->sisa()) }}</strong></td>
                                <td><span class="badge badge--{{ $badgeStatus[$statusBayar] ?? 'menunggu' }}">{{ $r->statusLabel() }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr><th colspan="3">Jumlah</th><th class="num">{{ rupiah($receipts->sum('total')) }}</th><th class="num">{{ rupiah($receipts->sum(fn ($r) => $r->paidTotal())) }}</th><th class="num">{{ rupiah($receipts->sum(fn ($r) => $r->sisa())) }}</th><th></th></tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>

    <div class="card" style="margin-top: 16px;">
        <div class="card__head"><div><h2>Riwayat Pembayaran ke Pemasok UMKM</h2><p>Setiap pembayaran memiliki kwitansi bernomor otomatis KWT-{{ now()->year }}-000001.</p></div></div>
        @if ($pembayaran->isEmpty())
            <div class="table-empty"><strong>Belum ada pembayaran</strong>Pembayaran sebagian atau pelunasan ke pemasok UMKM akan tampil di sini.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Nomor Kwitansi</th><th>Tanggal</th><th>UMKM</th><th>Untuk Barang Masuk</th><th>Metode</th><th class="num">Jumlah</th><th>Petugas</th><th style="text-align:right;">Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($pembayaran as $p)
                            <tr>
                                <td><a href="{{ route('umkm.payments.kwitansi', $p) }}" class="table__name" target="_blank" rel="noopener">{{ $p->nomor_kwitansi }}</a></td>
                                <td class="nowrap">{{ tanggal_indo($p->tanggal) }}</td>
                                <td>{{ $p->umkm?->nama_umkm ?? '-' }}<span class="table__sub">{{ $p->umkm?->nama_pemilik }}</span></td>
                                <td>
                                    @if ($p->receipt)
                                        <a href="{{ route('umkm.receipts.show', $p->receipt) }}">{{ $p->receipt->nomor }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ $p->metodeLabel() }}</td>
                                <td class="num"><strong>{{ rupiah($p->jumlah) }}</strong></td>
                                <td>{{ $p->creator?->name ?? 'Sistem' }}</td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('umkm.payments.kwitansi', $p) }}" class="btn btn--ghost btn--sm" target="_blank" rel="noopener"><x-icon name="printer" /> Kwitansi</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><th colspan="5">Jumlah (filter)</th><th class="num">{{ rupiah($totalDibayar) }}</th><th colspan="2"></th></tr></tfoot>
                </table>
            </div>
        @endif
    </div>
@endsection
