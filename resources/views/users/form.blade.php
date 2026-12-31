@extends('layouts.app')

@php
    $judul = $mode === 'tambah' ? 'Tambah Pengguna' : 'Ubah Pengguna';
@endphp

@section('title', $judul)
@section('crumb', 'Pengguna / ' . $judul)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $judul }}</h1>
            <p class="page-head__sub">Hak akses mengikuti peran yang dipilih. Daftar peran dan izin tersimpan rapi di konfigurasi aplikasi.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('users.index') }}" class="btn btn--ghost">
                <x-icon name="arrow-left" /> Kembali
            </a>
        </div>
    </div>

    <form method="POST" action="{{ $mode === 'tambah' ? route('users.store') : route('users.update', $user) }}" novalidate>
        @csrf
        @if ($mode === 'ubah')
            @method('PUT')
        @endif

        <div class="card">
            <div class="section-title">
                <span class="num">1</span>
                <h2>Identitas &amp; Peran</h2>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="name">Nama Lengkap</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}"
                           class="input @error('name') is-invalid @enderror" maxlength="100" required>
                    @error('name') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="username">Nama Pengguna</label>
                    <input type="text" id="username" name="username" value="{{ old('username', $user->username) }}"
                           class="input @error('username') is-invalid @enderror" maxlength="50" required autocomplete="off">
                    <span class="hint">Huruf, angka, garis bawah, atau tanda hubung. Dipakai untuk masuk.</span>
                    @error('username') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}"
                           class="input @error('email') is-invalid @enderror" maxlength="100" required autocomplete="off">
                    @error('email') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="role">Peran</label>
                    <select id="role" name="role" class="select @error('role') is-invalid @enderror" required>
                        @foreach ($roles as $kode => $info)
                            <option value="{{ $kode }}" @selected(old('role', $user->role) === $kode)>{{ $info['label'] }}</option>
                        @endforeach
                    </select>
                    @error('role') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full">
                    <label class="checkbox">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true))>
                        Akun aktif (dapat masuk ke aplikasi)
                    </label>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title">
                <span class="num">2</span>
                <h2>Kata Sandi</h2>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="password">
                        Kata Sandi
                        @if ($mode === 'ubah')
                            <span class="opsional">(kosongkan jika tidak diubah)</span>
                        @else
                            <span class="opsional">(minimal 8 karakter)</span>
                        @endif
                    </label>
                    <input type="password" id="password" name="password"
                           class="input @error('password') is-invalid @enderror"
                           autocomplete="new-password" @if ($mode === 'tambah') required @endif>
                    @error('password') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="password_confirmation">Ulangi Kata Sandi</label>
                    <input type="password" id="password_confirmation" name="password_confirmation"
                           class="input" autocomplete="new-password" @if ($mode === 'tambah') required @endif>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary">
                    <x-icon name="check" /> {{ $mode === 'tambah' ? 'Simpan Pengguna' : 'Simpan Perubahan' }}
                </button>
                <a href="{{ route('users.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </div>
    </form>

    @if ($mode === 'ubah')
        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Reset Kata Sandi Manual</h2>
                    <p>Kosongkan kolom sandi untuk membuat kata sandi acak. Kata sandi baru langsung ditampilkan setelah disimpan agar dapat diberikan kepada pengguna.</p>
                </div>
            </div>
            @if ($errors->has('password') && old('_form_reset') === '1')
                <div class="alert alert--error"><x-icon name="alert" /><div>{{ $errors->first('password') }}</div></div>
            @endif
            <form method="POST" action="{{ route('users.reset-password', $user) }}" novalidate>
                @csrf
                <input type="hidden" name="_form_reset" value="1">
                <div class="form-grid">
                    <div class="field">
                        <label for="reset_password">Kata Sandi Baru <span class="opsional">(kosongkan untuk sandi acak)</span></label>
                        <input type="password" id="reset_password" name="password" class="input" autocomplete="new-password">
                        <span class="hint">Minimal 8 karakter bila diisi.</span>
                    </div>
                    <div class="field">
                        <label for="reset_password_confirmation">Ulangi Kata Sandi Baru</label>
                        <input type="password" id="reset_password_confirmation" name="password_confirmation" class="input" autocomplete="new-password">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn--danger" data-confirm-button="Reset kata sandi pengguna {{ $user->name }}?"><x-icon name="lock" /> Reset Kata Sandi</button>
                </div>
            </form>
        </div>
    @endif

    <div class="card">
        <div class="card__head">
            <div>
                <h2>Ringkasan Hak Akses Peran</h2>
                <p>Diatur di satu tempat: <code>config/akses.php</code>.</p>
            </div>
        </div>
        <dl class="dl dl--full" style="gap: 10px;">
            @foreach ($roles as $kode => $info)
                <div>
                    <dt>{{ $info['label'] }}</dt>
                    <dd>{{ $info['deskripsi'] }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
@endsection
