@extends('layouts.app')

@php
    $judul = $mode === 'tambah' ? 'Tambah Anggota' : 'Ubah Data Anggota';
    $nilaiTanggal = fn ($field) => old($field, $anggota->{$field} ? $anggota->{$field}->format('Y-m-d') : '');
@endphp

@section('title', $judul)
@section('crumb', $judul)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $judul }}</h1>
            <p class="page-head__sub">
                @if ($mode === 'tambah')
                    Nomor anggota dibuat otomatis berdasarkan tahun tanggal masuk, contoh ANG-{{ now()->year }}-0001.
                @else
                    Nomor anggota <strong>{{ $anggota->nomor_anggota }}</strong> tidak dapat diubah.
                @endif
            </p>
        </div>
        <div class="page-head__actions">
            <a href="{{ $mode === 'tambah' ? route('members.index') : route('members.show', $anggota) }}" class="btn btn--ghost">
                <x-icon name="arrow-left" /> Kembali
            </a>
        </div>
    </div>

    <form method="POST"
          action="{{ $mode === 'tambah' ? route('members.store') : route('members.update', $anggota) }}"
          enctype="multipart/form-data" novalidate>
        @csrf
        @if ($mode === 'ubah')
            @method('PUT')
        @endif

        <div class="card">
            <div class="section-title">
                <span class="num">1</span>
                <h2>Data Pribadi</h2>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="nik">NIK <span class="opsional">(16 digit)</span></label>
                    <input type="text" id="nik" name="nik" value="{{ old('nik', $anggota->nik) }}"
                           class="input @error('nik') is-invalid @enderror" inputmode="numeric" maxlength="16"
                           pattern="[0-9]{16}" required>
                    @error('nik') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama', $anggota->nama) }}"
                           class="input @error('nama') is-invalid @enderror" maxlength="120" required>
                    @error('nama') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="jenis_kelamin">Jenis Kelamin</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" class="select @error('jenis_kelamin') is-invalid @enderror" required>
                        @foreach (\App\Models\Member::daftarJenisKelamin() as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('jenis_kelamin', $anggota->jenis_kelamin) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('jenis_kelamin') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="pekerjaan">Pekerjaan <span class="opsional">(opsional)</span></label>
                    <input type="text" id="pekerjaan" name="pekerjaan" value="{{ old('pekerjaan', $anggota->pekerjaan) }}"
                           class="input @error('pekerjaan') is-invalid @enderror" maxlength="100" placeholder="Contoh: Petani, Pedagang, Guru">
                    @error('pekerjaan') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="tempat_lahir">Tempat Lahir <span class="opsional">(opsional)</span></label>
                    <input type="text" id="tempat_lahir" name="tempat_lahir" value="{{ old('tempat_lahir', $anggota->tempat_lahir) }}"
                           class="input @error('tempat_lahir') is-invalid @enderror" maxlength="100">
                    @error('tempat_lahir') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="tanggal_lahir">Tanggal Lahir <span class="opsional">(opsional)</span></label>
                    <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="{{ $nilaiTanggal('tanggal_lahir') }}"
                           class="input @error('tanggal_lahir') is-invalid @enderror" max="{{ now()->toDateString() }}">
                    @error('tanggal_lahir') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="no_hp">Nomor HP <span class="opsional">(opsional)</span></label>
                    <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp', $anggota->no_hp) }}"
                           class="input @error('no_hp') is-invalid @enderror" maxlength="25" placeholder="08xxxxxxxxxx">
                    @error('no_hp') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title">
                <span class="num">2</span>
                <h2>Alamat</h2>
            </div>
            <div class="form-grid">
                <div class="field field--full">
                    <label for="alamat">Alamat <span class="opsional">(opsional)</span></label>
                    <textarea id="alamat" name="alamat" class="textarea @error('alamat') is-invalid @enderror" maxlength="500"
                              placeholder="Nama jalan, dusun, atau keterangan tempat tinggal">{{ old('alamat', $anggota->alamat) }}</textarea>
                    @error('alamat') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="rt">RT <span class="opsional">(opsional)</span></label>
                    <input type="text" id="rt" name="rt" value="{{ old('rt', $anggota->rt) }}"
                           class="input @error('rt') is-invalid @enderror" maxlength="5" inputmode="numeric" placeholder="001">
                    @error('rt') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="rw">RW <span class="opsional">(opsional)</span></label>
                    <input type="text" id="rw" name="rw" value="{{ old('rw', $anggota->rw) }}"
                           class="input @error('rw') is-invalid @enderror" maxlength="5" inputmode="numeric" placeholder="002">
                    @error('rw') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="desa">Desa / Kelurahan <span class="opsional">(opsional)</span></label>
                    <input type="text" id="desa" name="desa" value="{{ old('desa', $anggota->desa) }}"
                           class="input @error('desa') is-invalid @enderror" maxlength="100">
                    @error('desa') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="kecamatan">Kecamatan <span class="opsional">(opsional)</span></label>
                    <input type="text" id="kecamatan" name="kecamatan" value="{{ old('kecamatan', $anggota->kecamatan) }}"
                           class="input @error('kecamatan') is-invalid @enderror" maxlength="100">
                    @error('kecamatan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title">
                <span class="num">3</span>
                <h2>Keanggotaan &amp; Foto</h2>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="tanggal_masuk">Tanggal Masuk</label>
                    <input type="date" id="tanggal_masuk" name="tanggal_masuk" value="{{ $nilaiTanggal('tanggal_masuk') }}"
                           class="input @error('tanggal_masuk') is-invalid @enderror" required>
                    @error('tanggal_masuk') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="status">Status Keanggotaan</label>
                    <select id="status" name="status" class="select @error('status') is-invalid @enderror" required>
                        @foreach (\App\Models\Member::daftarStatus() as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('status', $anggota->status) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full">
                    <label for="foto">Foto Anggota <span class="opsional">(opsional, JPG/PNG/WEBP, maks 2 MB)</span></label>
                    <div class="upload-preview">
                        @if ($anggota->foto_path)
                            <img src="{{ asset($anggota->foto_path) }}" alt="Foto {{ $anggota->nama }}">
                            <label class="checkbox">
                                <input type="checkbox" name="hapus_foto" value="1" @checked(old('hapus_foto'))>
                                Hapus foto saat ini
                            </label>
                        @endif
                    </div>
                    <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp"
                           class="input @error('foto') is-invalid @enderror">
                    @error('foto') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full">
                    <label for="catatan">Catatan <span class="opsional">(opsional)</span></label>
                    <textarea id="catatan" name="catatan" class="textarea @error('catatan') is-invalid @enderror" maxlength="1000">{{ old('catatan', $anggota->catatan) }}</textarea>
                    @error('catatan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary">
                    <x-icon name="check" /> {{ $mode === 'tambah' ? 'Simpan Anggota' : 'Simpan Perubahan' }}
                </button>
                <a href="{{ $mode === 'tambah' ? route('members.index') : route('members.show', $anggota) }}" class="btn btn--ghost">Batal</a>
            </div>
        </div>
    </form>
@endsection
