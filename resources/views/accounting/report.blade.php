@extends('layouts.app')

@section('title', $judul)
@section('crumb', 'Kas & Akuntansi / Laporan / ' . $judul)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $judul }}</h1>
            <p class="page-head__sub">
                @if ($jenis === 'neraca')
                    Per {{ tanggal_indo($sampai) }}
                @else
                    Periode {{ tanggal_indo($dari) }} s.d. {{ tanggal_indo($sampai) }}
                @endif
            </p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('accounting.reports.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Laporan</a>
            <a href="{{ route('accounting.reports.print', array_merge(['jenis' => $jenis], array_filter(['dari' => $dari, 'sampai' => $sampai, 'akun_id' => $akun_id ?: null]))) }}" class="btn btn--primary" target="_blank" rel="noopener">
                <x-icon name="printer" /> Cetak
            </a>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('accounting.reports.show', $jenis) }}" class="filter-bar">
            @if ($jenis === 'buku-besar')
                <div class="field">
                    <label for="akun_id">Akun</label>
                    <select id="akun_id" name="akun_id" class="select">
                        @foreach ($akun as $a)
                            <option value="{{ $a->id }}" @selected((int) $akun_id === $a->id)>{{ $a->kode }} — {{ $a->nama }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            @if ($jenis !== 'neraca')
                <div class="field">
                    <label for="dari">Dari Tanggal</label>
                    <input type="date" id="dari" name="dari" value="{{ $dari }}" class="input">
                </div>
            @endif
            <div class="field">
                <label for="sampai">{{ $jenis === 'neraca' ? 'Per Tanggal' : 'Sampai Tanggal' }}</label>
                <input type="date" id="sampai" name="sampai" value="{{ $sampai }}" class="input">
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        @include('accounting.partials.' . $jenis)
    </div>
@endsection
