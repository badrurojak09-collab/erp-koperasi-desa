@extends('layouts.guest')

@section('title', 'Reset Kata Sandi')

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
                <p>ERP Koperasi Desa</p>
            </div>
        </div>

        <h2>Reset Kata Sandi</h2>
        <p class="auth-card__sub">Buat kata sandi baru minimal 8 karakter untuk akun Anda.</p>

        @if (session('status'))
            <div class="alert alert--success" role="status">
                <x-icon name="check-circle" />
                <div>{{ session('status') }}</div>
            </div>
        @endif

        <form method="POST" action="{{ route('password.store') }}" class="auth-form" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ $email ?: old('email') }}"
                       class="input @error('email') is-invalid @enderror"
                       autocomplete="email" required>
                @error('email')
                    <span class="error-text">{{ $message }}</span>
                @enderror
            </div>

            <div class="field">
                <label for="password">Kata Sandi Baru</label>
                <input type="password" id="password" name="password"
                       class="input @error('password') is-invalid @enderror"
                       autocomplete="new-password" required>
                <span class="hint">Minimal 8 karakter.</span>
                @error('password')
                    <span class="error-text">{{ $message }}</span>
                @enderror
            </div>

            <div class="field">
                <label for="password_confirmation">Ulangi Kata Sandi Baru</label>
                <input type="password" id="password_confirmation" name="password_confirmation"
                       class="input" autocomplete="new-password" required>
            </div>

            <button type="submit" class="btn btn--primary btn--block">
                <x-icon name="lock" /> Simpan Kata Sandi Baru
            </button>
        </form>

        <p class="hint" style="margin-top: 14px; text-align: center;">
            <a href="{{ route('login') }}">Kembali ke halaman masuk</a>
        </p>
    </div>
@endsection
