@extends('layouts.app')

@section('title', 'Angsuran & Tunggakan')
@section('crumb', 'Pinjaman / Angsuran & Tunggakan')

@section('content')
    <div class="page-head">
        <div>
            <h1>Daftar Angsuran &amp; Tunggakan</h1>
            <p class="page-head__sub">Pantau angsuran yang belum bayar, sudah lunas, atau terlambat beserta denda keterlambatannya.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('loans.index') }}" class="btn btn--ghost">
                <x-icon name="arrow-left" /> Daftar Pinjaman
            </a>
        </div>
    </div>

    <div class="summary-row summary-row--4">
        <div class="summary-box summary-box--danger">
            <div class="summary-box__label">Total Tunggakan</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['tunggakan']) }}</div>
            <div class="hint">{{ angka($ringkasan['terlambat']) }} angsuran terlambat</div>
        </div>
        <div class="summary-box summary-box--danger">
            <div class="summary-box__label">Total Denda</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['denda']) }}</div>
            <div class="hint">Denda belum dibayar (sesuai filter)</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Jatuh Tempo Bulan Ini</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['jatuh_tempo_bulan_ini']) }}</div>
            <div class="hint">{{ tanggal_indo(now()->startOfMonth()) }} &ndash; {{ tanggal_indo(now()->endOfMonth()) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Baris Angsuran</div>
            <div class="summary-box__value">{{ angka($angsuran->total()) }}</div>
            <div class="hint">Sesuai filter yang dipilih</div>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('loans.installments') }}" class="filter-bar">
            <div class="field">
                <label for="status">Status angsuran</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua status</option>
                    @foreach ($statusOptions as $kode => $label)
                        <option value="{{ $kode }}" @selected($filter['status'] === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="tanggal_mulai">Jatuh tempo mulai</label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ $filter['tanggal_mulai'] }}" class="input">
            </div>
            <div class="field">
                <label for="tanggal_selesai">Jatuh tempo selesai</label>
                <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ $filter['tanggal_selesai'] }}" class="input">
            </div>
            <div class="field">
                <label for="anggota">Anggota</label>
                <input type="text" id="anggota" name="anggota" value="{{ $filter['anggota'] }}" class="input" placeholder="Nama atau nomor anggota">
            </div>
            <div class="field field--search">
                <label for="q">Cari nomor pinjaman</label>
                <div class="search-input">
                    <x-icon name="search" />
                    <input type="text" id="q" name="q" value="{{ $filter['q'] }}" class="input" placeholder="Contoh: PIN-2026-0001">
                </div>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
            @if (array_filter($filter, fn ($v) => $v !== '') !== [])
                <a href="{{ route('loans.installments') }}" class="btn btn--ghost">Reset</a>
            @endif
        </form>

        @if ($angsuran->isEmpty())
            <div class="table-empty">
                <strong>Angsuran tidak ditemukan</strong>
                Ubah filter atau kata kunci pencarian Anda.
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pinjaman</th>
                            <th>Ke</th>
                            <th>Jatuh Tempo</th>
                            <th class="num">Pokok</th>
                            <th class="num">Bunga</th>
                            <th class="num">Total</th>
                            <th class="num">Sudah Dibayar</th>
                            <th class="num">Denda</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($angsuran as $ins)
                            @php
                                $status = app(\App\Services\LoanService::class)->statusEfektif($ins);
                                $denda = app(\App\Services\LoanService::class)->dendaOutstanding($ins, now());
                                $loan = $ins->loan;
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('loans.show', $loan) }}" class="table__name">{{ $loan->nomor_pinjaman }}</a>
                                    <span class="table__sub">{{ $loan->member?->nama ?? 'Anggota dihapus' }} &middot; {{ $loan->member?->nomor_anggota ?? '-' }}</span>
                                </td>
                                <td><strong>{{ $ins->ke }}</strong> / {{ $loan->tenor_bulan }}</td>
                                <td class="nowrap">{{ tanggal_indo($ins->tanggal_jatuh_tempo) }}</td>
                                <td class="num">{{ rupiah($ins->pokok) }}</td>
                                <td class="num">{{ rupiah($ins->bunga) }}</td>
                                <td class="num"><strong>{{ rupiah($ins->total) }}</strong></td>
                                <td class="num">{{ rupiah($ins->terbayarPokokBunga()) }}</td>
                                <td class="num">
                                    @if ($denda > 0)
                                        <span class="amount--minus">{{ rupiah($denda) }}</span>
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                                <td><span class="badge badge--{{ $status }}">{{ \App\Models\LoanInstallment::daftarStatus()[$status] ?? $status }}</span></td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('loans.show', $loan) }}" class="btn btn--ghost btn--sm">
                                            <x-icon name="eye" /> Detail
                                        </a>
                                        @can('loans.manage')
                                            @if ($loan->status === 'berjalan')
                                                <a href="{{ route('loans.payment.create', $loan) }}" class="btn btn--ghost btn--sm">
                                                    <x-icon name="savings" /> Bayar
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

            {{ $angsuran->links('partials.pagination') }}
        @endif
    </div>
@endsection
