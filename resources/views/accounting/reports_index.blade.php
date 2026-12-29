@extends('layouts.app')

@section('title', 'Laporan Keuangan')
@section('crumb', 'Kas & Akuntansi / Laporan')

@section('content')
    <div class="page-head">
        <div>
            <h1>Laporan Keuangan</h1>
            <p class="page-head__sub">Semua laporan dihitung dari jurnal umum dan dapat dicetak berkop koperasi (cetak browser ke PDF).</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('accounting.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    <div class="grid grid--2" style="align-items: start;">
        @foreach ($daftar as $jenis => $judul)
            <div class="card">
                <div class="card__head">
                    <div>
                        <h2>{{ $judul }}</h2>
                        <p>
                            @switch($jenis)
                                @case('buku-besar') Mutasi dan saldo berjalan per akun dalam periode. @break
                                @case('neraca-saldo') Saldo awal, mutasi, dan saldo akhir seluruh akun (trial balance). @break
                                @case('laba-rugi') Pendapatan dikurangi beban periode berjalan. @break
                                @case('neraca') Posisi aset, kewajiban, dan ekuitas per tanggal. @break
                                @case('perubahan-ekuitas') Ekuitas awal, mutasi, SHU periode, dan ekuitas akhir. @break
                            @endswitch
                        </p>
                    </div>
                </div>
                <form method="GET" action="{{ route('accounting.reports.show', $jenis) }}" class="filter-bar">
                    @if ($jenis === 'buku-besar')
                        <div class="field">
                            <label for="akun_{{ $jenis }}">Akun</label>
                            <select id="akun_{{ $jenis }}" name="akun_id" class="select">
                                @foreach ($akun as $a)
                                    <option value="{{ $a->id }}" @selected($a->kode === \App\Services\AccountingService::KAS)>{{ $a->kode }} — {{ $a->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    @if ($jenis !== 'neraca')
                        <div class="field">
                            <label for="dari_{{ $jenis }}">Dari</label>
                            <input type="date" id="dari_{{ $jenis }}" name="dari" value="{{ $dari }}" class="input">
                        </div>
                    @endif
                    <div class="field">
                        <label for="sampai_{{ $jenis }}">{{ $jenis === 'neraca' ? 'Per Tanggal' : 'Sampai' }}</label>
                        <input type="date" id="sampai_{{ $jenis }}" name="sampai" value="{{ $sampai }}" class="input">
                    </div>
                    <button type="submit" class="btn btn--primary">Tampilkan</button>
                </form>
            </div>
        @endforeach
    </div>
@endsection
