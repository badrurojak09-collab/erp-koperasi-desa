@extends('layouts.print')

@section('title', 'Surat Konfirmasi Penutupan Simpanan ' . $penutupan->nomor_penutupan)
@section('kembali', route('members.show', $anggota))

@section('content')
    @php
        $rincian = $penutupan->rincian_simpanan ?? [];
        $koperasi = \App\Support\Pengaturan::semua();
    @endphp
    <div class="doc-title">
        <h1>SURAT KONFIRMASI PENUTUPAN SIMPANAN</h1>
        <div class="doc-title__no">Nomor: {{ $penutupan->nomor_penutupan }}</div>
    </div>

    <p style="margin-top: 0;">Yang bertanda tangan di bawah ini menerangkan bahwa anggota koperasi berikut telah menutup keanggotaan dan seluruh simpanannya telah diselesaikan:</p>

    <table class="table-info">
        <tbody>
            <tr><td class="label">Nama Anggota</td><td class="value">{{ $anggota->nama }}</td></tr>
            <tr><td class="label">Nomor Anggota</td><td class="value">{{ $anggota->nomor_anggota }}</td></tr>
            <tr><td class="label">NIK</td><td class="value">{{ $anggota->nik }}</td></tr>
            <tr><td class="label">Alamat</td><td class="value">{{ collect([$anggota->alamat, $anggota->desa, $anggota->kecamatan])->filter()->implode(', ') ?: '-' }}</td></tr>
            <tr><td class="label">Tanggal Penutupan</td><td class="value">{{ tanggal_indo($penutupan->tanggal) }}</td></tr>
            <tr><td class="label">Alasan Keluar</td><td class="value">{{ $penutupan->alasan ?: '-' }}</td></tr>
            <tr><td class="label">Metode Pengembalian</td><td class="value">{{ $penutupan->metodeLabel() }}</td></tr>
        </tbody>
    </table>

    <h2 style="font-family: var(--font-serif, Georgia, serif); font-size: 15px; margin: 18px 0 8px;">Rincian Simpanan</h2>
    <table class="table">
        <thead>
            <tr><th>Komponen</th><th class="num">Jumlah</th></tr>
        </thead>
        <tbody>
            <tr><td>Simpanan Pokok</td><td class="num">{{ rupiah($rincian['pokok'] ?? 0) }}</td></tr>
            <tr><td>Simpanan Wajib</td><td class="num">{{ rupiah($rincian['wajib'] ?? 0) }}</td></tr>
            <tr><td>Simpanan Sukarela</td><td class="num">{{ rupiah($rincian['sukarela'] ?? 0) }}</td></tr>
            <tr><td><strong>Total Simpanan</strong></td><td class="num"><strong>{{ rupiah($penutupan->total_simpanan) }}</strong></td></tr>
            <tr><td>Potongan @if ($penutupan->potongan_keterangan) <span class="kecil">{{ $penutupan->potongan_keterangan }}</span> @endif</td><td class="num">− {{ rupiah($penutupan->total_potongan) }}</td></tr>
        </tbody>
        <tfoot>
            <tr><th colspan="2" style="text-align: right;">Total Dikembalikan</th></tr>
            <tr><th colspan="2" style="text-align: right; font-size: 18px;">{{ rupiah($penutupan->total_dikembalikan) }}</th></tr>
        </tfoot>
    </table>
    <p class="terbilang">Terbilang: {{ ucfirst(terbilang($penutupan->total_dikembalikan)) }} rupiah.</p>
    <p class="hint">Simpanan sebesar Rp 0 telah diselesaikan. Apabila anggota aktif kembali di kemudian hari, saldo simpanan dimulai dari Rp 0.</p>

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">{{ $koperasi['desa'] ?? '' }}, {{ tanggal_indo($penutupan->tanggal) }}</div>
        <div class="ttd-grid ttd-grid--3">
            <div>
                <div class="ttd__jabatan">Anggota</div>
                <div class="ttd__ruang"></div>
                <span class="ttd__nama">{{ $anggota->nama }}</span>
            </div>
            <div>
                <div class="ttd__jabatan">Bendahara</div>
                <div class="ttd__ruang"></div>
                <span class="ttd__nama">{{ $koperasi['bendahara_nama'] ?? '................................' }}</span>
            </div>
            <div>
                <div class="ttd__jabatan">Ketua Koperasi</div>
                <div class="ttd__ruang"></div>
                <span class="ttd__nama">{{ $koperasi['ketua_nama'] ?? '................................' }}</span>
            </div>
        </div>
    </div>

    @if ($penutupan->creator)
        <p class="hint" style="margin-top: 18px;">Diproses oleh {{ $penutupan->creator->name }} pada {{ tanggal_indo($penutupan->created_at) }}.</p>
    @endif
@endsection
