@php $ns = $laporan; $seimbang = abs($ns['total']['akhir_debit'] - $ns['total']['akhir_kredit']) <= 0.01; @endphp
<div class="laporan-head">
    <div><strong>Neraca Saldo</strong> <span class="hint">(trial balance)</span></div>
    <div class="hint">Periode {{ tanggal_indo($dari) }} s.d. {{ tanggal_indo($sampai) }}</div>
</div>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama Akun</th>
                <th class="num">Saldo Awal<br>Debit</th>
                <th class="num">Saldo Awal<br>Kredit</th>
                <th class="num">Mutasi<br>Debit</th>
                <th class="num">Mutasi<br>Kredit</th>
                <th class="num">Saldo Akhir<br>Debit</th>
                <th class="num">Saldo Akhir<br>Kredit</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($ns['baris'] as $row)
                <tr>
                    <td class="nowrap">{{ $row['akun']->kode }}</td>
                    <td>{{ $row['akun']->nama }}</td>
                    <td class="num">{{ rupiah($row['awal_debit']) }}</td>
                    <td class="num">{{ rupiah($row['awal_kredit']) }}</td>
                    <td class="num">{{ rupiah($row['mutasi_debit']) }}</td>
                    <td class="num">{{ rupiah($row['mutasi_kredit']) }}</td>
                    <td class="num">{{ rupiah($row['akhir_debit']) }}</td>
                    <td class="num">{{ rupiah($row['akhir_kredit']) }}</td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;">Belum ada data akun atau mutasi.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="2">Jumlah</th>
                <th class="num">{{ rupiah($ns['total']['awal_debit']) }}</th>
                <th class="num">{{ rupiah($ns['total']['awal_kredit']) }}</th>
                <th class="num">{{ rupiah($ns['total']['mutasi_debit']) }}</th>
                <th class="num">{{ rupiah($ns['total']['mutasi_kredit']) }}</th>
                <th class="num">{{ rupiah($ns['total']['akhir_debit']) }}</th>
                <th class="num">{{ rupiah($ns['total']['akhir_kredit']) }}</th>
            </tr>
        </tfoot>
    </table>
</div>
<p class="hint" style="margin-top: 8px;">
    @if ($seimbang)
        <span class="badge badge--sah">Seimbang</span> Total debit sama dengan total kredit.
    @else
        <span class="badge badge--dibatalkan">Tidak Seimbang</span> Selisih {{ rupiah(abs($ns['total']['akhir_debit'] - $ns['total']['akhir_kredit'])) }}.
    @endif
</p>
