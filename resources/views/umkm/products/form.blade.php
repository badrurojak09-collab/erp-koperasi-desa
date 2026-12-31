@extends('layouts.app')

@section('title', 'Harga & Stok ' . $produk->nama)
@section('crumb', 'UMKM / Barang UMKM / ' . $produk->nama)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $produk->nama }}</h1>
            <p class="page-head__sub">{{ $produk->kategori ?: 'Tanpa kategori' }} &middot; per {{ $produk->satuan }} &middot; pemasok {{ $produk->umkm?->nama_umkm ?? '-' }}</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('umkm.products.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Barang UMKM</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Stok Saat Ini</div>
            <div class="summary-box__value">{{ angka($produk->stok, 2) }}</div>
            <div class="summary-box__note">{{ $produk->satuan }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Harga Modal Terakhir</div>
            <div class="summary-box__value">{{ rupiah($produk->harga_modal_terakhir) }}</div>
            <div class="summary-box__note">Harga beli pada barang masuk terbaru</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Harga Modal Rata-rata</div>
            <div class="summary-box__value">{{ rupiah($produk->harga_modal_rata) }}</div>
            <div class="summary-box__note">Rata-rata tertimbang stok</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Margin</div>
            <div class="summary-box__value">{{ rupiah($produk->margin()) }}</div>
            <div class="summary-box__note">{{ angka($produk->marginPersen(), 2) }}% dari modal rata-rata</div>
        </div>
    </div>

    <div class="grid grid--2" style="align-items: start; margin-top: 16px;">
        <div class="card">
            <div class="card__head"><div><h2>Ubah Harga Jual</h2><p>Harga jual dipakai untuk menghitung margin barang ini.</p></div></div>
            <form method="POST" action="{{ route('umkm.products.update', $produk) }}" novalidate>
                @csrf
                @method('PUT')
                <div class="form-grid">
                    <div class="field">
                        <label for="harga_jual">Harga Jual Satuan (Rp)</label>
                        <input type="number" id="harga_jual" name="harga_jual" value="{{ old('harga_jual', (float) $produk->harga_jual) }}" min="1" step="100" class="input" required>
                        <span class="hint">Harga jual wajib lebih dari Rp 0.</span>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Harga Jual</button>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card__head"><div><h2>Stok Opname</h2><p>Isi jumlah stok fisik hasil hitung gudang. Stok sistem akan disesuaikan dan selisihnya dicatat.</p></div></div>
            <form method="POST" action="{{ route('umkm.products.opname', $produk) }}" novalidate>
                @csrf
                <div class="form-grid">
                    <div class="field">
                        <label for="tanggal">Tanggal Opname</label>
                        <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="input" required>
                    </div>
                    <div class="field">
                        <label for="stok_fisik">Stok Fisik ({{ $produk->satuan }})</label>
                        <input type="number" id="stok_fisik" name="stok_fisik" value="{{ old('stok_fisik', (float) $produk->stok) }}" min="0" step="0.01" class="input" required>
                        <span class="hint">Stok sistem saat ini {{ angka($produk->stok, 2) }} {{ $produk->satuan }}.</span>
                    </div>
                    <div class="field field--full">
                        <label for="catatan">Catatan <span class="opsional label">(opsional)</span></label>
                        <input type="text" id="catatan" name="catatan" value="{{ old('catatan') }}" class="input" maxlength="255" placeholder="Contoh: barang rusak, selisih hitung">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Stok Opname</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card" style="margin-top: 16px;">
        <div class="card__head"><div><h2>Jual lewat Unit Usaha</h2><p>Salin barang ini menjadi produk Unit Usaha agar bisa dijual lewat kasir. Stok dan harga modal produk salinan mengikuti data UMKM (satu arah).</p></div></div>
        @if ($produk->produkUnitUsaha)
            <div class="info-box">
                Barang ini sudah menjadi produk Unit Usaha <strong>{{ $produk->produkUnitUsaha->kode }}</strong> di {{ $produk->produkUnitUsaha->unit?->nama ?? '-' }}.
                Stok produk Unit Usaha saat ini {{ angka($produk->produkUnitUsaha->stok, 2) }} {{ $produk->satuan }} dan ikut berubah otomatis dari penjualan serta barang masuk UMKM.
            </div>
        @else
            @can('business.manage')
                <form method="POST" action="{{ route('umkm.products.to_business', $produk) }}" novalidate>
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="business_unit_id">Unit Usaha Tujuan</label>
                            <select id="business_unit_id" name="business_unit_id" class="select" required>
                                @foreach ($unit as $u)
                                    <option value="{{ $u->id }}">{{ $u->kode }} — {{ $u->nama }}</option>
                                @endforeach
                            </select>
                            <span class="hint">Nama, satuan, harga modal rata-rata ({{ rupiah($produk->harga_modal_rata) }}), harga jual ({{ rupiah($produk->harga_jual) }}), dan stok ({{ angka($produk->stok, 2) }}) akan disalin.</span>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary"><x-icon name="cart" /> Jadikan Produk Unit Usaha</button>
                    </div>
                </form>
            @else
                <div class="info-box">Hanya bendahara, kasir, pengurus, atau super admin yang dapat menyalin barang ini menjadi produk Unit Usaha.</div>
            @endcan
        @endif
    </div>

    <div class="card" style="margin-top: 16px;">
        <div class="card__head"><div><h2>Riwayat Stok Opname</h2><p>Perubahan stok hasil hitung fisik.</p></div></div>
        @if ($produk->opnames->isEmpty())
            <div class="table-empty"><strong>Belum ada stok opname</strong>Catat stok fisik bila ada selisih antara stok sistem dan gudang.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Tanggal</th><th class="num">Stok Sebelum</th><th class="num">Stok Fisik</th><th class="num">Selisih</th><th>Catatan</th><th>Petugas</th></tr></thead>
                    <tbody>
                        @foreach ($produk->opnames as $o)
                            <tr>
                                <td class="nowrap">{{ tanggal_indo($o->tanggal) }}</td>
                                <td class="num">{{ angka($o->stok_sebelum, 2) }}</td>
                                <td class="num">{{ angka($o->stok_fisik, 2) }}</td>
                                <td class="num">{{ ($o->selisih > 0 ? '+' : '') . angka($o->selisih, 2) }}</td>
                                <td>{{ $o->catatan ?: '-' }}</td>
                                <td>{{ $o->creator?->name ?? 'Sistem' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
