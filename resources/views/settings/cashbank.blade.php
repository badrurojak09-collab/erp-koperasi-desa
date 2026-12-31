@extends('layouts.app')

@section('title', 'Pengaturan Kas & Bank')
@section('crumb', 'Pengaturan / Kas & Bank')

@php
    $nilai = fn (string $key, $default = '') => old($key, $koperasi[$key] ?? $default);
    $default = config('koperasi.default', []);
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>Pengaturan Kas &amp; Bank</h1>
            <p class="page-head__sub">Atur akun kas dan bank bawaan, format nomor bukti transfer, judul dokumen cetak, serta nama penandatangan bendahara dan ketua.</p>
        </div>
        <div class="page-head__actions">
            <button type="submit" form="form-kas-bank" class="btn btn--primary"><x-icon name="check" /> Simpan Pengaturan</button>
        </div>
    </div>

    @include('settings._tabs')

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ route('settings.cashbank.update') }}" id="form-kas-bank" novalidate>
        @csrf
        @method('PUT')

        <div class="card">
            <div class="section-title"><span class="num">1</span><h2>Akun Bawaan &amp; Nomor Bukti</h2></div>
            <div class="form-grid">
                <div class="field">
                    <label for="kas_akun_kas_default">Akun Kas Bawaan</label>
                    @php $nilaiKas = (string) $nilai('kas_akun_kas_default', $default['kas_akun_kas_default'] ?? ''); @endphp
                    <select id="kas_akun_kas_default" name="kas_akun_kas_default" class="select @error('kas_akun_kas_default') is-invalid @enderror">
                        <option value="">Ikuti akun standar ({{ $default['kas_akun_kas_default'] ?? '1-1101' }})</option>
                        @foreach ($akun as $a)
                            <option value="{{ $a->kode }}" @selected($nilaiKas === (string) $a->kode || $nilaiKas === (string) $a->id)>{{ $a->kode }} — {{ $a->nama }}</option>
                        @endforeach
                    </select>
                    <span class="hint">Dipakai sebagai akun kas default pada formulir buku kas, transfer, dan arus kas.</span>
                    @error('kas_akun_kas_default') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="kas_akun_bank_default">Akun Bank Bawaan</label>
                    @php $nilaiBank = (string) $nilai('kas_akun_bank_default', $default['kas_akun_bank_default'] ?? ''); @endphp
                    <select id="kas_akun_bank_default" name="kas_akun_bank_default" class="select @error('kas_akun_bank_default') is-invalid @enderror">
                        <option value="">Ikuti akun standar ({{ $default['kas_akun_bank_default'] ?? '1-1102' }})</option>
                        @foreach ($akun as $a)
                            <option value="{{ $a->kode }}" @selected($nilaiBank === (string) $a->kode || $nilaiBank === (string) $a->id)>{{ $a->kode }} — {{ $a->nama }}</option>
                        @endforeach
                    </select>
                    <span class="hint">Dipakai sebagai akun bank default pada formulir transfer dan rekonsiliasi.</span>
                    @error('kas_akun_bank_default') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="kas_format_nomor_transfer">Format Nomor Bukti Transfer</label>
                    <input type="text" id="kas_format_nomor_transfer" name="kas_format_nomor_transfer" value="{{ $nilai('kas_format_nomor_transfer', $default['kas_format_nomor_transfer'] ?? 'TRF-{tahun}{bulan}-{urut}') }}" class="input @error('kas_format_nomor_transfer') is-invalid @enderror" maxlength="60" required>
                    <span class="hint">Token yang tersedia: <code>{tahun}</code>, <code>{bulan}</code>, <code>{tanggal}</code>, <code>{urut}</code>. Contoh: TRF-{tahun}{bulan}-{urut} &rarr; TRF-202612-0001.</span>
                    @error('kas_format_nomor_transfer') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title"><span class="num">2</span><h2>Judul Dokumen Cetak</h2></div>
            <div class="form-grid">
                <div class="field">
                    <label for="kas_judul_buku">Judul Cetak Buku Kas / Bank</label>
                    <input type="text" id="kas_judul_buku" name="kas_judul_buku" value="{{ $nilai('kas_judul_buku', $default['kas_judul_buku'] ?? 'BUKU KAS / BANK') }}" class="input @error('kas_judul_buku') is-invalid @enderror" maxlength="100" required>
                    @error('kas_judul_buku') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="kas_judul_transfer">Judul Cetak Bukti Transfer</label>
                    <input type="text" id="kas_judul_transfer" name="kas_judul_transfer" value="{{ $nilai('kas_judul_transfer', $default['kas_judul_transfer'] ?? 'BUKTI TRANSFER ANTAR KAS / BANK') }}" class="input @error('kas_judul_transfer') is-invalid @enderror" maxlength="100" required>
                    @error('kas_judul_transfer') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="kas_judul_rekonsiliasi">Judul Cetak Lembar Rekonsiliasi</label>
                    <input type="text" id="kas_judul_rekonsiliasi" name="kas_judul_rekonsiliasi" value="{{ $nilai('kas_judul_rekonsiliasi', $default['kas_judul_rekonsiliasi'] ?? 'LEMBAR REKONSILIASI BANK') }}" class="input @error('kas_judul_rekonsiliasi') is-invalid @enderror" maxlength="100" required>
                    @error('kas_judul_rekonsiliasi') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="kas_judul_arus_kas">Judul Cetak Laporan Arus Kas</label>
                    <input type="text" id="kas_judul_arus_kas" name="kas_judul_arus_kas" value="{{ $nilai('kas_judul_arus_kas', $default['kas_judul_arus_kas'] ?? 'LAPORAN ARUS KAS') }}" class="input @error('kas_judul_arus_kas') is-invalid @enderror" maxlength="100" required>
                    @error('kas_judul_arus_kas') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title"><span class="num">3</span><h2>Penandatangan Dokumen</h2></div>
            <div class="form-grid">
                <div class="field">
                    <label for="kas_bendahara_nama">Nama Bendahara Penandatangan <span class="opsional">(opsional)</span></label>
                    <input type="text" id="kas_bendahara_nama" name="kas_bendahara_nama" value="{{ $nilai('kas_bendahara_nama') }}" class="input @error('kas_bendahara_nama') is-invalid @enderror" maxlength="120" placeholder="{{ $koperasi['bendahara_nama'] ?? 'Nama bendahara' }}">
                    <span class="hint">Kosongkan untuk memakai nama bendahara di profil koperasi ({{ $koperasi['bendahara_nama'] ?? '-' }}).</span>
                    @error('kas_bendahara_nama') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="kas_ketua_nama">Nama Ketua Penandatangan <span class="opsional">(opsional)</span></label>
                    <input type="text" id="kas_ketua_nama" name="kas_ketua_nama" value="{{ $nilai('kas_ketua_nama') }}" class="input @error('kas_ketua_nama') is-invalid @enderror" maxlength="120" placeholder="{{ $koperasi['ketua_nama'] ?? 'Nama ketua' }}">
                    <span class="hint">Kosongkan untuk memakai nama ketua di profil koperasi ({{ $koperasi['ketua_nama'] ?? '-' }}).</span>
                    @error('kas_ketua_nama') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Pengaturan</button>
                <a href="{{ route('cashbank.index') }}" class="btn btn--ghost">Kembali ke Kas &amp; Bank</a>
            </div>
        </div>
    </form>
@endsection
