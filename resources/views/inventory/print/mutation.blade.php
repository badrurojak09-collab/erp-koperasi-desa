@extends('layouts.print')

@php
    use App\Support\Pengaturan;

    $judul = trim((string) Pengaturan::get('inventaris_judul_laporan_mutasi', '')) ?: 'LAPORAN MUTASI BARANG KANTOR';
    $bendahara = $penandatangan['bendahara'] ?? 'Bendahara';
    $ketua = $penandatangan['ketua'] ?? 'Ketua Koperasi';
    $tempat = $penandatangan['tempat'] ?? Pengaturan::get('nama_koperasi');
    $labelItem = $item_id > 0 ? ($items->firstWhere('id', $item_id)?->kode.' — '.$items->firstWhere('id', $item_id)?->nama) : 'Semua barang';
@endphp

@section('title', $judul)
@section('kembali', route('inventory.reports.mutation', array_filter($filter, fn ($v) => $v !== '' && $v !== 0)))

@section('content')
    <div class="doc-title">
        <h1>{{ $judul }}</h1>
        <div class="doc-title__no">Periode {{ tanggal_indo($dari) }} s.d. {{ tanggal_indo($sampai) }}</div>
    </div>

    <table class="table-info">
        <tr><td class="label">Periode</td><td class="value">{{ tanggal_indo($dari) }} s.d. {{ tanggal_indo($sampai) }}</td></tr>
        <tr><td class="label">Kategori</td><td class="value">{{ $kategori !== '' ? ($kategoriList[$kategori] ?? $kategori) : 'Semua kategori' }}</td></tr>
        <tr><td class="label">Barang</td><td class="value">{{ $labelItem }}</td></tr>
        <tr><td class="label">Total Mutasi</td><td class="value">Masuk {{ jumlah($total_masuk) }} &middot; Keluar {{ jumlah($total_keluar) }} &middot; {{ angka($mutasi->count()) }} baris</td></tr>
    </table>

    <h2 class="sub-judul">Rekap per Barang</h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Satuan</th><th class="num">Saldo Awal</th><th class="num">Masuk</th><th class="num">Keluar</th><th class="num">Saldo Akhir</th></tr></thead>
            <tbody>
                @forelse ($rekap as $r)
                    <tr>
                        <td class="nowrap">{{ $r['item']->kode }}</td>
                        <td>{{ $r['item']->nama }}</td>
                        <td>{{ $r['item']->kategoriLabel() }}</td>
                        <td>{{ $r['item']->satuan }}</td>
                        <td class="num">{{ jumlah($r['saldo_awal']) }}</td>
                        <td class="num">{{ jumlah($r['masuk']) }}</td>
                        <td class="num">{{ jumlah($r['keluar']) }}</td>
                        <td class="num"><strong>{{ jumlah($r['saldo_akhir']) }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;">Tidak ada barang sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="sub-judul">Rincian Mutasi</h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Tanggal</th><th>Barang</th><th>Jenis</th><th>Nomor</th><th class="num">Masuk</th><th class="num">Keluar</th><th class="num">Stok Sebelum</th><th class="num">Stok Sesudah</th></tr></thead>
            <tbody>
                @forelse ($mutasi as $m)
                    <tr>
                        <td class="nowrap">{{ tanggal_indo($m->tanggal) }}</td>
                        <td>{{ $m->item?->kode }} — {{ $m->item?->nama }}</td>
                        <td>{{ $m->jenisLabel() }}</td>
                        <td>{{ $m->nomor ?: '-' }}</td>
                        <td class="num">{{ (float) $m->jumlah_masuk > 0 ? jumlah($m->jumlah_masuk) : '-' }}</td>
                        <td class="num">{{ (float) $m->jumlah_keluar > 0 ? jumlah($m->jumlah_keluar) : '-' }}</td>
                        <td class="num">{{ jumlah($m->stok_sebelum) }}</td>
                        <td class="num">{{ jumlah($m->stok_sesudah) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;">Tidak ada mutasi pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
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
