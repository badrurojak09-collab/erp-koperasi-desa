<div class="laporan-head">
    <div><strong>Laporan Anggota</strong></div>
    <div class="hint">{{ angka($total) }} anggota ditampilkan</div>
</div>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>No</th><th>Nomor Anggota</th><th>Nama</th><th>Desa</th><th>Tanggal Masuk</th><th>Status</th><th class="num">Total Setoran</th><th class="num">Penarikan</th><th class="num">Saldo Simpanan</th></tr>
        </thead>
        <tbody>
            @forelse ($anggota as $i => $a)
                @php
                    $setor = (float) ($a->total_setoran ?? 0);
                    $tarik = (float) ($a->total_penarikan ?? 0);
                @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td class="nowrap">{{ $a->nomor_anggota }}</td>
                    <td>{{ $a->nama }}</td>
                    <td>{{ $a->desa ?: '-' }}</td>
                    <td class="nowrap">{{ tanggal_indo($a->tanggal_masuk) }}</td>
                    <td>{{ $a->statusLabel() }}</td>
                    <td class="num">{{ rupiah($setor) }}</td>
                    <td class="num">{{ rupiah($tarik) }}</td>
                    <td class="num"><strong>{{ rupiah($setor - $tarik) }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center;">Tidak ada anggota sesuai filter.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
