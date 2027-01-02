@extends('layouts.app')

@section('title', 'Penjualan ' . $sale->nomor)
@section('crumb', 'Unit Usaha / Penjualan / ' . $sale->nomor)

@section('content')
    <div class="page-head">
        <div>
            <h1>Penjualan {{ $sale->nomor }}</h1>
            <p class="page-head__sub">{{ tanggal_indo($sale->tanggal) }} &middot; {{ $sale->unit?->nama ?? '-' }} &middot; Kasir: {{ $sale->creator?->name ?? '-' }}</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('business.sales.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Penjualan</a>
            <a href="{{ route('business.sales.struk', $sale) }}" class="btn btn--ghost" target="_blank" rel="noopener"><x-icon name="printer" /> Struk Thermal</a>
            <a href="{{ route('business.sales.nota', $sale) }}" class="btn btn--primary" target="_blank" rel="noopener"><x-icon name="file" /> Nota A4</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="grid grid--2" style="align-items: start;">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Rincian Belanja</h2>
                    <p>Status:
                        <span class="badge badge--{{ $sale->status === 'sah' ? 'sah' : 'dibatalkan' }}">{{ $sale->status === 'sah' ? 'Sah' : 'Void' }}</span>
                    </p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Produk</th><th class="num">Qty</th><th class="num">Harga</th><th class="num">Modal / HPP</th><th class="num">Subtotal</th><th class="num">Laba Kotor</th></tr></thead>
                    <tbody>
                        @foreach ($sale->items as $item)
                            <tr>
                                <td>{{ $item->nama_produk }}<span class="table__sub">{{ $item->satuan }}</span></td>
                                <td class="num">{{ angka($item->qty, 2) }}</td>
                                <td class="num">{{ rupiah($item->harga) }}</td>
                                <td class="num">{{ rupiah($item->harga_modal) }}</td>
                                <td class="num">{{ rupiah($item->subtotal) }}</td>
                                <td class="num">{{ rupiah($item->labaKotor()) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr><th colspan="4">Total</th><th class="num">{{ rupiah($sale->total) }}</th><th></th></tr>
                        <tr><th colspan="4">Total HPP</th><th colspan="2" class="num">{{ rupiah($sale->total_hpp) }}</th></tr>
                        <tr><th colspan="4">Laba Kotor</th><th colspan="2" class="num">{{ rupiah($sale->labaKotor()) }}</th></tr>
                        <tr><th colspan="4">Bayar</th><th colspan="2" class="num">{{ rupiah($sale->bayar) }}</th></tr>
                        <tr><th colspan="4">Kembalian</th><th colspan="2" class="num">{{ rupiah($sale->kembalian) }}</th></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Informasi &amp; Void</h2>
                    <p>Pembatalan penjualan hanya oleh bendahara. Stok dikembalikan dan jurnal penjualan serta jurnal HPP dibalik.</p>
                </div>
            </div>
            <dl class="dl">
                <div><dt>Pembeli</dt><dd>{{ $sale->nama_pembeli ?: 'Umum' }}</dd></div>
                <div><dt>Keterangan</dt><dd>{{ $sale->keterangan ?: '-' }}</dd></div>
                @if ($sale->isVoid())
                    <div><dt>Di-void oleh</dt><dd>{{ $sale->pembatal?->name ?? '-' }} ({{ tanggal_indo($sale->void_at) }})</dd></div>
                    <div><dt>Alasan void</dt><dd>{{ $sale->alasan_void }}</dd></div>
                @endif
            </dl>

            @can('business.void')
                @unless ($sale->isVoid())
                    <form method="POST" action="{{ route('business.sales.void', $sale) }}" style="margin-top: 12px;">
                        @csrf
                        <div class="field">
                            <label for="alasan">Alasan Void</label>
                            <textarea id="alasan" name="alasan" class="textarea" maxlength="255" placeholder="Contoh: Salah input jumlah barang" style="max-width: 200px; width: 100%;" required>{{ old('alasan') }}</textarea>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn--danger" data-confirm-button="Void penjualan {{ $sale->nomor }}? Stok akan dikembalikan.">
                                <x-icon name="trash" /> Void Penjualan
                            </button>
                        </div>
                    </form>
                @endunless
            @endcan
        </div>
    </div>
@endsection
