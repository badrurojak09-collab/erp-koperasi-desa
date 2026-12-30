@php
    $badgeStatus = ['lunas' => 'lunas', 'sebagian' => 'menunggu', 'belum_bayar' => 'dibatalkan'];
    $umkmTerpilih = $umkmId > 0 ? $semuaMitra->firstWhere('id', $umkmId) : null;
@endphp

<div class="laporan-head">
    <div><strong>Rekap UMKM Binaan</strong></div>
    <div class="hint">
        Periode {{ tanggal_indo($dari) }} s.d. {{ tanggal_indo($sampai) }}
        @if ($umkmTerpilih) &middot; UMKM: {{ $umkmTerpilih->nama_umkm }} @endif
    </div>
</div>

<div class="laporan-head" style="margin-top: 14px;">
    <div><strong>A. Daftar UMKM</strong></div>
    <div class="hint">{{ $mitra->count() }} UMKM</div>
</div>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>No</th><th>Nama UMKM</th><th>Pemilik</th><th>Alamat / Desa</th><th>Jenis Usaha</th><th>No HP</th><th>Status</th><th class="num">Barang</th><th class="num">Total Belanja</th><th class="num">Sisa Utang</th></tr>
        </thead>
        <tbody>
            @forelse ($mitra as $i => $u)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $u->nama_umkm }}</td>
                    <td>{{ $u->nama_pemilik }}</td>
                    <td>{{ $u->alamatLengkap() ?: '-' }}</td>
                    <td>{{ $u->jenis_usaha ?: '-' }}</td>
                    <td>{{ $u->no_hp ?: '-' }}</td>
                    <td>{{ $u->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                    <td class="num">{{ angka($u->products->count()) }}</td>
                    <td class="num">{{ rupiah($u->totalBelanja()) }}</td>
                    <td class="num">{{ rupiah($u->totalUtang()) }}</td>
                </tr>
            @empty
                <tr><td colspan="10" style="text-align:center;">Belum ada data UMKM.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="8">Jumlah</th>
                <th class="num">{{ rupiah($mitra->sum(fn ($u) => $u->totalBelanja())) }}</th>
                <th class="num">{{ rupiah($totalUtang) }}</th>
            </tr>
        </tfoot>
    </table>
</div>

<div class="laporan-head" style="margin-top: 14px;">
    <div><strong>B. Rekap Barang Masuk per Periode</strong></div>
    <div class="hint">{{ $receipts->count() }} transaksi</div>
</div>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>No</th><th>Nomor</th><th>Tanggal</th><th>UMKM Pemasok</th><th class="num">Item</th><th class="num">Total</th><th class="num">Dibayar</th><th class="num">Sisa</th><th>Status</th></tr>
        </thead>
        <tbody>
            @forelse ($receipts as $i => $r)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td class="nowrap">{{ $r->nomor }}</td>
                    <td class="nowrap">{{ tanggal_indo($r->tanggal) }}</td>
                    <td>{{ $r->umkm?->nama_umkm ?? '-' }}</td>
                    <td class="num">{{ angka($r->items->count()) }}</td>
                    <td class="num">{{ rupiah($r->total) }}</td>
                    <td class="num">{{ rupiah($r->paidTotal()) }}</td>
                    <td class="num">{{ rupiah($r->sisa()) }}</td>
                    <td>{{ $r->statusLabel() }}</td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center;">Tidak ada barang masuk pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="5">Jumlah</th>
                <th class="num">{{ rupiah($totalBarangMasuk) }}</th>
                <th class="num">{{ rupiah($totalBarangMasukDibayar) }}</th>
                <th class="num">{{ rupiah($totalBarangMasukSisa) }}</th>
                <th></th>
            </tr>
        </tfoot>
    </table>
</div>

<div class="laporan-head" style="margin-top: 14px;">
    <div><strong>C. Rekap Utang dan Pembayaran ke Pemasok</strong></div>
    <div class="hint">Utang per {{ tanggal_indo($sampai) }} &middot; pembayaran periode {{ tanggal_indo($dari) }} s.d. {{ tanggal_indo($sampai) }}</div>
</div>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>No</th><th>UMKM Pemasok</th><th class="num">Total Belanja s.d. {{ tanggal_indo($sampai) }}</th><th class="num">Total Dibayar s.d. {{ tanggal_indo($sampai) }}</th><th class="num">Sisa Utang</th></tr>
        </thead>
        <tbody>
            @forelse ($mitra as $i => $u)
                @php
                    $belanja = (float) $u->receipts->sum('total');
                    $utang = $u->totalUtang();
                @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $u->nama_umkm }} <span class="table__sub">{{ $u->nama_pemilik }}</span></td>
                    <td class="num">{{ rupiah($belanja) }}</td>
                    <td class="num">{{ rupiah($belanja - $utang) }}</td>
                    <td class="num">{{ rupiah($utang) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center;">Belum ada data utang.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="2">Jumlah</th>
                <th class="num">{{ rupiah($mitra->sum(fn ($u) => (float) $u->receipts->sum('total'))) }}</th>
                <th class="num">{{ rupiah($mitra->sum(fn ($u) => (float) $u->receipts->sum('total') - $u->totalUtang())) }}</th>
                <th class="num">{{ rupiah($totalUtang) }}</th>
            </tr>
        </tfoot>
    </table>
</div>

<div class="laporan-head" style="margin-top: 12px;">
    <div><strong>D. Riwayat Pembayaran ke Pemasok UMKM pada Periode</strong></div>
    <div class="hint">{{ $pembayaran->count() }} kwitansi</div>
</div>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>No</th><th>Nomor Kwitansi</th><th>Tanggal</th><th>UMKM Pemasok</th><th>Untuk Barang Masuk</th><th>Metode</th><th class="num">Jumlah</th></tr>
        </thead>
        <tbody>
            @forelse ($pembayaran as $i => $p)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td class="nowrap">{{ $p->nomor_kwitansi }}</td>
                    <td class="nowrap">{{ tanggal_indo($p->tanggal) }}</td>
                    <td>{{ $p->umkm?->nama_umkm ?? '-' }}</td>
                    <td class="nowrap">{{ $p->receipt?->nomor ?? '-' }}</td>
                    <td>{{ $p->metodeLabel() }}</td>
                    <td class="num">{{ rupiah($p->jumlah) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;">Tidak ada pembayaran pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr><th colspan="6">Jumlah Pembayaran Periode</th><th class="num">{{ rupiah($totalPembayaran) }}</th></tr>
        </tfoot>
    </table>
</div>
