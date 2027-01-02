@extends('layouts.app')

@section('title', 'Bukti Transfer')
@section('crumb', 'Kas & Bank / Transfer / Detail')

@section('content')
    <div class="page-head">
        <div>
            <h1>Bukti Transfer {{ $transfer->nomor }}</h1>
            <p class="page-head__sub">Detail transfer antar kas/bank dan jurnal otomatis yang terbentuk.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('cashbank.transfers.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
            <a href="{{ route('cashbank.transfers.print', $transfer) }}" target="_blank" class="btn btn--primary"><x-icon name="printer" /> Cetak Bukti</a>
        </div>
    </div>

    <div class="card">
        <div class="card__head"><h2>Data Transfer</h2></div>
        <div class="table-wrap">
            <table class="table-info">
            <tr>
                <td class="label">Nomor Bukti</td>
                <td class="value"><strong>{{ $transfer->nomor }}</strong></td>
                <td class="label">Tanggal</td>
                <td class="value">{{ tanggal_indo($transfer->tanggal) }}</td>
            </tr>
            <tr>
                <td class="label">Dari Akun</td>
                <td class="value">{{ $transfer->dariAkun?->kode }} — {{ $transfer->dariAkun?->nama }}</td>
                <td class="label">Ke Akun</td>
                <td class="value">{{ $transfer->keAkun?->kode }} — {{ $transfer->keAkun?->nama }}</td>
            </tr>
            <tr>
                <td class="label">Jumlah</td>
                <td class="value"><strong>{{ rupiah($transfer->jumlah) }}</strong></td>
                <td class="label">Terbilang</td>
                <td class="value">{{ ucfirst(terbilang($transfer->jumlah)) }} rupiah</td>
            </tr>
            <tr>
                <td class="label">Keterangan</td>
                <td class="value" colspan="3">{{ $transfer->keterangan ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Dicatat Oleh</td>
                <td class="value" colspan="3">{{ $transfer->creator?->name ?? '-' }}</td>
            </tr>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card__head">
            <div>
                <h2>Jurnal Otomatis</h2>
                <p>Akun tujuan didebit, akun asal dikredit sebesar jumlah transfer.</p>
            </div>
        </div>
        @if (! $jurnal)
            <div class="table-empty"><strong>Jurnal belum tersedia</strong>Jurnal transfer tidak ditemukan.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Akun</th><th>Keterangan</th><th class="num">Debit</th><th class="num">Kredit</th></tr></thead>
                    <tbody>
                        @foreach ($jurnal->lines as $line)
                            <tr>
                                <td><span class="table__name">{{ $line->account?->kode }} — {{ $line->account?->nama }}</span></td>
                                <td>{{ $line->keterangan ?: $jurnal->keterangan }}</td>
                                <td class="num">{{ (float) $line->debit > 0 ? rupiah($line->debit) : '-' }}</td>
                                <td class="num">{{ (float) $line->kredit > 0 ? rupiah($line->kredit) : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="2">Jumlah</th>
                            <th class="num">{{ rupiah($jurnal->totalDebit()) }}</th>
                            <th class="num">{{ rupiah($jurnal->totalKredit()) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="hint" style="margin-top: 10px;">Nomor jurnal: <strong>{{ $jurnal->nomor }}</strong> &middot; {{ $jurnal->sumberLabel() }}</p>
        @endif
    </div>
@endsection
