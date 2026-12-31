@extends('layouts.app')

@php
    $judul = $mode === 'tambah' ? 'Tambah Pengguna' : 'Ubah Pengguna';
    $peranLama = $user->exists ? ($user->roles->isNotEmpty() ? $user->roles->pluck('id')->all() : [optional($roles->firstWhere('slug', $user->role))->id]) : [optional($roles->firstWhere('slug', $user->role))->id];
    $peranLama = array_values(array_filter($peranLama));
    $peranTerpilih = old('roles', old('role', $peranLama));
    $peranTerpilih = is_array($peranTerpilih) ? array_map('strval', $peranTerpilih) : [(string) $peranTerpilih];
    $pegawaiTerpilih = old('employee_id', $user->employee?->id);
@endphp

@section('title', $judul)
@section('crumb', 'Pengguna / ' . $judul)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $judul }}</h1>
            <p class="page-head__sub">Satu pengguna boleh memiliki lebih dari satu peran. Izin gabungan diambil dari semua perannya.</p>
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
                    <label for="email">Email <span class="opsional">(opsional)</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}"
                           class="input @error('email') is-invalid @enderror" maxlength="100" autocomplete="off">
                    @error('email') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="no_hp">Nomor HP <span class="opsional">(opsional)</span></label>
                    <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}"
                           class="input @error('no_hp') is-invalid @enderror" maxlength="30" autocomplete="off">
                    @error('no_hp') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="employee_id">Tautkan ke Pegawai <span class="opsional">(opsional)</span></label>
                    <select id="employee_id" name="employee_id" class="select @error('employee_id') is-invalid @enderror">
                        <option value="">Tidak ditautkan</option>
                        @foreach ($daftarPegawai as $p)
                            <option value="{{ $p->id }}" @selected((string) $pegawaiTerpilih === (string) $p->id)>
                                {{ $p->nama }} {{ $p->nip ? '('.$p->nip.')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <span class="hint">Pegawai yang sudah tertaut ke pengguna lain tidak ditampilkan.</span>
                    @error('employee_id') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full">
                    <label>Peran</label>
                    <div class="form-grid">
                        @foreach ($roles as $r)
                            <label class="checkbox">
                                <input type="checkbox" name="roles[]" value="{{ $r->id }}" @checked(in_array((string) $r->id, $peranTerpilih, true))>
                                <span>
                                    {{ $r->nama }}
                                    @if ($r->is_builtin)
                                        <span class="badge badge--permanen">Bawaan</span>
                                    @endif
                                    <span class="hint" style="display:block;">{{ $r->keterangan ?: $r->slug }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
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
                            <span class="opsional">(minimal {{ $passwordMin }} karakter)</span>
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

            @if ($forceUbahSandi)
                <p class="hint">Pengaturan “paksa ganti sandi saat login pertama” aktif: pengguna baru dan hasil reset sandi wajib mengganti sandi saat pertama masuk.</p>
            @endif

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
                        <span class="hint">Minimal {{ $passwordMin }} karakter bila diisi.</span>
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
                <p>Peran dan izin dapat diubah di menu <a href="{{ route('roles.index') }}">Peran &amp; Hak Akses</a>.</p>
            </div>
        </div>
        <dl class="dl dl--full" style="gap: 10px;">
            @foreach ($roles as $r)
                <div>
                    <dt>{{ $r->nama }}</dt>
                    <dd>{{ $r->keterangan ?: '-' }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
@endsection
