@extends('layouts.print')

@section('title', 'Nota Penjualan ' . $sale->nomor)
@section('kembali', route('business.sales.show', $sale))

@section('content')
    <div class="doc-title">
        <h1>NOTA PENJUALAN</h1>
        <div class="doc-title__no">Nomor: {{ $sale->nomor }} &middot; {{ tanggal_indo($sale->tanggal) }}</div>
    </div>

    @if ($sale->isVoid())
        <div class="catatan">Penjualan ini telah di-void / dibatalkan. Alasan: {{ $sale->alasan_void }}.</div>
    @endif

    <table class="table-info">
        <tr><td class="label">Unit Usaha</td><td class="value">{{ $sale->unit?->nama ?? '-' }}</td></tr>
        <tr><td class="label">Pembeli</td><td class="value">{{ $sale->nama_pembeli ?: 'Umum' }}</td></tr>
        <tr><td class="label">Kasir</td><td class="value">{{ $sale->creator?->name ?? '-' }}</td></tr>
    </table>

    <table class="table">
        <thead>
            <tr><th>No</th><th>Produk</th><th class="num">Qty</th><th class="num">Harga</th><th class="num">Subtotal</th></tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $item->nama_produk }} <span class="table__sub">{{ $item->satuan }}</span></td>
                    <td class="num">{{ angka($item->qty, 2) }}</td>
                    <td class="num">{{ rupiah($item->harga) }}</td>
                    <td class="num">{{ rupiah($item->subtotal) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr><th colspan="4">Total</th><th class="num">{{ rupiah($sale->total) }}</th></tr>
            <tr><th colspan="4">Bayar</th><th class="num">{{ rupiah($sale->bayar) }}</th></tr>
            <tr><th colspan="4">Kembalian</th><th class="num">{{ rupiah($sale->kembalian) }}</th></tr>
        </tfoot>
    </table>

    <div class="saldo-box">
        <span>Terbilang<br><strong>{{ terbilang((float) $sale->total) }} rupiah</strong></span>
        <span style="text-align: right;">Status<br><strong>{{ $sale->isVoid() ? 'VOID' : 'SAH' }}</strong></span>
    </div>

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">{{ \App\Support\Pengaturan::get('nama_desa') ? 'Desa '.\App\Support\Pengaturan::get('nama_desa') : \App\Support\Pengaturan::get('nama_koperasi') }}, {{ tanggal_indo($sale->tanggal) }}</div>
        <div class="ttd-grid">
            <div>
                <div class="ttd__jabatan">Pembeli</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $sale->nama_pembeli ?: '................' }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Kasir</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $sale->creator?->name ?? 'Kasir' }}</div>
            </div>
        </div>
    </div>
@endsection
