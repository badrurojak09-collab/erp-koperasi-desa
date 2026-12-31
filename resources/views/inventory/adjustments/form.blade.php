@extends('layouts.app')

@section('title', 'Koreksi Stok')
@section('crumb', 'Inventaris Kantor / Koreksi Stok / Baru')

@section('content')
    <div class="page-head">
        <div>
            <h1>Koreksi Stok (Stock Opname)</h1>
            <p class="page-head__sub">Masukkan stok hasil hitung fisik. Selisih dihitung otomatis: stok fisik dikurangi stok sistem.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('inventory.adjustments.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ route('inventory.adjustments.store') }}" novalidate>
        @csrf
        <div class="card">
            <div class="section-title"><span class="num">1</span><h2>Data Koreksi Stok</h2></div>
            <div class="form-grid">
                <div class="field">
                    <label for="tanggal">Tanggal Koreksi</label>
                    <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="input @error('tanggal') is-invalid @enderror" required>
                    @error('tanggal') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="item_id">Barang</label>
                    <select id="item_id" name="item_id" class="select @error('item_id') is-invalid @enderror" required>
                        <option value="">Pilih barang</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}" @selected((string) old('item_id', $itemTerpilih) === (string) $item->id)>{{ $item->kode }} — {{ $item->nama }} (stok sistem {{ jumlah($item->stok) }} {{ $item->satuan }})</option>
                        @endforeach
                    </select>
                    <span class="hint">Stok sistem yang tertulis di pilihan adalah stok saat ini.</span>
                    @error('item_id') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="stok_fisik">Stok Hasil Hitung Fisik</label>
                    <input type="number" id="stok_fisik" name="stok_fisik" value="{{ old('stok_fisik') }}" class="input @error('stok_fisik') is-invalid @enderror" min="0" step="0.01" required>
                    <span class="hint">Tidak boleh negatif. Stok sistem akan disesuaikan menjadi angka ini.</span>
                    @error('stok_fisik') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field field--full">
                    <label for="alasan">Alasan Koreksi</label>
                    <textarea id="alasan" name="alasan" class="input @error('alasan') is-invalid @enderror" rows="3" maxlength="1000" required placeholder="Contoh: Barang rusak, hilang saat pemakaian, atau salah catat sebelumnya">{{ old('alasan') }}</textarea>
                    @error('alasan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Koreksi Stok</button>
                <a href="{{ route('inventory.adjustments.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </div>
    </form>
@endsection
