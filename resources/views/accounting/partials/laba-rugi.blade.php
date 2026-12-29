@php $lr = $laporan; @endphp
<div class="laporan-head">
    <div><strong>Laporan Laba Rugi</strong></div>
    <div class="hint">Periode {{ tanggal_indo($dari) }} s.d. {{ tanggal_indo($sampai) }}</div>
</div>
<div class="table-wrap">
    <table class="table">
        <thead>
            <tr><th>Kode</th><th>Pendapatan</th><th class="num">Nominal</th></tr>
        </thead>
        <tbody>
            @forelse ($lr['pendapatan']['baris'] as $row)
                <tr>
                    <td class="nowrap">{{ $row['akun']->kode }}</td>
                    <td>{{ $row['akun']->nama }}</td>
                    <td class="num">{{ rupiah($row['saldo']) }}</td>
                </tr>
            @empty
                <tr><td colspan="3" style="text-align:center;">Belum ada pendapatan pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr><th colspan="2">Total Pendapatan</th><th class="num">{{ rupiah($lr['pendapatan']['total']) }}</th></tr>
        </tfoot>
    </table>
</div>
<div class="table-wrap" style="margin-top: 14px;">
    <table class="table">
        <thead>
            <tr><th>Kode</th><th>Beban</th><th class="num">Nominal</th></tr>
        </thead>
        <tbody>
            @forelse ($lr['beban']['baris'] as $row)
                <tr>
                    <td class="nowrap">{{ $row['akun']->kode }}</td>
                    <td>{{ $row['akun']->nama }}</td>
                    <td class="num">{{ rupiah($row['saldo']) }}</td>
                </tr>
            @empty
                <tr><td colspan="3" style="text-align:center;">Belum ada beban pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr><th colspan="2">Total Beban</th><th class="num">{{ rupiah($lr['beban']['total']) }}</th></tr>
        </tfoot>
    </table>
</div>
<div class="saldo-box" style="margin-top: 14px;">
    <span>
        {{ $lr['status'] === 'rugi' ? 'Rugi Bersih' : 'Laba Bersih' }} periode ini<br>
        <strong>{{ rupiah($lr['laba']) }}</strong>
    </span>
    <span style="text-align: right;">
        Total Pendapatan &minus; Total Beban<br>
        <strong>{{ rupiah($lr['pendapatan']['total']) }} &minus; {{ rupiah($lr['beban']['total']) }}</strong>
    </span>
</div>
