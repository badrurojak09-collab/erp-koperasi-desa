@php
    $lokasiKoperasi = collect([$koperasi['desa'] ?? null, $koperasi['kecamatan'] ?? null, $koperasi['kabupaten'] ?? null])
        ->filter()
        ->implode(', ');
@endphp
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
        <p>{{ $lokasiKoperasi ?: 'ERP Koperasi Desa' }}</p>
    </div>
</div>
