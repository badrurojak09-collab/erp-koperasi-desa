@extends('layouts.app')

@section('title', 'Catat Pengeluaran Barang')
@section('crumb', 'Inventaris Kantor / Pengeluaran Langsung / Baru')

@section('content')
    <div class="page-head">
        <div>
            <h1>Catat Pengeluaran Barang Langsung</h1>
            <p class="page-head__sub">Untuk keperluan mendesak tanpa permintaan. Stok berkurang dan tidak boleh minus.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('inventory.issues.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ route('inventory.issues.store') }}" novalidate>
        @csrf
        <div class="card">
            <div class="section-title"><span class="num">1</span><h2>Data Pengeluaran</h2></div>
            <div class="form-grid">
                <div class="field">
                    <label for="tanggal">Tanggal Pengeluaran</label>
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
                    <label for="jumlah">Jumlah Keluar</label>
                    <input type="number" id="jumlah" name="jumlah" value="{{ old('jumlah') }}" class="input @error('jumlah') is-invalid @enderror" min="0.01" step="0.01" required>
                    @error('jumlah') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="penerima">Nama Penerima</label>
                    <input type="text" id="penerima" name="penerima" value="{{ old('penerima') }}" class="input @error('penerima') is-invalid @enderror" maxlength="150" required>
                    @error('penerima') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field field--full">
                    <label for="keperluan">Keperluan</label>
                    <input type="text" id="keperluan" name="keperluan" value="{{ old('keperluan') }}" class="input @error('keperluan') is-invalid @enderror" maxlength="500" required placeholder="Contoh: Rapat mendadak dengan mitra">
                    @error('keperluan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field field--full">
                    <label for="keterangan">Keterangan <span class="opsional">(opsional)</span></label>
                    <textarea id="keterangan" name="keterangan" class="input @error('keterangan') is-invalid @enderror" rows="3" maxlength="2000">{{ old('keterangan') }}</textarea>
                    @error('keterangan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Pengeluaran</button>
                <a href="{{ route('inventory.issues.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </div>
    </form>
@endsection
