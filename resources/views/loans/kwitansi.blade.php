@extends('layouts.print')

@section('title', 'Kwitansi ' . $pembayaran->nomor_kwitansi)
@section('kembali', route('loans.show', $pinjaman))

@section('content')
    <div class="doc-title">
        <h1>KWITANSI PEMBAYARAN PINJAMAN</h1>
        <div class="doc-title__no">Nomor: {{ $pembayaran->nomor_kwitansi }}</div>
    </div>

    @if (! $pembayaran->isSah())
        <div class="stamp">DIBATALKAN</div>
    @endif

    <table class="table-info">
        <tbody>
            <tr>
                <td class="label">Tanggal Bayar</td>
                <td class="value">{{ tanggal_indo($pembayaran->tanggal_bayar) }}</td>
            </tr>
            <tr>
                <td class="label">Nama Anggota</td>
                <td class="value">{{ $pinjaman->member?->nama ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Nomor Anggota</td>
                <td class="value">{{ $pinjaman->member?->nomor_anggota ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Nomor Pinjaman</td>
                <td class="value">{{ $pinjaman->nomor_pinjaman }}</td>
            </tr>
            <tr>
                <td class="label">Jenis Pembayaran</td>
                <td class="value">{{ $pembayaran->jenisLabel() }}</td>
            </tr>
            <tr>
                <td class="label">Petugas</td>
                <td class="value">{{ $pembayaran->creator?->name ?? 'Sistem' }}</td>
            </tr>
            @if ($pembayaran->keterangan)
                <tr>
                    <td class="label">Keterangan</td>
                    <td class="value">{{ $pembayaran->keterangan }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <table class="table-info" style="margin-top: 4px;">
        <tbody>
            <tr>
                <td class="label">Uang Pokok</td>
                <td class="value" style="text-align: right;">{{ rupiah($pembayaran->pokok_dibayar) }}</td>
            </tr>
            <tr>
                <td class="label">Bunga</td>
                <td class="value" style="text-align: right;">{{ rupiah($pembayaran->bunga_dibayar) }}</td>
            </tr>
            <tr>
                <td class="label">Denda Keterlambatan</td>
                <td class="value" style="text-align: right;">{{ rupiah($pembayaran->denda_dibayar) }}</td>
            </tr>
            <tr class="total">
                <td class="label">Jumlah Dibayar</td>
                <td class="value" style="text-align: right;">{{ rupiah($pembayaran->jumlah) }}</td>
            </tr>
            <tr>
                <td class="label">Terbilang</td>
                <td class="value terbilang">{{ ucfirst(terbilang($pembayaran->jumlah)) }} rupiah</td>
            </tr>
        </tbody>
    </table>

    @if ($pembayaran->isSah())
        <div class="saldo-box">
            <span>
                Sisa pokok pinjaman setelah pembayaran ini<br>
                <strong>{{ rupiah($pinjaman->sisa_pokok) }}</strong>
            </span>
            <span style="text-align: right;">
                Status pinjaman<br>
                <strong>{{ $pinjaman->statusLabel() }}</strong>
            </span>
        </div>
    @else
        <div class="catatan">
            <strong>Kwitansi ini berstatus DIBATALKAN dan tidak dihitung dalam pembayaran pinjaman.</strong>
            <div style="margin-top: 4px;">
                Alasan: {{ $pembayaran->alasan_pembatalan ?: '-' }}
                @if ($pembayaran->dibatalkan_at)
                    <br>Dibatalkan oleh {{ $pembayaran->pembatal?->name ?? 'Sistem' }} pada {{ tanggal_indo($pembayaran->dibatalkan_at) }}.
                @endif
            </div>
        </div>
    @endif

    @if ($pembayaran->jenis === 'pelunasan' && is_array($pembayaran->rincian))
        <div class="catatan catatan--info">
            Pelunasan dipercepat: sisa pokok {{ rupiah($pembayaran->rincian['sisa_pokok'] ?? 0) }}
            + bunga berjalan {{ rupiah($pembayaran->rincian['bunga_berjalan'] ?? 0) }}
            ({{ $pembayaran->rincian['hari_bunga'] ?? 0 }} hari) + denda {{ rupiah($pembayaran->rincian['denda'] ?? 0) }}.
        </div>
    @endif

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">
            {{ \App\Support\Pengaturan::get('kabupaten', '') }}@if (\App\Support\Pengaturan::get('kabupaten')), @endif{{ tanggal_indo($pembayaran->tanggal_bayar) }}
        </div>
        <div class="ttd-grid">
            <div>
                <div class="ttd__jabatan">Petugas Penerima</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $pembayaran->creator?->name ?? 'Sistem' }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Anggota / Penyetor</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $pinjaman->member?->nama ?? '-' }}</div>
            </div>
        </div>
    </div>
@endsection
