@extends('layouts.app')

@section('title', 'Ubah Komponen Gaji')
@section('crumb', 'Penggajian / Komponen Gaji / Ubah')

@section('content')
    <div class="page-head">
        <div>
            <h1>Ubah Komponen Gaji</h1>
            <p class="page-head__sub">{{ $komponen->nama }} &middot; {{ $komponen->kode }}</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('payroll.components.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ route('payroll.components.update', $komponen) }}" novalidate>
        @csrf
        @method('PUT')
        <div class="card">
            <div class="section-title">
                <span class="num">1</span>
                <h2>Data Komponen Gaji</h2>
            </div>
            <div class="form-grid">
                <div class="field field--full">
                    <label for="nama">Nama Komponen</label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama', $komponen->nama) }}" class="input @error('nama') is-invalid @enderror" maxlength="100" required>
                    @error('nama') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="jenis">Jenis Komponen</label>
                    <select id="jenis" name="jenis" class="select @error('jenis') is-invalid @enderror" required>
                        @foreach (\App\Models\SalaryComponent::daftarJenis() as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('jenis', $komponen->jenis) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('jenis') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="nominal_default">Nominal Default</label>
                    <input type="number" id="nominal_default" name="nominal_default" value="{{ old('nominal_default', (float) $komponen->nominal_default) }}" class="input @error('nominal_default') is-invalid @enderror" min="0" step="1000">
                    @error('nominal_default') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="kode">Kode Komponen</label>
                    <input type="text" id="kode" name="kode" value="{{ old('kode', $komponen->kode) }}" class="input @error('kode') is-invalid @enderror" maxlength="50">
                    <span class="hint">Kosongkan untuk mempertahankan kode saat ini.</span>
                    @error('kode') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="urutan">Urutan Tampil</label>
                    <input type="number" id="urutan" name="urutan" value="{{ old('urutan', $komponen->urutan) }}" class="input @error('urutan') is-invalid @enderror" min="0" max="999">
                    @error('urutan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field field--full">
                    <label for="keterangan">Keterangan <span class="opsional">(opsional)</span></label>
                    <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan', $komponen->keterangan) }}" class="input @error('keterangan') is-invalid @enderror" maxlength="255">
                    @error('keterangan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field field--full">
                    <input type="hidden" name="aktif" value="0">
                    <label class="checkbox">
                        <input type="checkbox" name="aktif" value="1" @checked(old('aktif', $komponen->aktif ? '1' : '0') === '1' || old('aktif') === true)> Aktif dan dapat dipilih untuk pegawai
                    </label>
                    <span class="hint">Menonaktifkan komponen tidak menghapus nominal yang sudah tersimpan pada pegawai.</span>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Perubahan</button>
                <a href="{{ route('payroll.components.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </div>
    </form>
@endsection
