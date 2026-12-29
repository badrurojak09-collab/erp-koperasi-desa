<div class="laporan-head">
    <div><strong>Laporan Simpanan</strong></div>
    <div class="hint">Periode {{ tanggal_indo($dari) }} s.d. {{ tanggal_indo($sampai) }}</div>
</div>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>Tanggal</th><th>Nomor Transaksi</th><th>Anggota</th><th>Jenis</th><th class="num">Jumlah</th><th>Keterangan</th></tr>
        </thead>
        <tbody>
            @forelse ($transaksi as $t)
                <tr>
                    <td class="nowrap">{{ tanggal_indo($t->tanggal) }}</td>
                    <td class="nowrap">{{ $t->nomor_transaksi }}</td>
                    <td>{{ $t->member?->nama ?? '-' }}<span class="table__sub">{{ $t->member?->nomor_anggota }}</span></td>
                    <td>{{ $t->jenisLabel() }}</td>
                    <td class="num">{{ ($t->jenis === 'penarikan' ? '-' : '') }}{{ rupiah($t->jumlah) }}</td>
                    <td>{{ $t->keterangan ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;">Tidak ada transaksi simpanan pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="4">Total Setoran</th>
                <th class="num">{{ rupiah($totalMasuk) }}</th>
                <th></th>
            </tr>
            <tr>
                <th colspan="4">Total Penarikan</th>
                <th class="num">{{ rupiah($totalKeluar) }}</th>
                <th></th>
            </tr>
            <tr>
                <th colspan="4">Saldo Bersih Periode</th>
                <th class="num">{{ rupiah($saldoBersih) }}</th>
                <th></th>
            </tr>
        </tfoot>
    </table>
</div>
<div class="saldo-box">
    <span>Setoran<br><strong>{{ rupiah($totalMasuk) }}</strong></span>
    <span>Penarikan<br><strong>{{ rupiah($totalKeluar) }}</strong></span>
    <span style="text-align: right;">Saldo Bersih<br><strong>{{ rupiah($saldoBersih) }}</strong></span>
</div>
