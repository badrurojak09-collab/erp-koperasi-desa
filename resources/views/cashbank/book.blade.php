@extends('layouts.app')

@section('title', 'Buku Kas / Bank')
@section('crumb', 'Kas & Bank / Buku Kas')

@section('content')
    <div class="page-head">
        <div>
            <h1>Buku Kas / Bank</h1>
            <p class="page-head__sub">Mutasi per akun kas/bank dari jurnal: tanggal, nomor jurnal, keterangan, debit, kredit, dan saldo berjalan.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('cashbank.book.print', $filter) }}" target="_blank" class="btn btn--primary"><x-icon name="printer" /> Cetak Buku Kas</a>
        </div>
    </div>

    @if (($pengaturan?->bank) || ($pengaturan?->nomor_rekening) || ($pengaturan?->nama_pemilik))
        <div class="alert alert--info">
            <x-icon name="accounting" />
            <div>
                <strong>{{ $akun->kode }} — {{ $akun->nama }}</strong>
                @if ($pengaturan?->bank) &middot; {{ $pengaturan->bank }} @endif
                @if ($pengaturan?->nomor_rekening) &middot; No. Rek: {{ $pengaturan->nomor_rekening }} @endif
                @if ($pengaturan?->nama_pemilik) &middot; a.n. {{ $pengaturan->nama_pemilik }} @endif
            </div>
        </div>
    @endif

    <div class="card">
        <form method="GET" action="{{ route('cashbank.book') }}" class="filter-bar">
            <div class="field">
                <label for="akun_id">Akun Kas / Bank</label>
                <select id="akun_id" name="akun_id" class="select">
                    @foreach ($akunList as $a)
                        <option value="{{ $a->id }}" @selected((int) $filter['akun_id'] === $a->id)>{{ $a->kode }} — {{ $a->nama }}</option>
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
            <div class="field field--search">
                <label for="q">Cari Keterangan</label>
                <div class="search-input">
                    <x-icon name="search" />
                    <input type="text" id="q" name="q" value="{{ $filter['q'] }}" class="input" placeholder="Nomor jurnal, referensi, atau keterangan">
                </div>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        <div class="summary-row summary-row--4" style="margin-bottom: 14px;">
            <div class="summary-box"><div class="summary-box__label">Saldo Awal Periode</div><div class="summary-box__value">{{ rupiah($saldo_awal) }}</div></div>
            <div class="summary-box"><div class="summary-box__label">Total Debit / Masuk</div><div class="summary-box__value">{{ rupiah($total_debit) }}</div></div>
            <div class="summary-box"><div class="summary-box__label">Total Kredit / Keluar</div><div class="summary-box__value">{{ rupiah($total_kredit) }}</div></div>
            <div class="summary-box summary-box--success"><div class="summary-box__label">Saldo Akhir Periode</div><div class="summary-box__value">{{ rupiah($saldo_akhir) }}</div></div>
        </div>

        @if ($baris->isEmpty())
            <div class="table-empty"><strong>Belum ada mutasi</strong>Tidak ada mutasi untuk akun dan filter ini.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Nomor Jurnal</th>
                            <th>Keterangan</th>
                            <th class="num">Debit</th>
                            <th class="num">Kredit</th>
                            <th class="num">Saldo Berjalan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="5"><strong>Saldo Awal Periode</strong></td>
                            <td class="num"><strong>{{ rupiah($saldo_awal) }}</strong></td>
                        </tr>
                        @foreach ($baris as $line)
                            <tr>
                                <td class="nowrap">{{ tanggal_indo($line->journal->tanggal) }}</td>
                                <td><span class="table__name">{{ $line->journal->nomor }}</span></td>
                                <td>
                                    {{ $line->journal->keterangan ?: '-' }}
                                    @if ($line->keterangan)<span class="table__sub">{{ $line->keterangan }}</span>@endif
                                    @if ($line->journal->referensi)<span class="table__sub">Ref: {{ $line->journal->referensi }}</span>@endif
                                </td>
                                <td class="num">{{ (float) $line->debit > 0 ? rupiah($line->debit) : '-' }}</td>
                                <td class="num">{{ (float) $line->kredit > 0 ? rupiah($line->kredit) : '-' }}</td>
                                <td class="num"><strong>{{ rupiah($line->saldo_berjalan) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3">Jumlah Mutasi</th>
                            <th class="num">{{ rupiah($total_debit) }}</th>
                            <th class="num">{{ rupiah($total_kredit) }}</th>
                            <th class="num">{{ rupiah($saldo_akhir) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
@endsection
