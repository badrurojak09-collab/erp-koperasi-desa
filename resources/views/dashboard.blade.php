@extends('layouts.app')

@section('title', 'Dasbor')
@section('crumb', 'Dasbor')

@php
    $ikonAksi = [
        'login' => 'key',
        'logout' => 'logout',
        'ganti_sandi' => 'lock',
        'tambah_anggota' => 'members',
        'ubah_anggota' => 'edit',
        'hapus_anggota' => 'trash',
        'impor_anggota' => 'upload',
        'ekspor_anggota' => 'download',
        'catat_simpanan' => 'savings',
        'wajib_massal' => 'calendar',
        'ajukan_koreksi' => 'edit',
        'setujui_koreksi' => 'check-circle',
        'tolak_koreksi' => 'alert',
        'ajukan_pinjaman' => 'loans',
        'periksa_pinjaman' => 'edit',
        'setujui_pinjaman' => 'check-circle',
        'tolak_pinjaman' => 'alert',
        'catat_pembayaran' => 'savings',
        'batalkan_pembayaran' => 'alert',
        'ubah_pengaturan' => 'settings',
        'tambah_pengguna' => 'user',
        'ubah_pengguna' => 'user',
        'hapus_pengguna' => 'trash',
        'tambah_akun' => 'accounting',
        'ubah_akun' => 'accounting',
        'input_kas' => 'savings',
        'jurnal_manual' => 'edit',
        'jurnal_balik' => 'edit',
        'tutup_buku' => 'lock',
        'saldo_awal' => 'lock',
        'hitung_shu' => 'sparkle',
        'finalisasi_shu' => 'check-circle',
        'tambah_unit_usaha' => 'business',
        'ubah_unit_usaha' => 'business',
        'tambah_produk' => 'box',
        'ubah_produk' => 'box',
        'penjualan_unit_usaha' => 'cart',
        'void_penjualan' => 'alert',
        'pembelian_unit_usaha' => 'download',
        'penyesuaian_stok' => 'edit',
        'setoran_unit_usaha' => 'savings',
        'tambah_kategori_aset' => 'settings',
        'ubah_kategori_aset' => 'settings',
        'tambah_aset' => 'asset',
        'ubah_aset' => 'asset',
        'jalankan_penyusutan' => 'calendar',
        'perbaikan_aset' => 'edit',
        'pindah_aset' => 'asset',
        'disposal_aset' => 'trash',
        'siapkan_rat' => 'clipboard',
        'backup' => 'download',
        'hapus_backup' => 'trash',
        'ekspor_log' => 'download',
        'reset_sandi' => 'lock',
        'reset_sandi_pengguna' => 'lock',
        'perjalanan_kendaraan' => 'map-pin',
        'selesai_perjalanan' => 'map-pin',
    ];
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>Dasbor</h1>
            <p class="page-head__sub">
                Ringkasan koperasi per {{ tanggal_indo(now()) }}.
                Selamat datang kembali, {{ auth()->user()->name }}.
            </p>
        </div>
        <div class="page-head__actions">
            @can('members.view')
                <a href="{{ route('members.index') }}" class="btn btn--ghost">Data Anggota</a>
            @endcan
            @can('savings.manage')
                <a href="{{ route('savings.create') }}" class="btn btn--ghost">
                    <x-icon name="savings" /> Catat Simpanan
                </a>
            @endcan
            @can('loans.manage')
                <a href="{{ route('loans.create') }}" class="btn btn--ghost">
                    <x-icon name="loans" /> Ajukan Pinjaman
                </a>
            @endcan
            @can('members.create')
                <a href="{{ route('members.create') }}" class="btn btn--primary">
                    <x-icon name="plus" /> Tambah Anggota
                </a>
            @endcan
        </div>
    </div>

    <div class="grid grid--stats">
        <div class="card stat">
            <div class="stat__top">
                <span class="stat__label">Jumlah Anggota</span>
                <span class="stat__icon"><x-icon name="members" /></span>
            </div>
            <div class="stat__value">{{ angka($totalAnggota) }}</div>
            <div class="stat__meta">
                <strong>{{ angka($anggotaAktif) }} aktif</strong> &middot; {{ angka($anggotaBaruBulanIni) }} baru bulan ini
            </div>
        </div>

        <div class="card stat">
            <div class="stat__top">
                <span class="stat__label">Total Simpanan</span>
                <span class="stat__icon stat__icon--gold"><x-icon name="savings" /></span>
            </div>
            <div class="stat__value stat__value--sm">{{ rupiah($totalSimpanan) }}</div>
            <div class="stat__meta">
                Simpanan bersih bulan ini: {{ rupiah($simpananBulanIni) }}
            </div>
        </div>

        <div class="card stat">
            <div class="stat__top">
                <span class="stat__label">Pinjaman Berjalan</span>
                <span class="stat__icon"><x-icon name="loans" /></span>
            </div>
            <div class="stat__value">{{ angka($pinjamanBerjalan) }} <span style="font-size: 14px; font-family: var(--font-sans); font-weight: 500; color: var(--muted);">akad</span></div>
            <div class="stat__meta">
                Sisa pokok: <strong style="color: var(--ink);">{{ rupiah($sisaPinjaman) }}</strong>
                &middot; Tunggakan: <strong style="color: var(--danger);">{{ rupiah($tunggakanPinjaman) }}</strong>
            </div>
        </div>

        <div class="card stat">
            <div class="stat__top">
                <span class="stat__label">Pinjaman Disalurkan</span>
                <span class="stat__icon stat__icon--gold"><x-icon name="reports" /></span>
            </div>
            <div class="stat__value stat__value--sm">{{ rupiah($totalPinjaman) }}</div>
            <div class="stat__meta">Akumulasi pinjaman berjalan dan lunas &middot; {{ angka($pengajuanPinjaman) }} pengajuan menunggu</div>
        </div>
    </div>

    @can('accounting.view')
        <div class="card" style="margin-bottom: 18px;">
            <div class="card__head">
                <div>
                    <h2>Kinerja Unit Usaha Tahun Ini</h2>
                    <p>Omzet, HPP, dan laba kotor penjualan unit usaha yang sah per {{ tanggal_indo(now()) }}.</p>
                </div>
                <a href="{{ route('business.sales.index') }}" class="card__link">Buka penjualan &rarr;</a>
            </div>
            <div class="summary-row summary-row--4">
                <div class="summary-box">
                    <div class="summary-box__label">Omzet Penjualan</div>
                    <div class="summary-box__value">{{ rupiah($ringkasanPenjualan['omzet']) }}</div>
                    <div class="summary-box__note">{{ angka($ringkasanPenjualan['jumlah']) }} transaksi sah</div>
                </div>
                <div class="summary-box">
                    <div class="summary-box__label">Total HPP</div>
                    <div class="summary-box__value">{{ rupiah($ringkasanPenjualan['hpp']) }}</div>
                    <div class="summary-box__note">Harga modal barang terjual</div>
                </div>
                <div class="summary-box {{ $ringkasanPenjualan['laba_kotor'] < 0 ? 'summary-box--danger' : 'summary-box--success' }}">
                    <div class="summary-box__label">Laba Kotor</div>
                    <div class="summary-box__value">{{ rupiah($ringkasanPenjualan['laba_kotor']) }}</div>
                    <div class="summary-box__note">Omzet dikurangi HPP</div>
                </div>
                <div class="summary-box">
                    <div class="summary-box__label">Total Biaya Perjalanan</div>
                    <div class="summary-box__value">{{ rupiah($ringkasanAkuntansi['biaya_perjalanan'] ?? 0) }}</div>
                    <div class="summary-box__note">Tahun berjalan, sudah dijurnal</div>
                </div>
            </div>
        </div>

        <div class="card" style="margin-bottom: 18px;">
            <div class="card__head">
                <div>
                    <h2>Kas, Laba &amp; SHU Berjalan</h2>
                    <p>Ringkasan dari jurnal akuntansi per {{ tanggal_indo(now()) }}.</p>
                </div>
                <a href="{{ route('accounting.index') }}" class="card__link">Buka akuntansi &rarr;</a>
            </div>
            <div class="summary-row summary-row--4">
                <div class="summary-box">
                    <div class="summary-box__label">Kas</div>
                    <div class="summary-box__value">{{ rupiah($ringkasanAkuntansi['kas']) }}</div>
                </div>
                <div class="summary-box">
                    <div class="summary-box__label">Bank</div>
                    <div class="summary-box__value">{{ rupiah($ringkasanAkuntansi['bank']) }}</div>
                </div>
                <div class="summary-box {{ $ringkasanAkuntansi['laba_bulan_ini'] < 0 ? 'summary-box--danger' : 'summary-box--success' }}">
                    <div class="summary-box__label">Laba / Rugi Bulan Ini</div>
                    <div class="summary-box__value">{{ rupiah($ringkasanAkuntansi['laba_bulan_ini']) }}</div>
                </div>
                <div class="summary-box {{ $ringkasanAkuntansi['shu_berjalan'] < 0 ? 'summary-box--danger' : '' }}">
                    <div class="summary-box__label">SHU Berjalan Tahun Ini</div>
                    <div class="summary-box__value">{{ rupiah($ringkasanAkuntansi['shu_berjalan']) }}</div>
                </div>
            </div>
        </div>
    @endcan

    <div class="grid grid--dashboard">
        <div class="stack">
            <div class="card">
                <div class="card__head">
                    <div>
                        <h2>Arus Simpanan &amp; Pinjaman</h2>
                        <p>Enam bulan terakhir ({{ tanggal_indo(now()->startOfMonth()->subMonths(5)) }} &ndash; {{ tanggal_indo(now()) }})</p>
                    </div>
                </div>

                <div class="chart" role="img" aria-label="Grafik batang simpanan bersih dan pinjaman dicairkan selama enam bulan terakhir">
                    @foreach ($grafik as $g)
                        <div class="chart__group" title="{{ $g['label'] }} {{ $g['tahun'] }} — Simpanan: {{ rupiah($g['simpanan']) }}, Pinjaman: {{ rupiah($g['pinjaman']) }}">
                            <div class="chart__bars">
                                <div class="chart__bar chart__bar--simpanan" style="height: {{ max($g['tinggi_simpanan'], 1) }}%;"></div>
                                <div class="chart__bar chart__bar--pinjaman" style="height: {{ max($g['tinggi_pinjaman'], 1) }}%;"></div>
                            </div>
                            <span class="chart__label">{{ $g['label'] }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="chart__legend">
                    <span><i class="legend-dot legend-dot--simpanan"></i> Simpanan bersih (setoran &minus; penarikan)</span>
                    <span><i class="legend-dot legend-dot--pinjaman"></i> Pinjaman dicairkan</span>
                    <span style="margin-left: auto;">Puncak: {{ rupiah($nilaiMaks) }}</span>
                </div>
            </div>

            <div class="card">
                <div class="card__head">
                    <div>
                        <h2>Anggota Terbaru</h2>
                        <p>Lima anggota dengan tanggal masuk terakhir.</p>
                    </div>
                    @can('members.view')
                        <a href="{{ route('members.index') }}" class="card__link">Lihat semua &rarr;</a>
                    @endcan
                </div>

                @if ($anggotaTerbaru->isEmpty())
                    <div class="table-empty">
                        <strong>Belum ada anggota</strong>
                        Data anggota yang ditambahkan akan tampil di sini.
                    </div>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Anggota</th>
                                    <th>Nomor</th>
                                    <th>Tanggal Masuk</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($anggotaTerbaru as $a)
                                    <tr>
                                        <td>
                                            <div class="table__main">
                                                <span class="avatar">
                                                    @if ($a->foto_path)
                                                        <img src="{{ asset($a->foto_path) }}" alt="Foto {{ $a->nama }}">
                                                    @else
                                                        {{ $a->inisial() }}
                                                    @endif
                                                </span>
                                                <div>
                                                    <span class="table__name">{{ $a->nama }}</span>
                                                    <span class="table__sub">{{ $a->desa ?: 'Desa -' }}</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="nowrap">{{ $a->nomor_anggota }}</td>
                                        <td class="nowrap">{{ tanggal_indo($a->tanggal_masuk) }}</td>
                                        <td><span class="badge badge--{{ $a->status }}">{{ $a->statusLabel() }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="stack">
            <div class="card">
                <div class="card__head">
                    <div>
                        <h2>Aktivitas Terbaru</h2>
                        <p>Catatan tindakan pengguna di aplikasi.</p>
                    </div>
                </div>

                @if ($aktivitas->isEmpty())
                    <div class="table-empty">
                        <strong>Belum ada aktivitas</strong>
                        Aktivitas pengguna akan tercatat di sini.
                    </div>
                @else
                    <ul class="activity-list">
                        @foreach ($aktivitas as $log)
                            <li class="activity-item">
                                <span class="activity-item__dot">
                                    <x-icon :name="$ikonAksi[$log->aksi] ?? 'activity'" />
                                </span>
                                <div class="activity-item__body">
                                    <div class="activity-item__text">{{ $log->deskripsi }}</div>
                                    <div class="activity-item__meta">
                                        {{ $log->user?->name ?? 'Sistem' }}
                                        &middot; {{ tanggal_indo($log->created_at) }} {{ $log->created_at?->format('H:i') }}
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="card">
                <div class="card__head">
                    <div>
                        <h2>Periode Aktif</h2>
                        <p>Ketentuan dari halaman Pengaturan.</p>
                    </div>
                </div>
                <dl class="dl dl--full" style="gap: 10px;">
                    <div>
                        <dt>Tahun Buku</dt>
                        <dd>{{ $koperasi['tahun_buku'] }} ({{ tanggal_indo($koperasi['periode_mulai']) }} &ndash; {{ tanggal_indo($koperasi['periode_selesai']) }})</dd>
                    </div>
                    <div>
                        <dt>Simpanan Pokok / Wajib</dt>
                        <dd>{{ rupiah($koperasi['simpanan_pokok']) }} / {{ rupiah($koperasi['simpanan_wajib']) }} per bulan</dd>
                    </div>
                    <div>
                        <dt>Bunga Pinjaman / Denda</dt>
                        <dd>
                            {{ angka($koperasi['bunga_pinjaman_default'], 2) }}% per tahun /
                            @if (($koperasi['denda_keterlambatan_tipe'] ?? 'persen') === 'nominal')
                                {{ rupiah($koperasi['denda_keterlambatan_nominal'] ?? 0) }} per hari
                            @else
                                {{ angka($koperasi['denda_keterlambatan_persen'], 2) }}% per bulan
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
@endsection
