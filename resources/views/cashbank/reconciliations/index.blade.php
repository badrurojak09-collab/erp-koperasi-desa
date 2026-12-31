@extends('layouts.app')

@section('title', 'Rekonsiliasi Bank')
@section('crumb', 'Kas & Bank / Rekonsiliasi')

@section('content')
    <div class="page-head">
        <div>
            <h1>Rekonsiliasi Bank</h1>
            <p class="page-head__sub">Bandingkan saldo menurut buku dengan saldo menurut rekening bank per akun per tanggal. Sistem menghitung selisih otomatis.</p>
        </div>
        <div class="page-head__actions">
            @can('cashbank.reconcile')
                <a href="{{ route('cashbank.reconciliations.create', array_filter($filter)) }}" class="btn btn--primary"><x-icon name="plus" /> Buat Rekonsiliasi</a>
            @endcan
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="card">
        <form method="GET" action="{{ route('cashbank.reconciliations.index') }}" class="filter-bar">
            <div class="field">
                <label for="account_id">Akun Kas / Bank</label>
                <select id="account_id" name="account_id" class="select">
                    <option value="0">Semua akun</option>
                    @foreach ($akun as $a)
                        <option value="{{ $a->id }}" @selected((int) $filter['account_id'] === $a->id)>{{ $a->kode }} — {{ $a->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua status</option>
                    <option value="draf" @selected($filter['status'] === 'draf')>Draf</option>
                    <option value="selesai" @selected($filter['status'] === 'selesai')>Selesai</option>
                </select>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        @if ($rekonsiliasi->isEmpty())
            <div class="table-empty"><strong>Belum ada rekonsiliasi</strong>Buat rekonsiliasi bank untuk membandingkan saldo buku dan rekening koran.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nomor</th>
                            <th>Tanggal</th>
                            <th>Akun</th>
                            <th>Rekening Koran</th>
                            <th class="num">Saldo Buku</th>
                            <th class="num">Saldo Bank</th>
                            <th class="num">Selisih</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rekonsiliasi as $r)
                            <tr>
                                <td><span class="table__name">{{ $r->nomor }}</span><span class="table__sub">{{ $r->creator?->name }}</span></td>
                                <td class="nowrap">{{ tanggal_indo($r->tanggal) }}</td>
                                <td>{{ $r->account?->kode }} — {{ $r->account?->nama }}</td>
                                <td class="nowrap">{{ $r->tanggal_rekening_koran ? tanggal_indo($r->tanggal_rekening_koran) : '-' }}</td>
                                <td class="num">{{ rupiah($r->saldo_buku) }}</td>
                                <td class="num">{{ rupiah($r->saldo_bank) }}</td>
                                <td class="num"><strong>{{ rupiah($r->selisih) }}</strong></td>
                                <td>
                                    <span class="badge badge--{{ $r->statusBadge() }}">{{ $r->statusLabel() }}</span>
                                    @if ($r->status === 'selesai' && $r->penyelesai)
                                        <span class="table__sub">{{ $r->penyelesai->name }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('cashbank.reconciliations.print', $r) }}" target="_blank" class="btn btn--ghost btn--sm"><x-icon name="printer" /> Cetak</a>
                                        @can('cashbank.reconcile')
                                            <a href="{{ route('cashbank.reconciliations.edit', $r) }}" class="btn btn--ghost btn--sm"><x-icon name="edit" /> Ubah</a>
                                            @if ($r->status !== 'selesai')
                                                <form method="POST" action="{{ route('cashbank.reconciliations.complete', $r) }}" onsubmit="return confirm('Tandai rekonsiliasi {{ $r->nomor }} sebagai selesai?');">
                                                    @csrf
                                                    <button type="submit" class="btn btn--primary btn--sm"><x-icon name="check" /> Selesai</button>
                                                </form>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $rekonsiliasi->links('partials.pagination') }}
        @endif
    </div>
@endsection
