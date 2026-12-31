@extends('layouts.app')

@section('title', 'Inventaris Kantor')
@section('crumb', 'Inventaris Kantor')

@section('content')
    <div class="page-head">
        <div>
            <h1>Inventaris &amp; Permintaan Barang Kantor</h1>
            <p class="page-head__sub">Kelola barang kantor (ATK), penerimaan, permintaan unit, pengeluaran langsung, koreksi stok, dan laporan mutasi.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('inventory.items.index') }}" class="btn btn--ghost"><x-icon name="clipboard" /> Master Barang</a>
            @can('inventory.request')
                <a href="{{ route('inventory.requests.create') }}" class="btn btn--primary"><x-icon name="plus" /> Ajukan Permintaan</a>
            @endcan
        </div>
    </div>

    <div class="summary-row summary-row--4">
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Total Barang Kantor</div>
            <div class="summary-box__value">{{ angka($ringkasan['jumlah_barang']) }}</div>
            <div class="summary-box__sub">{{ angka($ringkasan['jumlah_barang_aktif']) }} barang aktif &middot; total stok {{ jumlah($ringkasan['total_stok']) }}</div>
        </div>
        <div class="summary-box {{ $ringkasan['jumlah_stok_rendah'] > 0 ? 'summary-box--danger' : '' }}">
            <div class="summary-box__label">Stok di Bawah Minimum</div>
            <div class="summary-box__value">{{ angka($ringkasan['jumlah_stok_rendah']) }}</div>
            <div class="summary-box__sub">Barang perlu segera dibeli</div>
        </div>
        <div class="summary-box {{ $ringkasan['jumlah_permintaan_diajukan'] > 0 ? 'summary-box--warning' : '' }}">
            <div class="summary-box__label">Permintaan Menunggu Persetujuan</div>
            <div class="summary-box__value">{{ angka($ringkasan['jumlah_permintaan_diajukan']) }}</div>
            <div class="summary-box__sub">Status diajukan</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Mutasi Stok</div>
            <div class="summary-box__value">{{ angka($ringkasan['mutasi_terbaru']->count()) }}</div>
            <div class="summary-box__sub">Aktivitas stok terbaru</div>
        </div>
    </div>

    <div class="grid grid--2" style="align-items: start; margin-top: 18px;">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Stok di Bawah Minimum</h2>
                    <p>Barang aktif yang stoknya kurang dari stok minimum.</p>
                </div>
                <a href="{{ route('inventory.items.index', ['rendah' => 1]) }}" class="card__link">Lihat semua &rarr;</a>
            </div>
            @if ($ringkasan['stok_rendah']->isEmpty())
                <div class="table-empty"><strong>Semua stok aman</strong>Tidak ada barang di bawah stok minimum.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Barang</th><th class="num">Stok</th><th class="num">Minimum</th></tr></thead>
                        <tbody>
                            @foreach ($ringkasan['stok_rendah']->take(8) as $item)
                                <tr>
                                    <td>
                                        <a href="{{ route('inventory.items.show', $item) }}" class="table__name">{{ $item->kode }} — {{ $item->nama }}</a>
                                        <span class="table__sub"><span class="badge badge--aktif">{{ $item->kategoriLabel() }}</span></span>
                                    </td>
                                    <td class="num"><strong class="text-danger">{{ jumlah($item->stok) }}</strong> <span class="table__sub" style="display:inline;">{{ $item->satuan }}</span></td>
                                    <td class="num">{{ jumlah($item->stok_minimum) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Ringkasan per Kategori</h2>
                    <p>Jumlah barang dan total stok tiap kategori.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kategori</th><th class="num">Jumlah Barang</th><th class="num">Total Stok</th></tr></thead>
                    <tbody>
                        @foreach ($ringkasan['stok_per_kategori'] as $k)
                            <tr>
                                <td><a href="{{ route('inventory.items.index', ['kategori' => $k['kode']]) }}">{{ $k['label'] }}</a></td>
                                <td class="num">{{ angka($k['jumlah_barang']) }}</td>
                                <td class="num">{{ jumlah($k['total_stok']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="grid grid--2" style="align-items: start; margin-top: 18px;">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Permintaan Terbaru Menunggu</h2>
                    <p>Permintaan berstatus diajukan yang perlu diproses.</p>
                </div>
                <a href="{{ route('inventory.requests.index', ['status' => 'diajukan']) }}" class="card__link">Semua permintaan &rarr;</a>
            </div>
            @if ($ringkasan['permintaan_menunggu']->isEmpty())
                <div class="table-empty"><strong>Tidak ada permintaan menunggu</strong>Semua permintaan sudah diproses.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Nomor</th><th>Unit</th><th>Barang</th><th class="num">Jumlah</th></tr></thead>
                        <tbody>
                            @foreach ($ringkasan['permintaan_menunggu'] as $r)
                                <tr>
                                    <td><a href="{{ route('inventory.requests.show', $r) }}" class="table__name">{{ $r->nomor }}</a><span class="table__sub">{{ tanggal_indo($r->tanggal) }}</span></td>
                                    <td>{{ $r->unit }}</td>
                                    <td>{{ $r->item?->nama ?? '-' }}</td>
                                    <td class="num">{{ jumlah($r->jumlah) }} {{ $r->item?->satuan }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Mutasi Stok Terbaru</h2>
                    <p>Penerimaan, pengeluaran, dan koreksi stok terakhir.</p>
                </div>
                <a href="{{ route('inventory.reports.mutation') }}" class="card__link">Laporan mutasi &rarr;</a>
            </div>
            @if ($ringkasan['mutasi_terbaru']->isEmpty())
                <div class="table-empty"><strong>Belum ada mutasi stok</strong>Mutasi akan tampil setelah ada penerimaan atau pengeluaran barang.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Tanggal</th><th>Barang</th><th>Jenis</th><th class="num">Masuk</th><th class="num">Keluar</th></tr></thead>
                        <tbody>
                            @foreach ($ringkasan['mutasi_terbaru'] as $m)
                                <tr>
                                    <td class="nowrap">{{ tanggal_indo($m->tanggal) }}</td>
                                    <td><span class="table__name">{{ $m->item?->nama ?? '-' }}</span><span class="table__sub">{{ $m->nomor }}</span></td>
                                    <td><span class="badge badge--{{ $m->jenisBadge() }}">{{ $m->jenisLabel() }}</span></td>
                                    <td class="num">{{ (float) $m->jumlah_masuk > 0 ? jumlah($m->jumlah_masuk) : '-' }}</td>
                                    <td class="num">{{ (float) $m->jumlah_keluar > 0 ? jumlah($m->jumlah_keluar) : '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
