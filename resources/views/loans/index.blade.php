@extends('layouts.app')

@section('title', 'Pinjaman')
@section('crumb', 'Pinjaman')

@section('content')
    <div class="page-head">
        <div>
            <h1>Pinjaman</h1>
            <p class="page-head__sub">Kelola pengajuan, persetujuan berjenjang, jadwal angsuran, pembayaran, denda, dan pelunasan pinjaman anggota.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('loans.installments') }}" class="btn btn--ghost">
                <x-icon name="calendar" /> Angsuran &amp; Tunggakan
            </a>
            <a href="{{ route('loans.simulasi') }}" class="btn btn--ghost">
                <x-icon name="reports" /> Simulasi
            </a>
            @can('loans.manage')
                <a href="{{ route('loans.create') }}" class="btn btn--primary">
                    <x-icon name="plus" /> Ajukan Pinjaman
                </a>
            @endcan
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            <x-icon name="alert" />
            <div>{{ $errors->first() }}</div>
        </div>
    @endif

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Total Pinjaman Berjalan</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['sisa_pokok']) }}</div>
            <div class="hint">{{ angka($ringkasan['pinjaman_berjalan']) }} akad berjalan</div>
        </div>
        <div class="summary-box summary-box--danger">
            <div class="summary-box__label">Total Tunggakan</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['tunggakan']) }}</div>
            <div class="hint">Angsuran lewat jatuh tempo</div>
        </div>
        <div class="summary-box summary-box--danger">
            <div class="summary-box__label">Total Denda</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['denda']) }}</div>
            <div class="hint">Denda belum dibayar</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Jatuh Tempo Bulan Ini</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['jatuh_tempo_bulan_ini']) }}</div>
            <div class="hint">{{ tanggal_indo(now()->startOfMonth()) }} &ndash; {{ tanggal_indo(now()->endOfMonth()) }}</div>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('loans.index') }}" class="filter-bar">
            <div class="field">
                <label for="tanggal_mulai">Tanggal pengajuan mulai</label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ $filter['tanggal_mulai'] }}" class="input">
            </div>
            <div class="field">
                <label for="tanggal_selesai">Tanggal pengajuan selesai</label>
                <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ $filter['tanggal_selesai'] }}" class="input">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua status</option>
                    @foreach ($statusOptions as $kode => $label)
                        <option value="{{ $kode }}" @selected($filter['status'] === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="anggota">Anggota</label>
                <input type="text" id="anggota" name="anggota" value="{{ $filter['anggota'] }}" class="input" placeholder="Nama atau nomor anggota">
            </div>
            <div class="field field--search">
                <label for="q">Cari pinjaman</label>
                <div class="search-input">
                    <x-icon name="search" />
                    <input type="text" id="q" name="q" value="{{ $filter['q'] }}" class="input" placeholder="Nomor pinjaman atau tujuan">
                </div>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
            @if (array_filter($filter, fn ($v) => $v !== '') !== [])
                <a href="{{ route('loans.index') }}" class="btn btn--ghost">Reset</a>
            @endif
        </form>

        <div class="mini-stats">
            <span>Total pinjaman disalurkan (berjalan + lunas): <strong>{{ rupiah($ringkasan['total_dicairkan']) }}</strong></span>
            <span>Pengajuan menunggu keputusan: <strong>{{ angka($ringkasan['pengajuan_menunggu']) }}</strong></span>
        </div>

        @if ($pinjaman->isEmpty())
            <div class="table-empty">
                <strong>Pinjaman tidak ditemukan</strong>
                @if (array_filter($filter, fn ($v) => $v !== '') !== [])
                    Ubah filter atau kata kunci pencarian Anda.
                @else
                    Belum ada pengajuan pinjaman.
                @endif
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pinjaman</th>
                            <th>Tanggal Pengajuan</th>
                            <th>Jenis Bunga</th>
                            <th class="num">Pokok</th>
                            <th>Tenor</th>
                            <th class="num">Sisa Pokok</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pinjaman as $p)
                            <tr>
                                <td>
                                    <div class="table__main">
                                        <span class="avatar">{{ $p->member?->inisial() ?? '?' }}</span>
                                        <div>
                                            <a href="{{ route('loans.show', $p) }}" class="table__name">{{ $p->nomor_pinjaman }}</a>
                                            <span class="table__sub">{{ $p->member?->nama ?? 'Anggota dihapus' }} &middot; {{ $p->member?->nomor_anggota ?? '-' }}</span>
                                            @if ($p->tujuan)
                                                <span class="table__sub">{{ $p->tujuan }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="nowrap">{{ tanggal_indo($p->tanggal_pengajuan ?? $p->tanggal_akad) }}</td>
                                <td>{{ $p->jenisBungaLabels() }} <span class="hint">{{ angka($p->bunga_persen, 2) }}%/tahun</span></td>
                                <td class="num">{{ rupiah($p->pokok) }}</td>
                                <td class="nowrap">{{ $p->tenor_bulan }} bulan</td>
                                <td class="num">{{ $p->status === 'berjalan' ? rupiah($p->sisa_pokok) : '-' }}</td>
                                <td><span class="badge badge--{{ $p->status }}">{{ $p->statusLabel() }}</span></td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('loans.show', $p) }}" class="btn btn--ghost btn--sm">
                                            <x-icon name="eye" /> Detail
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $pinjaman->links('partials.pagination') }}
        @endif
    </div>
@endsection
