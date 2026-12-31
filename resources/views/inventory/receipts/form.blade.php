@extends('layouts.app')

@section('title', 'Catat Penerimaan Barang')
@section('crumb', 'Inventaris Kantor / Penerimaan / Baru')

@section('content')
    <div class="page-head">
        <div>
            <h1>Catat Penerimaan Barang</h1>
            <p class="page-head__sub">Nomor penerimaan dibuat otomatis. Stok barang bertambah sebesar jumlah yang diterima.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('inventory.receipts.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ route('inventory.receipts.store') }}" novalidate>
        @csrf
        <div class="card">
            <div class="section-title"><span class="num">1</span><h2>Data Penerimaan</h2></div>
            <div class="form-grid">
                <div class="field">
                    <label for="tanggal">Tanggal Penerimaan</label>
                    <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="input @error('tanggal') is-invalid @enderror" required>
                    @error('tanggal') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="item_id">Barang</label>
                    <select id="item_id" name="item_id" class="select @error('item_id') is-invalid @enderror" required>
                        <option value="">Pilih barang</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}" @selected((string) old('item_id', $itemTerpilih) === (string) $item->id)>{{ $item->kode }} — {{ $item->nama }} (stok {{ jumlah($item->stok) }} {{ $item->satuan }})</option>
                        @endforeach
                    </select>
                    @error('item_id') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="jumlah">Jumlah Diterima</label>
                    <input type="number" id="jumlah" name="jumlah" value="{{ old('jumlah') }}" class="input @error('jumlah') is-invalid @enderror" min="0.01" step="0.01" required>
                    @error('jumlah') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="harga_satuan">Harga Satuan <span class="opsional">(opsional)</span></label>
                    <div class="input-group">
                        <span class="input-group__addon">Rp</span>
                        <input type="number" id="harga_satuan" name="harga_satuan" value="{{ old('harga_satuan') }}" class="input @error('harga_satuan') is-invalid @enderror" min="0" step="1">
                    </div>
                    @error('harga_satuan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="pemasok">Pemasok / Sumber <span class="opsional">(opsional)</span></label>
                    <input type="text" id="pemasok" name="pemasok" value="{{ old('pemasok') }}" class="input @error('pemasok') is-invalid @enderror" maxlength="150" placeholder="Contoh: Toko ATK Sumber Rejeki / APBDes">
                    @error('pemasok') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="nomor_dokumen">Nomor Dokumen <span class="opsional">(opsional)</span></label>
                    <input type="text" id="nomor_dokumen" name="nomor_dokumen" value="{{ old('nomor_dokumen') }}" class="input @error('nomor_dokumen') is-invalid @enderror" maxlength="100" placeholder="Nomor nota atau surat jalan">
                    @error('nomor_dokumen') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field field--full">
                    <label for="keterangan">Keterangan <span class="opsional">(opsional)</span></label>
                    <textarea id="keterangan" name="keterangan" class="input @error('keterangan') is-invalid @enderror" rows="3" maxlength="2000">{{ old('keterangan') }}</textarea>
                    @error('keterangan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Penerimaan</button>
                <a href="{{ route('inventory.receipts.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </div>
    </form>
@endsection
