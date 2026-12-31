@extends('layouts.print')

@php
    $pengaturan = $pengaturan ?? null;
    $judul = trim((string) \App\Support\Pengaturan::get('kas_judul_buku', '')) ?: 'BUKU KAS / BANK';
    $bendahara = trim((string) \App\Support\Pengaturan::get('kas_bendahara_nama', '')) ?: (\App\Support\Pengaturan::get('bendahara_nama', '') ?: 'Bendahara');
    $ketua = trim((string) \App\Support\Pengaturan::get('kas_ketua_nama', '')) ?: (\App\Support\Pengaturan::get('ketua_nama', '') ?: 'Ketua Koperasi');
    $tempat = \App\Support\Pengaturan::get('nama_desa') ? 'Desa '.\App\Support\Pengaturan::get('nama_desa') : \App\Support\Pengaturan::get('nama_koperasi');
@endphp

@section('title', $judul)
@section('kembali', route('cashbank.book', array_filter($filter, fn ($v) => $v !== null && $v !== '')))

@section('content')
    <div class="doc-title">
        <h1>{{ $judul }}</h1>
        <div class="doc-title__no">Periode {{ tanggal_indo($filter['dari']) }} s.d. {{ tanggal_indo($filter['sampai']) }}</div>
    </div>

    <table class="table-info">
        <tr>
            <td class="label">Akun Kas / Bank</td>
            <td class="value">{{ $akun->kode }} — {{ $akun->nama }}</td>
        </tr>
        @if ($pengaturan?->bank)
            <tr><td class="label">Bank</td><td class="value">{{ $pengaturan->bank }}</td></tr>
        @endif
        @if ($pengaturan?->nomor_rekening)
            <tr><td class="label">Nomor Rekening</td><td class="value">{{ $pengaturan->nomor_rekening }}</td></tr>
        @endif
        @if ($pengaturan?->nama_pemilik)
            <tr><td class="label">Nama Pemilik Rekening</td><td class="value">{{ $pengaturan->nama_pemilik }}</td></tr>
        @endif
        @if ($filter['q'] !== '')
            <tr><td class="label">Kata Kunci</td><td class="value">{{ $filter['q'] }}</td></tr>
        @endif
        <tr><td class="label">Saldo Awal Periode</td><td class="value">{{ rupiah($saldo_awal) }}</td></tr>
    </table>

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
            @forelse ($baris as $line)
                <tr>
                    <td class="nowrap">{{ tanggal_indo($line->journal->tanggal) }}</td>
                    <td class="nowrap">{{ $line->journal->nomor }}</td>
                    <td>
                        {{ $line->journal->keterangan ?: '-' }}
                        @if ($line->keterangan)<div class="kecil">{{ $line->keterangan }}</div>@endif
                        @if ($line->journal->referensi)<div class="kecil">Ref: {{ $line->journal->referensi }}</div>@endif
                    </td>
                    <td class="num">{{ (float) $line->debit > 0 ? rupiah($line->debit) : '-' }}</td>
                    <td class="num">{{ (float) $line->kredit > 0 ? rupiah($line->kredit) : '-' }}</td>
                    <td class="num">{{ rupiah($line->saldo_berjalan) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;">Tidak ada mutasi pada periode ini.</td></tr>
            @endforelse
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

    <div class="saldo-box">
        <span>Saldo Awal<br><strong>{{ rupiah($saldo_awal) }}</strong></span>
        <span>Total Debit<br><strong>{{ rupiah($total_debit) }}</strong></span>
        <span>Total Kredit<br><strong>{{ rupiah($total_kredit) }}</strong></span>
        <span style="text-align: right;">Saldo Akhir<br><strong>{{ rupiah($saldo_akhir) }}</strong></span>
    </div>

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
