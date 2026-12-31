@extends('layouts.app')

@section('title', 'Pengaturan WhatsApp')
@section('crumb', 'Pengaturan / WhatsApp')

@php
    $nilai = fn (string $key, mixed $default = '') => old($key, $koperasi[$key] ?? $default);
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>Pengaturan WhatsApp</h1>
            <p class="page-head__sub">Atur nomor WhatsApp koperasi, template pesan per kejadian, dan aktif/nonaktif notifikasi. Semua pesan hanya membuka tautan wa.me dengan teks siap kirim, tidak ada pengiriman otomatis.</p>
        </div>
        <div class="page-head__actions">
            <button type="submit" form="form-wa" class="btn btn--primary"><x-icon name="check" /> Simpan Pengaturan</button>
        </div>
    </div>

    @include('settings._tabs')

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="card" style="margin-bottom: 16px;">
        <div class="card__head">
            <div>
                <h2>Nomor &amp; Placeholder</h2>
                <p>Nomor 08xx otomatis dinormalisasi menjadi 628xx saat tautan WhatsApp dibuat.</p>
            </div>
        </div>
        <div class="form-grid">
            <div class="field">
                <label for="wa_nomor_koperasi">Nomor WhatsApp Koperasi</label>
                <input type="text" id="wa_nomor_koperasi" name="wa_nomor_koperasi" value="{{ $nilai('wa_nomor_koperasi') }}" class="input @error('wa_nomor_koperasi') is-invalid @enderror" maxlength="30" placeholder="081234567890">
                @error('wa_nomor_koperasi') <span class="error-text">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label>Placeholder yang Tersedia</label>
                <div class="btn-row" style="flex-wrap: wrap;">
                    @foreach ($placeholders as $kode => $label)
                        <span class="badge badge--tanpa-titik" title="{{ $label }}">{{ $kode }}</span>
                    @endforeach
                </div>
                <span class="hint">Gunakan placeholder di template pesan. Nilai placeholder diisi otomatis oleh sistem.</span>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('settings.wa.update') }}" id="form-wa" novalidate>
        @csrf
        @method('PUT')

        @foreach ($jenisOptions as $jenis => $label)
            <div class="card" style="margin-bottom: 14px;">
                <div class="card__head">
                    <div>
                        <h2>{{ $label }}</h2>
                        <p>Template pesan untuk kejadian {{ strtolower($label) }}.</p>
                    </div>
                    <label class="btn-row" style="gap: 6px; align-items: center; cursor: pointer;">
                        <input type="checkbox" name="wa_aktif_{{ $jenis }}" value="1" @checked((string) old('wa_aktif_'.$jenis, $nilai('wa_aktif_'.$jenis, '1')) === '1')>
                        <span>Aktif</span>
                    </label>
                </div>
                <div class="field">
                    <label for="wa_template_{{ $jenis }}">Template Pesan {{ $label }}</label>
                    <textarea id="wa_template_{{ $jenis }}" name="wa_template_{{ $jenis }}" rows="4" class="textarea @error('wa_template_'.$jenis) is-invalid @enderror" maxlength="1000" required>{{ $nilai('wa_template_'.$jenis) }}</textarea>
                    @error('wa_template_'.$jenis) <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
        @endforeach

        <div class="form-actions">
            <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Pengaturan</button>
        </div>
    </form>
@endsection
