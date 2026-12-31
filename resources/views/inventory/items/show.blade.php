@extends('layouts.app')

@section('title', 'Detail Barang Kantor')
@section('crumb', 'Inventaris Kantor / Master Barang / Detail')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $item->kode }} — {{ $item->nama }}</h1>
            <p class="page-head__sub">{{ $item->kategoriLabel() }} &middot; Satuan {{ $item->satuan }} &middot; {{ $item->lokasi ?: 'Lokasi belum diisi' }}</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('inventory.items.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
            @can('inventory.manage')
                <a href="{{ route('inventory.receipts.create', ['item_id' => $item->id]) }}" class="btn btn--ghost"><x-icon name="download" /> Terima Barang</a>
                <a href="{{ route('inventory.adjustments.create', ['item_id' => $item->id]) }}" class="btn btn--ghost"><x-icon name="edit" /> Koreksi Stok</a>
                <a href="{{ route('inventory.items.edit', $item) }}" class="btn btn--primary"><x-icon name="edit" /> Ubah Barang</a>
            @endcan
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif
    @if (session('status'))
        <div class="alert alert--success" role="status"><x-icon name="check" /><div>{{ session('status') }}</div></div>
    @endif

    <div class="summary-row summary-row--4">
        <div class="summary-box {{ $item->stokRendah() ? 'summary-box--danger' : 'summary-box--success' }}">
            <div class="summary-box__label">Stok Saat Ini</div>
            <div class="summary-box__value">{{ jumlah($item->stok) }} {{ $item->satuan }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Stok Minimum</div>
            <div class="summary-box__value">{{ jumlah($item->stok_minimum) }} {{ $item->satuan }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Status Stok</div>
            <div class="summary-box__value">{{ $item->stokRendah() ? 'Stok Menipis' : 'Aman' }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Status Barang</div>
            <div class="summary-box__value">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</div>
        </div>
    </div>

    @if ($item->keterangan)
        <div class="alert alert--info" style="margin-top: 14px;"><x-icon name="file" /><div>{{ $item->keterangan }}</div></div>
    @endif

    <div class="card" style="margin-top: 18px;">
        <div class="card__head">
            <div><h2>Riwayat Mutasi Stok</h2><p>Semua perubahan stok barang ini.</p></div>
            <a href="{{ route('inventory.reports.mutation', ['item_id' => $item->id]) }}" class="card__link">Laporan mutasi &rarr;</a>
        </div>
        @if ($item->movements->isEmpty())
            <div class="table-empty"><strong>Belum ada mutasi stok</strong>Mutasi akan tercatat setelah penerimaan, pengeluaran, atau koreksi stok.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Tanggal</th><th>Jenis</th><th>Nomor</th><th class="num">Masuk</th><th class="num">Keluar</th><th class="num">Stok Sebelum</th><th class="num">Stok Sesudah</th><th>Keterangan</th></tr></thead>
                    <tbody>
                        @foreach ($item->movements as $m)
                            <tr>
                                <td class="nowrap">{{ tanggal_indo($m->tanggal) }}</td>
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

    <div class="grid grid--2" style="align-items: start; margin-top: 18px;">
        <div class="card">
            <div class="card__head"><h2>Riwayat Penerimaan</h2><span class="table__sub">{{ $item->receipts->count() }} data terakhir</span></div>
            @if ($item->receipts->isEmpty())
                <div class="table-empty"><strong>Belum ada penerimaan</strong></div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Nomor</th><th>Tanggal</th><th class="num">Jumlah</th><th>Pemasok</th></tr></thead>
                        <tbody>
                            @foreach ($item->receipts as $r)
                                <tr>
                                    <td>{{ $r->nomor }}</td>
                                    <td class="nowrap">{{ tanggal_indo($r->tanggal) }}</td>
                                    <td class="num">{{ jumlah($r->jumlah) }}</td>
                                    <td>{{ $r->pemasok ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card__head"><h2>Riwayat Permintaan</h2><span class="table__sub">{{ $item->requests->count() }} data terakhir</span></div>
            @if ($item->requests->isEmpty())
                <div class="table-empty"><strong>Belum ada permintaan</strong></div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Nomor</th><th>Unit</th><th class="num">Jumlah</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach ($item->requests as $r)
                                <tr>
                                    <td><a href="{{ route('inventory.requests.show', $r) }}">{{ $r->nomor }}</a></td>
                                    <td>{{ $r->unit }}</td>
                                    <td class="num">{{ jumlah($r->jumlah) }}</td>
                                    <td><span class="badge badge--{{ $r->statusBadge() }}">{{ $r->statusLabel() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card__head"><h2>Riwayat Pengeluaran Langsung</h2><span class="table__sub">{{ $item->issues->count() }} data terakhir</span></div>
            @if ($item->issues->isEmpty())
                <div class="table-empty"><strong>Belum ada pengeluaran langsung</strong></div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Nomor</th><th>Tanggal</th><th class="num">Jumlah</th><th>Penerima</th></tr></thead>
                        <tbody>
                            @foreach ($item->issues as $i)
                                <tr>
                                    <td>{{ $i->nomor }}</td>
                                    <td class="nowrap">{{ tanggal_indo($i->tanggal) }}</td>
                                    <td class="num">{{ jumlah($i->jumlah) }}</td>
                                    <td>{{ $i->penerima }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card__head"><h2>Riwayat Koreksi Stok</h2><span class="table__sub">{{ $item->adjustments->count() }} data terakhir</span></div>
            @if ($item->adjustments->isEmpty())
                <div class="table-empty"><strong>Belum ada koreksi stok</strong></div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Nomor</th><th>Tanggal</th><th class="num">Sistem</th><th class="num">Fisik</th><th class="num">Selisih</th></tr></thead>
                        <tbody>
                            @foreach ($item->adjustments as $a)
                                <tr>
                                    <td>{{ $a->nomor }}</td>
                                    <td class="nowrap">{{ tanggal_indo($a->tanggal) }}</td>
                                    <td class="num">{{ jumlah($a->stok_sistem) }}</td>
                                    <td class="num">{{ jumlah($a->stok_fisik) }}</td>
                                    <td class="num"><strong>{{ (float) $a->selisih > 0 ? '+' : '' }}{{ jumlah($a->selisih) }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
