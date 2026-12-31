@extends('layouts.print')

@section('title', 'Laporan Penggajian')
@section('kembali', route('payroll.reports.index', array_filter([
    'tahun' => $filter['tahun'] ?? null,
    'periode_id' => $filter['periode_id'] ?? null,
    'unit' => $filter['unit'] ?? null,
    'jabatan' => $filter['jabatan'] ?? null,
    'status' => $filter['status'] ?? null,
], fn ($v) => $v !== null && $v !== '')))

@section('content')
    @php
        $keteranganFilter = collect([
            ! empty($filter['tahun']) ? 'Tahun '.$filter['tahun'] : null,
            ! empty($filter['periode_id']) ? 'Periode '.($opsiPeriode->firstWhere('id', $filter['periode_id'])?->nama() ?? '-') : null,
            ! empty($filter['unit']) ? 'Unit '.$filter['unit'] : null,
            ! empty($filter['jabatan']) ? 'Jabatan '.($daftarJabatan[$filter['jabatan']] ?? $filter['jabatan']) : null,
            ! empty($filter['status']) ? 'Status '.(\App\Models\PayrollPeriod::daftarStatus()[$filter['status']] ?? $filter['status']) : null,
        ])->filter()->implode(' · ');
    @endphp

    <div class="doc-title">
        <h1>LAPORAN PENGGAJIAN</h1>
        <div class="doc-title__no">{{ $keteranganFilter !== '' ? $keteranganFilter : 'Semua periode dan pegawai' }}</div>
    </div>

    <div class="laporan-head">
        <div><strong>{{ $koperasi['nama_koperasi'] }}</strong><br>Laporan gaji, tunjangan, dan potongan pegawai</div>
        <div style="text-align: right;">Tanggal cetak: {{ $tanggalCetak }}</div>
    </div>

    <div class="saldo-box">
        <div><span class="kecil">Jumlah Pegawai</span><br><strong>{{ angka($ringkasan['jumlah_pegawai']) }}</strong> ({{ angka($ringkasan['jumlah_item']) }} rincian)</div>
        <div><span class="kecil">Total Pendapatan</span><br><strong>{{ rupiah($ringkasan['total_pendapatan']) }}</strong></div>
        <div><span class="kecil">Total Potongan</span><br><strong>{{ rupiah($ringkasan['total_potongan']) }}</strong></div>
        <div><span class="kecil">Total Gaji Bersih</span><br><strong>{{ rupiah($ringkasan['gaji_bersih']) }}</strong></div>
    </div>

    <h2 class="sub-judul">A. Rekap per Unit / Bagian</h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Unit / Bagian</th><th class="num">Pegawai</th><th class="num">Rincian</th><th class="num">Pendapatan</th><th class="num">Potongan</th><th class="num">Gaji Bersih</th></tr></thead>
            <tbody>
                @forelse ($rekapUnit as $r)
                    <tr>
                        <td>{{ $r['nama'] }}</td>
                        <td class="num">{{ angka($r['jumlah_pegawai']) }}</td>
                        <td class="num">{{ angka($r['jumlah_item']) }}</td>
                        <td class="num">{{ rupiah($r['total_pendapatan']) }}</td>
                        <td class="num">{{ rupiah($r['total_potongan']) }}</td>
                        <td class="num">{{ rupiah($r['gaji_bersih']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada data.</td></tr>
                @endforelse
            </tbody>
            @if (! empty($rekapUnit))
                <tfoot>
                    <tr>
                        <th>Total</th>
                        <th class="num">{{ angka(collect($rekapUnit)->sum('jumlah_pegawai')) }}</th>
                        <th class="num">{{ angka(collect($rekapUnit)->sum('jumlah_item')) }}</th>
                        <th class="num">{{ rupiah(collect($rekapUnit)->sum('total_pendapatan')) }}</th>
                        <th class="num">{{ rupiah(collect($rekapUnit)->sum('total_potongan')) }}</th>
                        <th class="num">{{ rupiah(collect($rekapUnit)->sum('gaji_bersih')) }}</th>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    <h2 class="sub-judul">B. Rekap per Jabatan</h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Jabatan</th><th class="num">Pegawai</th><th class="num">Rincian</th><th class="num">Pendapatan</th><th class="num">Potongan</th><th class="num">Gaji Bersih</th></tr></thead>
            <tbody>
                @forelse ($rekapJabatan as $r)
                    <tr>
                        <td>{{ $r['nama'] }}</td>
                        <td class="num">{{ angka($r['jumlah_pegawai']) }}</td>
                        <td class="num">{{ angka($r['jumlah_item']) }}</td>
                        <td class="num">{{ rupiah($r['total_pendapatan']) }}</td>
                        <td class="num">{{ rupiah($r['total_potongan']) }}</td>
                        <td class="num">{{ rupiah($r['gaji_bersih']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada data.</td></tr>
                @endforelse
            </tbody>
            @if (! empty($rekapJabatan))
                <tfoot>
                    <tr>
                        <th>Total</th>
                        <th class="num">{{ angka(collect($rekapJabatan)->sum('jumlah_pegawai')) }}</th>
                        <th class="num">{{ angka(collect($rekapJabatan)->sum('jumlah_item')) }}</th>
                        <th class="num">{{ rupiah(collect($rekapJabatan)->sum('total_pendapatan')) }}</th>
                        <th class="num">{{ rupiah(collect($rekapJabatan)->sum('total_potongan')) }}</th>
                        <th class="num">{{ rupiah(collect($rekapJabatan)->sum('gaji_bersih')) }}</th>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    <h2 class="sub-judul">C. Daftar Gaji per Periode</h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Periode</th><th>Status</th><th class="num">Pegawai</th><th class="num">Pendapatan</th><th class="num">Potongan</th><th class="num">Gaji Bersih</th></tr></thead>
            <tbody>
                @forelse ($daftarPeriode as $p)
                    <tr>
                        <td>{{ $p->nama() }}</td>
                        <td>{{ $p->statusLabel() }}</td>
                        <td class="num">{{ angka($p->items_count) }}</td>
                        <td class="num">{{ rupiah((float) $p->items_sum_total_pendapatan) }}</td>
                        <td class="num">{{ rupiah((float) $p->items_sum_total_potongan) }}</td>
                        <td class="num">{{ rupiah((float) $p->items_sum_gaji_bersih) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada periode sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="sub-judul">D. Total Pengeluaran Gaji per Tahun</h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Tahun</th><th class="num">Jumlah Periode</th><th class="num">Jumlah Pegawai</th><th class="num">Total Pendapatan</th><th class="num">Total Potongan</th><th class="num">Total Gaji Bersih</th></tr></thead>
            <tbody>
                @forelse ($perTahun as $t)
                    <tr>
                        <td>{{ $t['tahun'] }}</td>
                        <td class="num">{{ angka($t['jumlah_periode']) }}</td>
                        <td class="num">{{ angka($t['jumlah_pegawai']) }}</td>
                        <td class="num">{{ rupiah($t['total_pendapatan']) }}</td>
                        <td class="num">{{ rupiah($t['total_potongan']) }}</td>
                        <td class="num"><strong>{{ rupiah($t['gaji_bersih']) }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada pengeluaran gaji final atau dibayar.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="sub-judul">E. Rincian Gaji Sesuai Filter</h2>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Periode</th><th>Nama / NIP</th><th>Jabatan / Unit</th><th class="num">Pendapatan</th><th class="num">Potongan</th><th class="num">Gaji Bersih</th></tr></thead>
            <tbody>
                @forelse ($items as $it)
                    <tr>
                        <td>{{ $it->periode?->nama() ?? '-' }}</td>
                        <td>{{ $it->employee?->nama ?? '-' }}<span class="table__sub">{{ $it->employee?->nip ?: 'Tanpa NIP' }}</span></td>
                        <td>{{ $it->employee?->jabatanLabel() ?? '-' }}<span class="table__sub">{{ $it->employee?->unit ?: 'Tanpa unit' }}</span></td>
                        <td class="num">{{ rupiah($it->total_pendapatan) }}</td>
                        <td class="num">{{ rupiah($it->total_potongan) }}</td>
                        <td class="num"><strong>{{ rupiah($it->gaji_bersih) }}</strong></td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada rincian gaji sesuai filter.</td></tr>
                @endforelse
            </tbody>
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
