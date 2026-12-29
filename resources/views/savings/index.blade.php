@extends('layouts.app')

@section('title', 'Simpanan')
@section('crumb', 'Simpanan')

@section('content')
    <div class="page-head">
        <div>
            <h1>Simpanan</h1>
            <p class="page-head__sub">Catat setoran dan penarikan simpanan anggota. Nomor transaksi dibuat otomatis dengan format SIM-TAHUN-URUT.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('savings.corrections.index') }}" class="btn btn--ghost">
                <x-icon name="edit" /> Koreksi
                @if ($jumlahMenunggu > 0)
                    <span class="badge badge--menunggu badge--tanpa-titik">{{ $jumlahMenunggu }} menunggu</span>
                @endif
            </a>
            @can('savings.manage')
                <a href="{{ route('savings.wajib.form') }}" class="btn btn--ghost">
                    <x-icon name="calendar" /> Wajib Massal
                </a>
                <a href="{{ route('savings.create') }}" class="btn btn--primary">
                    <x-icon name="plus" /> Catat Transaksi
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
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Total Setoran</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['setoran']) }}</div>
        </div>
        <div class="summary-box summary-box--danger">
            <div class="summary-box__label">Total Penarikan</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['penarikan']) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Selisih Bersih</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['bersih']) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Jumlah Transaksi Sah</div>
            <div class="summary-box__value">{{ angka($ringkasan['jumlah']) }}</div>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('savings.index') }}" class="filter-bar">
            <div class="field">
                <label for="tanggal_mulai">Tanggal mulai</label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ $filter['tanggal_mulai'] }}" class="input">
            </div>
            <div class="field">
                <label for="tanggal_selesai">Tanggal selesai</label>
                <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ $filter['tanggal_selesai'] }}" class="input">
            </div>
            <div class="field">
                <label for="jenis">Jenis</label>
                <select id="jenis" name="jenis" class="select">
                    <option value="">Semua jenis</option>
                    @foreach ($jenisOptions as $kode => $label)
                        <option value="{{ $kode }}" @selected($filter['jenis'] === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="anggota">Anggota</label>
                <input type="text" id="anggota" name="anggota" value="{{ $filter['anggota'] }}" class="input" placeholder="Nama atau nomor anggota">
            </div>
            <div class="field field--search">
                <label for="q">Cari transaksi</label>
                <div class="search-input">
                    <x-icon name="search" />
                    <input type="text" id="q" name="q" value="{{ $filter['q'] }}" class="input" placeholder="Nomor transaksi atau keterangan">
                </div>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
            @if (array_filter($filter, fn ($v) => $v !== '') !== [])
                <a href="{{ route('savings.index') }}" class="btn btn--ghost">Reset</a>
            @endif
        </form>

        <div class="mini-stats">
            <span>Periode ringkasan: <strong>{{ $labelPeriode }}</strong></span>
            <span>Total saldo simpanan seluruh anggota: <strong>{{ rupiah($totalSaldoSemua) }}</strong></span>
        </div>

        @if ($transaksi->isEmpty())
            <div class="table-empty">
                <strong>Transaksi tidak ditemukan</strong>
                @if (array_filter($filter, fn ($v) => $v !== '') !== [])
                    Ubah filter atau kata kunci pencarian Anda.
                @else
                    Belum ada transaksi simpanan. Catat transaksi pertama atau jalankan simpanan wajib massal.
                @endif
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Nomor</th>
                            <th>Anggota</th>
                            <th>Jenis</th>
                            <th>Keterangan</th>
                            <th>Petugas</th>
                            <th class="num">Jumlah</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transaksi as $t)
                            @php $menunggu = $t->isSah() ? $t->correctionMenunggu() : null; @endphp
                            <tr class="{{ $t->isSah() ? '' : 'row-void' }}">
                                <td class="nowrap">{{ tanggal_indo($t->tanggal) }}</td>
                                <td class="nowrap"><strong>{{ $t->nomor_transaksi }}</strong></td>
                                <td>
                                    <div class="table__main">
                                        <span class="avatar">{{ $t->member?->inisial() ?? '?' }}</span>
                                        <div>
                                            <a href="{{ route('savings.member', $t->member_id) }}" class="table__name">{{ $t->member?->nama ?? 'Anggota dihapus' }}</a>
                                            <span class="table__sub">{{ $t->member?->nomor_anggota ?? '-' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge badge--tanpa-titik">{{ $t->jenisLabel() }}</span></td>
                                <td>{{ $t->keterangan ?: '-' }}</td>
                                <td class="nowrap">{{ $t->creator?->name ?? 'Sistem' }}</td>
                                <td class="num">
                                    @if ($t->isPenarikan())
                                        <span class="amount--minus">&minus; {{ rupiah($t->jumlah) }}</span>
                                    @else
                                        <span class="amount--plus">+ {{ rupiah($t->jumlah) }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge badge--{{ $t->status }}">{{ $t->statusLabel() }}</span>
                                    @if ($menunggu)
                                        <span class="badge badge--menunggu">Menunggu koreksi</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('savings.print', $t) }}" class="btn btn--ghost btn--sm" title="Cetak bukti" target="_blank" rel="noopener">
                                            <x-icon name="printer" /> Cetak
                                        </a>
                                        @can('savings.correct')
                                            @if ($t->isSah() && ! $menunggu)
                                                <a href="{{ route('savings.corrections.create', $t) }}" class="btn btn--ghost btn--sm" title="Koreksi atau batalkan transaksi">
                                                    <x-icon name="edit" /> Koreksi
                                                </a>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $transaksi->links('partials.pagination') }}
        @endif
    </div>
@endsection
