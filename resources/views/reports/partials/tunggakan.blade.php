<div class="laporan-head">
    <div><strong>Laporan Tunggakan Pinjaman</strong></div>
    <div class="hint">Jatuh tempo s.d. {{ tanggal_indo($sampai) }} &middot; {{ $jumlahAnggota }} pinjaman menunggak</div>
</div>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>Anggota</th><th>Nomor Pinjaman</th><th class="num">Angsuran</th><th>Jatuh Tempo</th><th class="num">Hari Terlambat</th><th class="num">Sisa Pokok</th><th class="num">Sisa Bunga</th><th class="num">Denda</th><th class="num">Total Tunggakan</th></tr>
        </thead>
        <tbody>
            @forelse ($tunggakan as $t)
                <tr>
                    <td>{{ $t['anggota']?->nama ?? '-' }}<span class="table__sub">{{ $t['anggota']?->nomor_anggota }}</span></td>
                    <td class="nowrap">{{ $t['nomor_pinjaman'] ?? '-' }}</td>
                    <td class="num">ke-{{ $t['ke'] }}</td>
                    <td class="nowrap">{{ tanggal_indo($t['jatuh_tempo']) }}</td>
                    <td class="num">{{ $t['hari_terlambat'] }} hari</td>
                    <td class="num">{{ rupiah($t['sisa_pokok']) }}</td>
                    <td class="num">{{ rupiah($t['sisa_bunga']) }}</td>
                    <td class="num">{{ rupiah($t['sisa_denda']) }}</td>
                    <td class="num"><strong>{{ rupiah($t['total_tunggakan']) }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center;">Tidak ada tunggakan. Semua angsuran lancar.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="8">Total Tunggakan</th>
                <th class="num">{{ rupiah($totalTunggakan) }}</th>
            </tr>
        </tfoot>
    </table>
</div>
<div class="saldo-box">
    <span>Jumlah Pinjaman Menunggak<br><strong>{{ angka($jumlahAnggota) }}</strong></span>
    <span style="text-align: right;">Total Tunggakan<br><strong>{{ rupiah($totalTunggakan) }}</strong></span>
</div>
