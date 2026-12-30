@extends('layouts.app')

@section('title', $umkm->exists ? 'Ubah UMKM' : 'Tambah UMKM')
@section('crumb', 'UMKM / ' . ($umkm->exists ? 'Ubah UMKM' : 'Tambah UMKM'))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $umkm->exists ? 'Ubah UMKM '.$umkm->nama_umkm : 'Tambah UMKM Binaan' }}</h1>
            <p class="page-head__sub">Data UMKM atau pemasok binaan koperasi. UMKM nonaktif tetap tersimpan riwayatnya, tetapi tidak dapat dipilih untuk barang masuk baru.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('umkm.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Daftar UMKM</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="card">
        <form method="POST" action="{{ $umkm->exists ? route('umkm.update', $umkm) : route('umkm.store') }}" novalidate>
            @csrf
            @if ($umkm->exists) @method('PUT') @endif
            <div class="form-grid">
                <div class="field">
                    <label for="nama_umkm">Nama UMKM</label>
                    <input type="text" id="nama_umkm" name="nama_umkm" value="{{ old('nama_umkm', $umkm->nama_umkm) }}" class="input" maxlength="150" placeholder="Contoh: Kripik Bu Siti" required>
                </div>
                <div class="field">
                    <label for="nama_pemilik">Nama Pemilik</label>
                    <input type="text" id="nama_pemilik" name="nama_pemilik" value="{{ old('nama_pemilik', $umkm->nama_pemilik) }}" class="input" maxlength="120" required>
                </div>
                <div class="field field--full">
                    <label for="alamat">Alamat</label>
                    <input type="text" id="alamat" name="alamat" value="{{ old('alamat', $umkm->alamat) }}" class="input" maxlength="255" placeholder="Dusun / jalan / nomor rumah">
                </div>
                <div class="field">
                    <label for="desa">Desa</label>
                    <input type="text" id="desa" name="desa" value="{{ old('desa', $umkm->desa) }}" class="input" maxlength="100">
                </div>
                <div class="field">
                    <label for="rt">RT</label>
                    <input type="text" id="rt" name="rt" value="{{ old('rt', $umkm->rt) }}" class="input" maxlength="5" placeholder="001">
                </div>
                <div class="field">
                    <label for="rw">RW</label>
                    <input type="text" id="rw" name="rw" value="{{ old('rw', $umkm->rw) }}" class="input" maxlength="5" placeholder="002">
                </div>
                <div class="field">
                    <label for="no_hp">Nomor HP</label>
                    <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp', $umkm->no_hp) }}" class="input" maxlength="25" placeholder="08xxxxxxxxxx">
                </div>
                <div class="field">
                    <label for="jenis_usaha">Jenis Usaha</label>
                    <input type="text" id="jenis_usaha" name="jenis_usaha" value="{{ old('jenis_usaha', $umkm->jenis_usaha) }}" class="input" maxlength="100" placeholder="Contoh: Makanan Ringan, Kopi, Anyaman">
                </div>
                <div class="field field--full">
                    <label for="keterangan">Keterangan <span class="opsional label">(opsional)</span></label>
                    <textarea id="keterangan" name="keterangan" class="input" rows="3" maxlength="1000">{{ old('keterangan', $umkm->keterangan) }}</textarea>
                </div>
                <div class="field">
                    <label class="checkbox"><input type="checkbox" name="aktif" value="1" @checked(old('aktif', $umkm->exists ? $umkm->aktif : true))> UMKM aktif</label>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan UMKM</button>
                <a href="{{ route('umkm.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>
    </div>
@endsection
