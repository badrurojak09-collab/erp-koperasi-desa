@php $pe = $laporan; @endphp
<div class="laporan-head">
    <div><strong>Laporan Perubahan Ekuitas</strong></div>
    <div class="hint">Periode {{ tanggal_indo($dari) }} s.d. {{ tanggal_indo($sampai) }}</div>
</div>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Akun Ekuitas</th>
                <th class="num">Saldo Awal</th>
                <th class="num">Mutasi Periode</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pe['baris'] as $row)
                <tr>
                    <td class="nowrap">{{ $row['akun']->kode }}</td>
                    <td>{{ $row['akun']->nama }}</td>
                    <td class="num">{{ rupiah($row['saldo_awal']) }}</td>
                    <td class="num">{{ rupiah($row['mutasi']) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" style="text-align:center;">Belum ada akun ekuitas dengan saldo.</td></tr>
            @endforelse
            <tr>
                <td>&nbsp;</td>
                <td><strong>SHU Periode Berjalan</strong> <span class="hint">(pendapatan &minus; beban)</span></td>
                <td class="num">-</td>
                <td class="num">{{ rupiah($pe['shu_periode']) }}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="2">Ekuitas Awal &rarr; Ekuitas Akhir</th>
                <th class="num">{{ rupiah($pe['total_awal']) }}</th>
                <th class="num">{{ rupiah($pe['ekuitas_akhir']) }}</th>
            </tr>
        </tfoot>
    </table>
</div>
<div class="saldo-box" style="margin-top: 14px;">
    <span>Ekuitas Awal<br><strong>{{ rupiah($pe['total_awal']) }}</strong></span>
    <span>Tambah: Mutasi Lain<br><strong>{{ rupiah($pe['total_mutasi']) }}</strong></span>
    <span>Tambah: SHU Periode<br><strong>{{ rupiah($pe['shu_periode']) }}</strong></span>
    <span style="text-align: right;">Ekuitas Akhir<br><strong>{{ rupiah($pe['ekuitas_akhir']) }}</strong></span>
</div>
