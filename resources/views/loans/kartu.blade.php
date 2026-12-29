@extends('layouts.print')

@section('title', 'Kartu Pinjaman ' . $pinjaman->nomor_pinjaman)
@section('kembali', route('loans.show', $pinjaman))

@php
    $anggota = $pinjaman->member;
    $totalBayarSah = $pembayaran->sum(fn ($b) => (float) $b->jumlah);
@endphp

@section('content')
    <div class="doc-title">
        <h1>KARTU PINJAMAN</h1>
        <div class="doc-title__no">Nomor: {{ $pinjaman->nomor_pinjaman }}</div>
    </div>

    @if (in_array($pinjaman->status, ['ditolak']))
        <div class="stamp">DITOLAK</div>
    @endif

    <table class="table-info">
        <tbody>
            <tr>
                <td class="label">Nama Anggota</td>
                <td class="value">{{ $anggota?->nama ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Nomor Anggota</td>
                <td class="value">{{ $anggota?->nomor_anggota ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Tanggal Pengajuan</td>
                <td class="value">{{ tanggal_indo($pinjaman->tanggal_pengajuan ?? $pinjaman->tanggal_akad) }}</td>
            </tr>
            <tr>
                <td class="label">Tanggal Mulai Angsuran</td>
                <td class="value">{{ $pinjaman->tanggal_mulai ? tanggal_indo($pinjaman->tanggal_mulai) : '-' }}</td>
            </tr>
            <tr>
                <td class="label">Jumlah Pinjaman (Pokok)</td>
                <td class="value"><strong>{{ rupiah($pinjaman->pokok) }}</strong></td>
            </tr>
            <tr>
                <td class="label">Jenis Bunga &amp; Bunga per Tahun</td>
                <td class="value">{{ $pinjaman->jenisBungaLabels() }} &middot; {{ angka($pinjaman->bunga_persen, 2) }}% per tahun</td>
            </tr>
            <tr>
                <td class="label">Tenor</td>
                <td class="value">{{ $pinjaman->tenor_bulan }} bulan</td>
            </tr>
            <tr>
                <td class="label">Total Bunga</td>
                <td class="value">{{ rupiah($pinjaman->total_bunga) }}</td>
            </tr>
            <tr class="total">
                <td class="label">Total Bayar</td>
                <td class="value">{{ rupiah($pinjaman->total_bayar) }}</td>
            </tr>
            <tr>
                <td class="label">Sisa Pokok</td>
                <td class="value"><strong>{{ rupiah($pinjaman->sisa_pokok) }}</strong></td>
            </tr>
            <tr>
                <td class="label">Tujuan</td>
                <td class="value">{{ $pinjaman->tujuan ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Agunan</td>
                <td class="value">{{ $pinjaman->agunan ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Status Pinjaman</td>
                <td class="value">{{ $pinjaman->statusLabel() }}</td>
            </tr>
            @if ($pinjaman->status === 'ditolak' && $pinjaman->alasan_penolakan)
                <tr>
                    <td class="label">Alasan Penolakan</td>
                    <td class="value">{{ $pinjaman->alasan_penolakan }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    @if ($jadwal->isEmpty())
        <div class="catatan catatan--info">
            Jadwal angsuran belum tersedia karena pinjaman belum disetujui.
        </div>
    @else
        <h2 style="font-family: var(--font-serif, Georgia, serif); font-size: 15px; margin: 18px 0 8px;">Rincian Jadwal Angsuran</h2>
        <table class="table-info" style="font-size: 12.5px;">
            <thead>
                <tr>
                    <th style="text-align: left; border-bottom: 2px solid #1c1c1c; padding: 5px 4px;">Ke</th>
                    <th style="text-align: left; border-bottom: 2px solid #1c1c1c; padding: 5px 4px;">Jatuh Tempo</th>
                    <th style="text-align: right; border-bottom: 2px solid #1c1c1c; padding: 5px 4px;">Pokok</th>
                    <th style="text-align: right; border-bottom: 2px solid #1c1c1c; padding: 5px 4px;">Bunga</th>
                    <th style="text-align: right; border-bottom: 2px solid #1c1c1c; padding: 5px 4px;">Total</th>
                    <th style="text-align: right; border-bottom: 2px solid #1c1c1c; padding: 5px 4px;">Dibayar</th>
                    <th style="text-align: left; border-bottom: 2px solid #1c1c1c; padding: 5px 4px;">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($jadwal as $baris)
                    @php $ins = $baris['model']; @endphp
                    <tr>
                        <td style="padding: 5px 4px; border-bottom: 1px solid #e4e4e4; text-align: left;">{{ $ins->ke }}</td>
                        <td style="padding: 5px 4px; border-bottom: 1px solid #e4e4e4; text-align: left;">{{ tanggal_indo($ins->tanggal_jatuh_tempo) }}</td>
                        <td style="padding: 5px 4px; border-bottom: 1px solid #e4e4e4; text-align: right;">{{ rupiah($ins->pokok) }}</td>
                        <td style="padding: 5px 4px; border-bottom: 1px solid #e4e4e4; text-align: right;">{{ rupiah($ins->bunga) }}</td>
                        <td style="padding: 5px 4px; border-bottom: 1px solid #e4e4e4; text-align: right;">{{ rupiah($ins->total) }}</td>
                        <td style="padding: 5px 4px; border-bottom: 1px solid #e4e4e4; text-align: right;">{{ rupiah($ins->terbayarPokokBunga()) }}</td>
                        <td style="padding: 5px 4px; border-bottom: 1px solid #e4e4e4; text-align: left;">{{ \App\Models\LoanInstallment::daftarStatus()[$baris['status']] ?? $baris['status'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="saldo-box">
            <span>
                Total pembayaran sah diterima<br>
                <strong>{{ rupiah($totalBayarSah) }}</strong>
            </span>
            <span style="text-align: right;">
                Sisa kewajiban pokok<br>
                <strong>{{ rupiah($pinjaman->sisa_pokok) }}</strong>
            </span>
        </div>
    @endif

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">
            {{ \App\Support\Pengaturan::get('kabupaten', '') }}@if (\App\Support\Pengaturan::get('kabupaten')), @endif{{ tanggal_indo(now()) }}
        </div>
        <div class="ttd-grid">
            <div>
                <div class="ttd__jabatan">Petugas Koperasi</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $pinjaman->creator?->name ?? \App\Support\Pengaturan::get('bendahara_nama', 'Petugas') }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Anggota</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $anggota?->nama ?? '-' }}</div>
            </div>
        </div>
    </div>
@endsection
