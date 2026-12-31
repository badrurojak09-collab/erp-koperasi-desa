@php
    $totalHargaR = round((float) $ringkasan->sum('harga'), 2);
    $totalAkumulasiR = round((float) $ringkasan->sum('akumulasi'), 2);
@endphp
<div class="laporan-head">
    <div><strong>Laporan Aset Tetap</strong></div>
    <div class="hint">Per {{ tanggal_indo($sampai) }}</div>
</div>

<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>Kode</th><th>Kategori</th><th class="num">Jumlah Aset</th><th class="num">Harga Perolehan</th><th class="num">Akumulasi Penyusutan</th><th class="num">Nilai Buku</th></tr>
        </thead>
        <tbody>
            @forelse ($ringkasan as $r)
                <tr>
                    <td>{{ $r->kategori_kode }}</td>
                    <td>{{ $r->kategori_nama }}</td>
                    <td class="num">{{ angka($r->jumlah) }}</td>
                    <td class="num">{{ rupiah($r->harga) }}</td>
                    <td class="num">{{ rupiah($r->akumulasi) }}</td>
                    <td class="num">{{ rupiah((float) $r->harga - (float) $r->akumulasi) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;">Belum ada aset sampai tanggal ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3">Jumlah</th>
                <th class="num">{{ rupiah($totalHargaR) }}</th>
                <th class="num">{{ rupiah($totalAkumulasiR) }}</th>
                <th class="num">{{ rupiah($totalHargaR - $totalAkumulasiR) }}</th>
            </tr>
        </tfoot>
    </table>
</div>

<div class="laporan-head" style="margin-top: 14px;">
    <div><strong>Daftar Aset &amp; Nilai Buku</strong></div>
    <div class="hint">{{ $aset->count() }} aset</div>
</div>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>Kode</th><th>Nama Aset</th><th>Kategori</th><th>Perolehan</th><th>Metode</th><th class="num">Harga</th><th class="num">Akumulasi</th><th class="num">Nilai Buku</th><th>Status</th></tr>
        </thead>
        <tbody>
            @forelse ($aset as $a)
                @php $akum = (float) ($a->akumulasi ?? 0); @endphp
                <tr>
                    <td class="nowrap">{{ $a->kode }}</td>
                    <td>{{ $a->nama }}</td>
                    <td>{{ $a->category?->nama ?? '-' }}</td>
                    <td class="nowrap">{{ tanggal_indo($a->tanggal_perolehan) }}</td>
                    <td>{{ $a->metodeLabel() }} ({{ $a->umur_ekonomis }} th)</td>
                    <td class="num">{{ rupiah($a->harga_perolehan) }}</td>
                    <td class="num">{{ rupiah($akum) }}</td>
                    <td class="num">{{ rupiah((float) $a->harga_perolehan - $akum) }}</td>
                    <td>{{ $a->statusLabel() }}</td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center;">Belum ada aset.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="5">Jumlah</th>
                <th class="num">{{ rupiah($totalHarga) }}</th>
                <th class="num">{{ rupiah($totalAkumulasi) }}</th>
                <th class="num">{{ rupiah($nilaiBuku ?? round($totalHarga - $totalAkumulasi, 2)) }}</th>
                <th></th>
            </tr>
        </tfoot>
    </table>
</div>

@if ($penyusutanTerakhir->isNotEmpty())
    <div class="laporan-head" style="margin-top: 14px;"><div><strong>Penyusutan per Periode (terakhir)</strong></div></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Periode</th><th class="num">Total Beban Penyusutan</th></tr></thead>
            <tbody>
                @foreach ($penyusutanTerakhir as $p)
                    <tr><td>{{ $p->periode }}</td><td class="num">{{ rupiah($p->total) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

<div class="laporan-head" style="margin-top: 14px;">
    <div><strong>Biaya Perjalanan Kendaraan</strong></div>
    <div class="hint">Per {{ tanggal_indo($sampai) }}</div>
</div>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th class="num">Jumlah Perjalanan</th><th class="num">Total Jarak Tempuh</th><th class="num">Total Biaya Perjalanan</th></tr></thead>
        <tbody>
            <tr>
                <td class="num">{{ angka($totalPerjalanan ?? 0) }}</td>
                <td class="num">{{ angka($totalJarakPerjalanan ?? 0, 2) }} km</td>
                <td class="num">{{ rupiah($totalBiayaPerjalanan ?? 0) }}</td>
            </tr>
        </tbody>
    </table>
</div>

@if ($mutasiTerakhir->isNotEmpty())
    <div class="laporan-head" style="margin-top: 14px;"><div><strong>Mutasi Terakhir</strong></div></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Tanggal</th><th>Aset</th><th>Jenis</th><th>Keterangan</th><th class="num">Biaya / Nilai</th></tr></thead>
            <tbody>
                @foreach ($mutasiTerakhir as $m)
                    <tr>
                        <td class="nowrap">{{ tanggal_indo($m->tanggal) }}</td>
                        <td>{{ $m->asset?->kode }} — {{ $m->asset?->nama }}</td>
                        <td>{{ $m->jenisLabel() }}</td>
                        <td>{{ $m->keterangan ?: ($m->lokasi_baru ? 'Lokasi baru: '.$m->lokasi_baru : '-') }}</td>
                        <td class="num">
                            @if ($m->jenis === 'perbaikan') {{ rupiah($m->biaya) }}
                            @elseif ($m->jenis === 'disposal') {{ rupiah($m->nilai_jual) }}
                            @else - @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
