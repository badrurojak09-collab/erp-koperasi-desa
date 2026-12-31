@extends('layouts.print')

@section('title', 'Buku Agenda Surat ' . $tahun)
@section('kembali', route('letters.agenda.index', ['tahun' => $tahun]))

@section('content')
    <div class="doc-title">
        <h1>BUKU AGENDA SURAT</h1>
        <div class="doc-title__no">Tahun {{ $tahun }}</div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 45px;">No</th>
                    <th>Bulan</th>
                    <th class="num">Surat Masuk</th>
                    <th class="num">Surat Keluar</th>
                    <th class="num">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($bulan as $m => $b)
                    <tr>
                        <td>{{ $m }}</td>
                        <td>{{ $b['bulan'] }}</td>
                        <td class="num">{{ angka($b['masuk']) }}</td>
                        <td class="num">{{ angka($b['keluar']) }}</td>
                        <td class="num">{{ angka($b['jumlah']) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="2">Total</th>
                    <th class="num">{{ angka($totalMasuk) }}</th>
                    <th class="num">{{ angka($totalKeluar) }}</th>
                    <th class="num">{{ angka($total) }}</th>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">{{ $tempat }}, {{ tanggal_indo(now()) }}</div>
        <div class="ttd-grid">
            <div>
                <div class="ttd__jabatan">Mengetahui,<br>Ketua Koperasi</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $ketuaNama ?: '-' }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Dibuat oleh,<br>Petugas Administrasi</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ auth()->user()->name ?? '-' }}</div>
            </div>
        </div>
    </div>
@endsection
