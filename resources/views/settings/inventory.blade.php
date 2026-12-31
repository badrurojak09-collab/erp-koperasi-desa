@extends('layouts.app')

@section('title', 'Pengaturan Inventaris Kantor')
@section('crumb', 'Pengaturan / Inventaris Kantor')

@php
    $nilai = fn (string $key, $default = '') => old($key, $koperasi[$key] ?? $default);
    $default = config('koperasi.default', []);
    $penyetujuTerpilih = old('inventaris_penyetuju', $peranPenyetuju);
    if (! is_array($penyetujuTerpilih)) {
        $penyetujuTerpilih = explode(',', (string) $penyetujuTerpilih);
    }
    $penyetujuTerpilih = array_map('trim', $penyetujuTerpilih);
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>Pengaturan Inventaris Kantor</h1>
            <p class="page-head__sub">Atur prefix kode barang dan nomor dokumen, judul dokumen cetak, nama penandatangan, serta peran yang boleh menyetujui permintaan barang.</p>
        </div>
        <div class="page-head__actions">
            <button type="submit" form="form-inventaris" class="btn btn--primary"><x-icon name="check" /> Simpan Pengaturan</button>
        </div>
    </div>

    @include('settings._tabs')

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ route('settings.inventory.update') }}" id="form-inventaris" novalidate>
        @csrf
        @method('PUT')

        <div class="card">
            <div class="section-title"><span class="num">1</span><h2>Prefix Kode &amp; Nomor Dokumen</h2></div>
            <div class="form-grid">
                <div class="field">
                    <label for="inventaris_prefix_barang">Prefix Kode Barang</label>
                    <input type="text" id="inventaris_prefix_barang" name="inventaris_prefix_barang" value="{{ $nilai('inventaris_prefix_barang', $default['inventaris_prefix_barang'] ?? 'BRG-') }}" class="input @error('inventaris_prefix_barang') is-invalid @enderror" maxlength="30" required>
                    <span class="hint">Contoh: BRG- &rarr; BRG-0001.</span>
                    @error('inventaris_prefix_barang') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="inventaris_prefix_permintaan">Prefix Nomor Permintaan</label>
                    <input type="text" id="inventaris_prefix_permintaan" name="inventaris_prefix_permintaan" value="{{ $nilai('inventaris_prefix_permintaan', $default['inventaris_prefix_permintaan'] ?? 'PRM-') }}" class="input @error('inventaris_prefix_permintaan') is-invalid @enderror" maxlength="30" required>
                    <span class="hint">Contoh: PRM- &rarr; PRM-202612-0001. Token: {tahun}, {bulan}, {tanggal}.</span>
                    @error('inventaris_prefix_permintaan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="inventaris_prefix_penerimaan">Prefix Nomor Penerimaan</label>
                    <input type="text" id="inventaris_prefix_penerimaan" name="inventaris_prefix_penerimaan" value="{{ $nilai('inventaris_prefix_penerimaan', $default['inventaris_prefix_penerimaan'] ?? 'TRM-') }}" class="input @error('inventaris_prefix_penerimaan') is-invalid @enderror" maxlength="30" required>
                    @error('inventaris_prefix_penerimaan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="inventaris_prefix_pengeluaran">Prefix Nomor Pengeluaran Langsung</label>
                    <input type="text" id="inventaris_prefix_pengeluaran" name="inventaris_prefix_pengeluaran" value="{{ $nilai('inventaris_prefix_pengeluaran', $default['inventaris_prefix_pengeluaran'] ?? 'KLR-') }}" class="input @error('inventaris_prefix_pengeluaran') is-invalid @enderror" maxlength="30" required>
                    @error('inventaris_prefix_pengeluaran') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="inventaris_prefix_koreksi">Prefix Nomor Koreksi Stok</label>
                    <input type="text" id="inventaris_prefix_koreksi" name="inventaris_prefix_koreksi" value="{{ $nilai('inventaris_prefix_koreksi', $default['inventaris_prefix_koreksi'] ?? 'ADJ-') }}" class="input @error('inventaris_prefix_koreksi') is-invalid @enderror" maxlength="30" required>
                    @error('inventaris_prefix_koreksi') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title"><span class="num">2</span><h2>Aturan Penyetuju Permintaan</h2></div>
            <p class="hint" style="margin-bottom: 12px;">Permintaan barang hanya dapat disetujui atau ditolak oleh peran yang dipilih di bawah (selain super admin). Peran juga harus memiliki izin menyetujui permintaan.</p>
            <div class="form-grid">
                @foreach ($roles as $slug => $role)
                    @if ($slug === 'super_admin' || $slug === 'anggota')
                        @continue
                    @endif
                    <div class="field">
                        <label style="display: flex; align-items: center; gap: 8px; font-weight: 500;">
                            <input type="checkbox" name="inventaris_penyetuju[]" value="{{ $slug }}" @checked(in_array($slug, $penyetujuTerpilih, true))>
                            <span>{{ $role['label'] ?? $slug }}</span>
                        </label>
                        <span class="hint">{{ $role['deskripsi'] ?? '' }}</span>
                    </div>
                @endforeach
            </div>
            @error('inventaris_penyetuju') <span class="error-text">{{ $message }}</span> @enderror
        </div>

        <div class="card">
            <div class="section-title"><span class="num">3</span><h2>Judul Dokumen Cetak</h2></div>
            <div class="form-grid">
                <div class="field">
                    <label for="inventaris_judul_permintaan">Judul Bukti Permintaan Barang</label>
                    <input type="text" id="inventaris_judul_permintaan" name="inventaris_judul_permintaan" value="{{ $nilai('inventaris_judul_permintaan', $default['inventaris_judul_permintaan'] ?? 'BUKTI PERMINTAAN BARANG') }}" class="input" maxlength="100" required>
                    @error('inventaris_judul_permintaan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="inventaris_judul_terima">Judul Bukti Terima Barang</label>
                    <input type="text" id="inventaris_judul_terima" name="inventaris_judul_terima" value="{{ $nilai('inventaris_judul_terima', $default['inventaris_judul_terima'] ?? 'BUKTI TERIMA BARANG') }}" class="input" maxlength="100" required>
                    @error('inventaris_judul_terima') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="inventaris_judul_pengeluaran">Judul Bukti Pengeluaran Barang</label>
                    <input type="text" id="inventaris_judul_pengeluaran" name="inventaris_judul_pengeluaran" value="{{ $nilai('inventaris_judul_pengeluaran', $default['inventaris_judul_pengeluaran'] ?? 'BUKTI PENGELUARAN BARANG') }}" class="input" maxlength="100" required>
                    @error('inventaris_judul_pengeluaran') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="inventaris_judul_laporan_stok">Judul Laporan Stok</label>
                    <input type="text" id="inventaris_judul_laporan_stok" name="inventaris_judul_laporan_stok" value="{{ $nilai('inventaris_judul_laporan_stok', $default['inventaris_judul_laporan_stok'] ?? 'LAPORAN STOK BARANG KANTOR') }}" class="input" maxlength="100" required>
                    @error('inventaris_judul_laporan_stok') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="inventaris_judul_laporan_mutasi">Judul Laporan Mutasi Barang</label>
                    <input type="text" id="inventaris_judul_laporan_mutasi" name="inventaris_judul_laporan_mutasi" value="{{ $nilai('inventaris_judul_laporan_mutasi', $default['inventaris_judul_laporan_mutasi'] ?? 'LAPORAN MUTASI BARANG KANTOR') }}" class="input" maxlength="100" required>
                    @error('inventaris_judul_laporan_mutasi') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title"><span class="num">4</span><h2>Penandatangan Dokumen</h2></div>
            <div class="form-grid">
                <div class="field">
                    <label for="inventaris_bendahara_nama">Nama Bendahara Penandatangan <span class="opsional">(opsional)</span></label>
                    <input type="text" id="inventaris_bendahara_nama" name="inventaris_bendahara_nama" value="{{ $nilai('inventaris_bendahara_nama') }}" class="input @error('inventaris_bendahara_nama') is-invalid @enderror" maxlength="120" placeholder="{{ $koperasi['bendahara_nama'] ?? 'Nama bendahara' }}">
                    <span class="hint">Kosongkan untuk memakai nama bendahara di profil koperasi ({{ $koperasi['bendahara_nama'] ?? '-' }}).</span>
                    @error('inventaris_bendahara_nama') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="inventaris_ketua_nama">Nama Ketua Penandatangan <span class="opsional">(opsional)</span></label>
                    <input type="text" id="inventaris_ketua_nama" name="inventaris_ketua_nama" value="{{ $nilai('inventaris_ketua_nama') }}" class="input @error('inventaris_ketua_nama') is-invalid @enderror" maxlength="120" placeholder="{{ $koperasi['ketua_nama'] ?? 'Nama ketua' }}">
                    <span class="hint">Kosongkan untuk memakai nama ketua di profil koperasi ({{ $koperasi['ketua_nama'] ?? '-' }}).</span>
                    @error('inventaris_ketua_nama') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Pengaturan</button>
                <a href="{{ route('inventory.index') }}" class="btn btn--ghost">Kembali ke Inventaris</a>
            </div>
        </div>
    </form>
@endsection
