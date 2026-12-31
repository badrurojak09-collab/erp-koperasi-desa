@extends('layouts.app')

@section('title', 'Transfer Antar Kas')
@section('crumb', 'Kas & Bank / Transfer')

@section('content')
    <div class="page-head">
        <div>
            <h1>Transfer Antar Kas &amp; Bank</h1>
            <p class="page-head__sub">Catat perpindahan dana antar akun kas/bank. Jurnal otomatis dibuat seimbang: akun tujuan debit, akun asal kredit.</p>
        </div>
        <div class="page-head__actions">
            @can('cashbank.transfer')
                <a href="{{ route('cashbank.transfers.create') }}" class="btn btn--primary"><x-icon name="plus" /> Catat Transfer</a>
            @endcan
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('cashbank.transfers.index') }}" class="filter-bar">
            <div class="field field--search">
                <label for="q">Cari</label>
                <div class="search-input">
                    <x-icon name="search" />
                    <input type="text" id="q" name="q" value="{{ $filter['q'] }}" class="input" placeholder="Nomor bukti atau keterangan">
                </div>
            </div>
            <div class="field">
                <label for="akun_id">Akun Kas / Bank</label>
                <select id="akun_id" name="akun_id" class="select">
                    <option value="0">Semua akun</option>
                    @foreach ($akun as $a)
                        <option value="{{ $a->id }}" @selected((int) $filter['akunId'] === $a->id)>{{ $a->kode }} — {{ $a->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="dari">Dari Tanggal</label>
                <input type="date" id="dari" name="dari" value="{{ $filter['dari'] }}" class="input">
            </div>
            <div class="field">
                <label for="sampai">Sampai Tanggal</label>
                <input type="date" id="sampai" name="sampai" value="{{ $filter['sampai'] }}" class="input">
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        @if ($transfer->isEmpty())
            <div class="table-empty"><strong>Belum ada transfer</strong>Tidak ada transfer antar kas/bank sesuai filter.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nomor Bukti</th>
                            <th>Tanggal</th>
                            <th>Dari Akun</th>
                            <th>Ke Akun</th>
                            <th class="num">Jumlah</th>
                            <th>Keterangan</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transfer as $t)
                            <tr>
                                <td><span class="table__name">{{ $t->nomor }}</span></td>
                                <td class="nowrap">{{ tanggal_indo($t->tanggal) }}</td>
                                <td>{{ $t->dariAkun?->nama ?? '-' }}</td>
                                <td>{{ $t->keAkun?->nama ?? '-' }}</td>
                                <td class="num"><strong>{{ rupiah($t->jumlah) }}</strong></td>
                                <td>{{ $t->keterangan ?: '-' }}</td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('cashbank.transfers.show', $t) }}" class="btn btn--ghost btn--sm">Lihat</a>
                                        <a href="{{ route('cashbank.transfers.print', $t) }}" target="_blank" class="btn btn--ghost btn--sm"><x-icon name="printer" /></a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $transfer->links('partials.pagination') }}
        @endif
    </div>
@endsection
