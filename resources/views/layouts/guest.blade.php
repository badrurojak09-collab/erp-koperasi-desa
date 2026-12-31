@php
    use App\Support\Pengaturan;

    $koperasi = Pengaturan::semua();
    $variabel = Pengaturan::variabelTampilan();
    $judulHalaman = trim($__env->yieldContent('title', 'Masuk'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="{{ $variabel['--accent'] ?? '#1f5d43' }}">
    <title>{{ $judulHalaman }} &middot; {{ $koperasi['nama_koperasi'] }}</title>
    <style>
        :root {
            @foreach ($variabel as $nama => $nilai)
                {{ $nama }}: {{ $nilai }};
            @endforeach
        }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="auth-page">
        @yield('content')
        <div class="auth-foot">
            &copy; {{ date('Y') }} {{ $koperasi['nama_koperasi'] }} &middot; ERP Koperasi Desa
        </div>
    </div>
</body>
</html>
