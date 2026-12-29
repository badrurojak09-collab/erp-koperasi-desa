@php $nr = $laporan; @endphp
<div class="laporan-head">
    <div><strong>Neraca (Posisi Keuangan)</strong></div>
    <div class="hint">Per {{ tanggal_indo($nr['sampai']) }}</div>
</div>
<div class="grid grid--2" style="align-items: start;">
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>ASET</th><th class="num">Saldo</th></tr></thead>
            <tbody>
                @forelse ($nr['aset'] as $row)
                    <tr>
                        <td>{{ $row['akun']->kode }} — {{ $row['akun']->nama }}</td>
                        <td class="num">{{ rupiah($row['saldo']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2" style="text-align:center;">Belum ada aset.</td></tr>
                @endforelse
            </tbody>
            <tfoot><tr><th>Total Aset</th><th class="num">{{ rupiah($nr['total_aset']) }}</th></tr></tfoot>
        </table>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>KEWAJIBAN</th><th class="num">Saldo</th></tr></thead>
            <tbody>
                @forelse ($nr['kewajiban'] as $row)
                    <tr>
                        <td>{{ $row['akun']->kode }} — {{ $row['akun']->nama }}</td>
                        <td class="num">{{ rupiah($row['saldo']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2" style="text-align:center;">Belum ada kewajiban.</td></tr>
                @endforelse
            </tbody>
            <tfoot><tr><th>Total Kewajiban</th><th class="num">{{ rupiah($nr['total_kewajiban']) }}</th></tr></tfoot>
        </table>
        <table class="table" style="margin-top: 14px;">
            <thead><tr><th>EKUITAS</th><th class="num">Saldo</th></tr></thead>
            <tbody>
                @foreach ($nr['ekuitas'] as $row)
                    <tr>
                        <td>{{ $row['akun']->kode }} — {{ $row['akun']->nama }}</td>
                        <td class="num">{{ rupiah($row['saldo']) }}</td>
                    </tr>
                @endforeach
                @if (abs($nr['shu_berjalan']) > 0.005)
                    <tr>
                        <td>SHU Tahun Berjalan (belum ditutup)</td>
                        <td class="num">{{ rupiah($nr['shu_berjalan']) }}</td>
                    </tr>
                @endif
            </tbody>
            <tfoot><tr><th>Total Ekuitas</th><th class="num">{{ rupiah($nr['total_ekuitas'] + $nr['shu_berjalan']) }}</th></tr></tfoot>
        </table>
        <div class="saldo-box" style="margin-top: 14px;">
            <span>Total Kewajiban + Ekuitas<br><strong>{{ rupiah($nr['total_pasiva']) }}</strong></span>
            <span style="text-align: right;">Total Aset<br><strong>{{ rupiah($nr['total_aset']) }}</strong></span>
        </div>
        <p class="hint">
            @if ($nr['seimbang'])
                <span class="badge badge--sah">Seimbang</span> Aset sama dengan Kewajiban + Ekuitas.
            @else
                <span class="badge badge--dibatalkan">Tidak Seimbang</span> Selisih {{ rupiah(abs($nr['total_aset'] - $nr['total_pasiva'])) }}.
            @endif
        </p>
    </div>
</div>
