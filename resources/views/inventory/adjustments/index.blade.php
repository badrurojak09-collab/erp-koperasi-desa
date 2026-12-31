@extends('layouts.app')

@section('title', 'Koreksi Stok (Stock Opname)')
@section('crumb', 'Inventaris Kantor / Koreksi Stok')

@section('content')
    <div class="page-head">
        <div>
            <h1>Koreksi Stok (Stock Opname)</h1>
            <p class="page-head__sub">Catat hasil hitung fisik. Sistem menghitung selisih terhadap stok buku dan menyimpan alasan koreksi.</p>
        </div>
        <div class="page-head__actions">
            @can('inventory.manage')
                <a href="{{ route('inventory.adjustments.create') }}" class="btn btn--primary"><x-icon name="plus" /> Buat Koreksi Stok</a>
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
        <form method="GET" action="{{ route('inventory.adjustments.index') }}" class="filter-bar">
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

        @if ($adjustments->isEmpty())
            <div class="table-empty"><strong>Belum ada koreksi stok</strong>Koreksi stok akan tampil di sini setelah stock opname dicatat.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nomor</th>
                            <th>Tanggal</th>
                            <th>Barang</th>
                            <th class="num">Stok Sistem</th>
                            <th class="num">Stok Fisik</th>
                            <th class="num">Selisih</th>
                            <th>Alasan</th>
                            <th>Dicatat Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($adjustments as $a)
                            <tr>
                                <td><span class="table__name">{{ $a->nomor }}</span></td>
                                <td class="nowrap">{{ tanggal_indo($a->tanggal) }}</td>
                                <td><a href="{{ route('inventory.items.show', $a->item) }}" class="table__name">{{ $a->item?->kode }} — {{ $a->item?->nama }}</a></td>
                                <td class="num">{{ jumlah($a->stok_sistem) }}</td>
                                <td class="num">{{ jumlah($a->stok_fisik) }}</td>
                                <td class="num"><strong>{{ (float) $a->selisih > 0 ? '+' : '' }}{{ jumlah($a->selisih) }}</strong></td>
                                <td>{{ $a->alasan }}</td>
                                <td>{{ $a->creator?->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $adjustments->links('partials.pagination') }}
        @endif
    </div>
@endsection
