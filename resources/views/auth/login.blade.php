@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <div class="auth-card">
        <div class="auth-brand">
            <div class="auth-brand__emblem">
                @if (! empty($koperasi['logo_path']))
                    <img src="{{ asset($koperasi['logo_path']) }}" alt="Logo {{ $koperasi['nama_koperasi'] }}">
                @else
                    {{ mb_strtoupper(mb_substr($koperasi['nama_koperasi'], 0, 1)) }}
                @endif
            </div>
            <div>
                <h1>{{ $koperasi['nama_koperasi'] }}</h1>
                <p>{{ collect([$koperasi['desa'] ?? null, $koperasi['kecamatan'] ?? null, $koperasi['kabupaten'] ?? null])->filter()->implode(', ') ?: 'ERP Koperasi Desa' }}</p>
            </div>
        </div>

        <h2>Masuk ke Aplikasi</h2>
        <p class="auth-card__sub">Gunakan email atau nama pengguna yang terdaftar.</p>

        @if (session('status'))
            <div class="alert alert--success" role="status">
                <x-icon name="check-circle" />
                <div>{{ session('status') }}</div>
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="auth-form" novalidate>
            @csrf
            <div class="field">
                <label for="login">Email atau Nama Pengguna</label>
                <input type="text" id="login" name="login" value="{{ old('login') }}"
                       class="input @error('login') is-invalid @enderror"
                       placeholder="nama@koperasi.test atau nama pengguna"
                       autocomplete="username" autofocus required>
                @error('login')
                    <span class="error-text">{{ $message }}</span>
                @enderror
            </div>

            <div class="field">
                <label for="password">Kata Sandi</label>
                <input type="password" id="password" name="password"
                       class="input @error('password') is-invalid @enderror"
                       placeholder="Masukkan kata sandi"
                       autocomplete="current-password" required>
                @error('password')
                    <span class="error-text">{{ $message }}</span>
                @enderror
            </div>

            <div class="auth-row">
                <label class="checkbox">
                    <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                    Ingat saya
                </label>
                <a href="{{ route('password.request') }}" style="font-size: 13px; font-weight: 600;">Lupa kata sandi?</a>
            </div>

            <button type="submit" class="btn btn--primary btn--block">
                <x-icon name="lock" /> Masuk
            </button>
        </form>

        <div class="demo-box">
            <strong>Akun demo</strong>
            Email: <code>superadmin@koperasi.test</code> &middot; nama pengguna: <code>admin</code><br>
            Kata sandi: <code>Koperasi123!</code>
        </div>
    </div>
@endsection
