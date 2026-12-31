@extends('layouts.app')

@section('title', 'Detail Pegawai')
@section('crumb', 'Penggajian / Pegawai / ' . $pegawai->nama)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $pegawai->nama }}</h1>
            <p class="page-head__sub">{{ $pegawai->jabatanLabel() }} &middot; {{ $pegawai->unit ?: 'Tanpa unit' }} &middot; {{ $pegawai->statusLabel() }}</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('payroll.employees.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
            @can('payroll.manage')
                <a href="{{ route('payroll.employees.salary.edit', $pegawai) }}" class="btn btn--primary"><x-icon name="savings" /> Gaji &amp; Komponen</a>
                <a href="{{ route('payroll.employees.edit', $pegawai) }}" class="btn btn--ghost"><x-icon name="edit" /> Ubah Data</a>
                <form method="POST" action="{{ route('payroll.employees.destroy', $pegawai) }}" data-confirm="Hapus pegawai {{ $pegawai->nama }}?">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn--danger"><x-icon name="trash" /> Hapus</button>
                </form>
            @endcan
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert--success" role="status"><x-icon name="check" /><div>{{ session('status') }}</div></div>
    @endif
    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="grid grid--2" style="align-items: start;">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Identitas Pegawai</h2>
                    <p>Data kepegawaian dan kontak.</p>
                </div>
                <span class="badge badge--{{ $pegawai->statusBadge() }}">{{ $pegawai->statusLabel() }}</span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <tbody>
                        <tr><th style="width: 38%;">Nama Lengkap</th><td>{{ $pegawai->nama }}</td></tr>
                        <tr><th>NIP</th><td>{{ $pegawai->nip ?: '-' }}</td></tr>
                        <tr><th>Jabatan</th><td>{{ $pegawai->jabatanLabel() }}</td></tr>
                        <tr><th>Unit / Bagian</th><td>{{ $pegawai->unit ?: '-' }}</td></tr>
                        <tr><th>Akun Pengguna</th><td>{{ $pegawai->user ? $pegawai->user->name.' ('.$pegawai->user->username.')' : 'Tanpa akun' }}</td></tr>
                        <tr><th>Tanggal Masuk</th><td>{{ tanggal_indo($pegawai->tanggal_masuk) }}</td></tr>
                        <tr><th>Tanggal Keluar</th><td>{{ $pegawai->tanggal_keluar ? tanggal_indo($pegawai->tanggal_keluar) : '-' }}</td></tr>
                        <tr><th>Nomor HP</th><td>{{ $pegawai->no_hp ?: '-' }}</td></tr>
                        <tr><th>NPWP</th><td>{{ $pegawai->npwp ?: '-' }}</td></tr>
                        <tr><th>Bank &amp; Rekening</th><td>{{ $pegawai->bank_nama ?: '-' }} @if ($pegawai->bank_rekening) &middot; {{ $pegawai->bank_rekening }} @endif</td></tr>
                        <tr><th>Gaji Pokok</th><td><strong>{{ rupiah($pegawai->gaji_pokok) }}</strong> per bulan</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Komponen Tunjangan &amp; Potongan</h2>
                    <p>Komponen aktif yang dipakai saat Hitung Gaji.</p>
                </div>
                @can('payroll.manage')
                    <a href="{{ route('payroll.employees.salary.edit', $pegawai) }}" class="card__link">Kelola &rarr;</a>
                @endcan
            </div>
            @if ($pegawai->components->isEmpty())
                <div class="table-empty">
                    <strong>Belum ada komponen gaji</strong>
                    Tambahkan tunjangan atau potongan melalui halaman Gaji &amp; Komponen.
                </div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>Komponen</th><th>Jenis</th><th class="num">Nominal</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($pegawai->components->sortBy('id') as $c)
                                <tr>
                                    <td>
                                        <span class="table__name">{{ $c->nama }}</span>
                                        <span class="table__sub">{{ $c->master ? 'Master: '.$c->master->nama : 'Komponen manual' }}</span>
                                    </td>
                                    <td><span class="badge badge--{{ $c->jenis === 'potongan' ? 'permanen' : ($c->jenis === 'tunjangan_tetap' ? 'lunas' : 'baru') }}">{{ $c->jenisLabel() }}</span></td>
                                    <td class="num">{{ rupiah($c->nominal) }}</td>
                                    <td><span class="badge badge--{{ $c->aktif ? 'aktif' : 'nonaktif' }}">{{ $c->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="grid grid--2 mt-4" style="align-items: start;">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Riwayat Perubahan Gaji</h2>
                    <p>Catatan perubahan gaji pokok dan komponen.</p>
                </div>
            </div>
            @if ($riwayatGaji->isEmpty())
                <div class="table-empty"><strong>Belum ada riwayat gaji</strong>Riwayat muncul setelah gaji pokok atau komponen diubah.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>Tanggal</th><th>Gaji Pokok</th><th>Keterangan</th><th>Oleh</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($riwayatGaji as $h)
                                <tr>
                                    <td class="nowrap">{{ tanggal_indo($h->tanggal) }}</td>
                                    <td>
                                        @if (abs($h->gaji_pokok_lama - $h->gaji_pokok_baru) > 0.001)
                                            <span class="table__sub">{{ rupiah($h->gaji_pokok_lama) }} &rarr;</span>
                                            <strong>{{ rupiah($h->gaji_pokok_baru) }}</strong>
                                        @else
                                            {{ rupiah($h->gaji_pokok_baru) }}
                                        @endif
                                    </td>
                                    <td>
                                        {{ $h->keterangan ?: '-' }}
                                        @if ($h->komponen_lama !== $h->komponen_baru)
                                            <span class="table__sub">Komponen gaji berubah ({{ count($h->komponen_lama ?? []) }} &rarr; {{ count($h->komponen_baru ?? []) }} komponen)</span>
                                        @endif
                                    </td>
                                    <td>{{ $h->creator?->name ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Riwayat Penggajian</h2>
                    <p>Periode gaji terakhir yang memuat pegawai ini.</p>
                </div>
                @can('payroll.view')
                    <a href="{{ route('payroll.reports.index', ['unit' => $pegawai->unit]) }}" class="card__link">Laporan &rarr;</a>
                @endcan
            </div>
            @if ($riwayatPenggajian->isEmpty())
                <div class="table-empty"><strong>Belum ada riwayat penggajian</strong>Rincian muncul setelah periode gaji dihitung.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>Periode</th><th class="num">Gaji Bersih</th><th>Status Bayar</th><th style="text-align: right;">Aksi</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($riwayatPenggajian as $it)
                                <tr>
                                    <td>
                                        <a href="{{ route('payroll.periods.show', $it->periode) }}" class="table__name">{{ $it->periode?->nama() ?? '-' }}</a>
                                        <span class="table__sub">{{ $it->periode?->statusLabel() }}</span>
                                    </td>
                                    <td class="num"><strong>{{ rupiah($it->gaji_bersih) }}</strong></td>
                                    <td><span class="badge badge--{{ $it->dibayar ? 'lunas' : 'menunggu' }}">{{ $it->statusBayarLabel() }}</span></td>
                                    <td>
                                        <div class="table__actions">
                                            <a href="{{ route('payroll.periods.slip', [$it->periode, $it]) }}" class="btn btn--ghost btn--sm" target="_blank" rel="noopener"><x-icon name="file" /> Slip</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
