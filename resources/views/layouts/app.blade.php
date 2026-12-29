@php
    use App\Support\Pengaturan;

    $koperasi = Pengaturan::semua();
    $variabel = Pengaturan::variabelTampilan();
    $pengguna = auth()->user();
    $judulHalaman = trim($__env->yieldContent('title', 'Dasbor'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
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
    <div class="app-shell">
        <aside class="sidebar" id="sidebar" aria-label="Menu utama">
            <div class="sidebar__brand">
                <div class="sidebar__emblem">
                    @if (! empty($koperasi['logo_path']))
                        <img src="{{ asset($koperasi['logo_path']) }}" alt="Logo {{ $koperasi['nama_koperasi'] }}">
                    @else
                        {{ mb_strtoupper(mb_substr($koperasi['nama_koperasi'], 0, 1)) }}
                    @endif
                </div>
                <div>
                    <div class="sidebar__name">{{ $koperasi['nama_koperasi'] }}</div>
                    <div class="sidebar__tag">ERP Koperasi Desa</div>
                </div>
            </div>

            <nav class="sidebar__nav">
                <div class="nav-label">Utama</div>
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                    <x-icon name="dashboard" /> Dasbor
                </a>

                @can('members.view')
                    <div class="nav-label">Keanggotaan</div>
                    <a href="{{ route('members.index') }}" class="nav-link {{ request()->routeIs('members.*') ? 'is-active' : '' }}">
                        <x-icon name="members" /> Data Anggota
                    </a>
                @endcan

                @php
                    $menuOperasional = collect(config('akses.modul', []))->only([]);
                    $menuKeuangan = collect(config('akses.modul', []))->only(['kas-akuntansi']);
                    $menuUsaha = collect(config('akses.modul', []))->only(['unit-usaha']);
                    $menuLaporan = collect(config('akses.modul', []))->only(['laporan']);
                @endphp

                @if (auth()->user()->hasPermission('savings.view') || auth()->user()->hasPermission('loans.view') || $menuOperasional->contains(fn ($d) => auth()->user()->hasPermission($d['izin'])))
                    <div class="nav-label">Simpan Pinjam</div>
                    @can('savings.view')
                        <a href="{{ route('savings.index') }}" class="nav-link {{ request()->routeIs('savings.*') ? 'is-active' : '' }}">
                            <x-icon name="savings" /> Simpanan
                        </a>
                    @endcan
                    @can('loans.view')
                        <a href="{{ route('loans.index') }}" class="nav-link {{ request()->routeIs('loans.*') ? 'is-active' : '' }}">
                            <x-icon name="loans" /> Pinjaman
                        </a>
                    @endcan
                    @foreach ($menuOperasional as $slug => $definisi)
                        @can($definisi['izin'])
                            <a href="{{ route('modul.' . $slug) }}" class="nav-link {{ request()->routeIs('modul.' . $slug) ? 'is-active' : '' }}">
                                <x-icon :name="$definisi['ikon']" /> {{ $definisi['judul'] }}
                                <span class="nav-badge">Segera</span>
                            </a>
                        @endcan
                    @endforeach
                @endif

                @if ($menuKeuangan->contains(fn ($d) => auth()->user()->hasPermission($d['izin'])) || $menuUsaha->contains(fn ($d) => auth()->user()->hasPermission($d['izin'])))
                    <div class="nav-label">Keuangan &amp; Usaha</div>
                    @foreach ($menuKeuangan as $slug => $definisi)
                        @can($definisi['izin'])
                            <a href="{{ route('modul.' . $slug) }}" class="nav-link {{ request()->routeIs('modul.' . $slug) ? 'is-active' : '' }}">
                                <x-icon :name="$definisi['ikon']" /> {{ $definisi['judul'] }}
                                <span class="nav-badge">Segera</span>
                            </a>
                        @endcan
                    @endforeach
                    @foreach ($menuUsaha as $slug => $definisi)
                        @can($definisi['izin'])
                            <a href="{{ route('modul.' . $slug) }}" class="nav-link {{ request()->routeIs('modul.' . $slug) ? 'is-active' : '' }}">
                                <x-icon :name="$definisi['ikon']" /> {{ $definisi['judul'] }}
                                <span class="nav-badge">Segera</span>
                            </a>
                        @endcan
                    @endforeach
                @endif

                @if ($menuLaporan->contains(fn ($d) => auth()->user()->hasPermission($d['izin'])))
                    <div class="nav-label">Pelaporan</div>
                    @foreach ($menuLaporan as $slug => $definisi)
                        @can($definisi['izin'])
                            <a href="{{ route('modul.' . $slug) }}" class="nav-link {{ request()->routeIs('modul.' . $slug) ? 'is-active' : '' }}">
                                <x-icon :name="$definisi['ikon']" /> {{ $definisi['judul'] }}
                                <span class="nav-badge">Segera</span>
                            </a>
                        @endcan
                    @endforeach
                @endif

                @canany(['users.view', 'settings.view'])
                    <div class="nav-label">Administrasi</div>
                    @can('users.view')
                        <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'is-active' : '' }}">
                            <x-icon name="users" /> Pengguna
                        </a>
                    @endcan
                    @can('settings.view')
                        <a href="{{ route('settings.index') }}" class="nav-link {{ request()->routeIs('settings.*') ? 'is-active' : '' }}">
                            <x-icon name="settings" /> Pengaturan
                        </a>
                    @endcan
                @endcanany
            </nav>

            <div class="sidebar__foot">
                <div class="sidebar__user">
                    <div class="sidebar__avatar">{{ $pengguna->inisial() }}</div>
                    <div>
                        <strong>{{ $pengguna->name }}</strong>
                        {{ $pengguna->roleLabel() }}
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="sidebar__logout">
                        <x-icon name="logout" /> Keluar
                    </button>
                </form>
            </div>
        </aside>

        <div class="sidebar-overlay"></div>

        <div class="main">
            <header class="topbar">
                <button type="button" class="topbar__menu" data-sidebar-toggle aria-label="Buka atau tutup menu">
                    <x-icon name="menu" />
                </button>
                <div class="topbar__crumb">
                    ERP Koperasi Desa / <strong>@yield('crumb', $judulHalaman)</strong>
                </div>
                <div class="topbar__right">
                    <span class="pill pill--tahun">
                        <x-icon name="calendar" /> Tahun Buku <strong>{{ $koperasi['tahun_buku'] }}</strong>
                    </span>
                    <a href="{{ route('password.edit') }}" class="topbar__user" title="Ganti kata sandi">
                        <span class="topbar__user-avatar">{{ $pengguna->inisial() }}</span>
                        <span class="topbar__user-text">
                            {{ $pengguna->name }}
                            <span>{{ $pengguna->roleLabel() }}</span>
                        </span>
                    </a>
                </div>
            </header>

            <main class="content">
                @if (session('status'))
                    <div class="alert alert--success is-dismissible" role="status">
                        <x-icon name="check-circle" />
                        <div>{{ session('status') }}</div>
                    </div>
                @endif

                @if ($errors->has('umum'))
                    <div class="alert alert--error" role="alert">
                        <x-icon name="alert" />
                        <div>{{ $errors->first('umum') }}</div>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
