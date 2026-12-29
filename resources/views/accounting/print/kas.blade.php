@extends('layouts.print')

@section('title', 'Buku Kas Harian')
@section('kembali', route('accounting.cashbook', array_filter($filter, fn ($v) => $v !== null && $v !== '')))

@section('content')
    <div class="doc-title">
        <h1>BUKU KAS HARIAN</h1>
        <div class="doc-title__no">Periode {{ tanggal_indo($filter['dari']) }} s.d. {{ tanggal_indo($filter['sampai']) }}</div>
    </div>

    <table class="table-info">
        <tr>
            <td class="label">Akun Kas / Bank</td>
            <td class="value">
                @if ($filter['akun_id'] && $akun->firstWhere('id', $filter['akun_id']))
                    {{ $akun->firstWhere('id', $filter['akun_id'])->kode }} — {{ $akun->firstWhere('id', $filter['akun_id'])->nama }}
                @else
                    Semua akun kas dan bank
                @endif
            </td>
        </tr>
        @if ($filter['q'] !== '')
            <tr><td class="label">Kata Kunci</td><td class="value">{{ $filter['q'] }}</td></tr>
        @endif
        <tr><td class="label">Saldo Awal Periode</td><td class="value">{{ rupiah($saldo_awal) }}</td></tr>
    </table>

    <table class="table">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Nomor Jurnal</th>
                <th>Keterangan</th>
                <th>Akun</th>
                <th class="num">Masuk</th>
                <th class="num">Keluar</th>
                <th class="num">Saldo</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td colspan="6"><strong>Saldo Awal</strong></td>
                <td class="num"><strong>{{ rupiah($saldo_awal) }}</strong></td>
            </tr>
            @forelse ($baris as $line)
                <tr>
                    <td class="nowrap">{{ tanggal_indo($line->journal->tanggal) }}</td>
                    <td class="nowrap">{{ $line->journal->nomor }}</td>
                    <td>
                        {{ $line->journal->keterangan ?: '-' }}
                        @if ($line->journal->referensi)<div class="kecil">Ref: {{ $line->journal->referensi }}</div>@endif
                    </td>
                    <td>{{ $line->account->nama }}</td>
                    <td class="num">{{ (float) $line->debit > 0 ? rupiah($line->debit) : '-' }}</td>
                    <td class="num">{{ (float) $line->kredit > 0 ? rupiah($line->kredit) : '-' }}</td>
                    <td class="num">{{ rupiah($line->saldo_berjalan) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center;">Tidak ada mutasi kas atau bank pada periode ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="4">Jumlah Mutasi</th>
                <th class="num">{{ rupiah($total_masuk) }}</th>
                <th class="num">{{ rupiah($total_keluar) }}</th>
                <th class="num">{{ rupiah($saldo_akhir) }}</th>
            </tr>
        </tfoot>
    </table>

    <div class="saldo-box">
        <span>Total Masuk<br><strong>{{ rupiah($total_masuk) }}</strong></span>
        <span>Total Keluar<br><strong>{{ rupiah($total_keluar) }}</strong></span>
        <span style="text-align: right;">Saldo Akhir<br><strong>{{ rupiah($saldo_akhir) }}</strong></span>
    </div>

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">{{ \App\Support\Pengaturan::get('nama_desa') ? 'Desa '.\App\Support\Pengaturan::get('nama_desa') : \App\Support\Pengaturan::get('nama_koperasi') }}, {{ tanggal_indo(now()) }}</div>
        <div class="ttd-grid">
            <div>
                <div class="ttd__jabatan">Pembuat / Bendahara</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ auth()->user()?->name ?? 'Bendahara' }}</div>
            </div>
            <div>
                <div class="ttd__jabatan">Mengetahui, Ketua</div>
                <div class="ttd__ruang"></div>
                <div class="ttd__nama">{{ \App\Support\Pengaturan::get('nama_ketua') ?: 'Ketua Koperasi' }}</div>
            </div>
        </div>
    </div>
@endsection
