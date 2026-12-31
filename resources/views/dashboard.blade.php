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
        'tambah_pegawai' => 'users',
        'ubah_pegawai' => 'edit',
        'hapus_pegawai' => 'trash',
        'ubah_gaji_pegawai' => 'savings',
        'tambah_komponen_gaji' => 'plus',
        'ubah_komponen_gaji' => 'edit',
        'hapus_komponen_gaji' => 'trash',
        'buat_periode_gaji' => 'calendar',
        'hitung_gaji' => 'reports',
        'ubah_item_gaji' => 'edit',
        'finalisasi_gaji' => 'check-circle',
        'bayar_gaji' => 'savings',
        'bayar_gaji_massal' => 'savings',
        'hapus_periode_gaji' => 'trash',
        'ekspor_rekap_gaji' => 'download',
        'ubah_pengaturan_penggajian' => 'settings',
        'tambah_surat_keluar' => 'upload',
        'ubah_surat_keluar' => 'edit',
        'hapus_surat_keluar' => 'trash',
        'tandatangani_surat' => 'check-circle',
        'kirim_surat' => 'upload',
        'arsipkan_surat' => 'box',
        'tambah_surat_masuk' => 'download',
        'ubah_surat_masuk' => 'edit',
        'hapus_surat_masuk' => 'trash',
        'disposisi_surat' => 'file',
        'ubah_disposisi_surat' => 'edit',
        'hapus_disposisi_surat' => 'trash',
        'retensi_arsip' => 'box',
        'ubah_pengaturan_persuratan' => 'settings',
        'tambah_jenis_surat' => 'plus',
        'ubah_jenis_surat' => 'edit',
        'hapus_jenis_surat' => 'trash',
        'backup' => 'download',
        'hapus_backup' => 'trash',
        'ekspor_log' => 'download',
        'reset_sandi' => 'lock',
        'reset_sandi_pengguna' => 'lock',
        'perjalanan_kendaraan' => 'map-pin',
        'selesai_perjalanan' => 'map-pin',
    ];

    $labelSumbu = function ($nilai) {
        if ($nilai >= 1000000000) {
            return 'Rp '.angka($nilai / 1000000000, 1).' M';
        }
        if ($nilai >= 1000000) {
            return 'Rp '.angka($nilai / 1000000, 1).' jt';
        }
        if ($nilai >= 1000) {
            return 'Rp '.angka($nilai / 1000, 0).' rb';
        }

        return 'Rp '.angka($nilai, 0);
    };

    $svgW = 680;
    $svgH = 230;
    $padL = 56;
    $padR = 12;
    $padT = 16;
    $padB = 36;
    $plotW = $svgW - $padL - $padR;
    $plotH = $svgH - $padT - $padB;
    $maksGrafik = max(1, (float) $nilaiMaks);
    $jumlahBulan = max(count($grafik), 1);
    $slot = $plotW / $jumlahBulan;
    $lebarBar = min(22, $slot * 0.24);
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

    <div class="dash-section-title">Ringkasan Anggota &amp; Simpan Pinjam</div>
    <div class="dash-kpi">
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
                Sisa pokok: <strong style="color: var(--ink);">{{ rupiah($sisaPinjaman) }}</strong><br>
                Disalurkan: {{ rupiah($totalPinjaman) }} &middot; {{ angka($pengajuanPinjaman) }} pengajuan menunggu
            </div>
        </div>

        <div class="card stat">
            <div class="stat__top">
                <span class="stat__label">Tunggakan Pinjaman</span>
                <span class="stat__icon stat__icon--gold"><x-icon name="alert" /></span>
            </div>
            <div class="stat__value stat__value--sm {{ $tunggakanPinjaman > 0 ? 'text-danger' : '' }}">{{ rupiah($tunggakanPinjaman) }}</div>
            <div class="stat__meta">
                Tunggakan: <strong class="{{ $tunggakanPinjaman > 0 ? 'text-danger' : '' }}">{{ rupiah($tunggakanPinjaman) }}</strong><br>
                Jatuh tempo bulan ini: {{ rupiah($jatuhTempoPinjaman) }}
            </div>
        </div>
    </div>

    @can('accounting.view')
        <div class="dash-section-title">Kas, Laba &amp; SHU Berjalan</div>
        <div class="dash-kpi">
            <div class="card stat">
                <div class="stat__top">
                    <span class="stat__label">Kas</span>
                    <span class="stat__icon"><x-icon name="savings" /></span>
                </div>
                <div class="stat__value stat__value--sm">{{ rupiah($ringkasanAkuntansi['kas']) }}</div>
                <div class="stat__meta">Saldo kas tunai koperasi</div>
            </div>
            <div class="card stat">
                <div class="stat__top">
                    <span class="stat__label">Bank</span>
                    <span class="stat__icon"><x-icon name="accounting" /></span>
                </div>
                <div class="stat__value stat__value--sm">{{ rupiah($ringkasanAkuntansi['bank']) }}</div>
                <div class="stat__meta">Saldo rekening bank koperasi</div>
            </div>
            <div class="card stat">
                <div class="stat__top">
                    <span class="stat__label">Laba / Rugi Bulan Ini</span>
                    <span class="stat__icon {{ $ringkasanAkuntansi['laba_bulan_ini'] < 0 ? 'stat__icon--gold' : '' }}"><x-icon name="reports" /></span>
                </div>
                <div class="stat__value stat__value--sm {{ $ringkasanAkuntansi['laba_bulan_ini'] < 0 ? 'text-danger' : '' }}">{{ rupiah($ringkasanAkuntansi['laba_bulan_ini']) }}</div>
                <div class="stat__meta">Pendapatan dikurangi beban bulan berjalan</div>
            </div>
            <div class="card stat">
                <div class="stat__top">
                    <span class="stat__label">SHU Berjalan Tahun Ini</span>
                    <span class="stat__icon stat__icon--gold"><x-icon name="sparkle" /></span>
                </div>
                <div class="stat__value stat__value--sm {{ $ringkasanAkuntansi['shu_berjalan'] < 0 ? 'text-danger' : '' }}">{{ rupiah($ringkasanAkuntansi['shu_berjalan']) }}</div>
                <div class="stat__meta">Sisa hasil usaha sebelum pembagian akhir tahun</div>
            </div>
        </div>

        <div class="card mt-4">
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
    @endcan

    <div class="grid grid--dashboard mt-4">
        <div class="stack">
            <div class="card">
                <div class="card__head">
                    <div>
                        <h2>Arus Simpanan &amp; Pinjaman</h2>
                        <p>Enam bulan terakhir ({{ tanggal_indo(now()->startOfMonth()->subMonths(5)) }} &ndash; {{ tanggal_indo(now()) }})</p>
                    </div>
                </div>

                <svg class="chart-svg" viewBox="0 0 {{ $svgW }} {{ $svgH }}" role="img" aria-label="Grafik batang simpanan bersih dan pinjaman dicairkan selama enam bulan terakhir">
                    @for ($i = 0; $i <= 4; $i++)
                        @php
                            $y = $padT + ($plotH / 4) * $i;
                            $nilaiSumbu = $maksGrafik * (1 - $i / 4);
                        @endphp
                        <line x1="{{ $padL }}" y1="{{ $y }}" x2="{{ $svgW - $padR }}" y2="{{ $y }}" class="chart-svg__grid" />
                        <text x="{{ $padL - 8 }}" y="{{ $y + 3 }}" text-anchor="end" class="chart-svg__value">{{ $labelSumbu($nilaiSumbu) }}</text>
                    @endfor

                    @foreach ($grafik as $idx => $g)
                        @php
                            $cx = $padL + ($slot * $idx) + ($slot / 2);
                            $hS = max(0, (float) $g['simpanan']) / $maksGrafik * $plotH;
                            $hP = max(0, (float) $g['pinjaman']) / $maksGrafik * $plotH;
                            $yS = $padT + $plotH - $hS;
                            $yP = $padT + $plotH - $hP;
                            $xS = $cx - $lebarBar - 2;
                            $xP = $cx + 2;
                        @endphp
                        <g class="chart-svg__group">
                            <title>{{ $g['label'] }} {{ $g['tahun'] }} — Simpanan: {{ rupiah($g['simpanan']) }}, Pinjaman: {{ rupiah($g['pinjaman']) }}</title>
                            <rect class="chart-svg__bar--simpanan" x="{{ $xS }}" y="{{ $yS }}" width="{{ $lebarBar }}" height="{{ max($hS, 2) }}" rx="4" />
                            <rect class="chart-svg__bar--pinjaman" x="{{ $xP }}" y="{{ $yP }}" width="{{ $lebarBar }}" height="{{ max($hP, 2) }}" rx="4" />
                            <text x="{{ $cx }}" y="{{ $svgH - 12 }}" text-anchor="middle" class="chart-svg__label">{{ $g['label'] }} {{ substr((string) $g['tahun'], -2) }}</text>
                        </g>
                    @endforeach

                    <line x1="{{ $padL }}" y1="{{ $padT + $plotH }}" x2="{{ $svgW - $padR }}" y2="{{ $padT + $plotH }}" class="chart-svg__axis" />
                </svg>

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
                        <h2>Transaksi Simpanan Terbaru</h2>
                        <p>Enam transaksi sah terakhir yang dicatat petugas.</p>
                    </div>
                    @can('savings.view')
                        <a href="{{ route('savings.index') }}" class="card__link">Lihat semua &rarr;</a>
                    @endcan
                </div>

                @if (($transaksiTerbaru ?? collect())->isEmpty())
                    <div class="table-empty">
                        <strong>Belum ada transaksi simpanan</strong>
                        Transaksi setoran dan penarikan terbaru akan tampil di sini.
                    </div>
                @else
                    <ul class="activity-list">
                        @foreach ($transaksiTerbaru as $t)
                            <li class="activity-item">
                                <span class="activity-item__dot">
                                    <x-icon name="{{ $t->isPenarikan() ? 'upload' : 'savings' }}" />
                                </span>
                                <div class="activity-item__body">
                                    <div class="activity-item__text">
                                        <strong>{{ $t->member?->nama ?? 'Anggota dihapus' }}</strong>
                                        &middot; {{ $t->jenisLabel() }}
                                        <span class="{{ $t->isPenarikan() ? 'amount--minus' : 'amount--plus' }}">
                                            {{ $t->isPenarikan() ? '−' : '+' }} {{ rupiah($t->jumlah) }}
                                        </span>
                                    </div>
                                    <div class="activity-item__meta">
                                        {{ $t->nomor_transaksi }} &middot; {{ tanggal_indo($t->tanggal) }} &middot; {{ $t->creator?->name ?? 'Sistem' }}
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
