@extends('layouts.app')

@php
    $judul = $mode === 'tambah' ? 'Tambah Pegawai' : 'Ubah Data Pegawai';
    $kembali = $mode === 'tambah' ? route('payroll.employees.index') : route('payroll.employees.show', $pegawai);
@endphp

@section('title', $judul)
@section('crumb', 'Penggajian / Pegawai / ' . ($mode === 'tambah' ? 'Baru' : $pegawai->nama))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $judul }}</h1>
            <p class="page-head__sub">Lengkapi identitas pegawai. Tautkan ke akun pengguna bila pegawai juga pengguna sistem, atau biarkan kosong untuk pegawai tanpa akun.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ $kembali }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ $mode === 'tambah' ? route('payroll.employees.store') : route('payroll.employees.update', $pegawai) }}" novalidate>
        @csrf
        @if ($mode === 'ubah')
            @method('PUT')
        @endif

        <div class="card">
            <div class="section-title">
                <span class="num">1</span>
                <h2>Identitas &amp; Kepegawaian</h2>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="user_id">Tautkan Akun Pengguna <span class="opsional">(opsional)</span></label>
                    <select id="user_id" name="user_id" class="select @error('user_id') is-invalid @enderror">
                        <option value="">— Pegawai tanpa akun —</option>
                        @foreach ($daftarPengguna as $u)
                            <option value="{{ $u->id }}" data-nama="{{ $u->name }}" @selected((string) old('user_id', $pegawai->user_id) === (string) $u->id)>{{ $u->name }} — {{ $u->roleLabel() }}</option>
                        @endforeach
                    </select>
                    <span class="hint">Satu akun pengguna hanya dapat ditautkan ke satu pegawai. Memilih akun akan mengisi nama bila nama masih kosong.</span>
                    @error('user_id') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama', $pegawai->nama) }}" class="input @error('nama') is-invalid @enderror" maxlength="150" placeholder="Nama lengkap pegawai" required>
                    <span class="hint">Boleh dikosongkan bila akun pengguna dipilih; nama akan mengikuti akun.</span>
                    @error('nama') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="nip">NIP / Nomor Pegawai <span class="opsional">(opsional)</span></label>
                    <input type="text" id="nip" name="nip" value="{{ old('nip', $pegawai->nip) }}" class="input @error('nip') is-invalid @enderror" maxlength="50">
                    @error('nip') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="jabatan">Jabatan</label>
                    <select id="jabatan" name="jabatan" class="select @error('jabatan') is-invalid @enderror" required>
                        @foreach (\App\Models\Employee::daftarJabatan() as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('jabatan', $pegawai->jabatan) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('jabatan') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="unit">Unit / Bagian</label>
                    <input type="text" id="unit" name="unit" value="{{ old('unit', $pegawai->unit) }}" class="input @error('unit') is-invalid @enderror" maxlength="120" placeholder="Contoh: Kantor Pusat, Unit Usaha Toko, Simpan Pinjam">
                    @error('unit') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="tanggal_masuk">Tanggal Masuk</label>
                    <input type="date" id="tanggal_masuk" name="tanggal_masuk" value="{{ old('tanggal_masuk', $pegawai->tanggal_masuk?->toDateString()) }}" class="input @error('tanggal_masuk') is-invalid @enderror" required>
                    @error('tanggal_masuk') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="tanggal_keluar">Tanggal Keluar <span class="opsional">(opsional)</span></label>
                    <input type="date" id="tanggal_keluar" name="tanggal_keluar" value="{{ old('tanggal_keluar', $pegawai->tanggal_keluar?->toDateString()) }}" class="input @error('tanggal_keluar') is-invalid @enderror">
                    @error('tanggal_keluar') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="no_hp">Nomor HP <span class="opsional">(opsional)</span></label>
                    <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp', $pegawai->no_hp) }}" class="input @error('no_hp') is-invalid @enderror" maxlength="30">
                    @error('no_hp') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="status">Status Pegawai</label>
                    <select id="status" name="status" class="select @error('status') is-invalid @enderror" required>
                        @foreach (\App\Models\Employee::daftarStatus() as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('status', $pegawai->status) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <span class="hint">Hanya pegawai aktif yang dihitung saat Hitung Gaji.</span>
                    @error('status') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title">
                <span class="num">2</span>
                <h2>Pajak, Rekening &amp; Gaji Pokok</h2>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="npwp">NPWP <span class="opsional">(opsional)</span></label>
                    <input type="text" id="npwp" name="npwp" value="{{ old('npwp', $pegawai->npwp) }}" class="input @error('npwp') is-invalid @enderror" maxlength="30">
                    @error('npwp') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="bank_nama">Nama Bank <span class="opsional">(opsional)</span></label>
                    <input type="text" id="bank_nama" name="bank_nama" value="{{ old('bank_nama', $pegawai->bank_nama) }}" class="input @error('bank_nama') is-invalid @enderror" maxlength="100" placeholder="Contoh: Bank Jateng">
                    @error('bank_nama') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="bank_rekening">Nomor Rekening <span class="opsional">(opsional)</span></label>
                    <input type="text" id="bank_rekening" name="bank_rekening" value="{{ old('bank_rekening', $pegawai->bank_rekening) }}" class="input @error('bank_rekening') is-invalid @enderror" maxlength="50">
                    @error('bank_rekening') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="gaji_pokok">Gaji Pokok per Bulan</label>
                    <input type="number" id="gaji_pokok" name="gaji_pokok" value="{{ old('gaji_pokok', (float) $pegawai->gaji_pokok ?: '') }}" class="input @error('gaji_pokok') is-invalid @enderror" min="1" step="1000" placeholder="1500000" required>
                    <span class="hint">Wajib lebih dari Rp 0. Perubahan gaji pokok dicatat di riwayat gaji pegawai.</span>
                    @error('gaji_pokok') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                @if ($mode === 'ubah')
                    <div class="field field--full">
                        <div class="alert alert--info" style="margin: 0;">
                            <x-icon name="savings" />
                            <div>Tunjangan dan potongan dikelola di halaman <strong>Gaji &amp; Komponen</strong> setelah data pegawai disimpan.</div>
                        </div>
                    </div>
                @endif
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> {{ $mode === 'tambah' ? 'Simpan Pegawai' : 'Simpan Perubahan' }}</button>
                <a href="{{ $kembali }}" class="btn btn--ghost">Batal</a>
            </div>
        </div>
    </form>

    <script>
        (function () {
            var select = document.getElementById('user_id');
            var nama = document.getElementById('nama');
            if (!select || !nama) { return; }
            select.addEventListener('change', function () {
                var opt = select.options[select.selectedIndex];
                if (opt && opt.value && nama.value.trim() === '' && opt.getAttribute('data-nama')) {
                    nama.value = opt.getAttribute('data-nama');
                }
            });
        })();
    </script>
@endsection
