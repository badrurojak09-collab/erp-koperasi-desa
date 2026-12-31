@extends('layouts.app')

@section('title', 'Penerimaan Barang Kantor')
@section('crumb', 'Inventaris Kantor / Penerimaan')

@section('content')
    <div class="page-head">
        <div>
            <h1>Penerimaan Barang Kantor</h1>
            <p class="page-head__sub">Catat barang masuk. Stok barang otomatis bertambah dan mutasi tercatat di riwayat.</p>
        </div>
        <div class="page-head__actions">
            @can('inventory.manage')
                <a href="{{ route('inventory.receipts.create') }}" class="btn btn--primary"><x-icon name="plus" /> Catat Penerimaan</a>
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
        <form method="GET" action="{{ route('inventory.receipts.index') }}" class="filter-bar">
            <div class="field field--search">
                <label for="q">Cari</label>
                <div class="search-input">
                    <x-icon name="search" />
                    <input type="text" id="q" name="q" value="{{ $filter['q'] }}" class="input" placeholder="Nomor, barang, pemasok, atau dokumen">
                </div>
            </div>
            <div class="field">
                <label for="item_id">Barang</label>
                <select id="item_id" name="item_id" class="select">
                    <option value="0">Semua barang</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" @selected((int) $filter['itemId'] === $item->id)>{{ $item->kode }} — {{ $item->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="dari">Dari Tanggal</label>
                <input type="date" id="dari" name="dari" value="{{ $filter['dari'] }}" class="input">
            </div>
            <div class="field">
                <label for="sampai">Sampai Tanggal</label>
                <input type="date" id="sampai" name="sampai" value="{{ $filter['sampai'] }}" class="input">
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        @if ($receipts->isEmpty())
            <div class="table-empty"><strong>Belum ada penerimaan</strong>Tidak ada penerimaan barang sesuai filter.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nomor</th>
                            <th>Tanggal</th>
                            <th>Barang</th>
                            <th class="num">Jumlah</th>
                            <th class="num">Harga Satuan</th>
                            <th>Pemasok / Sumber</th>
                            <th>No. Dokumen</th>
                            <th>Dicatat Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($receipts as $r)
                            <tr>
                                <td><span class="table__name">{{ $r->nomor }}</span></td>
                                <td class="nowrap">{{ tanggal_indo($r->tanggal) }}</td>
                                <td><a href="{{ route('inventory.items.show', $r->item) }}" class="table__name">{{ $r->item?->kode }} — {{ $r->item?->nama }}</a></td>
                                <td class="num"><strong>+{{ jumlah($r->jumlah) }}</strong> {{ $r->item?->satuan }}</td>
                                <td class="num">{{ $r->harga_satuan !== null ? rupiah($r->harga_satuan) : '-' }}</td>
                                <td>{{ $r->pemasok ?: '-' }}</td>
                                <td>{{ $r->nomor_dokumen ?: '-' }}</td>
                                <td>{{ $r->creator?->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $receipts->links('partials.pagination') }}
        @endif
    </div>
@endsection
