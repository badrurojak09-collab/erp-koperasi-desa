@extends('layouts.app')

@section('title', 'Data Anggota')
@section('crumb', 'Data Anggota')

@section('content')
    <div class="page-head">
        <div>
            <h1>Data Anggota</h1>
            <p class="page-head__sub">Master data anggota koperasi. Nomor anggota dibuat otomatis dengan format ANG-TAHUN-URUT.</p>
        </div>
        <div class="page-head__actions">
            @can('members.import')
                <a href="{{ route('members.import.form') }}" class="btn btn--ghost">
                    <x-icon name="upload" /> Impor
                </a>
            @endcan
            @can('members.export')
                <a href="{{ route('members.export', array_merge(array_filter($filter, fn ($v) => $v !== ''), ['format' => 'xlsx'])) }}" class="btn btn--ghost">
                    <x-icon name="download" /> Ekspor XLSX
                </a>
                <a href="{{ route('members.export', array_merge(array_filter($filter, fn ($v) => $v !== ''), ['format' => 'csv'])) }}" class="btn btn--ghost">
                    <x-icon name="download" /> CSV
                </a>
            @endcan
            @can('members.create')
                <a href="{{ route('members.create') }}" class="btn btn--primary">
                    <x-icon name="plus" /> Tambah Anggota
                </a>
            @endcan
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('members.index') }}" class="filter-bar">
            <div class="field field--search">
                <label for="q">Cari anggota</label>
                <div class="search-input">
                    <x-icon name="search" />
                    <input type="text" id="q" name="q" value="{{ $filter['q'] }}" class="input" placeholder="Nama, NIK, nomor anggota, HP, atau desa">
                </div>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua status</option>
                    @foreach ($statusOptions as $kode => $label)
                        <option value="{{ $kode }}" @selected($filter['status'] === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="desa">Desa</label>
                <select id="desa" name="desa" class="select">
                    <option value="">Semua desa</option>
                    @foreach ($daftarDesa as $desa)
                        <option value="{{ $desa }}" @selected($filter['desa'] === $desa)>{{ $desa }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="jenis_kelamin">Jenis Kelamin</label>
                <select id="jenis_kelamin" name="jenis_kelamin" class="select">
                    <option value="">Semua</option>
                    <option value="L" @selected($filter['jenis_kelamin'] === 'L')>Laki-laki</option>
                    <option value="P" @selected($filter['jenis_kelamin'] === 'P')>Perempuan</option>
                </select>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
            @if (array_filter($filter, fn ($v) => $v !== '') !== [])
                <a href="{{ route('members.index') }}" class="btn btn--ghost">Reset</a>
            @endif
        </form>

        <div class="mini-stats">
            <span>Total <strong>{{ angka($ringkasan['total']) }}</strong></span>
            <span>Aktif <strong>{{ angka($ringkasan['aktif']) }}</strong></span>
            <span>Nonaktif <strong>{{ angka($ringkasan['nonaktif']) }}</strong></span>
            <span>Keluar <strong>{{ angka($ringkasan['keluar']) }}</strong></span>
        </div>

        @if ($anggota->isEmpty())
            <div class="table-empty">
                <strong>Anggota tidak ditemukan</strong>
                @if (array_filter($filter, fn ($v) => $v !== '') !== [])
                    Ubah kata kunci atau filter pencarian Anda.
                @else
                    Belum ada anggota terdaftar. Tambahkan anggota pertama atau impor dari berkas.
                @endif
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Anggota</th>
                            <th>NIK</th>
                            <th>Desa</th>
                            <th>No. HP</th>
                            <th>Tanggal Masuk</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($anggota as $a)
                            <tr>
                                <td>
                                    <div class="table__main">
                                        <span class="avatar">
                                            @if ($a->foto_path)
                                                <img src="{{ asset($a->foto_path) }}" alt="Foto {{ $a->nama }}">
                                            @else
                                                {{ $a->inisial() }}
                                            @endif
                                        </span>
                                        <div>
                                            <a href="{{ route('members.show', $a) }}" class="table__name">{{ $a->nama }}</a>
                                            <span class="table__sub">{{ $a->nomor_anggota }} &middot; {{ $a->jenisKelaminLabel() }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $a->nik }}</td>
                                <td>{{ $a->desa ?: '-' }}</td>
                                <td>{{ $a->no_hp ?: '-' }}</td>
                                <td>{{ tanggal_indo($a->tanggal_masuk) }}</td>
                                <td><span class="badge badge--{{ $a->status }}">{{ $a->statusLabel() }}</span></td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('members.show', $a) }}" class="btn btn--ghost btn--sm" title="Lihat detail">
                                            <x-icon name="eye" /> Detail
                                        </a>
                                        @can('members.update')
                                            <a href="{{ route('members.edit', $a) }}" class="btn btn--ghost btn--sm" title="Ubah data">
                                                <x-icon name="edit" />
                                            </a>
                                        @endcan
                                        @can('members.delete')
                                            <form method="POST" action="{{ route('members.destroy', $a) }}" data-confirm="Hapus anggota {{ $a->nama }} ({{ $a->nomor_anggota }})? Tindakan ini tidak dapat dibatalkan.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn--danger btn--sm" title="Hapus anggota">
                                                    <x-icon name="trash" />
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $anggota->links('partials.pagination') }}
        @endif
    </div>
@endsection
