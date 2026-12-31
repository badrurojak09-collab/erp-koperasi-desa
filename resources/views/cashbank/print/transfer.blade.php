@extends('layouts.print')

@php
    $judul = trim((string) \App\Support\Pengaturan::get('kas_judul_transfer', '')) ?: 'BUKTI TRANSFER ANTAR KAS / BANK';
    $bendahara = trim((string) \App\Support\Pengaturan::get('kas_bendahara_nama', '')) ?: (\App\Support\Pengaturan::get('bendahara_nama', '') ?: 'Bendahara');
    $ketua = trim((string) \App\Support\Pengaturan::get('kas_ketua_nama', '')) ?: (\App\Support\Pengaturan::get('ketua_nama', '') ?: 'Ketua Koperasi');
    $tempat = \App\Support\Pengaturan::get('nama_desa') ? 'Desa '.\App\Support\Pengaturan::get('nama_desa') : \App\Support\Pengaturan::get('nama_koperasi');
@endphp

@section('title', $judul)
@section('kembali', route('cashbank.transfers.show', $transfer))

@section('content')
    <div class="doc-title">
        <h1>{{ $judul }}</h1>
        <div class="doc-title__no">Nomor: {{ $transfer->nomor }} &middot; Tanggal: {{ tanggal_indo($transfer->tanggal) }}</div>
    </div>

    <table class="table-info">
        <tr><td class="label">Nomor Bukti</td><td class="value">{{ $transfer->nomor }}</td></tr>
        <tr><td class="label">Tanggal Transfer</td><td class="value">{{ tanggal_indo($transfer->tanggal) }}</td></tr>
        <tr>
            <td class="label">Dari Akun (Sumber Dana)</td>
            <td class="value">
                {{ $transfer->dariAkun?->kode }} — {{ $transfer->dariAkun?->nama }}
                @if ($transfer->dariAkun?->cashSetting?->bank || $transfer->dariAkun?->cashSetting?->nomor_rekening)
                    <div class="kecil">{{ $transfer->dariAkun->cashSetting->bank }} {{ $transfer->dariAkun->cashSetting->nomor_rekening }}</div>
                @endif
            </td>
        </tr>
        <tr>
            <td class="label">Ke Akun (Tujuan)</td>
            <td class="value">
                {{ $transfer->keAkun?->kode }} — {{ $transfer->keAkun?->nama }}
                @if ($transfer->keAkun?->cashSetting?->bank || $transfer->keAkun?->cashSetting?->nomor_rekening)
                    <div class="kecil">{{ $transfer->keAkun->cashSetting->bank }} {{ $transfer->keAkun->cashSetting->nomor_rekening }}</div>
                @endif
            </td>
        </tr>
        <tr><td class="label">Jumlah Transfer</td><td class="value"><strong>{{ rupiah($transfer->jumlah) }}</strong></td></tr>
        <tr><td class="label">Keterangan</td><td class="value">{{ $transfer->keterangan ?: '-' }}</td></tr>
        <tr><td class="label">Dicatat Oleh</td><td class="value">{{ $transfer->creator?->name ?? '-' }}</td></tr>
        @if ($jurnal)
            <tr><td class="label">Jurnal Otomatis</td><td class="value">{{ $jurnal->nomor }} ({{ $jurnal->sumberLabel() }})</td></tr>
        @endif
    </table>

    <div class="terbilang">Terbilang: <strong>{{ ucfirst(terbilang($transfer->jumlah)) }} rupiah</strong></div>

    @if ($jurnal)
        <table class="table">
            <thead><tr><th>Akun Jurnal</th><th>Keterangan</th><th class="num">Debit</th><th class="num">Kredit</th></tr></thead>
            <tbody>
                @foreach ($jurnal->lines as $line)
                    <tr>
                        <td>{{ $line->account?->kode }} — {{ $line->account?->nama }}</td>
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
    @endif

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">{{ $tempat }}, {{ tanggal_indo(now()) }}</div>
        <div class="ttd-grid">
            <div>
                <div class="ttd__jabatan">Bendahara</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $bendahara }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Mengetahui, Ketua</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $ketua }}</div>
            </div>
        </div>
    </div>
@endsection
