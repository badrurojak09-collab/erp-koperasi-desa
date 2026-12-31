@extends('layouts.print')

@section('title', $judulRekap . ' ' . $periode->nama())
@section('kembali', route('payroll.periods.show', $periode))

@section('content')
    <div class="doc-title">
        <h1>{{ $judulRekap }}</h1>
        <div class="doc-title__no">Periode {{ $periode->nama() }} &middot; Status: {{ $periode->statusLabel() }}</div>
    </div>

    <div class="laporan-head">
        <div><strong>{{ $koperasi['nama_koperasi'] }}</strong><br>Rekap gaji pegawai dan pengurus</div>
        <div style="text-align: right;">Tanggal cetak: {{ $tanggalCetak }}</div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 34px;">No</th>
                    <th>Nama / NIP</th>
                    <th>Jabatan / Unit</th>
                    <th class="num">Gaji Pokok</th>
                    <th class="num">Tunj. Tetap</th>
                    <th class="num">Tunj. Tidak Tetap</th>
                    <th class="num">Pendapatan</th>
                    <th class="num">Potongan</th>
                    <th class="num">Gaji Bersih</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $i => $it)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>
                            {{ $it->employee?->nama ?? '-' }}
                            <span class="table__sub">{{ $it->employee?->nip ?: 'Tanpa NIP' }}</span>
                        </td>
                        <td>
                            {{ $it->employee?->jabatanLabel() ?? '-' }}
                            <span class="table__sub">{{ $it->employee?->unit ?: 'Tanpa unit' }}</span>
                        </td>
                        <td class="num">{{ rupiah($it->gaji_pokok) }}</td>
                        <td class="num">{{ rupiah($it->total_tunjangan_tetap) }}</td>
                        <td class="num">{{ rupiah($it->total_tunjangan_tidak_tetap) }}</td>
                        <td class="num">{{ rupiah($it->total_pendapatan) }}</td>
                        <td class="num">{{ rupiah($it->total_potongan) }}</td>
                        <td class="num"><strong>{{ rupiah($it->gaji_bersih) }}</strong></td>
                        <td>{{ $it->statusBayarLabel() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10">Belum ada rincian gaji pada periode ini.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3">Total</th>
                    <th class="num">{{ rupiah($totals['gaji_pokok']) }}</th>
                    <th class="num">{{ rupiah($totals['tunjangan_tetap']) }}</th>
                    <th class="num">{{ rupiah($totals['tunjangan_tidak_tetap']) }}</th>
                    <th class="num">{{ rupiah($totals['pendapatan']) }}</th>
                    <th class="num">{{ rupiah($totals['potongan']) }}</th>
                    <th class="num">{{ rupiah($totals['bersih']) }}</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">{{ $koperasi['desa'] ? 'Desa '.$koperasi['desa'].', ' : '' }}{{ $tanggalCetak }}</div>
        <div class="ttd-grid">
            <div>
                <div class="ttd__jabatan">Dibuat oleh,<br>Bendahara Koperasi</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $bendaharaNama ?: '-' }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Mengetahui,<br>Ketua Koperasi</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $ketuaNama ?: '-' }}</div>
            </div>
        </div>
    </div>
@endsection
