@extends('layouts.app')

@section('title', $judul)
@section('crumb', 'Laporan / ' . $judul)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $judul }}</h1>
            <p class="page-head__sub">Data sesuai filter. Gunakan tombol cetak untuk mencetak berkop koperasi (cetak browser ke PDF).</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('reports.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Laporan</a>
            <a href="{{ route('reports.' . $jenis . '.print', request()->query()) }}" class="btn btn--primary" target="_blank" rel="noopener"><x-icon name="printer" /> Cetak Berkop</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('reports.' . $jenis) }}" class="filter-bar">
            @if ($jenis === 'anggota')
                <div class="field">
                    <label for="status">Status Anggota</label>
                    <select id="status" name="status" class="select">
                        <option value="">Semua status</option>
                        @foreach (['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'keluar' => 'Keluar'] as $kode => $label)
                            <option value="{{ $kode }}" @selected($filter['status'] === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field field--search">
                    <label for="q">Cari</label>
                    <div class="search-input"><x-icon name="search" /><input type="text" id="q" name="q" value="{{ $filter['q'] }}" class="input" placeholder="Nama atau nomor anggota"></div>
                </div>
            @elseif ($jenis === 'simpanan')
                <div class="field">
                    <label for="jenis">Jenis Simpanan</label>
                    <select id="jenis" name="jenis" class="select">
                        <option value="">Semua jenis</option>
                        @foreach (['pokok' => 'Simpanan Pokok', 'wajib' => 'Simpanan Wajib', 'sukarela' => 'Simpanan Sukarela', 'penarikan' => 'Penarikan', 'penutupan' => 'Penutupan Simpanan'] as $kode => $label)
                            <option value="{{ $kode }}" @selected($filter['jenis'] === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="dari">Dari</label>
                    <input type="date" id="dari" name="dari" value="{{ $filter['dari'] }}" class="input">
                </div>
                <div class="field">
                    <label for="sampai">Sampai</label>
                    <input type="date" id="sampai" name="sampai" value="{{ $filter['sampai'] }}" class="input">
                </div>
            @elseif ($jenis === 'pinjaman')
                <div class="field">
                    <label for="status">Status Pinjaman</label>
                    <select id="status" name="status" class="select">
                        <option value="">Semua status</option>
                        @foreach (['diajukan' => 'Diajukan', 'diperiksa' => 'Diperiksa', 'berjalan' => 'Berjalan', 'lunas' => 'Lunas', 'ditolak' => 'Ditolak'] as $kode => $label)
                            <option value="{{ $kode }}" @selected($filter['status'] === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="dari">Dari</label>
                    <input type="date" id="dari" name="dari" value="{{ $filter['dari'] }}" class="input">
                </div>
                <div class="field">
                    <label for="sampai">Sampai</label>
                    <input type="date" id="sampai" name="sampai" value="{{ $filter['sampai'] }}" class="input">
                </div>
            @elseif ($jenis === 'tunggakan')
                <div class="field">
                    <label for="sampai">Jatuh Tempo Sampai</label>
                    <input type="date" id="sampai" name="sampai" value="{{ $filter['sampai'] }}" class="input">
                </div>
            @endif
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        @include('reports.partials.' . $jenis)
    </div>
@endsection
