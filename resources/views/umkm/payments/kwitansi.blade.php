@extends('layouts.print')

@section('title', 'Kwitansi ' . $pembayaran->nomor_kwitansi)
@section('kembali', route('umkm.receipts.show', $pembayaran->receipt_id))

@section('content')
    @php
        use App\Support\Pengaturan;

        $sisaSetelah = $pembayaran->receipt?->sisa() ?? 0;
        $totalBarang = (float) ($pembayaran->receipt?->total ?? 0);
        $dibayarSebelum = round(max(0.0, (float) ($pembayaran->receipt?->paidTotal() ?? 0) - (float) $pembayaran->jumlah), 2);
        $tempat = Pengaturan::get('kabupaten') ?: (Pengaturan::get('desa') ? 'Desa '.Pengaturan::get('desa') : Pengaturan::get('nama_koperasi'));
    @endphp

    <style>
        .kw { border: 1px solid #d9d2c2; border-radius: 12px; overflow: hidden; background: #fffdf7; margin-top: 4px; }
        .kw__top { display: flex; justify-content: space-between; align-items: stretch; border-bottom: 2px solid var(--accent, #1f5d43); }
        .kw__top-left { flex: 1; padding: 16px 20px; }
        .kw__brand { font-family: var(--font-serif, Georgia, "Times New Roman", serif); font-size: 17px; font-weight: 700; color: var(--accent, #1f5d43); letter-spacing: .02em; }
        .kw__brand-sub { font-size: 11.5px; color: #555; margin-top: 2px; text-transform: uppercase; letter-spacing: .06em; }
        .kw__top-right { min-width: 190px; padding: 16px 20px; text-align: right; background: var(--accent, #1f5d43); color: #fff; }
        .kw__top-right span { display: block; font-size: 10.5px; text-transform: uppercase; letter-spacing: .08em; opacity: .85; }
        .kw__top-right strong { display: block; font-size: 16px; margin-top: 3px; letter-spacing: .03em; }
        .kw__grid { display: grid; grid-template-columns: 1fr 220px; }
        .kw__main { padding: 16px 20px 18px; }
        .kw__row { display: grid; grid-template-columns: 130px 10px 1fr; gap: 0 4px; padding: 7px 0; border-bottom: 1px dashed #e2dac8; font-size: 13.5px; }
        .kw__row:last-child { border-bottom: 0; }
        .kw__row .lbl { color: #6b6b63; }
        .kw__row .val { font-weight: 600; }
        .kw__row .val small { display: block; font-weight: 400; color: #666; font-size: 11.5px; margin-top: 2px; }
        .kw__amount { border-left: 1px dashed #d9d2c2; padding: 16px 18px; display: flex; flex-direction: column; justify-content: center; background: #f4efe2; }
        .kw__amount span { font-size: 10.5px; text-transform: uppercase; letter-spacing: .08em; color: #6b6b63; }
        .kw__amount strong { font-family: var(--font-serif, Georgia, "Times New Roman", serif); font-size: 24px; color: var(--accent-dark, #143d2c); margin-top: 4px; line-height: 1.15; }
        .kw__amount em { font-style: normal; font-size: 11.5px; color: #555; margin-top: 6px; }
        .kw__words { margin: 12px 20px 0; padding: 10px 14px; border-radius: 8px; background: #eef4ef; border-left: 4px solid var(--accent, #1f5d43); font-size: 13px; }
        .kw__words span { display: block; font-size: 10.5px; text-transform: uppercase; letter-spacing: .07em; color: #5a6b60; margin-bottom: 2px; }
        .kw__words strong { font-style: italic; font-weight: 600; }
        .kw__detail { margin: 12px 20px 0; border: 1px solid #e6dfcf; border-radius: 8px; padding: 4px 12px; font-size: 12.5px; }
        .kw__detail table { width: 100%; border-collapse: collapse; }
        .kw__detail td { padding: 5px 0; border-bottom: 1px solid #f0eadc; }
        .kw__detail tr:last-child td { border-bottom: 0; }
        .kw__detail td.num { text-align: right; font-weight: 600; white-space: nowrap; }
        .kw__detail tr.total td { border-top: 1.5px solid var(--accent, #1f5d43); font-weight: 700; color: var(--accent-dark, #143d2c); }
        .kw__ttd { padding: 18px 20px 20px; }
        .kw__ttd .ttd-wilayah { margin-top: 14px; }
        .kw__note { margin: 10px 20px 0; font-size: 11px; color: #6b6b63; }
        @media (max-width: 640px) {
            .kw__grid { grid-template-columns: 1fr; }
            .kw__amount { border-left: 0; border-top: 1px dashed #d9d2c2; }
        }
        @media print {
            .kw, .kw__top-right, .kw__amount, .kw__words { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        }
    </style>

    <div class="doc-title">
        <h1>KWITANSI PEMBAYARAN PEMASOK UMKM</h1>
        <div class="doc-title__no">Nomor: {{ $pembayaran->nomor_kwitansi }} &middot; {{ tanggal_indo($pembayaran->tanggal) }}</div>
    </div>

    <div class="kw">
        <div class="kw__top">
            <div class="kw__top-left">
                <div class="kw__brand">{{ Pengaturan::get('nama_koperasi') }}</div>
                <div class="kw__brand-sub">Bukti pembayaran barang masuk dari UMKM binaan</div>
            </div>
            <div class="kw__top-right">
                <span>Nomor Kwitansi</span>
                <strong>{{ $pembayaran->nomor_kwitansi }}</strong>
            </div>
        </div>

        <div class="kw__grid">
            <div class="kw__main">
                <div class="kw__row">
                    <div class="lbl">Sudah terima dari</div>
                    <div>:</div>
                    <div class="val">{{ Pengaturan::get('nama_koperasi') }}<small>{{ $pembayaran->creator?->name ? 'Diserahkan oleh bendahara/petugas: '.$pembayaran->creator->name : '' }}</small></div>
                </div>
                <div class="kw__row">
                    <div class="lbl">Diterima oleh</div>
                    <div>:</div>
                    <div class="val">{{ $pembayaran->umkm?->nama_umkm ?? '-' }}<small>Pemilik: {{ $pembayaran->umkm?->nama_pemilik ?? '-' }} &middot; {{ $pembayaran->umkm?->no_hp ?: '-' }}</small></div>
                </div>
                <div class="kw__row">
                    <div class="lbl">Untuk pembayaran</div>
                    <div>:</div>
                    <div class="val">Barang masuk dari UMKM nomor {{ $pembayaran->receipt?->nomor ?? '-' }}<small>Tanggal barang masuk {{ $pembayaran->receipt ? tanggal_indo($pembayaran->receipt->tanggal) : '-' }} &middot; {{ $pembayaran->receipt?->items?->count() ?? 0 }} jenis barang</small></div>
                </div>
                <div class="kw__row">
                    <div class="lbl">Cara pembayaran</div>
                    <div>:</div>
                    <div class="val">{{ $pembayaran->metodeLabel() }}<small>{{ $pembayaran->metode === 'transfer' ? 'Transfer ke rekening UMKM / tunai melalui bank' : 'Uang tunai dari kas koperasi' }}</small></div>
                </div>
                @if ($pembayaran->catatan)
                    <div class="kw__row">
                        <div class="lbl">Catatan</div>
                        <div>:</div>
                        <div class="val" style="font-weight: 500;">{{ $pembayaran->catatan }}</div>
                    </div>
                @endif
            </div>

            <div class="kw__amount">
                <span>Jumlah Pembayaran</span>
                <strong>{{ rupiah($pembayaran->jumlah) }}</strong>
                <em>Metode: {{ $pembayaran->metodeLabel() }}</em>
            </div>
        </div>

        <div class="kw__words">
            <span>Terbilang</span>
            <strong>{{ ucfirst(terbilang($pembayaran->jumlah)) }} rupiah</strong>
        </div>

        <div class="kw__detail">
            <table>
                <tbody>
                    <tr><td>Total barang masuk {{ $pembayaran->receipt?->nomor ?? '-' }}</td><td class="num">{{ rupiah($totalBarang) }}</td></tr>
                    <tr><td>Sudah dibayar sebelum pembayaran ini</td><td class="num">{{ rupiah($dibayarSebelum) }}</td></tr>
                    <tr><td>Pembayaran ini ({{ $pembayaran->nomor_kwitansi }})</td><td class="num">{{ rupiah($pembayaran->jumlah) }}</td></tr>
                    <tr class="total"><td>Sisa utang setelah pembayaran ini</td><td class="num">{{ rupiah($sisaSetelah) }}</td></tr>
                </tbody>
            </table>
        </div>

        <p class="kw__note">Kwitansi ini sah sebagai bukti pembayaran koperasi kepada pemasok UMKM dan dicatat otomatis pada jurnal Utang Usaha (debit) serta Kas/Bank (kredit).</p>

        <div class="kw__ttd">
            <div class="ttd-wilayah">
                <div class="ttd-wilayah__tanggal">{{ $tempat }}, {{ tanggal_indo($pembayaran->tanggal) }}</div>
                <div class="ttd-grid">
                    <div>
                        <div class="ttd__jabatan">Penerima, UMKM</div>
                        <div class="ttd__ruang"></div>
                        <div class="ttd__nama">{{ $pembayaran->umkm?->nama_pemilik ?? 'Pemilik UMKM' }}</div>
                        <div class="kecil">{{ $pembayaran->umkm?->nama_umkm }}</div>
                    </div>
                    <div>
                        <div class="ttd__jabatan">Bendahara Koperasi</div>
                        <div class="ttd__ruang"></div>
                        <div class="ttd__nama">{{ Pengaturan::get('bendahara_nama') ?: 'Bendahara' }}</div>
                        <div class="kecil">Mengetahui, Ketua: {{ Pengaturan::get('ketua_nama') ?: 'Ketua Koperasi' }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
