@extends('layouts.app')

@section('title', 'Catat Perjalanan Kendaraan')
@section('crumb', 'Manajemen Aset / Riwayat Perjalanan / Baru')

@section('content')
    <div class="page-head">
        <div>
            <h1>Catat Perjalanan Kendaraan</h1>
            <p class="page-head__sub">Nomor surat jalan dibuat otomatis dengan format SJ-{{ now()->year }}-000001. Kosongkan tanggal kembali bila kendaraan masih di jalan; data kembali dapat dilengkapi nanti.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('assets.trips.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Riwayat Perjalanan</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="card">
        <form method="POST" action="{{ route('assets.trips.store') }}" novalidate>
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="asset_id">Kendaraan / Aset</label>
                    <select id="asset_id" name="asset_id" class="select" required>
                        <option value="">— Pilih kendaraan —</option>
                        @foreach ($kendaraan as $k)
                            <option value="{{ $k->id }}" @selected((int) old('asset_id', $assetAwal) === $k->id)>{{ $k->nama }} ({{ $k->kode }}) — {{ $k->category?->nama ?? 'Aset' }}@if ($k->nomor_polisi) &middot; {{ $k->nomor_polisi }}@endif</option>
                        @endforeach
                    </select>
                    <span class="hint">Kendaraan berasal dari daftar aset aktif. Kategori Kendaraan ditampilkan pada pilihan.</span>
                </div>
                <div class="field">
                    <label for="tujuan">Tujuan (Kota / Tempat)</label>
                    <input type="text" id="tujuan" name="tujuan" value="{{ old('tujuan') }}" class="input" maxlength="150" placeholder="Contoh: Cilacap Kota / Pasar Wage" required>
                </div>
                <div class="field">
                    <label for="tanggal_keluar">Tanggal Keluar</label>
                    <input type="date" id="tanggal_keluar" name="tanggal_keluar" value="{{ old('tanggal_keluar', now()->toDateString()) }}" class="input" required>
                </div>
                <div class="field">
                    <label for="jam_keluar">Jam Keluar</label>
                    <input type="time" id="jam_keluar" name="jam_keluar" value="{{ old('jam_keluar', now()->format('H:i')) }}" class="input" required>
                </div>
                <div class="field">
                    <label for="tanggal_kembali">Tanggal Kembali <span class="opsional label">(opsional)</span></label>
                    <input type="date" id="tanggal_kembali" name="tanggal_kembali" value="{{ old('tanggal_kembali') }}" class="input">
                </div>
                <div class="field">
                    <label for="jam_kembali">Jam Kembali <span class="opsional label">(opsional)</span></label>
                    <input type="time" id="jam_kembali" name="jam_kembali" value="{{ old('jam_kembali') }}" class="input">
                </div>
                <div class="field field--full">
                    <label for="keperluan">Tujuan Penggunaan (Keperluan)</label>
                    <textarea id="keperluan" name="keperluan" class="input" rows="2" maxlength="500" placeholder="Contoh: Antar barang pesanan anggota, ambil dana di bank, rapat di kecamatan" required>{{ old('keperluan') }}</textarea>
                    <span class="hint">Wajib diisi.</span>
                </div>
                <div class="field">
                    <label for="driver_nama">Driver</label>
                    <input type="text" id="driver_nama" name="driver_nama" value="{{ old('driver_nama') }}" list="daftar-pengguna" class="input" maxlength="120" placeholder="Pilih dari daftar atau tulis nama" required>
                </div>
                <div class="field">
                    <label for="km_berangkat">KM Sebelum Berangkat <span class="opsional label">(opsional)</span></label>
                    <input type="number" id="km_berangkat" name="km_berangkat" value="{{ old('km_berangkat') }}" min="0" step="0.1" class="input" placeholder="Contoh: 12500">
                </div>
                <div class="field">
                    <label for="km_kembali">KM Setelah Sampai <span class="opsional label">(opsional)</span></label>
                    <input type="number" id="km_kembali" name="km_kembali" value="{{ old('km_kembali') }}" min="0" step="0.1" class="input" placeholder="Contoh: 12548">
                    <span class="hint">Tidak boleh lebih kecil dari KM sebelum berangkat.</span>
                </div>
                <div class="field">
                    <label for="jarak_tempuh">Jarak Tempuh (otomatis)</label>
                    <input type="text" id="jarak_tempuh" value="-" class="input" readonly tabindex="-1">
                    <span class="hint">Diisi otomatis bila kedua KM terisi.</span>
                </div>
                <div class="field">
                    <label for="biaya">Biaya Bahan Bakar / Lain-lain <span class="opsional label">(opsional)</span></label>
                    <input type="number" id="biaya" name="biaya" value="{{ old('biaya') }}" min="0" step="100" class="input" placeholder="0">
                </div>
                <div class="field">
                    <label for="ketua_nama">Mengetahui, Ketua Koperasi</label>
                    <input type="text" id="ketua_nama" name="ketua_nama" value="{{ old('ketua_nama', $ketuaDefault) }}" list="daftar-pengguna" class="input" maxlength="120">
                </div>
                <div class="field">
                    <label for="manager_nama">Manager</label>
                    <input type="text" id="manager_nama" name="manager_nama" value="{{ old('manager_nama', $managerDefault) }}" list="daftar-pengguna" class="input" maxlength="120" placeholder="Pilih pengurus/pegawai atau tulis nama">
                </div>
                <div class="field field--full">
                    <label for="keterangan">Keterangan <span class="opsional label">(opsional)</span></label>
                    <textarea id="keterangan" name="keterangan" class="input" rows="2" maxlength="1000">{{ old('keterangan') }}</textarea>
                </div>
            </div>

            <datalist id="daftar-pengguna">
                @foreach ($pengguna as $p)
                    <option value="{{ $p->name }}">{{ $p->roleLabel() }}</option>
                @endforeach
            </datalist>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Perjalanan</button>
                <a href="{{ route('assets.trips.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>
    </div>

    <script>
        (function () {
            var berangkat = document.getElementById('km_berangkat');
            var kembali = document.getElementById('km_kembali');
            var jarak = document.getElementById('jarak_tempuh');
            if (!berangkat || !kembali || !jarak) { return; }
            function hitung() {
                var a = berangkat.value === '' ? null : parseFloat(berangkat.value);
                var b = kembali.value === '' ? null : parseFloat(kembali.value);
                if (a === null || b === null || isNaN(a) || isNaN(b)) { jarak.value = '-'; return; }
                var d = b - a;
                jarak.value = d < 0 ? 'KM tidak valid' : (Math.round(d * 100) / 100).toString().replace('.', ',') + ' km';
            }
            berangkat.addEventListener('input', hitung);
            kembali.addEventListener('input', hitung);
            hitung();
        })();
    </script>
@endsection
