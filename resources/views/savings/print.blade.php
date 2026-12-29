@extends('layouts.print')

@section('title', 'Bukti Transaksi ' . $transaksi->nomor_transaksi)
@section('kembali', route('savings.member', $transaksi->member_id))

@php
    use App\Support\Pengaturan;

    $koperasi = Pengaturan::semua();
    $anggota = $transaksi->member;
    $isPenarikan = $transaksi->isPenarikan();
@endphp

@section('content')
    <div class="doc-title">
        <h1>BUKTI TRANSAKSI SIMPANAN</h1>
        <div class="doc-title__no">Nomor: {{ $transaksi->nomor_transaksi }}</div>
    </div>

    @if (! $transaksi->isSah())
        <div class="stamp">{{ strtoupper($transaksi->statusLabel()) }}</div>
    @endif

    <table class="table-info">
        <tbody>
            <tr>
                <td class="label">Tanggal Transaksi</td>
                <td class="value">{{ tanggal_indo($transaksi->tanggal) }}</td>
            </tr>
            <tr>
                <td class="label">Nama Anggota</td>
                <td class="value">{{ $anggota?->nama ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Nomor Anggota</td>
                <td class="value">{{ $anggota?->nomor_anggota ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Jenis Transaksi</td>
                <td class="value">{{ $transaksi->jenisLabel() }}</td>
            </tr>
            <tr class="total">
                <td class="label">Jumlah</td>
                <td class="value">{{ rupiah($transaksi->jumlah) }}</td>
            </tr>
            <tr>
                <td class="label">Terbilang</td>
                <td class="value terbilang">{{ ucfirst(terbilang($transaksi->jumlah)) }} rupiah</td>
            </tr>
            <tr>
                <td class="label">Keterangan</td>
                <td class="value">{{ $transaksi->keterangan ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Petugas Pencatat</td>
                <td class="value">{{ $transaksi->creator?->name ?? 'Sistem' }}</td>
            </tr>
            <tr>
                <td class="label">Status Transaksi</td>
                <td class="value">{{ $transaksi->statusLabel() }}</td>
            </tr>
        </tbody>
    </table>

    @if ($transaksi->isSah())
        <div class="saldo-box">
            <span>
                Total saldo simpanan anggota saat ini<br>
                <strong>{{ rupiah($saldoSaatIni['total']) }}</strong>
                <span style="font-size: 12px; color: #666;">
                    (Pokok {{ rupiah($saldoSaatIni['pokok']) }} &middot; Wajib {{ rupiah($saldoSaatIni['wajib']) }} &middot; Sukarela {{ rupiah($saldoSaatIni['sukarela']) }})
                </span>
            </span>
            @if ($transaksi->menyentuhSukarela() && ! is_null($saldoSetelah))
                <span style="text-align: right;">
                    Saldo Simpanan Sukarela setelah transaksi ini<br>
                    <strong>{{ rupiah($saldoSetelah) }}</strong>
                </span>
            @endif
        </div>
    @else
        <div class="catatan">
            <strong>Transaksi ini berstatus {{ $transaksi->statusLabel() }} dan tidak dihitung dalam saldo simpanan.</strong>
            @if ($koreksi)
                <div style="margin-top: 4px;">
                    Alasan: {{ $koreksi->alasan }}
                    @if ($koreksi->diputuskan_at)
                        <br>Disetujui oleh {{ $koreksi->pemutus?->name ?? 'Sistem' }} pada {{ tanggal_indo($koreksi->diputuskan_at) }}.
                    @endif
                    @if ($koreksi->catatan_keputusan)
                        <br>Catatan: {{ $koreksi->catatan_keputusan }}
                    @endif
                </div>
            @endif
        </div>
    @endif

    @if ($transaksi->koreksiDari)
        <div class="catatan catatan--info">
            Transaksi ini merupakan hasil koreksi yang disetujui untuk transaksi asal
            <strong>{{ $transaksi->koreksiDari->nomor_transaksi }}</strong>.
        </div>
    @endif

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">
            {{ $koperasi['kabupaten'] ?? '' }}@if (! empty($koperasi['kabupaten'])), @endif{{ tanggal_indo($transaksi->tanggal) }}
        </div>
        <div class="ttd-grid">
            <div>
                <div class="ttd__jabatan">Petugas Pencatat</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $transaksi->creator?->name ?? 'Sistem' }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">{{ $isPenarikan ? 'Anggota / Penerima' : 'Anggota / Penyetor' }}</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $anggota?->nama ?? '-' }}</div>
            </div>
        </div>
    </div>
@endsection
