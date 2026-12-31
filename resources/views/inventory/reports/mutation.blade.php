@extends('layouts.app')

@section('title', 'Laporan Mutasi Barang Kantor')
@section('crumb', 'Inventaris Kantor / Laporan Mutasi')

@section('content')
    <div class="page-head">
        <div>
            <h1>Laporan Mutasi Barang Kantor</h1>
            <p class="page-head__sub">Mutasi stok per periode: saldo awal, masuk, keluar, dan saldo akhir tiap barang, lengkap dengan rincian transaksi.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('inventory.reports.mutation.export', $filter) }}" class="btn btn--ghost"><x-icon name="download" /> Ekspor CSV</a>
            <a href="{{ route('inventory.reports.mutation.print', $filter) }}" target="_blank" class="btn btn--primary"><x-icon name="printer" /> Cetak Laporan</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('inventory.reports.mutation') }}" class="filter-bar">
            <div class="field">
                <label for="dari">Dari Tanggal</label>
                <input type="date" id="dari" name="dari" value="{{ $filter['dari'] }}" class="input">
            </div>
            <div class="field">
                <label for="sampai">Sampai Tanggal</label>
                <input type="date" id="sampai" name="sampai" value="{{ $filter['sampai'] }}" class="input">
            </div>
            <div class="field">
                <label for="kategori">Kategori</label>
                <select id="kategori" name="kategori" class="select">
                    <option value="">Semua kategori</option>
                    @foreach ($kategoriList as $kode => $label)
                        <option value="{{ $kode }}" @selected($filter['kategori'] === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="item_id">Barang</label>
                <select id="item_id" name="item_id" class="select">
                    <option value="0">Semua barang</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" @selected((int) $filter['item_id'] === $item->id)>{{ $item->kode }} — {{ $item->nama }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        <p class="hint">Periode: <strong>{{ tanggal_indo($dari) }} s.d. {{ tanggal_indo($sampai) }}</strong></p>
        <div class="summary-row summary-row--3" style="margin: 12px 0 16px;">
            <div class="summary-box summary-box--success"><div class="summary-box__label">Total Masuk</div><div class="summary-box__value">{{ jumlah($total_masuk) }}</div></div>
            <div class="summary-box"><div class="summary-box__label">Total Keluar</div><div class="summary-box__value">{{ jumlah($total_keluar) }}</div></div>
            <div class="summary-box"><div class="summary-box__label">Jumlah Baris Mutasi</div><div class="summary-box__value">{{ angka($mutasi->count()) }}</div></div>
        </div>

        <h2 class="sub-judul">Rekap per Barang</h2>
        @if ($rekap->isEmpty())
            <div class="table-empty"><strong>Tidak ada barang</strong>Tidak ada barang sesuai filter.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kode</th><th>Nama Barang</th><th>Kategori</th><th class="num">Saldo Awal</th><th class="num">Masuk</th><th class="num">Keluar</th><th class="num">Saldo Akhir</th></tr></thead>
                    <tbody>
                        @foreach ($rekap as $r)
                            <tr>
                                <td class="nowrap">{{ $r['item']->kode }}</td>
                                <td><a href="{{ route('inventory.items.show', $r['item']) }}" class="table__name">{{ $r['item']->nama }}</a> <span class="table__sub" style="display:inline;">{{ $r['item']->satuan }}</span></td>
                                <td>{{ $r['item']->kategoriLabel() }}</td>
                                <td class="num">{{ jumlah($r['saldo_awal']) }}</td>
                                <td class="num">{{ jumlah($r['masuk']) }}</td>
                                <td class="num">{{ jumlah($r['keluar']) }}</td>
                                <td class="num"><strong>{{ jumlah($r['saldo_akhir']) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h2 class="sub-judul" style="margin-top: 20px;">Rincian Mutasi</h2>
        @if ($mutasi->isEmpty())
            <div class="table-empty"><strong>Tidak ada mutasi</strong>Tidak ada mutasi barang pada periode ini.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Tanggal</th><th>Barang</th><th>Jenis</th><th>Nomor</th><th class="num">Masuk</th><th class="num">Keluar</th><th class="num">Stok Sebelum</th><th class="num">Stok Sesudah</th><th>Keterangan</th></tr></thead>
                    <tbody>
                        @foreach ($mutasi as $m)
                            <tr>
                                <td class="nowrap">{{ tanggal_indo($m->tanggal) }}</td>
                                <td><span class="table__name">{{ $m->item?->kode }} — {{ $m->item?->nama }}</span></td>
                                <td><span class="badge badge--{{ $m->jenisBadge() }}">{{ $m->jenisLabel() }}</span></td>
                                <td>{{ $m->nomor ?: '-' }}</td>
                                <td class="num">{{ (float) $m->jumlah_masuk > 0 ? jumlah($m->jumlah_masuk) : '-' }}</td>
                                <td class="num">{{ (float) $m->jumlah_keluar > 0 ? jumlah($m->jumlah_keluar) : '-' }}</td>
                                <td class="num">{{ jumlah($m->stok_sebelum) }}</td>
                                <td class="num"><strong>{{ jumlah($m->stok_sesudah) }}</strong></td>
                                <td>{{ $m->keterangan ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
