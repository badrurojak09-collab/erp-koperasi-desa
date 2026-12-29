@extends('layouts.app')

@section('title', $info['judul'])
@section('crumb', $info['judul'])

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $info['judul'] }}</h1>
            <p class="page-head__sub">{{ $info['deskripsi'] }}</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('dashboard') }}" class="btn btn--ghost">
                <x-icon name="arrow-left" /> Kembali ke Dasbor
            </a>
        </div>
    </div>

    <div class="card soon">
        <div class="soon__icon">
            <x-icon :name="$info['ikon'] ?? 'sparkle'" />
        </div>
        <div style="margin-bottom: 10px;">
            <span class="badge badge--role">Modul potongan berikutnya</span>
        </div>
        <h2>Modul {{ $info['judul'] }} siap diisi</h2>
        <p>
            Menu, hak akses, dan kerangka halaman sudah disiapkan. Fitur utama modul ini
            dikerjakan pada potongan berikutnya.
        </p>

        <ul class="soon__list">
            @foreach ($info['rencana'] ?? [] as $rencana)
                <li>
                    <x-icon name="check-circle" />
                    <span>{{ $rencana }}</span>
                </li>
            @endforeach
        </ul>
    </div>
@endsection
