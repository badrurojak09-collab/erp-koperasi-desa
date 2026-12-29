<div class="laporan-head">
    <div><strong>Laporan Pinjaman</strong></div>
    <div class="hint">Periode akad {{ tanggal_indo($dari) }} s.d. {{ tanggal_indo($sampai) }}</div>
</div>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>Nomor Pinjaman</th><th>Anggota</th><th>Tanggal Akad</th><th class="num">Pokok</th><th class="num">Sisa Pokok</th><th>Bunga</th><th>Status</th></tr>
        </thead>
        <tbody>
            @forelse ($pinjaman as $p)
                <tr>
                    <td class="nowrap">{{ $p->nomor_pinjaman }}</td>
                    <td>{{ $p->member?->nama ?? '-' }}<span class="table__sub">{{ $p->member?->nomor_anggota }}</span></td>
                    <td class="nowrap">{{ tanggal_indo($p->tanggal_akad) }}</td>
                    <td class="num">{{ rupiah($p->pokok) }}</td>
                    <td class="num">{{ rupiah($p->sisa_pokok) }}</td>
                    <td>{{ angka($p->bunga_persen, 2) }}% {{ $p->jenis_bunga === 'efektif' ? 'efektif' : 'flat' }}</td>
                    <td>{{ $p->statusLabel() }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;">Tidak ada pinjaman pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3">Jumlah</th>
                <th class="num">{{ rupiah($totalPokok) }}</th>
                <th class="num">{{ rupiah($totalSisa) }}</th>
                <th colspan="2"></th>
            </tr>
        </tfoot>
    </table>
</div>
