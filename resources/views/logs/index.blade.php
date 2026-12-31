@extends('layouts.app')

@section('title', 'Log Aktivitas')
@section('crumb', 'Administrasi / Log Aktivitas')

@section('content')
    <div class="page-head">
        <div>
            <h1>Log Aktivitas</h1>
            <p class="page-head__sub">Catatan siapa mengerjakan apa dan kapan: login, tambah, ubah, hapus, void, finalisasi, tutup buku, backup, ubah pengaturan, dan ekspor. Menampilkan <strong>{{ angka($total) }}</strong> catatan sesuai filter.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('logs.export', $filter) }}" class="btn btn--primary"><x-icon name="download" /> Ekspor CSV</a>
            @if (auth()->user()->isSuperAdmin())
                <form method="POST" action="{{ route('logs.cleanup') }}" style="display:flex; gap:6px; align-items:center;" data-confirm="Bersihkan log lama? Tindakan ini tidak dapat dibatalkan.">
                    @csrf
                    @method('DELETE')
                    <input type="date" name="sebelum" class="input" style="width:auto;" title="Hapus log sebelum tanggal ini (kosongkan untuk semua log)">
                    <button type="submit" class="btn btn--danger"><x-icon name="trash" /> Bersihkan Log</button>
                </form>
            @endif
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('logs.index') }}" class="filter-bar">
            <div class="field field--search">
                <label for="q">Cari</label>
                <div class="search-input">
                    <x-icon name="search" />
                    <input type="text" id="q" name="q" value="{{ $filter['q'] }}" class="input" placeholder="Ringkasan, aksi, atau nama pengguna">
                </div>
            </div>
            <div class="field">
                <label for="pengguna">Pengguna</label>
                <select id="pengguna" name="pengguna" class="select">
                    <option value="0">Semua pengguna</option>
                    @foreach ($pengguna as $u)
                        <option value="{{ $u->id }}" @selected($filter['pengguna'] === $u->id)>{{ $u->name }} ({{ $u->roleLabel() }})</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="modul">Modul</label>
                <select id="modul" name="modul" class="select">
                    <option value="">Semua modul</option>
                    @foreach ($modulOptions as $kode => $label)
                        <option value="{{ $kode }}" @selected($filter['modul'] === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="aksi">Jenis Aksi</label>
                <select id="aksi" name="aksi" class="select">
                    <option value="">Semua aksi</option>
                    @foreach ($aksiOptions as $aksi)
                        <option value="{{ $aksi }}" @selected($filter['aksi'] === $aksi)>{{ $aksi }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="dari">Dari Tanggal</label>
                <input type="date" id="dari" name="dari" value="{{ $filter['dari'] }}" class="input">
            </div>
            <div class="field">
                <label for="sampai">Sampai Tanggal</label>
                <input type="date" id="sampai" name="sampai" value="{{ $filter['sampai'] }}" class="input">
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
            @if ($filter['q'] !== '' || $filter['dari'] !== '' || $filter['sampai'] !== '' || $filter['pengguna'] > 0 || $filter['modul'] !== '' || $filter['aksi'] !== '')
                <a href="{{ route('logs.index') }}" class="btn btn--ghost">Reset</a>
            @endif
        </form>

        @if ($log->isEmpty())
            <div class="table-empty">
                <strong>Belum ada aktivitas</strong>
                Tidak ada catatan log yang cocok dengan filter.
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Modul</th>
                            <th>Aksi</th>
                            <th>Ringkasan Data yang Berubah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($log as $item)
                            <tr>
                                <td class="nowrap">{{ $item->created_at?->format('d-m-Y H:i:s') ?? '-' }}</td>
                                <td>
                                    {{ $item->user?->name ?? 'Sistem' }}
                                    <span class="table__sub">{{ $item->user?->roleLabel() ?? 'Tidak ada pengguna' }}</span>
                                </td>
                                <td><span class="badge badge--role">{{ $item->modulLabel() }}</span></td>
                                <td><code>{{ $item->aksi }}</code></td>
                                <td>{{ $item->deskripsi }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $log->links('partials.pagination') }}
        @endif
    </div>
@endsection
