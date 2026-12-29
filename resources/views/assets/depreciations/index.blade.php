@extends('layouts.app')

@section('title', 'Penyusutan Aset')
@section('crumb', 'Manajemen Aset / Penyusutan')

@section('content')
    <div class="page-head">
        <div>
            <h1>Penyusutan Aset per Periode</h1>
            <p class="page-head__sub">Jalankan penyusutan satu kali per periode. Proses ini idempoten: periode yang sudah diproses tidak membuat jurnal ganda.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('assets.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Daftar Aset</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="card">
        <div class="card__head">
            <div>
                <h2>Jalankan Penyusutan</h2>
                <p>Total beban penyusutan periode {{ $periode }}: <strong>{{ rupiah($totalBeban) }}</strong>.</p>
            </div>
        </div>
        @can('assets.manage')
            <form method="POST" action="{{ route('assets.depreciations.run') }}" class="filter-bar" novalidate>
                @csrf
                <div class="field">
                    <label for="periode">Periode (Bulan)</label>
                    <input type="month" id="periode" name="periode" value="{{ old('periode', $periode) }}" class="input" required>
                </div>
                <button type="submit" class="btn btn--primary" data-confirm-button="Jalankan penyusutan periode ini? Aset yang sudah diproses akan dilewati.">
                    <x-icon name="calendar" /> Jalankan Penyusutan
                </button>
            </form>
        @endcan
    </div>

    <div class="card">
        <form method="GET" action="{{ route('assets.depreciations.index') }}" class="filter-bar">
            <div class="field">
                <label for="filter_periode">Filter Periode</label>
                <input type="month" id="filter_periode" name="periode" value="{{ $periode }}" class="input">
            </div>
            <button type="submit" class="btn btn--primary">Tampilkan</button>
        </form>

        @if ($penyusutan->isEmpty())
            <div class="table-empty"><strong>Belum ada penyusutan</strong>Jalankan penyusutan periode pertama untuk aset aktif.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Periode</th><th>Tanggal</th><th>Aset</th><th class="num">Beban</th><th class="num">Akumulasi</th><th class="num">Nilai Buku</th><th>Jurnal</th></tr></thead>
                    <tbody>
                        @foreach ($penyusutan as $d)
                            <tr>
                                <td>{{ $d->periode }}</td>
                                <td class="nowrap">{{ tanggal_indo($d->tanggal) }}</td>
                                <td>{{ $d->asset?->kode }} — {{ $d->asset?->nama }}</td>
                                <td class="num">{{ rupiah($d->beban) }}</td>
                                <td class="num">{{ rupiah($d->akumulasi) }}</td>
                                <td class="num">{{ rupiah($d->nilai_buku) }}</td>
                                <td>
                                    @if ($d->journal)
                                        <a href="{{ route('accounting.journals.show', $d->journal) }}">{{ $d->journal->nomor }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $penyusutan->links('partials.pagination') }}
        @endif
    </div>
@endsection
