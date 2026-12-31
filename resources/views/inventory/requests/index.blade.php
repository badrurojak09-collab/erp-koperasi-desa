@extends('layouts.app')

@section('title', 'Permintaan Barang Kantor')
@section('crumb', 'Inventaris Kantor / Permintaan')

@section('content')
    <div class="page-head">
        <div>
            <h1>Permintaan Barang Kantor</h1>
            <p class="page-head__sub">Pengajuan barang dari unit atau bagian. Bendahara atau ketua menyetujui/menolak, lalu barang diserahkan dan stok berkurang.</p>
        </div>
        <div class="page-head__actions">
            @can('inventory.request')
                <a href="{{ route('inventory.requests.create') }}" class="btn btn--primary"><x-icon name="plus" /> Ajukan Permintaan</a>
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
        <form method="GET" action="{{ route('inventory.requests.index') }}" class="filter-bar">
            <div class="field field--search">
                <label for="q">Cari</label>
                <div class="search-input">
                    <x-icon name="search" />
                    <input type="text" id="q" name="q" value="{{ $filter['q'] }}" class="input" placeholder="Nomor, unit, barang, atau keperluan">
                </div>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua status</option>
                    @foreach ($statusList as $kode => $label)
                        <option value="{{ $kode }}" @selected($filter['status'] === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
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
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        @if ($requests->isEmpty())
            <div class="table-empty"><strong>Belum ada permintaan</strong>Tidak ada permintaan barang sesuai filter.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nomor</th>
                            <th>Tanggal</th>
                            <th>Unit / Bagian</th>
                            <th>Barang</th>
                            <th class="num">Jumlah</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($requests as $r)
                            <tr>
                                <td><a href="{{ route('inventory.requests.show', $r) }}" class="table__name">{{ $r->nomor }}</a><span class="table__sub">{{ $r->creator?->name }}</span></td>
                                <td class="nowrap">{{ tanggal_indo($r->tanggal) }}</td>
                                <td>{{ $r->unit }}</td>
                                <td><span class="table__name">{{ $r->item?->nama ?? '-' }}</span><span class="table__sub">{{ $r->keperluan }}</span></td>
                                <td class="num"><strong>{{ jumlah($r->jumlah) }}</strong> {{ $r->item?->satuan }}</td>
                                <td>
                                    <span class="badge badge--{{ $r->statusBadge() }}">{{ $r->statusLabel() }}</span>
                                    @if ($r->status === 'ditolak' && $r->alasan_penolakan)
                                        <span class="table__sub">{{ $r->alasan_penolakan }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('inventory.requests.show', $r) }}" class="btn btn--ghost btn--sm">Lihat</a>
                                        <a href="{{ route('inventory.requests.print', $r) }}" target="_blank" class="btn btn--ghost btn--sm"><x-icon name="printer" /></a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $requests->links('partials.pagination') }}
        @endif
    </div>
@endsection
