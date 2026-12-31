@extends('layouts.app')

@section('title', 'Buku Agenda Surat')
@section('crumb', 'Persuratan / Buku Agenda')

@section('content')
    <div class="page-head">
        <div>
            <h1>Buku Agenda Surat</h1>
            <p class="page-head__sub">Rekap jumlah surat masuk dan surat keluar per bulan untuk satu tahun buku.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('letters.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Persuratan</a>
            <a href="{{ route('letters.agenda.print', ['tahun' => $tahun]) }}" class="btn btn--primary" target="_blank" rel="noopener"><x-icon name="printer" /> Cetak Buku Agenda</a>
        </div>
    </div>

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Tahun Agenda</div>
            <div class="summary-box__value">{{ $tahun }}</div>
            <div class="summary-box__note">Januari &ndash; Desember {{ $tahun }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Surat Masuk</div>
            <div class="summary-box__value">{{ angka($totalMasuk) }}</div>
            <div class="summary-box__note">Tercatat sepanjang tahun {{ $tahun }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Surat Keluar</div>
            <div class="summary-box__value">{{ angka($totalKeluar) }}</div>
            <div class="summary-box__note">Dibuat sepanjang tahun {{ $tahun }}</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Total Surat</div>
            <div class="summary-box__value">{{ angka($total) }}</div>
            <div class="summary-box__note">Gabungan surat masuk dan keluar</div>
        </div>
    </div>

    <div class="card mt-4">
        <form method="GET" action="{{ route('letters.agenda.index') }}" class="filter-bar">
            <div class="field">
                <label for="tahun">Tahun Buku</label>
                <select id="tahun" name="tahun" class="select">
                    @foreach ($tahunOptions as $t)
                        <option value="{{ $t }}" @selected($tahun === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn--primary">Tampilkan</button>
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th style="width: 60px;">No</th>
                        <th>Bulan</th>
                        <th class="num">Surat Masuk</th>
                        <th class="num">Surat Keluar</th>
                        <th class="num">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bulan as $m => $b)
                        <tr>
                            <td>{{ $m }}</td>
                            <td>{{ $b['bulan'] }} {{ $tahun }}</td>
                            <td class="num">{{ angka($b['masuk']) }}</td>
                            <td class="num">{{ angka($b['keluar']) }}</td>
                            <td class="num"><strong>{{ angka($b['jumlah']) }}</strong></td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="2">Total {{ $tahun }}</th>
                        <th class="num">{{ angka($totalMasuk) }}</th>
                        <th class="num">{{ angka($totalKeluar) }}</th>
                        <th class="num">{{ angka($total) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@endsection
