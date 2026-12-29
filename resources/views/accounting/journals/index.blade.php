@extends('layouts.app')

@section('title', 'Jurnal Umum')
@section('crumb', 'Kas & Akuntansi / Jurnal Umum')

@section('content')
    <div class="page-head">
        <div>
            <h1>Jurnal Umum</h1>
            <p class="page-head__sub">Semua jurnal otomatis dan manual. Setiap jurnal seimbang (debit = kredit) dan tidak dapat dihapus; koreksi memakai jurnal balik.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('accounting.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
            @can('accounting.journal')
                <a href="{{ route('accounting.journals.create') }}" class="btn btn--primary"><x-icon name="plus" /> Jurnal Manual</a>
            @endcan
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('accounting.journals.index') }}" class="filter-bar">
            <div class="field">
                <label for="tanggal_mulai">Tanggal Mulai</label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ $filter['tanggal_mulai'] }}" class="input">
            </div>
            <div class="field">
                <label for="tanggal_selesai">Tanggal Selesai</label>
                <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ $filter['tanggal_selesai'] }}" class="input">
            </div>
            <div class="field">
                <label for="sumber">Sumber</label>
                <select name="sumber" id="sumber" class="select">
                    <option value="">Semua sumber</option>
                    @foreach ($sumberOptions as $kode => $label)
                        <option value="{{ $kode }}" @selected($filter['sumber'] === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field field--search">
                <label for="q">Cari</label>
                <div class="search-input">
                    <x-icon name="search" />
                    <input type="text" id="q" name="q" value="{{ $filter['q'] }}" class="input" placeholder="Nomor, referensi, atau keterangan">
                </div>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        @if ($jurnal->isEmpty())
            <div class="table-empty"><strong>Belum ada jurnal</strong>Jurnal akan muncul dari transaksi simpanan, pinjaman, unit usaha, aset, atau jurnal manual.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nomor</th>
                            <th>Tanggal</th>
                            <th>Keterangan</th>
                            <th>Sumber</th>
                            <th class="num">Debit</th>
                            <th class="num">Kredit</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($jurnal as $j)
                            <tr>
                                <td><a href="{{ route('accounting.journals.show', $j) }}" class="table__name">{{ $j->nomor }}</a></td>
                                <td class="nowrap">{{ tanggal_indo($j->tanggal) }}</td>
                                <td>
                                    {{ \Illuminate\Support\Str::limit($j->keterangan, 70) }}
                                    @if ($j->referensi)<span class="table__sub">Ref: {{ $j->referensi }}</span>@endif
                                </td>
                                <td><span class="badge badge--belum">{{ $j->sumberLabel() }}</span></td>
                                <td class="num">{{ rupiah($j->total_debit) }}</td>
                                <td class="num">{{ rupiah($j->total_kredit) }}</td>
                                <td>
                                    @if ($j->sudah_dibalik)
                                        <span class="badge badge--dibatalkan">Dibalik</span>
                                    @else
                                        <span class="badge badge--sah">Sah</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('accounting.journals.show', $j) }}" class="btn btn--ghost btn--sm"><x-icon name="eye" /> Detail</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $jurnal->links('partials.pagination') }}
        @endif
    </div>
@endsection
