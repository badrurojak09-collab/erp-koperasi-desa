@extends('layouts.app')

@section('title', $produk->exists ? 'Ubah Produk' : 'Tambah Produk')
@section('crumb', 'Unit Usaha / Produk / ' . ($produk->exists ? 'Ubah' : 'Tambah'))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $produk->exists ? 'Ubah Produk '.$produk->nama : 'Tambah Produk' }}</h1>
            <p class="page-head__sub">Harga jual dipakai saat penjualan. Stok berubah otomatis dari penjualan, pembelian, dan penyesuaian.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('business.products.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Produk</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="card">
        <form method="POST" action="{{ $produk->exists ? route('business.products.update', $produk) : route('business.products.store') }}" novalidate>
            @csrf
            @if ($produk->exists) @method('PUT') @endif
            <div class="form-grid">
                <div class="field">
                    <label for="business_unit_id">Unit Usaha</label>
                    <select id="business_unit_id" name="business_unit_id" class="select" required>
                        @foreach ($unit as $u)
                            <option value="{{ $u->id }}" @selected((int) old('business_unit_id', $produk->business_unit_id) === $u->id)>{{ $u->kode }} — {{ $u->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="kode">Kode Produk</label>
                    <input type="text" id="kode" name="kode" value="{{ old('kode', $produk->kode) }}" class="input" maxlength="30" required>
                </div>
                <div class="field">
                    <label for="nama">Nama Produk</label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama', $produk->nama) }}" class="input" maxlength="150" required>
                </div>
                <div class="field">
                    <label for="satuan">Satuan</label>
                    <input type="text" id="satuan" name="satuan" value="{{ old('satuan', $produk->satuan) }}" class="input" maxlength="20" placeholder="pcs / kg / liter" required>
                </div>
                <div class="field">
                    <label for="harga_beli">Harga Beli</label>
                    <input type="number" id="harga_beli" name="harga_beli" value="{{ old('harga_beli', (float) $produk->harga_beli) }}" min="0" step="100" class="input" required>
                </div>
                <div class="field">
                    <label for="harga_modal">Harga Modal / HPP <span class="opsional">(kosongkan = harga beli)</span></label>
                    <input type="number" id="harga_modal" name="harga_modal" value="{{ old('harga_modal', (float) ($produk->harga_modal ?: $produk->harga_beli)) }}" min="0" step="100" class="input">
                    <span class="hint">Dipakai menghitung HPP saat penjualan. Pembelian berikutnya menghitung rata-rata tertimbang otomatis.</span>
                </div>
                <div class="field">
                    <label for="harga_jual">Harga Jual</label>
                    <input type="number" id="harga_jual" name="harga_jual" value="{{ old('harga_jual', (float) $produk->harga_jual) }}" min="0" step="100" class="input" required>
                </div>
                <div class="field">
                    <label for="stok">Stok</label>
                    <input type="number" id="stok" name="stok" value="{{ old('stok', (float) $produk->stok) }}" min="0" step="0.01" class="input" required>
                </div>
                <div class="field">
                    <label for="stok_minimum">Stok Minimum</label>
                    <input type="number" id="stok_minimum" name="stok_minimum" value="{{ old('stok_minimum', (float) $produk->stok_minimum) }}" min="0" step="1" class="input">
                </div>
                <div class="field">
                    <label class="checkbox"><input type="checkbox" name="aktif" value="1" @checked(old('aktif', $produk->exists ? $produk->aktif : true))> Produk aktif dijual</label>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Produk</button>
                <a href="{{ route('business.products.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>
    </div>
@endsection
