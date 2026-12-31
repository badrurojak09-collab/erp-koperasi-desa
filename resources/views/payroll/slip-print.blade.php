@extends('layouts.print')

@section('title', $judulSlip . ' ' . ($item->employee?->nama ?? ''))
@section('kembali', route('payroll.periods.show', $periode))

@section('content')
    <div class="doc-title">
        <h1>{{ $judulSlip }}</h1>
        <div class="doc-title__no">Periode {{ $periode->nama() }}</div>
    </div>

    @if (! $item->dibayar)
        <div class="catatan catatan--info">Slip ini berstatus <strong>belum dibayar</strong>. Tanggal dan metode pembayaran akan tercantum setelah pembayaran dicatat.</div>
    @endif

    <table class="table-info">
        <tbody>
            <tr>
                <td class="label">Nama Pegawai</td>
                <td class="value">{{ $item->employee?->nama ?? '-' }}</td>
                <td class="label">NIP</td>
                <td class="value">{{ $item->employee?->nip ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Jabatan</td>
                <td class="value">{{ $item->employee?->jabatanLabel() ?? '-' }}</td>
                <td class="label">Unit / Bagian</td>
                <td class="value">{{ $item->employee?->unit ?: '-' }}</td>
            </tr>
            <tr>
                <td class="label">Periode Gaji</td>
                <td class="value">{{ $periode->nama() }}</td>
                <td class="label">Status Pembayaran</td>
                <td class="value">
                    {{ $item->statusBayarLabel() }}
                    @if ($item->dibayar)
                        &middot; {{ tanggal_indo($item->tanggal_bayar) }} ({{ $item->metodeLabel() }})
                    @endif
                </td>
            </tr>
            <tr>
                <td class="label">NPWP</td>
                <td class="value">{{ $item->employee?->npwp ?: '-' }}</td>
                <td class="label">Bank / Rekening</td>
                <td class="value">
                    {{ $item->employee?->bank_nama ?: '-' }}
                    @if ($item->employee?->bank_rekening) &middot; {{ $item->employee->bank_rekening }} @endif
                </td>
            </tr>
        </tbody>
    </table>

    <h2 class="sub-judul">Rincian Pendapatan</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th style="width: 45px;">No</th><th>Komponen Pendapatan</th><th>Jenis</th><th class="num">Nominal</th></tr>
            </thead>
            <tbody>
                @foreach (($item->rincian_pendapatan ?? []) as $i => $row)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $row['nama'] ?? '-' }}</td>
                        <td>
                            @if (($row['jenis'] ?? '') === 'pokok')
                                Gaji Pokok
                            @elseif (($row['jenis'] ?? '') === 'tetap')
                                Tunjangan Tetap
                            @else
                                Tunjangan Tidak Tetap
                            @endif
                        </td>
                        <td class="num">{{ rupiah($row['nominal'] ?? 0) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3">Total Pendapatan</th>
                    <th class="num" style="font-size: 14px;">{{ rupiah($item->total_pendapatan) }}</th>
                </tr>
            </tfoot>
        </table>
    </div>

    <h2 class="sub-judul">Rincian Potongan</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th style="width: 45px;">No</th><th>Komponen Potongan</th><th class="num">Nominal</th></tr>
            </thead>
            <tbody>
                @forelse (($item->rincian_potongan ?? []) as $i => $row)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $row['nama'] ?? '-' }}</td>
                        <td class="num">{{ rupiah($row['nominal'] ?? 0) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">Tidak ada potongan.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="2">Total Potongan</th>
                    <th class="num">{{ rupiah($item->total_potongan) }}</th>
                </tr>
            </tfoot>
        </table>
    </div>

    <table class="table-info" style="margin-top: 6px;">
        <tbody>
            <tr class="total">
                <td class="label" style="font-weight: 700; font-size: 14px;">GAJI BERSIH DITERIMA</td>
                <td class="value" style="text-align: right; font-size: 22px; font-weight: 700;">{{ rupiah($item->gaji_bersih) }}</td>
            </tr>
        </tbody>
    </table>

    @if ($item->catatan)
        <p class="hint">Catatan: {{ $item->catatan }}</p>
    @endif

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">{{ $koperasi['desa'] ? 'Desa '.$koperasi['desa'].', ' : '' }}{{ $tanggalCetak }}</div>
        <div class="ttd-grid">
            <div>
                <div class="ttd__jabatan">Diterima oleh,<br>{{ $item->employee?->jabatanLabel() ?? 'Pegawai' }}</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $item->employee?->nama ?? '-' }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Dibuat oleh,<br>Bendahara Koperasi</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ $bendaharaNama ?: '-' }}</div>
            </div>
        </div>
    </div>
@endsection
