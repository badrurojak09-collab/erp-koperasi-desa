@extends('layouts.app')

@section('title', $mode === 'tambah' ? 'Tambah Barang Kantor' : 'Ubah Barang Kantor')
@section('crumb', 'Inventaris Kantor / Master Barang / '.($mode === 'tambah' ? 'Baru' : 'Ubah'))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $mode === 'tambah' ? 'Tambah Barang Kantor' : 'Ubah Barang Kantor' }}</h1>
            <p class="page-head__sub">Kode barang dibuat otomatis bila dikosongkan. Stok awal hanya diisi saat barang baru.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('inventory.items.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ $mode === 'tambah' ? route('inventory.items.store') : route('inventory.items.update', $item) }}" novalidate>
        @csrf
        @if ($mode === 'ubah')
            @method('PUT')
        @endif
        <div class="card">
            <div class="section-title"><span class="num">1</span><h2>Data Barang</h2></div>
            <div class="form-grid">
                <div class="field">
                    <label for="kode">Kode Barang <span class="opsional">(otomatis bila kosong)</span></label>
                    <input type="text" id="kode" name="kode" value="{{ old('kode', $mode === 'ubah' ? $item->kode : '') }}" class="input @error('kode') is-invalid @enderror" maxlength="50" placeholder="{{ $kodeSaran }}">
                    <span class="hint">Contoh kode otomatis berikutnya: <strong>{{ $kodeSaran }}</strong>. Kode harus unik.</span>
                    @error('kode') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="nama">Nama Barang</label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama', $item->nama) }}" class="input @error('nama') is-invalid @enderror" maxlength="150" required placeholder="Contoh: Kertas HVS A4 70 gram">
                    @error('nama') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="kategori">Kategori</label>
                    <select id="kategori" name="kategori" class="select @error('kategori') is-invalid @enderror" required>
                        @foreach ($kategoriList as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('kategori', $item->kategori) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('kategori') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="satuan">Satuan</label>
                    <input type="text" id="satuan" name="satuan" value="{{ old('satuan', $item->satuan) }}" class="input @error('satuan') is-invalid @enderror" maxlength="40" required placeholder="Contoh: rim, buah, kotak">
                    @error('satuan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="stok_minimum">Stok Minimum</label>
                    <input type="number" id="stok_minimum" name="stok_minimum" value="{{ old('stok_minimum', $item->stok_minimum ?? 0) }}" class="input @error('stok_minimum') is-invalid @enderror" min="0" step="0.01" required>
                    <span class="hint">Tanda stok menipis muncul bila stok kurang dari angka ini.</span>
                    @error('stok_minimum') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                @if ($mode === 'tambah')
                    <div class="field">
                        <label for="stok">Stok Saat Ini</label>
                        <input type="number" id="stok" name="stok" value="{{ old('stok', $item->stok ?? 0) }}" class="input @error('stok') is-invalid @enderror" min="0" step="0.01">
                        <span class="hint">Boleh 0. Stok bertambah lewat menu Penerimaan Barang.</span>
                        @error('stok') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                @else
                    <div class="field">
                        <label>Stok Saat Ini</label>
                        <div class="summary-box" style="margin: 0;">
                            <div class="summary-box__value">{{ jumlah($item->stok) }} {{ $item->satuan }}</div>
                        </div>
                        <span class="hint">Ubah stok lewat Penerimaan, Pengeluaran, atau Koreksi Stok agar tercatat di riwayat.</span>
                    </div>
                @endif
                <div class="field">
                    <label for="lokasi">Lokasi Penyimpanan <span class="opsional">(opsional)</span></label>
                    <input type="text" id="lokasi" name="lokasi" value="{{ old('lokasi', $item->lokasi) }}" class="input @error('lokasi') is-invalid @enderror" maxlength="150" placeholder="Contoh: Lemari ATK ruang kantor">
                    @error('lokasi') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label>Status Barang</label>
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $item->is_active ?? true))>
                    <label for="is_active" style="display:inline; margin-left:6px;">Barang aktif dipakai transaksi</label>
                </div>
                <div class="field field--full">
                    <label for="keterangan">Keterangan <span class="opsional">(opsional)</span></label>
                    <textarea id="keterangan" name="keterangan" class="input @error('keterangan') is-invalid @enderror" rows="3" maxlength="2000">{{ old('keterangan', $item->keterangan) }}</textarea>
                    @error('keterangan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Barang</button>
                <a href="{{ route('inventory.items.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </div>
    </form>
@endsection
