@extends('layouts.print')

@section('title', 'Tanda Terima Barang Masuk ' . $receipt->nomor)
@section('kembali', route('umkm.receipts.show', $receipt))

@section('content')
    @php
        use App\Support\Pengaturan;
    @endphp
    <div class="doc-title">
        <h1>TANDA TERIMA BARANG MASUK</h1>
        <div class="doc-title__no">Nomor: {{ $receipt->nomor }} &middot; {{ tanggal_indo($receipt->tanggal) }}</div>
    </div>

    <table class="table-info">
        <tr><td class="label">Penyerah (UMKM)</td><td class="value">{{ $receipt->umkm?->nama_umkm ?? '-' }} — {{ $receipt->umkm?->nama_pemilik ?? '-' }}</td></tr>
        <tr><td class="label">Alamat / Desa</td><td class="value">{{ $receipt->umkm?->alamatLengkap() ?: '-' }}</td></tr>
        <tr><td class="label">Nomor HP</td><td class="value">{{ $receipt->umkm?->no_hp ?: '-' }}</td></tr>
        <tr><td class="label">Jenis Usaha</td><td class="value">{{ $receipt->umkm?->jenis_usaha ?: '-' }}</td></tr>
        <tr><td class="label">Catatan</td><td class="value">{{ $receipt->catatan ?: '-' }}</td></tr>
    </table>

    <table class="table">
        <thead>
            <tr><th>No</th><th>Nama Barang</th><th>Kategori / Satuan</th><th class="num">Qty</th><th class="num">Harga</th><th class="num">Total</th></tr>
        </thead>
        <tbody>
            @foreach ($receipt->items as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $item->nama_barang }}</td>
                    <td>{{ $item->kategori ?: '-' }} / {{ $item->satuan }}</td>
                    <td class="num">{{ angka($item->qty, 2) }}</td>
                    <td class="num">{{ rupiah($item->harga_modal) }}</td>
                    <td class="num">{{ rupiah($item->subtotal) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr><th colspan="5">Total Barang Masuk</th><th class="num">{{ rupiah($receipt->total) }}</th></tr>
        </tfoot>
    </table>

    <div class="saldo-box">
        <span>
            Terbilang<br>
            <strong>{{ ucfirst(terbilang($receipt->total)) }} rupiah</strong>
        </span>
        <span style="text-align: right;">
            Status Pembayaran<br>
            <strong>{{ strtoupper($receipt->statusLabel()) }}</strong>
        </span>
    </div>

    <table class="table-info">
        <tr>
            <td class="label">Bayar Langsung</td>
            <td class="value">{{ rupiah($receipt->bayar_langsung) }} @if ((float) $receipt->bayar_langsung > 0)({{ $receipt->metodeBayarLabel() }})@endif</td>
        </tr>
        <tr>
            <td class="label">Sudah Dibayar Total</td>
            <td class="value">{{ rupiah($receipt->paidTotal()) }}</td>
        </tr>
        <tr class="total">
            <td class="label">Sisa Utang</td>
            <td class="value">{{ rupiah($receipt->sisa()) }}</td>
        </tr>
    </table>

    <p class="hint">Barang tersebut di atas telah diserahkan dan diterima dengan keadaan baik dan jumlah sesuai rincian.</p>

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">
            {{ Pengaturan::get('desa') ? 'Desa '.Pengaturan::get('desa') : Pengaturan::get('nama_koperasi') }}, {{ tanggal_indo($receipt->tanggal) }}
        </div>
        <div class="ttd-grid">
            <div>
                <div class="ttd__jabatan">Penerima, Koperasi</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ Pengaturan::get('bendahara_nama') ?: 'Bendahara' }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Penyerah, UMKM</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $receipt->umkm?->nama_pemilik ?? 'Pemilik UMKM' }}</div>
                <div class="kecil">{{ $receipt->umkm?->nama_umkm }}</div>
            </div>
        </div>
    </div>
@endsection
