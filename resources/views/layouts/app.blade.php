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
    <meta name="theme-color" content="{{ $variabel['--sidebar-bg'] ?? '#143a2b' }}">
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
    <a href="#konten-utama" class="skip-link">Lewati ke konten</a>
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
                <div class="sidebar__brand-text">
                    <div class="sidebar__name">{{ $koperasi['nama_koperasi'] }}</div>
                    <div class="sidebar__tag">ERP Koperasi Desa</div>
                </div>
                <button type="button" class="sidebar__close" data-sidebar-close aria-label="Tutup menu">
                    <x-icon name="close" />
                </button>
            </div>

            <nav class="sidebar__nav" aria-label="Navigasi utama">
                <div class="nav-label">Utama</div>
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                    <x-icon name="dashboard" /> Dasbor
                </a>

                @can('accounting.view')
                    <div class="nav-label">Akuntansi &amp; Kas</div>
                    <a href="{{ route('accounting.index') }}" class="nav-link {{ request()->routeIs('accounting.index') ? 'is-active' : '' }}">
                        <x-icon name="accounting" /> Ringkasan Akuntansi
                    </a>
                    <a href="{{ route('accounting.cashbook') }}" class="nav-link {{ request()->routeIs('accounting.cashbook*') || request()->routeIs('accounting.cash.*') ? 'is-active' : '' }}">
                        <x-icon name="savings" /> Buku Kas
                    </a>
                    <a href="{{ route('accounting.journals.index') }}" class="nav-link {{ request()->routeIs('accounting.journals.*') ? 'is-active' : '' }}">
                        <x-icon name="file" /> Jurnal Umum
                    </a>
                    <a href="{{ route('accounting.reports.index') }}" class="nav-link {{ request()->routeIs('accounting.reports.*') ? 'is-active' : '' }}">
                        <x-icon name="reports" /> Laporan Keuangan
                    </a>
                    <a href="{{ route('accounting.shu.index') }}" class="nav-link {{ request()->routeIs('accounting.shu.*') ? 'is-active' : '' }}">
                        <x-icon name="sparkle" /> SHU Tahunan
                    </a>
                    @can('accounting.journal')
                        <a href="{{ route('accounting.accounts.index') }}" class="nav-link {{ request()->routeIs('accounting.accounts.*') ? 'is-active' : '' }}">
                            <x-icon name="settings" /> Bagan Akun
                        </a>
                        <a href="{{ route('accounting.closing.index') }}" class="nav-link {{ request()->routeIs('accounting.closing.*') ? 'is-active' : '' }}">
                            <x-icon name="lock" /> Tutup Buku
                        </a>
                    @endcan
                @endcan

                @can('cashbank.view')
                    <div class="nav-label">Kas &amp; Bank</div>
                    <a href="{{ route('cashbank.index') }}" class="nav-link {{ request()->routeIs('cashbank.index') ? 'is-active' : '' }}">
                        <x-icon name="accounting" /> Ringkasan Kas &amp; Bank
                    </a>
                    <a href="{{ route('cashbank.book') }}" class="nav-link {{ request()->routeIs('cashbank.book*') ? 'is-active' : '' }}">
                        <x-icon name="savings" /> Buku Kas / Bank
                    </a>
                    <a href="{{ route('cashbank.accounts.index') }}" class="nav-link {{ request()->routeIs('cashbank.accounts.*') ? 'is-active' : '' }}">
                        <x-icon name="settings" /> Akun Kas / Bank
                    </a>
                    <a href="{{ route('cashbank.transfers.index') }}" class="nav-link {{ request()->routeIs('cashbank.transfers.*') ? 'is-active' : '' }}">
                        <x-icon name="upload" /> Transfer Antar Kas
                    </a>
                    <a href="{{ route('cashbank.reconciliations.index') }}" class="nav-link {{ request()->routeIs('cashbank.reconciliations.*') ? 'is-active' : '' }}">
                        <x-icon name="clipboard" /> Rekonsiliasi Bank
                    </a>
                    <a href="{{ route('cashbank.cashflow.index') }}" class="nav-link {{ request()->routeIs('cashbank.cashflow.*') ? 'is-active' : '' }}">
                        <x-icon name="reports" /> Laporan Arus Kas
                    </a>
                    @can('settings.manage')
                        <a href="{{ route('settings.cashbank.index') }}" class="nav-link {{ request()->routeIs('settings.cashbank.*') ? 'is-active' : '' }}">
                            <x-icon name="settings" /> Pengaturan Kas &amp; Bank
                        </a>
                    @endcan
                @endcan

                @can('inventory.view')
                    <div class="nav-label">Inventaris Kantor</div>
                    <a href="{{ route('inventory.index') }}" class="nav-link {{ request()->routeIs('inventory.index') ? 'is-active' : '' }}">
                        <x-icon name="dashboard" /> Ringkasan Inventaris
                    </a>
                    <a href="{{ route('inventory.items.index') }}" class="nav-link {{ request()->routeIs('inventory.items.*') ? 'is-active' : '' }}">
                        <x-icon name="clipboard" /> Master Barang
                    </a>
                    <a href="{{ route('inventory.receipts.index') }}" class="nav-link {{ request()->routeIs('inventory.receipts.*') ? 'is-active' : '' }}">
                        <x-icon name="download" /> Penerimaan Barang
                    </a>
                    <a href="{{ route('inventory.requests.index') }}" class="nav-link {{ request()->routeIs('inventory.requests.*') ? 'is-active' : '' }}">
                        <x-icon name="file" /> Permintaan Barang
                    </a>
                    <a href="{{ route('inventory.issues.index') }}" class="nav-link {{ request()->routeIs('inventory.issues.*') ? 'is-active' : '' }}">
                        <x-icon name="upload" /> Pengeluaran Langsung
                    </a>
                    <a href="{{ route('inventory.adjustments.index') }}" class="nav-link {{ request()->routeIs('inventory.adjustments.*') ? 'is-active' : '' }}">
                        <x-icon name="edit" /> Koreksi Stok
                    </a>
                    <a href="{{ route('inventory.reports.stock') }}" class="nav-link {{ request()->routeIs('inventory.reports.stock*') ? 'is-active' : '' }}">
                        <x-icon name="reports" /> Laporan Stok
                    </a>
                    <a href="{{ route('inventory.reports.mutation') }}" class="nav-link {{ request()->routeIs('inventory.reports.mutation*') ? 'is-active' : '' }}">
                        <x-icon name="reports" /> Laporan Mutasi
                    </a>
                    @can('settings.manage')
                        <a href="{{ route('settings.inventory.index') }}" class="nav-link {{ request()->routeIs('settings.inventory.*') ? 'is-active' : '' }}">
                            <x-icon name="settings" /> Pengaturan Inventaris
                        </a>
                    @endcan
                @endcan

                @if (auth()->user()->hasPermission('members.view') || auth()->user()->hasPermission('savings.view') || auth()->user()->hasPermission('wa.view'))
                    <div class="nav-label">Anggota &amp; Simpanan</div>
                    @can('members.view')
                        <a href="{{ route('members.index') }}" class="nav-link {{ request()->routeIs('members.*') ? 'is-active' : '' }}">
                            <x-icon name="members" /> Data Anggota
                        </a>
                    @endcan
                    @can('savings.view')
                        <a href="{{ route('savings.index') }}" class="nav-link {{ request()->routeIs('savings.*') ? 'is-active' : '' }}">
                            <x-icon name="savings" /> Simpanan
                        </a>
                    @endcan
                    @can('wa.view')
                        <a href="{{ route('notifications.index') }}" class="nav-link {{ request()->routeIs('notifications.*') ? 'is-active' : '' }}">
                            <x-icon name="whatsapp" /> Notifikasi WA
                            @php $antreWa = app(\App\Services\NotifikasiService::class)->jumlahAntre(); @endphp
                            @if ($antreWa > 0)
                                <span class="badge badge--menunggu badge--tanpa-titik nav-link__badge">{{ $antreWa }}</span>
                            @endif
                        </a>
                    @endcan
                @endif

                @can('loans.view')
                    <div class="nav-label">Pinjaman</div>
                    <a href="{{ route('loans.index') }}" class="nav-link {{ request()->routeIs('loans.*') ? 'is-active' : '' }}">
                        <x-icon name="loans" /> Pinjaman
                    </a>
                @endcan

                @can('payroll.view')
                    <div class="nav-label">Penggajian</div>
                    <a href="{{ route('payroll.employees.index') }}" class="nav-link {{ request()->routeIs('payroll.employees.*') ? 'is-active' : '' }}">
                        <x-icon name="users" /> Pegawai
                    </a>
                    <a href="{{ route('payroll.components.index') }}" class="nav-link {{ request()->routeIs('payroll.components.*') ? 'is-active' : '' }}">
                        <x-icon name="savings" /> Komponen Gaji
                    </a>
                    <a href="{{ route('payroll.periods.index') }}" class="nav-link {{ request()->routeIs('payroll.periods.*') ? 'is-active' : '' }}">
                        <x-icon name="calendar" /> Periode Gaji
                    </a>
                    <a href="{{ route('payroll.reports.index') }}" class="nav-link {{ request()->routeIs('payroll.reports.*') ? 'is-active' : '' }}">
                        <x-icon name="reports" /> Laporan Gaji
                    </a>
                    @can('payroll.manage')
                        <a href="{{ route('settings.payroll.index') }}" class="nav-link {{ request()->routeIs('settings.payroll.*') ? 'is-active' : '' }}">
                            <x-icon name="settings" /> Pengaturan Gaji
                        </a>
                    @endcan
                @endcan

                @can('letters.view')
                    <div class="nav-label">Persuratan</div>
                    <a href="{{ route('letters.index') }}" class="nav-link {{ request()->routeIs('letters.index') ? 'is-active' : '' }}">
                        <x-icon name="file" /> Ringkasan Persuratan
                    </a>
                    <a href="{{ route('letters.outgoing.index') }}" class="nav-link {{ request()->routeIs('letters.outgoing.*') ? 'is-active' : '' }}">
                        <x-icon name="upload" /> Surat Keluar
                    </a>
                    <a href="{{ route('letters.incoming.index') }}" class="nav-link {{ request()->routeIs('letters.incoming.*') ? 'is-active' : '' }}">
                        <x-icon name="download" /> Surat Masuk
                    </a>
                    <a href="{{ route('letters.archive.index') }}" class="nav-link {{ request()->routeIs('letters.archive.*') ? 'is-active' : '' }}">
                        <x-icon name="box" /> Arsip Surat
                    </a>
                    <a href="{{ route('letters.agenda.index') }}" class="nav-link {{ request()->routeIs('letters.agenda.*') ? 'is-active' : '' }}">
                        <x-icon name="clipboard" /> Buku Agenda
                    </a>
                    @can('letters.manage')
                        <a href="{{ route('letters.types.index') }}" class="nav-link {{ request()->routeIs('letters.types.*') ? 'is-active' : '' }}">
                            <x-icon name="settings" /> Jenis Surat
                        </a>
                    @endcan
                @endcan

                @if (auth()->user()->hasPermission('business.view') || auth()->user()->hasPermission('umkm.view') || auth()->user()->hasPermission('umkm.report'))
                    <div class="nav-label">Unit Usaha &amp; UMKM</div>
                    @can('business.view')
                        <a href="{{ route('business.index') }}" class="nav-link {{ request()->routeIs('business.index') || request()->routeIs('business.create') || request()->routeIs('business.edit') ? 'is-active' : '' }}">
                            <x-icon name="business" /> Unit Usaha
                        </a>
                        <a href="{{ route('business.sales.index') }}" class="nav-link {{ request()->routeIs('business.sales.*') ? 'is-active' : '' }}">
                            <x-icon name="cart" /> Penjualan
                        </a>
                        <a href="{{ route('business.purchases.index') }}" class="nav-link {{ request()->routeIs('business.purchases.*') ? 'is-active' : '' }}">
                            <x-icon name="download" /> Pembelian
                        </a>
                        <a href="{{ route('business.products.index') }}" class="nav-link {{ request()->routeIs('business.products.*') ? 'is-active' : '' }}">
                            <x-icon name="box" /> Produk &amp; Stok
                        </a>
                        <a href="{{ route('business.adjustments.index') }}" class="nav-link {{ request()->routeIs('business.adjustments.*') ? 'is-active' : '' }}">
                            <x-icon name="edit" /> Penyesuaian Stok
                        </a>
                        <a href="{{ route('business.deposits.index') }}" class="nav-link {{ request()->routeIs('business.deposits.*') ? 'is-active' : '' }}">
                            <x-icon name="savings" /> Setoran Kas
                        </a>
                    @endcan
                    @can('umkm.view')
                        <a href="{{ route('umkm.index') }}" class="nav-link {{ request()->routeIs('umkm.index') || request()->routeIs('umkm.create') || request()->routeIs('umkm.edit') ? 'is-active' : '' }}">
                            <x-icon name="business" /> Daftar UMKM
                        </a>
                        <a href="{{ route('umkm.products.index') }}" class="nav-link {{ request()->routeIs('umkm.products.*') ? 'is-active' : '' }}">
                            <x-icon name="box" /> Barang UMKM
                        </a>
                        <a href="{{ route('umkm.receipts.index') }}" class="nav-link {{ request()->routeIs('umkm.receipts.*') ? 'is-active' : '' }}">
                            <x-icon name="download" /> Barang Masuk UMKM
                        </a>
                        <a href="{{ route('umkm.payments.index') }}" class="nav-link {{ request()->routeIs('umkm.payments.*') ? 'is-active' : '' }}">
                            <x-icon name="savings" /> Pembayaran Pemasok
                        </a>
                    @endcan
                    @can('umkm.report')
                        <a href="{{ route('umkm.report') }}" class="nav-link {{ request()->routeIs('umkm.report*') ? 'is-active' : '' }}">
                            <x-icon name="reports" /> Laporan UMKM
                        </a>
                    @endcan
                @endif

                @canany(['assets.view', 'assets.trips.view'])
                    <div class="nav-label">Aset<span class="sr-only"> &middot; Manajemen Aset</span></div>
                    @can('assets.view')
                        <a href="{{ route('assets.index') }}" class="nav-link {{ request()->routeIs('assets.index') || request()->routeIs('assets.show') || request()->routeIs('assets.create') || request()->routeIs('assets.edit') ? 'is-active' : '' }}">
                            <x-icon name="asset" /> Daftar Aset
                        </a>
                        <a href="{{ route('assets.depreciations.index') }}" class="nav-link {{ request()->routeIs('assets.depreciations.*') ? 'is-active' : '' }}">
                            <x-icon name="calendar" /> Penyusutan
                        </a>
                        <a href="{{ route('assets.mutations.index') }}" class="nav-link {{ request()->routeIs('assets.mutations.*') ? 'is-active' : '' }}">
                            <x-icon name="edit" /> Mutasi Aset
                        </a>
                        <a href="{{ route('assets.categories.index') }}" class="nav-link {{ request()->routeIs('assets.categories.*') ? 'is-active' : '' }}">
                            <x-icon name="settings" /> Kategori Aset
                        </a>
                        <a href="{{ route('assets.report') }}" class="nav-link {{ request()->routeIs('assets.report*') ? 'is-active' : '' }}">
                            <x-icon name="reports" /> Laporan Aset
                        </a>
                    @endcan
                    @can('assets.trips.view')
                        <a href="{{ route('assets.trips.index') }}" class="nav-link {{ request()->routeIs('assets.trips.*') ? 'is-active' : '' }}">
                            <x-icon name="map-pin" /> Riwayat Perjalanan
                        </a>
                    @endcan
                @endcanany

                @can('reports.view')
                    <div class="nav-label">Laporan &amp; RAT</div>
                    <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.index') || (request()->routeIs('reports.anggota*')) || (request()->routeIs('reports.simpanan*')) || (request()->routeIs('reports.pinjaman*')) || (request()->routeIs('reports.tunggakan*')) ? 'is-active' : '' }}">
                        <x-icon name="reports" /> Laporan
                    </a>
                    <a href="{{ route('reports.rat.index') }}" class="nav-link {{ request()->routeIs('reports.rat.*') ? 'is-active' : '' }}">
                        <x-icon name="clipboard" /> RAT
                    </a>
                @endcan

                @canany(['users.manage', 'users.view', 'settings.view'])
                    <div class="nav-label">Pengaturan</div>
                    @can('users.manage')
                        <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'is-active' : '' }}">
                            <x-icon name="users" /> Pengguna
                        </a>
                        <a href="{{ route('roles.index') }}" class="nav-link {{ request()->routeIs('roles.*') ? 'is-active' : '' }}">
                            <x-icon name="lock" /> Peran
                        </a>
                    @endcan
                    @can('settings.view')
                        <a href="{{ route('settings.index') }}" class="nav-link {{ request()->routeIs('settings.index') || request()->routeIs('settings.update') ? 'is-active' : '' }}">
                            <x-icon name="settings" /> Pengaturan
                        </a>
                    @endcan
                    @can('backup.manage')
                        <a href="{{ route('settings.backup.index') }}" class="nav-link {{ request()->routeIs('settings.backup.*') ? 'is-active' : '' }}">
                            <x-icon name="download" /> Backup Database
                        </a>
                    @endcan
                    @can('logs.view')
                        <a href="{{ route('logs.index') }}" class="nav-link {{ request()->routeIs('logs.*') ? 'is-active' : '' }}">
                            <x-icon name="file" /> Log Aktivitas
                        </a>
                    @endcan
                @endcanany
            </nav>

            <div class="sidebar__foot">
                <div class="sidebar__user">
                    <div class="sidebar__avatar">{{ $pengguna->inisial() }}</div>
                    <div class="sidebar__user-text">
                        <strong>{{ $pengguna->name }}</strong>
                        <span>{{ $pengguna->roleLabel() }}</span>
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

        <div class="sidebar-overlay" data-sidebar-close></div>

        <div class="main">
            <header class="topbar">
                <button type="button" class="topbar__menu" data-sidebar-toggle aria-label="Buka atau tutup menu" aria-controls="sidebar" aria-expanded="false">
                    <x-icon name="menu" />
                </button>
                <div class="topbar__crumb">
                    <span class="topbar__crumb-root">ERP Koperasi Desa</span>
                    <span class="topbar__crumb-sep" aria-hidden="true">/</span>
                    <strong>@yield('crumb', $judulHalaman)</strong>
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

            <main class="content" id="konten-utama">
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
