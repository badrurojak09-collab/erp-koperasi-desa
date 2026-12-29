@extends('layouts.app')

@section('title', 'Ubah Kategori Aset')
@section('crumb', 'Manajemen Aset / Kategori / Ubah')

@section('content')
    <div class="page-head">
        <div><h1>Ubah Kategori {{ $kategori->nama }}</h1><p class="page-head__sub">Perubahan metode tidak mengubah penyusutan yang sudah tercatat.</p></div>
        <div class="page-head__actions"><a href="{{ route('assets.categories.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kategori</a></div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="card">
        <form method="POST" action="{{ route('assets.categories.update', $kategori) }}" novalidate>
            @csrf @method('PUT')
            <div class="form-grid">
                <div class="field">
                    <label for="kode">Kode Kategori</label>
                    <input type="text" id="kode" name="kode" value="{{ old('kode', $kategori->kode) }}" class="input" maxlength="20" required>
                </div>
                <div class="field">
                    <label for="nama">Nama Kategori</label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama', $kategori->nama) }}" class="input" maxlength="120" required>
                </div>
                <div class="field">
                    <label for="umur_ekonomis">Umur Ekonomis (tahun)</label>
                    <input type="number" id="umur_ekonomis" name="umur_ekonomis" value="{{ old('umur_ekonomis', $kategori->umur_ekonomis) }}" min="1" max="50" class="input" required>
                </div>
                <div class="field">
                    <label for="metode">Metode Penyusutan</label>
                    <select id="metode" name="metode" class="select" required>
                        @foreach ($metode as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('metode', $kategori->metode) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field field--full">
                    <label for="keterangan">Keterangan</label>
                    <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan', $kategori->keterangan) }}" class="input" maxlength="255">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Perubahan</button>
                <a href="{{ route('assets.categories.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>
    </div>
@endsection
