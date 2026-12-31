@extends('layouts.app')

@section('title', 'Pengaturan Email / SMTP')
@section('crumb', 'Pengaturan / Email / SMTP')

@php
    $nilai = fn (string $key) => old($key, $koperasi[$key] ?? '');
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>Pengaturan Email / SMTP</h1>
            <p class="page-head__sub">Dipakai untuk mengirim tautan reset kata sandi dan email uji coba. Hanya super admin yang dapat mengubah pengaturan ini.</p>
        </div>
        <div class="page-head__actions">
            <button type="submit" form="form-email" class="btn btn--primary"><x-icon name="check" /> Simpan Pengaturan</button>
        </div>
    </div>

    @include('settings._tabs')

    @if (! $smtpAktif)
        <div class="alert alert--info">
            <x-icon name="alert" />
            <div>Email/SMTP belum diatur lengkap. Isi <strong>Host SMTP</strong> dan <strong>Alamat Pengirim</strong> agar fitur lupa kata sandi dapat mengirim email. Sementara itu, reset kata sandi manual tetap tersedia di menu Pengguna.</div>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="card">
        <form method="POST" action="{{ route('settings.email.update') }}" id="form-email" novalidate>
            @csrf
            @method('PUT')
            <div class="form-grid">
                <div class="field">
                    <label for="smtp_host">Host SMTP</label>
                    <input type="text" id="smtp_host" name="smtp_host" value="{{ $nilai('smtp_host') }}" class="input @error('smtp_host') is-invalid @enderror" maxlength="150" placeholder="smtp.gmail.com">
                    @error('smtp_host') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="smtp_port">Port SMTP</label>
                    <input type="number" id="smtp_port" name="smtp_port" value="{{ $nilai('smtp_port') ?: 587 }}" class="input @error('smtp_port') is-invalid @enderror" min="1" max="65535">
                    <span class="hint">Umumnya 587 (TLS) atau 465 (SSL).</span>
                    @error('smtp_port') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="smtp_username">Nama Pengguna SMTP <span class="opsional">(opsional)</span></label>
                    <input type="text" id="smtp_username" name="smtp_username" value="{{ $nilai('smtp_username') }}" class="input" maxlength="150" autocomplete="off">
                </div>
                <div class="field">
                    <label for="smtp_password">Kata Sandi SMTP <span class="opsional">(kosongkan jika tidak diubah)</span></label>
                    <input type="password" id="smtp_password" name="smtp_password" value="" class="input @error('smtp_password') is-invalid @enderror" maxlength="255" autocomplete="new-password" placeholder="{{ ! empty($koperasi['smtp_password']) ? 'Tersimpan — isi untuk mengganti' : 'Kata sandi SMTP' }}">
                    @error('smtp_password') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="smtp_enkripsi">Enkripsi</label>
                    <select id="smtp_enkripsi" name="smtp_enkripsi" class="select @error('smtp_enkripsi') is-invalid @enderror" required>
                        <option value="tls" @selected($nilai('smtp_enkripsi') === 'tls')>TLS (STARTTLS)</option>
                        <option value="ssl" @selected($nilai('smtp_enkripsi') === 'ssl')>SSL</option>
                        <option value="none" @selected($nilai('smtp_enkripsi') === 'none')>Tanpa enkripsi</option>
                    </select>
                    @error('smtp_enkripsi') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="smtp_pengirim_alamat">Alamat Pengirim</label>
                    <input type="email" id="smtp_pengirim_alamat" name="smtp_pengirim_alamat" value="{{ $nilai('smtp_pengirim_alamat') }}" class="input @error('smtp_pengirim_alamat') is-invalid @enderror" maxlength="150" placeholder="noreply@koperasi.desa.id">
                    @error('smtp_pengirim_alamat') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="smtp_pengirim_nama">Nama Pengirim</label>
                    <input type="text" id="smtp_pengirim_nama" name="smtp_pengirim_nama" value="{{ $nilai('smtp_pengirim_nama') }}" class="input" maxlength="150" placeholder="{{ $koperasi['nama_koperasi'] }}">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Pengaturan</button>
            </div>
        </form>
    </div>

    <div class="card" style="margin-top: 16px;">
        <div class="card__head">
            <div>
                <h2>Kirim Email Uji Coba</h2>
                <p>Kirim email uji ke alamat tujuan memakai pengaturan SMTP yang tersimpan.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('settings.email.test') }}" novalidate>
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="email_tes">Email Tujuan Uji Coba</label>
                    <input type="email" id="email_tes" name="email" value="{{ old('email', $koperasi['email'] ?? '') }}" class="input @error('email') is-invalid @enderror" maxlength="150" required>
                    @error('email') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary" @disabled(! $smtpAktif)><x-icon name="upload" /> Kirim Email Uji</button>
                @unless ($smtpAktif)
                    <span class="hint">Simpan Host SMTP dan alamat pengirim terlebih dahulu.</span>
                @endunless
            </div>
        </form>
    </div>
@endsection
