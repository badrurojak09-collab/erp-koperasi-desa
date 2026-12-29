@extends('layouts.app')

@section('title', $unit->exists ? 'Ubah Unit Usaha' : 'Tambah Unit Usaha')
@section('crumb', 'Unit Usaha / ' . ($unit->exists ? 'Ubah' : 'Tambah'))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $unit->exists ? 'Ubah Unit Usaha' : 'Tambah Unit Usaha' }}</h1>
            <p class="page-head__sub">Unit usaha adalah toko atau layanan yang dikelola koperasi.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('business.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="card">
        <form method="POST" action="{{ $unit->exists ? route('business.update', $unit) : route('business.store') }}" novalidate>
            @csrf
            @if ($unit->exists) @method('PUT') @endif
            <div class="form-grid">
                <div class="field">
                    <label for="kode">Kode Unit</label>
                    <input type="text" id="kode" name="kode" value="{{ old('kode', $unit->kode) }}" class="input" maxlength="20" placeholder="Contoh: UU-01" required>
                </div>
                <div class="field">
                    <label for="nama">Nama Unit</label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama', $unit->nama) }}" class="input" maxlength="120" required>
                </div>
                <div class="field">
                    <label for="jenis">Jenis</label>
                    <select id="jenis" name="jenis" class="select">
                        @foreach (['toko' => 'Toko', 'sembako' => 'Sembako', 'jasa' => 'Jasa', 'lainnya' => 'Lainnya'] as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('jenis', $unit->jenis) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="lokasi">Lokasi</label>
                    <input type="text" id="lokasi" name="lokasi" value="{{ old('lokasi', $unit->lokasi) }}" class="input" maxlength="150">
                </div>
                <div class="field">
                    <label for="penanggung_jawab">Penanggung Jawab</label>
                    <input type="text" id="penanggung_jawab" name="penanggung_jawab" value="{{ old('penanggung_jawab', $unit->penanggung_jawab) }}" class="input" maxlength="120">
                </div>
                <div class="field field--full">
                    <label for="keterangan">Keterangan</label>
                    <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan', $unit->keterangan) }}" class="input" maxlength="255">
                </div>
                <div class="field">
                    <label class="checkbox"><input type="checkbox" name="aktif" value="1" @checked(old('aktif', $unit->exists ? $unit->aktif : true))> Unit usaha aktif</label>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan</button>
                <a href="{{ route('business.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>
    </div>
@endsection
