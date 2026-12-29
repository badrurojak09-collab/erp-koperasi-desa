@php $lb = $laporan; @endphp
<div class="laporan-head">
    <div><strong>{{ $lb['akun']->kode }} — {{ $lb['akun']->nama }}</strong> <span class="hint">({{ $lb['akun']->jenisLabel() }}, saldo normal {{ $lb['akun']->saldoNormalLabel() }})</span></div>
    <div class="hint">Periode {{ tanggal_indo($lb['dari']) }} s.d. {{ tanggal_indo($lb['sampai']) }}</div>
</div>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Nomor Jurnal</th>
                <th>Keterangan</th>
                <th class="num">Debit</th>
                <th class="num">Kredit</th>
                <th class="num">Saldo</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td colspan="5"><strong>Saldo Awal</strong></td>
                <td class="num"><strong>{{ rupiah($lb['saldo_awal']) }}</strong></td>
            </tr>
            @forelse ($lb['baris'] as $line)
                <tr>
                    <td class="nowrap">{{ tanggal_indo($line->journal->tanggal) }}</td>
                    <td class="nowrap">{{ $line->journal->nomor }}</td>
                    <td>
                        {{ $line->journal->keterangan ?: '-' }}
                        @if ($line->keterangan)<span class="table__sub">{{ $line->keterangan }}</span>@endif
                    </td>
                    <td class="num">{{ (float) $line->debit > 0 ? rupiah($line->debit) : '-' }}</td>
                    <td class="num">{{ (float) $line->kredit > 0 ? rupiah($line->kredit) : '-' }}</td>
                    <td class="num">{{ rupiah($line->saldo_berjalan) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;">Tidak ada mutasi pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3">Mutasi &amp; Saldo Akhir</th>
                <th class="num">{{ rupiah($lb['total_debit']) }}</th>
                <th class="num">{{ rupiah($lb['total_kredit']) }}</th>
                <th class="num">{{ rupiah($lb['saldo_akhir']) }}</th>
            </tr>
        </tfoot>
    </table>
</div>
