@extends('layouts.app')

@section('title', 'Barang Masuk ' . $receipt->nomor)
@section('crumb', 'UMKM / Barang Masuk / ' . $receipt->nomor)

@section('content')
    @php
        $statusBayar = $receipt->status();
        $badgeStatus = ['lunas' => 'lunas', 'sebagian' => 'menunggu', 'belum_bayar' => 'dibatalkan'];
    @endphp
    <div class="page-head">
        <div>
            <h1>Barang Masuk {{ $receipt->nomor }}</h1>
            <p class="page-head__sub">{{ $receipt->umkm?->nama_umkm ?? '-' }} &middot; {{ tanggal_indo($receipt->tanggal) }} &middot; dicatat oleh {{ $receipt->creator?->name ?? 'Sistem' }}</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('umkm.receipts.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Barang Masuk</a>
            <a href="{{ route('umkm.receipts.tanda_terima', $receipt) }}" class="btn btn--primary" target="_blank" rel="noopener"><x-icon name="printer" /> Cetak Tanda Terima</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Total Barang Masuk</div>
            <div class="summary-box__value">{{ rupiah($receipt->total) }}</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Sudah Dibayar</div>
            <div class="summary-box__value">{{ rupiah($dibayar) }}</div>
            <div class="summary-box__note">Termasuk bayar langsung {{ rupiah($receipt->bayar_langsung) }}</div>
        </div>
        <div class="summary-box summary-box--danger">
            <div class="summary-box__label">Sisa Utang Transaksi</div>
            <div class="summary-box__value">{{ rupiah($sisa) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Status</div>
            <div class="summary-box__value" style="font-size: 20px;">{{ $receipt->statusLabel() }}</div>
        </div>
    </div>

    <div class="grid grid--2" style="align-items: start; margin-top: 16px;">
        <div class="card">
            <div class="card__head"><div><h2>Informasi Pemasok</h2><p>Data UMKM penyerah barang.</p></div></div>
            <dl class="dl">
                <div><dt>UMKM</dt><dd>{{ $receipt->umkm?->nama_umkm ?? '-' }}</dd></div>
                <div><dt>Pemilik</dt><dd>{{ $receipt->umkm?->nama_pemilik ?? '-' }}</dd></div>
                <div><dt>Alamat / Desa</dt><dd>{{ $receipt->umkm?->alamatLengkap() ?: '-' }}</dd></div>
                <div><dt>Nomor HP</dt><dd>{{ $receipt->umkm?->no_hp ?: '-' }}</dd></div>
                <div><dt>Jenis Usaha</dt><dd>{{ $receipt->umkm?->jenis_usaha ?: '-' }}</dd></div>
                <div><dt>Bayar Langsung</dt><dd>{{ rupiah($receipt->bayar_langsung) }} @if ((float) $receipt->bayar_langsung > 0) ({{ $receipt->metodeBayarLabel() }}) @endif</dd></div>
                <div><dt>Catatan</dt><dd>{{ $receipt->catatan ?: '-' }}</dd></div>
            </dl>
        </div>

        @can('umkm.manage')
            <div class="card">
                <div class="card__head"><div><h2>Catat Pembayaran ke UMKM</h2><p>Bayar sebagian atau penuh. Pembayaran tidak boleh melebihi sisa utang.</p></div></div>
                @if ($sisa <= 0.005)
                    <div class="info-box">Transaksi {{ $receipt->nomor }} sudah lunas. Tidak ada sisa utang yang perlu dibayar.</div>
                @else
                    <form method="POST" action="{{ route('umkm.payments.store', $receipt) }}" novalidate>
                        @csrf
                        <div class="form-grid">
                            <div class="field">
                                <label for="tanggal">Tanggal Pembayaran</label>
                                <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="input" required>
                            </div>
                            <div class="field">
                                <label for="jumlah">Jumlah Bayar (Rp)</label>
                                <input type="number" id="jumlah" name="jumlah" value="{{ old('jumlah', (float) $sisa) }}" min="1" max="{{ (float) $sisa }}" step="100" class="input" required>
                                <span class="hint">Sisa utang {{ rupiah($sisa) }}.</span>
                            </div>
                            <div class="field">
                                <label for="metode">Metode</label>
                                <select id="metode" name="metode" class="select" required>
                                    <option value="tunai" @selected(old('metode', 'tunai') === 'tunai')>Tunai (Kas)</option>
                                    <option value="transfer" @selected(old('metode') === 'transfer')>Transfer (Bank)</option>
                                </select>
                            </div>
                            <div class="field">
                                <label for="catatan">Catatan <span class="opsional label">(opsional)</span></label>
                                <input type="text" id="catatan" name="catatan" value="{{ old('catatan') }}" class="input" maxlength="1000">
                            </div>
                        </div>
                        <div class="info-box">Jurnal otomatis: Utang Usaha (debit), Kas atau Bank (kredit) sebesar jumlah bayar. Kwitansi dibuat otomatis dengan format KWT-{{ now()->year }}-000001.</div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn--primary" data-confirm-button="Simpan pembayaran ke {{ $receipt->umkm?->nama_umkm }} sebesar {{ rupiah(old('jumlah', $sisa)) }}?"><x-icon name="check" /> Simpan Pembayaran</button>
                        </div>
                    </form>
                @endif
            </div>
        @else
            <div class="card">
                <div class="card__head"><div><h2>Status Pembayaran</h2><p>Hubungi bendahara untuk mencatat pembayaran ke pemasok UMKM.</p></div></div>
                <div class="info-box">
                    Total sudah dibayar {{ rupiah($dibayar) }} dari {{ rupiah($receipt->total) }}.
                    Sisa utang {{ rupiah($sisa) }} ({{ $receipt->statusLabel() }}).
                </div>
            </div>
        @endcan
    </div>

    <div class="card" style="margin-top: 16px;">
        <div class="card__head"><div><h2>Rincian Barang</h2><p>{{ $receipt->items->count() }} jenis barang diterima dari UMKM.</p></div></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>No</th><th>Nama Barang</th><th>Kategori / Satuan</th><th class="num">Qty</th><th class="num">Harga Modal</th><th class="num">Harga Jual</th><th class="num">Subtotal</th></tr></thead>
                <tbody>
                    @foreach ($receipt->items as $i => $item)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $item->nama_barang }} @if ($item->product)<span class="table__sub">Stok kini: {{ angka($item->product->stok, 2) }} {{ $item->product->satuan }}</span>@endif</td>
                            <td>{{ $item->kategori ?: '-' }}<span class="table__sub">per {{ $item->satuan }}</span></td>
                            <td class="num">{{ angka($item->qty, 2) }}</td>
                            <td class="num">{{ rupiah($item->harga_modal) }}</td>
                            <td class="num">{{ rupiah($item->harga_jual) }}</td>
                            <td class="num"><strong>{{ rupiah($item->subtotal) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr><th colspan="6">Total</th><th class="num">{{ rupiah($receipt->total) }}</th></tr></tfoot>
            </table>
        </div>
    </div>

    <div class="card" style="margin-top: 16px;">
        <div class="card__head"><div><h2>Riwayat Pembayaran</h2><p>Pembayaran sebagian atau pelunasan beserta nomor kwitansinya.</p></div></div>
        @if ($receipt->payments->isEmpty())
            <div class="table-empty"><strong>Belum ada pembayaran</strong>Pembayaran ke pemasok UMKM untuk transaksi ini akan tampil di sini.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kwitansi</th><th>Tanggal</th><th class="num">Jumlah</th><th>Metode</th><th>Catatan</th><th>Petugas</th><th style="text-align:right;">Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($receipt->payments as $p)
                            <tr>
                                <td><strong>{{ $p->nomor_kwitansi }}</strong></td>
                                <td class="nowrap">{{ tanggal_indo($p->tanggal) }}</td>
                                <td class="num">{{ rupiah($p->jumlah) }}</td>
                                <td>{{ $p->metodeLabel() }}</td>
                                <td>{{ $p->catatan ?: '-' }}</td>
                                <td>{{ $p->creator?->name ?? 'Sistem' }}</td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('umkm.payments.kwitansi', $p) }}" class="btn btn--ghost btn--sm" target="_blank" rel="noopener"><x-icon name="printer" /> Kwitansi</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
