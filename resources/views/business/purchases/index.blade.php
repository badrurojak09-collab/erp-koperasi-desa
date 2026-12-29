@extends('layouts.app')

@section('title', 'Pembelian Unit Usaha')
@section('crumb', 'Unit Usaha / Pembelian')

@section('content')
    <div class="page-head">
        <div>
            <h1>Pembelian Barang Unit Usaha</h1>
            <p class="page-head__sub">Total pembelian sah: <strong>{{ rupiah($total) }}</strong>. Pembelian menambah stok dan membuat jurnal Persediaan (debit) vs Kas (kredit).</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('business.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Unit Usaha</a>
            @can('business.manage')
                <a href="{{ route('business.purchases.create') }}" class="btn btn--primary"><x-icon name="plus" /> Pembelian Baru</a>
            @endcan
        </div>
    </div>

    <div class="card">
        @if ($pembelian->isEmpty())
            <div class="table-empty"><strong>Belum ada pembelian</strong>Catat pembelian barang untuk menambah stok unit usaha.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Nomor</th><th>Tanggal</th><th>Unit</th><th>Supplier</th><th class="num">Item</th><th class="num">Total</th><th>Status</th></tr></thead>
                    <tbody>
                        @foreach ($pembelian as $p)
                            <tr>
                                <td><strong>{{ $p->nomor }}</strong></td>
                                <td class="nowrap">{{ tanggal_indo($p->tanggal) }}</td>
                                <td>{{ $p->unit?->nama ?? '-' }}</td>
                                <td>{{ $p->supplier ?: '-' }}</td>
                                <td class="num">{{ angka($p->items_count) }}</td>
                                <td class="num">{{ rupiah($p->total) }}</td>
                                <td><span class="badge badge--sah">{{ ucfirst($p->status) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $pembelian->links('partials.pagination') }}
        @endif
    </div>
@endsection
