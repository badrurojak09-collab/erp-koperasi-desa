@extends('layouts.guest')

@section('title', 'Lupa Kata Sandi')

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

        <h2>Lupa Kata Sandi</h2>
        <p class="auth-card__sub">Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>

        @if (session('status'))
            <div class="alert alert--success" role="status">
                <x-icon name="check-circle" />
                <div>{{ session('status') }}</div>
            </div>
        @endif

        @unless ($smtpAktif)
            <div class="alert alert--info" role="status">
                <x-icon name="alert" />
                <div>Email/SMTP belum diatur, jadi tautan reset belum dapat dikirim lewat email. Hubungi super admin koperasi untuk mengatur <strong>Pengaturan &gt; Email/SMTP</strong>, atau minta reset kata sandi manual lewat menu Pengguna.</div>
            </div>
        @endunless

        <form method="POST" action="{{ route('password.email') }}" class="auth-form" novalidate>
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       class="input @error('email') is-invalid @enderror"
                       placeholder="nama@koperasi.test" autocomplete="email" autofocus required>
                @error('email')
                    <span class="error-text">{{ $message }}</span>
                @enderror
            </div>

            <button type="submit" class="btn btn--primary btn--block">
                <x-icon name="upload" /> Kirim Tautan Reset
            </button>
        </form>

        <p class="hint" style="margin-top: 14px; text-align: center;">
            <a href="{{ route('login') }}">Kembali ke halaman masuk</a>
        </p>
    </div>
@endsection
