@extends('layouts.app')

@section('title', 'Buku Kas Harian')
@section('crumb', 'Kas & Akuntansi / Buku Kas')

@section('content')
    <div class="page-head">
        <div>
            <h1>Buku Kas Harian</h1>
            <p class="page-head__sub">Semua penerimaan dan pengeluaran kas dan bank dengan saldo berjalan.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('accounting.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
            <a href="{{ route('accounting.cashbook.print', array_filter($filter, fn ($v) => $v !== null && $v !== '')) }}" class="btn btn--ghost" target="_blank" rel="noopener"><x-icon name="printer" /> Cetak</a>
            @can('accounting.cash')
                <a href="{{ route('accounting.cash.create') }}" class="btn btn--primary"><x-icon name="plus" /> Input Kas</a>
            @endcan
        </div>
    </div>

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Saldo Awal Periode</div>
            <div class="summary-box__value">{{ rupiah($saldo_awal) }}</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Total Masuk</div>
            <div class="summary-box__value">{{ rupiah($total_masuk) }}</div>
        </div>
        <div class="summary-box summary-box--danger">
            <div class="summary-box__label">Total Keluar</div>
            <div class="summary-box__value">{{ rupiah($total_keluar) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Saldo Akhir</div>
            <div class="summary-box__value">{{ rupiah($saldo_akhir) }}</div>
        </div>
    </div>

    <div class="card" style="margin-top: 18px;">
        <form method="GET" action="{{ route('accounting.cashbook') }}" class="filter-bar">
            <div class="field">
                <label for="akun_id">Akun Kas / Bank</label>
                <select name="akun_id" id="akun_id" class="select">
                    <option value="">Semua kas &amp; bank</option>
                    @foreach ($akun as $a)
                        <option value="{{ $a->id }}" @selected((int) $filter['akun_id'] === $a->id)>{{ $a->kode }} — {{ $a->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="dari">Tanggal Mulai</label>
                <input type="date" id="dari" name="dari" value="{{ $filter['dari'] }}" class="input">
            </div>
            <div class="field">
                <label for="sampai">Tanggal Selesai</label>
                <input type="date" id="sampai" name="sampai" value="{{ $filter['sampai'] }}" class="input">
            </div>
            <div class="field field--search">
                <label for="q">Cari</label>
                <div class="search-input">
                    <x-icon name="search" />
                    <input type="text" id="q" name="q" value="{{ $filter['q'] }}" class="input" placeholder="Nomor jurnal atau keterangan">
                </div>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        @if ($baris->isEmpty())
            <div class="table-empty"><strong>Belum ada mutasi kas</strong>Tidak ada transaksi kas atau bank pada periode ini.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Nomor Jurnal</th>
                            <th>Keterangan</th>
                            <th>Akun</th>
                            <th class="num">Masuk</th>
                            <th class="num">Keluar</th>
                            <th class="num">Saldo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($baris as $line)
                            <tr>
                                <td class="nowrap">{{ tanggal_indo($line->journal->tanggal) }}</td>
                                <td><a href="{{ route('accounting.journals.show', $line->journal_id) }}">{{ $line->journal->nomor }}</a></td>
                                <td>
                                    {{ $line->journal->keterangan ?: '-' }}
                                    @if ($line->journal->referensi)
                                        <span class="table__sub">Ref: {{ $line->journal->referensi }}</span>
                                    @endif
                                </td>
                                <td class="nowrap">{{ $line->account->nama }}</td>
                                <td class="num">{{ (float) $line->debit > 0 ? rupiah($line->debit) : '-' }}</td>
                                <td class="num">{{ (float) $line->kredit > 0 ? rupiah($line->kredit) : '-' }}</td>
                                <td class="num"><strong>{{ rupiah($line->saldo_berjalan) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $baris->links('partials.pagination') }}
        @endif
    </div>
@endsection
