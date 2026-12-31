@extends('layouts.app')

@section('title', 'Penjualan Unit Usaha')
@section('crumb', 'Unit Usaha / Penjualan')

@section('content')
    <div class="page-head">
        <div>
            <h1>Penjualan Unit Usaha</h1>
            <p class="page-head__sub">Transaksi penjualan kasir. Total sah sesuai filter: <strong>{{ rupiah($totalSah) }}</strong>.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('business.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Unit Usaha</a>
            @can('business.manage')
                <a href="{{ route('business.sales.create') }}" class="btn btn--primary"><x-icon name="plus" /> Penjualan Baru</a>
            @endcan
        </div>
    </div>

    <div class="summary-row summary-row--3">
        <div class="summary-box">
            <div class="summary-box__label">Total Penjualan Sah (filter)</div>
            <div class="summary-box__value">{{ rupiah($totalSah) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Total HPP</div>
            <div class="summary-box__value">{{ rupiah($totalHpp) }}</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Laba Kotor</div>
            <div class="summary-box__value">{{ rupiah($labaKotor) }}</div>
        </div>
    </div>

    <div class="card" style="margin-top: 16px;">
        <form method="GET" action="{{ route('business.sales.index') }}" class="filter-bar">
            <div class="field">
                <label for="unit">Unit Usaha</label>
                <select id="unit" name="unit" class="select">
                    <option value="0">Semua unit</option>
                    @foreach ($unit as $u)
                        <option value="{{ $u->id }}" @selected($unitId === $u->id)>{{ $u->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua</option>
                    <option value="sah" @selected($status === 'sah')>Sah</option>
                    <option value="void" @selected($status === 'void')>Void</option>
                </select>
            </div>
            <div class="field">
                <label for="dari">Dari</label>
                <input type="date" id="dari" name="dari" value="{{ $dari }}" class="input">
            </div>
            <div class="field">
                <label for="sampai">Sampai</label>
                <input type="date" id="sampai" name="sampai" value="{{ $sampai }}" class="input">
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        @if ($penjualan->isEmpty())
            <div class="table-empty"><strong>Belum ada penjualan</strong>Transaksi penjualan kasir akan tampil di sini.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Nomor</th><th>Tanggal</th><th>Unit</th><th>Pembeli</th><th class="num">Total</th><th class="num">HPP</th><th class="num">Laba Kotor</th><th>Status</th><th style="text-align:right;">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($penjualan as $s)
                            <tr>
                                <td><a href="{{ route('business.sales.show', $s) }}" class="table__name">{{ $s->nomor }}</a></td>
                                <td class="nowrap">{{ tanggal_indo($s->tanggal) }}</td>
                                <td>{{ $s->unit?->nama ?? '-' }}</td>
                                <td>{{ $s->nama_pembeli ?: 'Umum' }}</td>
                                <td class="num">{{ rupiah($s->total) }}</td>
                                <td class="num">{{ rupiah($s->total_hpp) }}</td>
                                <td class="num">{{ rupiah($s->labaKotor()) }}</td>
                                <td><span class="badge badge--{{ $s->status === 'sah' ? 'sah' : 'dibatalkan' }}">{{ $s->status === 'sah' ? 'Sah' : 'Void' }}</span></td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('business.sales.show', $s) }}" class="btn btn--ghost btn--sm"><x-icon name="eye" /> Detail</a>
                                        <a href="{{ route('business.sales.struk', $s) }}" class="btn btn--ghost btn--sm" target="_blank" rel="noopener"><x-icon name="printer" /> Struk</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $penjualan->links('partials.pagination') }}
        @endif
    </div>
@endsection
