@extends('layouts.app')

@php
    $judul = $mode === 'tambah' ? 'Tambah Peran' : 'Ubah Peran';
    $dipilih = old('izin', $izinTerpilih);
    $dipilih = is_array($dipilih) ? $dipilih : [];
@endphp

@section('title', $judul)
@section('crumb', 'Peran / ' . $judul)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $judul }}</h1>
            <p class="page-head__sub">{{ $role->isSuperAdmin() ? 'Super admin selalu memiliki semua izin dan tidak dapat dihapus atau dicabut.' : 'Pilih izin yang dimiliki peran ini. Izin dikelompokkan per modul.' }}</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('roles.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ $mode === 'tambah' ? route('roles.store') : route('roles.update', $role) }}" novalidate>
        @csrf
        @if ($mode === 'ubah')
            @method('PUT')
        @endif

        <div class="card">
            <div class="section-title">
                <span class="num">1</span>
                <h2>Identitas Peran</h2>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="nama">Nama Peran</label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama', $role->nama) }}" class="input @error('nama') is-invalid @enderror" maxlength="100" required @readonly($role->isSuperAdmin())>
                    @error('nama') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="slug">Slug</label>
                    <input type="text" id="slug" name="slug" value="{{ old('slug', $role->slug) }}" class="input @error('slug') is-invalid @enderror" maxlength="50" @readonly($role->is_builtin) placeholder="contoh: petugas_unit_usaha">
                    <span class="hint">{{ $role->is_builtin ? 'Slug peran bawaan tidak dapat diubah.' : 'Huruf, angka, garis bawah, atau tanda hubung. Kosongkan untuk dibuat dari nama.' }}</span>
                    @error('slug') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field field--full">
                    <label for="keterangan">Keterangan</label>
                    <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan', $role->keterangan) }}" class="input @error('keterangan') is-invalid @enderror" maxlength="255">
                    @error('keterangan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                @if (! $role->isSuperAdmin())
                    <div class="field">
                        <label for="salin_dari">Salin Izin dari Peran Lain <span class="opsional">(opsional)</span></label>
                        <select id="salin_dari" name="salin_dari" class="select">
                            <option value="">Tidak menyalin</option>
                            @foreach ($daftarPeran as $p)
                                <option value="{{ $p->id }}" @selected((string) old('salin_dari', $salinDari) === (string) $p->id)>{{ $p->nama }}</option>
                            @endforeach
                        </select>
                        <span class="hint">Izin dari peran yang dipilih akan digabungkan dengan pilihan di bawah.</span>
                    </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="section-title">
                <span class="num">2</span>
                <h2>Kemampuan (Izin)</h2>
            </div>
            @if ($role->isSuperAdmin())
                <div class="alert alert--info"><x-icon name="lock" /><div>Super admin otomatis memiliki semua izin aplikasi dan tidak dapat dicabut.</div></div>
            @else
                <div class="stack">
                    @foreach ($grupIzin as $grup => $daftar)
                        <div>
                            <h3 class="section-subtitle">{{ $grup }}</h3>
                            <div class="form-grid">
                                @foreach ($daftar as $kode => $label)
                                    <label class="checkbox">
                                        <input type="checkbox" name="izin[]" value="{{ $kode }}" @checked(in_array($kode, $dipilih, true))>
                                        <span>{{ $label }} <code>{{ $kode }}</code>
                                            @if (in_array($kode, $izinTerlindungi, true))
                                                <span class="badge badge--permanen">Dilindungi</span>
                                            @endif
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> {{ $mode === 'tambah' ? 'Simpan Peran' : 'Simpan Perubahan' }}</button>
                <a href="{{ route('roles.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </div>
    </form>
@endsection
