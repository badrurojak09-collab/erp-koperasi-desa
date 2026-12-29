@extends('layouts.print')

@section('title', 'Laporan SHU ' . $tahun)
@section('kembali', route('accounting.shu.index', array_filter(['tahun' => $tahun, 'q' => $q, 'hanya' => $hanya ? 1 : null], fn ($v) => $v !== null && $v !== '')))

@section('content')
    <div class="doc-title">
        <h1>LAPORAN PEMBAGIAN SISA HASIL USAHA (SHU)</h1>
        <div class="doc-title__no">Tahun Buku {{ $tahun }} &middot; {{ $final ? 'FINAL' : 'DRAF PERHITUNGAN' }}</div>
    </div>

    <table class="table-info">
        <tr><td class="label">Total Pendapatan {{ $tahun }}</td><td class="value">{{ rupiah($total_pendapatan) }}</td></tr>
        <tr><td class="label">Total Beban {{ $tahun }}</td><td class="value">{{ rupiah($total_beban) }}</td></tr>
        <tr class="total"><td class="label">Total SHU {{ $total_shu < 0 ? '(Rugi)' : '' }}</td><td class="value">{{ rupiah($total_shu) }}</td></tr>
    </table>

    <h2 class="sub-judul">Pembagian SHU per Pos</h2>
    <table class="table">
        <thead><tr><th>Pos Pembagian</th><th class="num">Persen</th><th class="num">Nominal</th></tr></thead>
        <tbody>
            @foreach ($daftarPersenLabel as $key => $label)
                <tr>
                    <td>{{ $label }}</td>
                    <td class="num">{{ angka($persen[$key] ?? 0, 2) }}%</td>
                    <td class="num">{{ rupiah($pool[$key] ?? 0) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th>Jumlah</th>
                <th class="num">{{ angka(array_sum($persen), 2) }}%</th>
                <th class="num">{{ rupiah(array_sum($pool)) }}</th>
            </tr>
        </tfoot>
    </table>

    <h2 class="sub-judul">Rincian SHU per Anggota</h2>
    <p class="kecil">
        Total simpanan anggota per {{ tanggal_indo($sampai) }}: {{ rupiah($total_simpanan) }} &middot;
        Total partisipasi anggota: {{ rupiah($total_partisipasi) }} &middot;
        Total dibagikan ke anggota: {{ rupiah($total_dibagikan) }}
    </p>
    <table class="table">
        <thead>
            <tr>
                <th>No</th>
                <th>Nomor Anggota</th>
                <th>Nama Anggota</th>
                <th class="num">Simpanan</th>
                <th class="num">Partisipasi</th>
                <th class="num">Jasa Modal</th>
                <th class="num">Jasa Anggota</th>
                <th class="num">Total SHU</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($anggota as $i => $a)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $a['nomor_anggota'] ?? '-' }}</td>
                    <td>{{ $a['nama'] }}</td>
                    <td class="num">{{ rupiah($a['total_simpanan']) }}</td>
                    <td class="num">{{ rupiah($a['partisipasi']) }}</td>
                    <td class="num">{{ rupiah($a['jasa_modal']) }}</td>
                    <td class="num">{{ rupiah($a['jasa_anggota']) }}</td>
                    <td class="num"><strong>{{ rupiah($a['total']) }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;">Tidak ada anggota yang memenuhi filter.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="7">Jumlah Ditampilkan</th>
                <th class="num">{{ rupiah(array_sum(array_column($anggota, 'total'))) }}</th>
            </tr>
        </tfoot>
    </table>

    @if ($final && $distribusi)
        <div class="catatan catatan--info">
            Draf dihitung {{ tanggal_indo($distribusi->dihitung_at ?? $distribusi->created_at) }} oleh {{ $distribusi->penghitung?->name ?? 'Sistem' }};
            difinalisasi {{ tanggal_indo($distribusi->difinalisasi_at ?? $distribusi->updated_at) }} oleh {{ $distribusi->pemfinalisasi?->name ?? 'Ketua' }}.
            @if ($distribusi->catatan) Catatan: {{ $distribusi->catatan }} @endif
        </div>
    @else
        <div class="catatan">Dokumen ini masih draf perhitungan dan belum difinalisasi oleh Ketua.</div>
    @endif

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">{{ \App\Support\Pengaturan::get('nama_desa') ? 'Desa '.\App\Support\Pengaturan::get('nama_desa') : \App\Support\Pengaturan::get('nama_koperasi') }}, {{ tanggal_indo(now()) }}</div>
        <div class="ttd-grid">
            <div>
                <div class="ttd__jabatan">Bendahara</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ \App\Support\Pengaturan::get('nama_bendahara') ?: 'Bendahara' }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Ketua</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ \App\Support\Pengaturan::get('nama_ketua') ?: 'Ketua Koperasi' }}</div>
            </div>
        </div>
    </div>
@endsection
