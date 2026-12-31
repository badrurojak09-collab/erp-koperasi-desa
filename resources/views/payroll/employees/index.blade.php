@extends('layouts.app')

@section('title', 'Data Pegawai')
@section('crumb', 'Penggajian / Pegawai')

@section('content')
    <div class="page-head">
        <div>
            <h1>Data Pegawai &amp; Pengurus</h1>
            <p class="page-head__sub">Kelola data pegawai, pengurus, dan petugas koperasi. Pegawai dapat ditautkan ke akun pengguna atau berdiri sendiri tanpa akun.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('payroll.periods.index') }}" class="btn btn--ghost"><x-icon name="calendar" /> Periode Gaji</a>
            <a href="{{ route('payroll.reports.index') }}" class="btn btn--ghost"><x-icon name="reports" /> Laporan Gaji</a>
            @can('payroll.manage')
                <a href="{{ route('payroll.employees.create') }}" class="btn btn--primary"><x-icon name="plus" /> Tambah Pegawai</a>
            @endcan
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert--success" role="status"><x-icon name="check" /><div>{{ session('status') }}</div></div>
    @endif
    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Total Pegawai</div>
            <div class="summary-box__value">{{ angka($ringkasan['total']) }}</div>
            <div class="summary-box__note">Seluruh pegawai dan pengurus terdaftar.</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Pegawai Aktif</div>
            <div class="summary-box__value">{{ angka($ringkasan['aktif']) }}</div>
            <div class="summary-box__note">Ikut dihitung saat Hitung Gaji.</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Nonaktif</div>
            <div class="summary-box__value">{{ angka($ringkasan['nonaktif']) }}</div>
            <div class="summary-box__note">Tidak ikut dihitung pada periode baru.</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Gaji Pokok Aktif</div>
            <div class="summary-box__value" style="font-size: 1.05rem;">{{ rupiah($ringkasan['gaji_pokok']) }}</div>
            <div class="summary-box__note">Total gaji pokok pegawai aktif per bulan.</div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card__head">
            <div>
                <h2>Daftar Pegawai</h2>
                <p>{{ angka($pegawai->total()) }} pegawai sesuai filter.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('payroll.employees.index') }}" class="filter-bar">
            <div class="field">
                <label for="q">Cari</label>
                <input type="text" id="q" name="q" value="{{ $filter['q'] ?? '' }}" class="input" placeholder="Nama, NIP, unit, HP, akun">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status" class="select">
                    <option value="">— Semua status —</option>
                    @foreach (\App\Models\Employee::daftarStatus() as $kode => $label)
                        <option value="{{ $kode }}" @selected(($filter['status'] ?? '') === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="jabatan">Jabatan</label>
                <select id="jabatan" name="jabatan" class="select">
                    <option value="">— Semua jabatan —</option>
                    @foreach (\App\Models\Employee::daftarJabatan() as $kode => $label)
                        <option value="{{ $kode }}" @selected(($filter['jabatan'] ?? '') === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="unit">Unit / Bagian</label>
                <select id="unit" name="unit" class="select">
                    <option value="">— Semua unit —</option>
                    @foreach ($daftarUnit as $u)
                        <option value="{{ $u }}" @selected(($filter['unit'] ?? '') === $u)>{{ $u }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" style="justify-content: flex-end;">
                <button type="submit" class="btn btn--primary"><x-icon name="search" /> Terapkan</button>
            </div>
            @if (! empty(array_filter($filter)))
                <div class="field" style="justify-content: flex-end;">
                    <a href="{{ route('payroll.employees.index') }}" class="btn btn--ghost">Reset</a>
                </div>
            @endif
        </form>

        @if ($pegawai->isEmpty())
            <div class="table-empty">
                <strong>Belum ada pegawai</strong>
                Tambahkan pegawai atau pengurus untuk mulai menghitung gaji dan honor.
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pegawai</th>
                            <th>Jabatan &amp; Unit</th>
                            <th>Kontak</th>
                            <th>Tanggal Masuk</th>
                            <th class="num">Gaji Pokok</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pegawai as $p)
                            <tr>
                                <td>
                                    <span class="table__name">{{ $p->nama }}</span>
                                    <span class="table__sub">
                                        {{ $p->nip ? 'NIP '.$p->nip : 'Tanpa NIP' }}
                                        &middot; {{ $p->user ? 'Akun: '.$p->user->name : 'Tanpa akun' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge--aktif">{{ $p->jabatanLabel() }}</span>
                                    <span class="table__sub">{{ $p->unit ?: 'Tanpa unit' }}</span>
                                </td>
                                <td>{{ $p->no_hp ?: '-' }}</td>
                                <td class="nowrap">
                                    {{ tanggal_indo($p->tanggal_masuk) }}
                                    @if ($p->tanggal_keluar)
                                        <span class="table__sub">Keluar {{ tanggal_indo($p->tanggal_keluar) }}</span>
                                    @endif
                                </td>
                                <td class="num">{{ rupiah($p->gaji_pokok) }}</td>
                                <td><span class="badge badge--{{ $p->statusBadge() }}">{{ $p->statusLabel() }}</span></td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('payroll.employees.show', $p) }}" class="btn btn--ghost btn--sm"><x-icon name="eye" /> Detail</a>
                                        @can('payroll.manage')
                                            <a href="{{ route('payroll.employees.salary.edit', $p) }}" class="btn btn--ghost btn--sm"><x-icon name="savings" /> Gaji</a>
                                            <a href="{{ route('payroll.employees.edit', $p) }}" class="btn btn--ghost btn--sm"><x-icon name="edit" /></a>
                                            <form method="POST" action="{{ route('payroll.employees.destroy', $p) }}" data-confirm="Hapus pegawai {{ $p->nama }}?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn--danger btn--sm" title="Hapus pegawai"><x-icon name="trash" /></button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $pegawai->links() }}</div>
        @endif
    </div>
@endsection
