@extends('layouts.app')

@section('title', 'Pengeluaran Barang Langsung')
@section('crumb', 'Inventaris Kantor / Pengeluaran Langsung')

@section('content')
    <div class="page-head">
        <div>
            <h1>Pengeluaran Barang Langsung</h1>
            <p class="page-head__sub">Pengeluaran tanpa permintaan untuk keperluan mendesak. Stok berkurang dan tercatat di riwayat mutasi.</p>
        </div>
        <div class="page-head__actions">
            @can('inventory.manage')
                <a href="{{ route('inventory.issues.create') }}" class="btn btn--primary"><x-icon name="plus" /> Catat Pengeluaran</a>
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
        <form method="GET" action="{{ route('inventory.issues.index') }}" class="filter-bar">
            <div class="field field--search">
                <label for="q">Cari</label>
                <div class="search-input">
                    <x-icon name="search" />
                    <input type="text" id="q" name="q" value="{{ $filter['q'] }}" class="input" placeholder="Nomor, penerima, barang, atau keperluan">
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

        @if ($issues->isEmpty())
            <div class="table-empty"><strong>Belum ada pengeluaran langsung</strong>Tidak ada pengeluaran barang sesuai filter.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nomor</th>
                            <th>Tanggal</th>
                            <th>Barang</th>
                            <th class="num">Jumlah</th>
                            <th>Penerima</th>
                            <th>Keperluan</th>
                            <th>Dicatat Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($issues as $i)
                            <tr>
                                <td><span class="table__name">{{ $i->nomor }}</span></td>
                                <td class="nowrap">{{ tanggal_indo($i->tanggal) }}</td>
                                <td><a href="{{ route('inventory.items.show', $i->item) }}" class="table__name">{{ $i->item?->kode }} — {{ $i->item?->nama }}</a></td>
                                <td class="num"><strong>&minus;{{ jumlah($i->jumlah) }}</strong> {{ $i->item?->satuan }}</td>
                                <td>{{ $i->penerima }}</td>
                                <td>{{ $i->keperluan }}</td>
                                <td>{{ $i->creator?->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $issues->links('partials.pagination') }}
        @endif
    </div>
@endsection
