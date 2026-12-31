@extends('layouts.app')

@section('title', 'Ganti Kata Sandi')
@section('crumb', 'Ganti Kata Sandi')

@section('content')
    <div class="page-head">
        <div>
            <h1>Ganti Kata Sandi</h1>
            <p class="page-head__sub">Perbarui kata sandi akun Anda secara berkala. Minimal {{ $passwordMin ?? 8 }} karakter.</p>
        </div>
    </div>

    <div class="card card--narrow">
        <form method="POST" action="{{ route('password.update') }}" novalidate>
            @csrf
            @method('PUT')

            <div class="stack">
                <div class="field">
                    <label for="current_password">Kata Sandi Saat Ini</label>
                    <input type="password" id="current_password" name="current_password"
                           class="input @error('current_password') is-invalid @enderror"
                           autocomplete="current-password" required>
                    @error('current_password')
                        <span class="error-text">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="password">Kata Sandi Baru</label>
                    <input type="password" id="password" name="password"
                           class="input @error('password') is-invalid @enderror"
                           autocomplete="new-password" required>
                    <span class="hint">Minimal {{ $passwordMin ?? 8 }} karakter. Gunakan kombinasi huruf dan angka.</span>
                    @error('password')
                        <span class="error-text">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <label for="password_confirmation">Ulangi Kata Sandi Baru</label>
                    <input type="password" id="password_confirmation" name="password_confirmation"
                           class="input" autocomplete="new-password" required>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary">
                    <x-icon name="check" /> Simpan Kata Sandi
                </button>
                <a href="{{ route('dashboard') }}" class="btn btn--ghost">Kembali</a>
            </div>
        </form>
    </div>
@endsection
