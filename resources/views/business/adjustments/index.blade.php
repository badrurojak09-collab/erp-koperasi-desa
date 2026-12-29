@extends('layouts.app')

@section('title', 'Penyesuaian Stok')
@section('crumb', 'Unit Usaha / Penyesuaian Stok')

@section('content')
    <div class="page-head">
        <div>
            <h1>Penyesuaian Stok</h1>
            <p class="page-head__sub">Catat stok masuk atau keluar di luar penjualan dan pembelian, misalnya barang rusak, hilang, atau ditemukan.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('business.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Unit Usaha</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="grid grid--2" style="align-items: start;">
        <div class="card">
            <div class="card__head"><div><h2>Catat Penyesuaian</h2><p>Stok produk langsung disesuaikan.</p></div></div>
            @can('business.manage')
                <form method="POST" action="{{ route('business.adjustments.store') }}" novalidate>
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="jenis">Jenis</label>
                            <select id="jenis" name="jenis" class="select" required>
                                <option value="masuk" @selected(old('jenis') === 'masuk')>Stok Masuk</option>
                                <option value="keluar" @selected(old('jenis') === 'keluar')>Stok Keluar</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="tanggal">Tanggal</label>
                            <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="input" required>
                        </div>
                        <div class="field">
                            <label for="business_unit_id">Unit Usaha</label>
                            <select id="business_unit_id" name="business_unit_id" class="select" required>
                                @foreach ($unit as $u)
                                    <option value="{{ $u->id }}" @selected((int) old('business_unit_id') === $u->id)>{{ $u->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="product_id">Produk</label>
                            <select id="product_id" name="product_id" class="select" required>
                                @foreach ($produk as $p)
                                    <option value="{{ $p->id }}" @selected((int) old('product_id') === $p->id)>{{ $p->nama }} (stok {{ angka($p->stok, 2) }} {{ $p->satuan }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="qty">Jumlah</label>
                            <input type="number" id="qty" name="qty" value="{{ old('qty') }}" min="0.01" step="0.01" class="input" required>
                        </div>
                        <div class="field">
                            <label for="alasan">Alasan</label>
                            <input type="text" id="alasan" name="alasan" value="{{ old('alasan') }}" class="input" maxlength="255" placeholder="Barang rusak / hasil opname">
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Penyesuaian</button>
                    </div>
                </form>
            @endcan
        </div>

        <div class="card">
            <div class="card__head"><div><h2>Riwayat Penyesuaian</h2><p>{{ $penyesuaian->total() }} catatan.</p></div></div>
            @if ($penyesuaian->isEmpty())
                <div class="table-empty"><strong>Belum ada penyesuaian</strong>Riwayat penyesuaian stok tampil di sini.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Tanggal</th><th>Produk</th><th>Jenis</th><th class="num">Qty</th><th class="num">Stok</th><th>Alasan</th></tr></thead>
                        <tbody>
                            @foreach ($penyesuaian as $p)
                                <tr>
                                    <td class="nowrap">{{ tanggal_indo($p->tanggal) }}</td>
                                    <td>{{ $p->product?->nama ?? '-' }}<span class="table__sub">{{ $p->unit?->nama }}</span></td>
                                    <td><span class="badge badge--{{ $p->jenis === 'masuk' ? 'sah' : 'dibatalkan' }}">{{ ucfirst($p->jenis) }}</span></td>
                                    <td class="num">{{ angka($p->qty, 2) }}</td>
                                    <td class="num">{{ angka($p->stok_sebelum, 2) }} &rarr; {{ angka($p->stok_sesudah, 2) }}</td>
                                    <td>{{ $p->alasan ?: '-' }}<span class="table__sub">{{ $p->creator?->name }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $penyesuaian->links('partials.pagination') }}
            @endif
        </div>
    </div>
@endsection
