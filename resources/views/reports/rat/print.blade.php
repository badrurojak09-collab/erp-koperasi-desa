@extends('layouts.print')

@section('title', 'Laporan RAT Tahun Buku ' . $tahun)
@section('kembali', route('reports.rat.index', ['tahun' => $tahun]))

@section('content')
    <div class="doc-title">
        <h1>LAPORAN PERTANGGUNGJAWABAN PENGURUS<br>RAPAT ANGGOTA TAHUNAN</h1>
        <div class="doc-title__no">Tahun Buku {{ $tahun }}</div>
    </div>

    @if ($rat)
        <table class="table-info">
            <tr><td class="label">Judul RAT</td><td class="value">{{ $rat->judul }}</td></tr>
            <tr><td class="label">Hari / Tanggal</td><td class="value">{{ $rat->tanggal_rat ? tanggal_indo($rat->tanggal_rat) : '-' }}</td></tr>
            <tr><td class="label">Tempat</td><td class="value">{{ $rat->tempat ?: '-' }}</td></tr>
            <tr><td class="label">Status</td><td class="value">{{ $rat->statusLabel() }}</td></tr>
        </table>
    @else
        <div class="catatan catatan--info">Administrasi RAT tahun buku {{ $tahun }} belum disiapkan di aplikasi. Data di bawah dihitung otomatis dari transaksi.</div>
    @endif

    <h2 class="sub-judul">A. Ringkasan Keanggotaan &amp; Usaha</h2>
    <table class="table">
        <tbody>
            <tr><td>Total anggota terdaftar</td><td class="num">{{ angka($ringkasan['total_anggota']) }} orang</td></tr>
            <tr><td>Anggota aktif per 31 Desember {{ $tahun }}</td><td class="num">{{ angka($ringkasan['anggota_aktif']) }} orang</td></tr>
            <tr><td>Anggota baru tahun {{ $tahun }}</td><td class="num">{{ angka($ringkasan['anggota_baru']) }} orang</td></tr>
            <tr><td>Total simpanan anggota (pokok, wajib, sukarela)</td><td class="num">{{ rupiah($ringkasan['total_simpanan']) }}</td></tr>
            <tr><td>Pinjaman dicairkan tahun {{ $tahun }}</td><td class="num">{{ rupiah($ringkasan['pinjaman_dicairkan']) }}</td></tr>
            <tr><td>Sisa pinjaman berjalan</td><td class="num">{{ rupiah($ringkasan['sisa_pinjaman']) }}</td></tr>
            <tr><td>Tunggakan angsuran</td><td class="num">{{ rupiah($ringkasan['tunggakan']) }}</td></tr>
        </tbody>
    </table>

    <h2 class="sub-judul">B. Laporan Laba Rugi Tahun Buku {{ $tahun }}</h2>
    <table class="table">
        <thead><tr><th>Kode</th><th>Pendapatan</th><th class="num">Nominal</th></tr></thead>
        <tbody>
            @forelse ($ringkasan['laba_rugi']['pendapatan']['baris'] as $row)
                <tr><td>{{ $row['akun']->kode }}</td><td>{{ $row['akun']->nama }}</td><td class="num">{{ rupiah($row['saldo']) }}</td></tr>
            @empty
                <tr><td colspan="3" style="text-align:center;">Tidak ada pendapatan tercatat.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><th colspan="2">Total Pendapatan</th><th class="num">{{ rupiah($ringkasan['total_pendapatan']) }}</th></tr></tfoot>
    </table>
    <table class="table">
        <thead><tr><th>Kode</th><th>Beban</th><th class="num">Nominal</th></tr></thead>
        <tbody>
            @forelse ($ringkasan['laba_rugi']['beban']['baris'] as $row)
                <tr><td>{{ $row['akun']->kode }}</td><td>{{ $row['akun']->nama }}</td><td class="num">{{ rupiah($row['saldo']) }}</td></tr>
            @empty
                <tr><td colspan="3" style="text-align:center;">Tidak ada beban tercatat.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><th colspan="2">Total Beban</th><th class="num">{{ rupiah($ringkasan['total_beban']) }}</th></tr></tfoot>
    </table>
    <div class="saldo-box">
        <span>{{ $ringkasan['shu'] < 0 ? 'Rugi Tahun Buku' : 'Sisa Hasil Usaha (SHU)' }} {{ $tahun }}<br><strong>{{ rupiah($ringkasan['shu']) }}</strong></span>
        <span style="text-align: right;">Terbilang<br><strong>{{ terbilang(abs((float) $ringkasan['shu'])) }} rupiah</strong></span>
    </div>

    <h2 class="sub-judul">C. Pembagian SHU Tahun Buku {{ $tahun }}</h2>
    @if ($shu && $shu->allocations->isNotEmpty())
        <p class="kecil">
            Status: {{ $shu->isFinal() ? 'FINAL, difinalisasi oleh '.($shu->pemfinalisasi?->name ?? 'Ketua').' pada '.tanggal_indo($shu->difinalisasi_at) : 'DRAF (belum difinalisasi Ketua)' }}.
            Total SHU dibagikan ke anggota: {{ rupiah($shu->allocations->sum('total')) }}.
        </p>
        <table class="table">
            <thead><tr><th>No</th><th>Nomor Anggota</th><th>Nama Anggota</th><th class="num">Jasa Modal</th><th class="num">Jasa Anggota</th><th class="num">Total SHU</th></tr></thead>
            <tbody>
                @foreach ($shu->allocations as $i => $a)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $a->nomor_anggota }}</td>
                        <td>{{ $a->nama }}</td>
                        <td class="num">{{ rupiah($a->jasa_modal) }}</td>
                        <td class="num">{{ rupiah($a->jasa_anggota) }}</td>
                        <td class="num">{{ rupiah($a->total) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot><tr><th colspan="5">Jumlah</th><th class="num">{{ rupiah($shu->allocations->sum('total')) }}</th></tr></tfoot>
        </table>
    @else
        <p class="kecil">Belum ada draf pembagian SHU untuk tahun buku {{ $tahun }}.</p>
    @endif

    @if ($rat?->catatan)
        <h2 class="sub-judul">D. Catatan / Agenda RAT</h2>
        <div class="catatan catatan--info">{!! nl2br(e($rat->catatan)) !!}</div>
    @endif

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">{{ \App\Support\Pengaturan::get('nama_desa') ? 'Desa '.\App\Support\Pengaturan::get('nama_desa') : \App\Support\Pengaturan::get('nama_koperasi') }}, {{ tanggal_indo($rat?->tanggal_rat ?? now()) }}</div>
        <div class="ttd-grid">
            <div>
                <div class="ttd__jabatan">Ketua</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ \App\Support\Pengaturan::get('nama_ketua') ?: 'Ketua Koperasi' }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Bendahara</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ \App\Support\Pengaturan::get('nama_bendahara') ?: 'Bendahara' }}</div>
            </div>
        </div>
    </div>
@endsection
