@extends('layouts.app')

@section('title', 'Pengaturan Pengguna')
@section('crumb', 'Pengaturan / Pengguna')

@php
    $nilai = fn (string $key, $default = '') => old($key, $koperasi[$key] ?? $default);
    $lindungi = old('users_protected_permissions', $izinTerlindungi);
    $lindungi = is_array($lindungi) ? $lindungi : explode(',', (string) $lindungi);
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>Pengaturan Pengguna</h1>
            <p class="page-head__sub">Atur aturan kata sandi, sesi menganggur, kewajiban ganti sandi saat login pertama, dan izin bawaan yang tidak boleh dicabut.</p>
        </div>
        <div class="page-head__actions">
            <button type="submit" form="form-pengguna" class="btn btn--primary"><x-icon name="check" /> Simpan Pengaturan</button>
        </div>
    </div>

    @include('settings._tabs')

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ route('settings.users.update') }}" id="form-pengguna" novalidate>
        @csrf
        @method('PUT')

        <div class="card">
            <div class="section-title">
                <span class="num">1</span>
                <h2>Aturan Kata Sandi &amp; Sesi</h2>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="users_password_min">Panjang Minimum Kata Sandi</label>
                    <input type="number" id="users_password_min" name="users_password_min" value="{{ $nilai('users_password_min', 8) }}" class="input @error('users_password_min') is-invalid @enderror" min="6" max="32" required>
                    <span class="hint">Berlaku untuk sandi baru, reset sandi, dan ganti sandi sendiri.</span>
                    @error('users_password_min') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="users_session_idle_minutes">Sesi Menganggur (menit)</label>
                    <input type="number" id="users_session_idle_minutes" name="users_session_idle_minutes" value="{{ $nilai('users_session_idle_minutes', 30) }}" class="input @error('users_session_idle_minutes') is-invalid @enderror" min="0" max="1440" required>
                    <span class="hint">Pengguna keluar otomatis setelah tidak aktif selama menit tersebut. Isi 0 untuk mematikan.</span>
                    @error('users_session_idle_minutes') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field field--full">
                    <label class="checkbox">
                        <input type="checkbox" name="users_force_password_change" value="1" @checked((string) old('users_force_password_change', $nilai('users_force_password_change', '0')) === '1')>
                        Paksa ganti kata sandi saat login pertama (pengguna baru dan setelah reset sandi)
                    </label>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title">
                <span class="num">2</span>
                <h2>Izin Bawaan yang Tidak Boleh Dicabut</h2>
            </div>
            <p class="hint" style="margin-bottom: 12px;">Izin yang dipilih akan dipertahankan bila peran sudah memilikinya, meskipun kotaknya dihapus saat mengubah peran atau menyimpan matriks izin. Super admin selalu memiliki semua izin.</p>
            <div class="form-grid">
                @foreach ($semuaIzin as $kode => $label)
                    <label class="checkbox">
                        <input type="checkbox" name="users_protected_permissions[]" value="{{ $kode }}" @checked(in_array($kode, (array) $lindungi, true))>
                        <span>{{ $label }} <code>{{ $kode }}</code></span>
                    </label>
                @endforeach
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Pengaturan</button>
                <a href="{{ route('users.index') }}" class="btn btn--ghost">Kembali ke Pengguna</a>
            </div>
        </div>
    </form>
@endsection
