@extends('layouts.app')

@section('title', 'Ubah Jenis Surat')
@section('crumb', 'Persuratan / Jenis Surat / ' . $jenis->nama)

@section('content')
    <div class="page-head">
        <div>
            <h1>Ubah Jenis Surat</h1>
            <p class="page-head__sub">Perbarui nama, kode klasifikasi, atau status jenis surat <strong>{{ $jenis->nama }}</strong>.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('letters.types.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Jenis Surat</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="card card--narrow">
        <form method="POST" action="{{ route('letters.types.update', $jenis) }}" novalidate>
            @csrf
            @method('PUT')
            <div class="form-grid">
                <div class="field field--full">
                    <label for="nama">Nama Jenis Surat</label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama', $jenis->nama) }}" class="input @error('nama') is-invalid @enderror"
                           maxlength="100" required>
                    @error('nama') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="kode">Kode Jenis</label>
                    <input type="text" id="kode" name="kode" value="{{ old('kode', $jenis->kode) }}" class="input @error('kode') is-invalid @enderror"
                           maxlength="50" required>
                    <span class="hint">Kode tidak dapat diubah bila jenis sudah dipakai surat.</span>
                    @error('kode') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="kode_klasifikasi">Kode Klasifikasi</label>
                    <input type="text" id="kode_klasifikasi" name="kode_klasifikasi" value="{{ old('kode_klasifikasi', $jenis->kode_klasifikasi) }}"
                           class="input @error('kode_klasifikasi') is-invalid @enderror" maxlength="30">
                    @error('kode_klasifikasi') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field field--full">
                    <input type="hidden" name="aktif" value="0">
                    <label class="checkbox">
                        <input type="checkbox" name="aktif" value="1" @checked(old('aktif', $jenis->aktif ? '1' : '0') === '1')> Aktif dan dapat dipilih saat membuat surat
                    </label>
                    @error('aktif') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Perubahan</button>
                <a href="{{ route('letters.types.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>
    </div>
@endsection
