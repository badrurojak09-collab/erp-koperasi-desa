@extends('layouts.app')

@section('title', 'Kas & Akuntansi')
@section('crumb', 'Kas & Akuntansi')

@section('content')
    <div class="page-head">
        <div>
            <h1>Kas &amp; Akuntansi</h1>
            <p class="page-head__sub">Buku kas harian, jurnal umum, laporan keuangan, tutup buku, dan pembagian SHU koperasi.</p>
        </div>
        <div class="page-head__actions">
            @can('accounting.cash')
                <a href="{{ route('accounting.cash.create') }}" class="btn btn--ghost"><x-icon name="plus" /> Input Kas</a>
            @endcan
            @can('accounting.journal')
                <a href="{{ route('accounting.journals.create') }}" class="btn btn--primary"><x-icon name="edit" /> Jurnal Umum Manual</a>
            @endcan
        </div>
    </div>

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Saldo Kas</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['kas']) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Saldo Bank</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['bank']) }}</div>
        </div>
        <div class="summary-box {{ $ringkasan['laba_bulan_ini'] < 0 ? 'summary-box--danger' : 'summary-box--success' }}">
            <div class="summary-box__label">Laba / Rugi Bulan Ini</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['laba_bulan_ini']) }}</div>
        </div>
        <div class="summary-box {{ $ringkasan['shu_berjalan'] < 0 ? 'summary-box--danger' : '' }}">
            <div class="summary-box__label">SHU Berjalan Tahun Ini</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['shu_berjalan']) }}</div>
        </div>
    </div>

    <div class="grid grid--2" style="align-items: start; margin-top: 18px;">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Menu Akuntansi</h2>
                    <p>{{ angka($jumlahAkun) }} akun di bagan akun &middot; {{ angka($jumlahJurnal) }} jurnal tercatat.</p>
                </div>
            </div>
            <div class="stack">
                <a href="{{ route('accounting.cashbook') }}" class="btn btn--ghost" style="justify-content:flex-start;"><x-icon name="savings" /> Buku Kas Harian</a>
                <a href="{{ route('accounting.journals.index') }}" class="btn btn--ghost" style="justify-content:flex-start;"><x-icon name="accounting" /> Jurnal Umum</a>
                <a href="{{ route('accounting.reports.index') }}" class="btn btn--ghost" style="justify-content:flex-start;"><x-icon name="reports" /> Laporan Keuangan</a>
                <a href="{{ route('accounting.shu.index') }}" class="btn btn--ghost" style="justify-content:flex-start;"><x-icon name="sparkle" /> Perhitungan &amp; Pembagian SHU</a>
                @can('accounting.journal')
                    <a href="{{ route('accounting.closing.index') }}" class="btn btn--ghost" style="justify-content:flex-start;"><x-icon name="lock" /> Tutup Buku &amp; Saldo Awal</a>
                    <a href="{{ route('accounting.accounts.index') }}" class="btn btn--ghost" style="justify-content:flex-start;"><x-icon name="settings" /> Bagan Akun</a>
                @endcan
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Jurnal Terbaru</h2>
                    <p>Jurnal otomatis dari simpanan, pinjaman, unit usaha, dan aset serta jurnal manual.</p>
                </div>
                <a href="{{ route('accounting.journals.index') }}" class="card__link">Lihat semua &rarr;</a>
            </div>
            @if ($jurnalTerbaru->isEmpty())
                <div class="table-empty"><strong>Belum ada jurnal</strong>Jurnal akan muncul setelah ada transaksi atau input manual.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>Nomor</th><th>Tanggal</th><th>Keterangan</th><th>Jenis</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($jurnalTerbaru as $j)
                                <tr>
                                    <td><a href="{{ route('accounting.journals.show', $j) }}" class="table__name">{{ $j->nomor }}</a></td>
                                    <td class="nowrap">{{ tanggal_indo($j->tanggal) }}</td>
                                    <td>{{ \Illuminate\Support\Str::limit($j->keterangan, 60) }}</td>
                                    <td><span class="badge badge--belum">{{ $j->sumberLabel() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
