@extends('layouts.app')

@section('title', 'Pengaturan Penggajian')
@section('crumb', 'Pengaturan / Penggajian')

@php
    $nilai = fn (string $key, $default = '') => old($key, $koperasi[$key] ?? $default);
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>Pengaturan Penggajian</h1>
            <p class="page-head__sub">Atur komponen gaji default, judul dokumen slip dan rekap, serta nama bendahara dan ketua sebagai penandatangan dokumen penggajian.</p>
        </div>
        <div class="page-head__actions">
            <button type="submit" form="form-penggajian" class="btn btn--primary"><x-icon name="check" /> Simpan Pengaturan</button>
        </div>
    </div>

    @include('settings._tabs')

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ route('settings.payroll.update') }}" id="form-penggajian" novalidate>
        @csrf
        @method('PUT')

        <div class="card">
            <div class="section-title">
                <span class="num">1</span>
                <h2>Komponen Gaji Default</h2>
            </div>
            <p class="hint" style="margin-bottom: 12px;">Nilai default dipakai saat pegawai baru ditambahkan dan memperbarui nominal default komponen master yang sesuai. Nilai per pegawai tetap diatur di halaman Gaji &amp; Komponen.</p>
            <div class="form-grid">
                <div class="field">
                    <label for="gaji_pokok_default">Gaji Pokok Default per Bulan</label>
                    <input type="number" id="gaji_pokok_default" name="gaji_pokok_default" value="{{ $nilai('gaji_pokok_default', 1500000) }}" class="input @error('gaji_pokok_default') is-invalid @enderror" min="0" step="1000" required>
                    @error('gaji_pokok_default') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="gaji_tunjangan_jabatan_default">Tunjangan Jabatan Default</label>
                    <input type="number" id="gaji_tunjangan_jabatan_default" name="gaji_tunjangan_jabatan_default" value="{{ $nilai('gaji_tunjangan_jabatan_default', 300000) }}" class="input @error('gaji_tunjangan_jabatan_default') is-invalid @enderror" min="0" step="1000" required>
                    @error('gaji_tunjangan_jabatan_default') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="gaji_tunjangan_transport_default">Tunjangan Transport Default</label>
                    <input type="number" id="gaji_tunjangan_transport_default" name="gaji_tunjangan_transport_default" value="{{ $nilai('gaji_tunjangan_transport_default', 150000) }}" class="input @error('gaji_tunjangan_transport_default') is-invalid @enderror" min="0" step="1000" required>
                    @error('gaji_tunjangan_transport_default') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="gaji_tunjangan_komunikasi_default">Tunjangan Komunikasi Default</label>
                    <input type="number" id="gaji_tunjangan_komunikasi_default" name="gaji_tunjangan_komunikasi_default" value="{{ $nilai('gaji_tunjangan_komunikasi_default', 100000) }}" class="input @error('gaji_tunjangan_komunikasi_default') is-invalid @enderror" min="0" step="1000" required>
                    @error('gaji_tunjangan_komunikasi_default') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="gaji_potongan_bpjs_default">Potongan BPJS / Kesehatan Default</label>
                    <input type="number" id="gaji_potongan_bpjs_default" name="gaji_potongan_bpjs_default" value="{{ $nilai('gaji_potongan_bpjs_default', 100000) }}" class="input @error('gaji_potongan_bpjs_default') is-invalid @enderror" min="0" step="1000" required>
                    @error('gaji_potongan_bpjs_default') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="gaji_potongan_koperasi_default">Potongan Koperasi Default</label>
                    <input type="number" id="gaji_potongan_koperasi_default" name="gaji_potongan_koperasi_default" value="{{ $nilai('gaji_potongan_koperasi_default', 50000) }}" class="input @error('gaji_potongan_koperasi_default') is-invalid @enderror" min="0" step="1000" required>
                    @error('gaji_potongan_koperasi_default') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title">
                <span class="num">2</span>
                <h2>Dokumen &amp; Penandatangan</h2>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="gaji_judul_slip">Judul Dokumen Slip Gaji</label>
                    <input type="text" id="gaji_judul_slip" name="gaji_judul_slip" value="{{ $nilai('gaji_judul_slip', 'SLIP GAJI PEGAWAI') }}" class="input @error('gaji_judul_slip') is-invalid @enderror" maxlength="100" required>
                    @error('gaji_judul_slip') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="gaji_judul_rekap">Judul Dokumen Rekap Gaji</label>
                    <input type="text" id="gaji_judul_rekap" name="gaji_judul_rekap" value="{{ $nilai('gaji_judul_rekap', 'REKAP GAJI PEGAWAI') }}" class="input @error('gaji_judul_rekap') is-invalid @enderror" maxlength="100" required>
                    @error('gaji_judul_rekap') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="gaji_bendahara_nama">Nama Bendahara Penandatangan <span class="opsional">(opsional)</span></label>
                    <input type="text" id="gaji_bendahara_nama" name="gaji_bendahara_nama" value="{{ $nilai('gaji_bendahara_nama') }}" class="input @error('gaji_bendahara_nama') is-invalid @enderror" maxlength="120" placeholder="{{ $koperasi['bendahara_nama'] ?? 'Nama bendahara' }}">
                    <span class="hint">Kosongkan untuk memakai nama bendahara di profil koperasi ({{ $koperasi['bendahara_nama'] ?? '-' }}).</span>
                    @error('gaji_bendahara_nama') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="gaji_ketua_nama">Nama Ketua Penandatangan <span class="opsional">(opsional)</span></label>
                    <input type="text" id="gaji_ketua_nama" name="gaji_ketua_nama" value="{{ $nilai('gaji_ketua_nama') }}" class="input @error('gaji_ketua_nama') is-invalid @enderror" maxlength="120" placeholder="{{ $koperasi['ketua_nama'] ?? 'Nama ketua' }}">
                    <span class="hint">Kosongkan untuk memakai nama ketua di profil koperasi ({{ $koperasi['ketua_nama'] ?? '-' }}). Tampil di rekap gaji dan laporan.</span>
                    @error('gaji_ketua_nama') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Pengaturan</button>
                <a href="{{ route('payroll.periods.index') }}" class="btn btn--ghost">Kembali ke Periode Gaji</a>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="card__head">
            <div>
                <h2>Komponen Gaji Master Saat Ini</h2>
                <p>Nominal default di atas memperbarui komponen dengan kode yang sesuai.</p>
            </div>
            <a href="{{ route('payroll.components.index') }}" class="card__link">Kelola Komponen &rarr;</a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Komponen</th><th>Jenis</th><th class="num">Nominal Default</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($komponen as $k)
                        <tr>
                            <td><span class="table__name">{{ $k->nama }}</span><span class="table__sub">{{ $k->kode }}</span></td>
                            <td><span class="badge badge--{{ $k->jenisBadge() }}">{{ $k->jenisLabel() }}</span></td>
                            <td class="num">{{ rupiah($k->nominal_default) }}</td>
                            <td><span class="badge badge--{{ $k->aktif ? 'aktif' : 'nonaktif' }}">{{ $k->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
