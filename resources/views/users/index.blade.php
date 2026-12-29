@extends('layouts.app')

@section('title', 'Pengguna')
@section('crumb', 'Pengguna')

@section('content')
    <div class="page-head">
        <div>
            <h1>Manajemen Pengguna</h1>
            <p class="page-head__sub">Kelola akun pengurus, kasir, bendahara, ketua, dan pengawas beserta perannya.</p>
        </div>
        <div class="page-head__actions">
            @can('users.manage')
                <a href="{{ route('users.create') }}" class="btn btn--primary">
                    <x-icon name="plus" /> Tambah Pengguna
                </a>
            @endcan
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('users.index') }}" class="filter-bar">
            <div class="field field--search">
                <label for="q">Cari pengguna</label>
                <div class="search-input">
                    <x-icon name="search" />
                    <input type="text" id="q" name="q" value="{{ $q }}" class="input" placeholder="Nama, nama pengguna, atau email">
                </div>
            </div>
            <div class="field">
                <label for="role">Peran</label>
                <select id="role" name="role" class="select">
                    <option value="">Semua peran</option>
                    @foreach ($roles as $kode => $info)
                        <option value="{{ $kode }}" @selected($role === $kode)>{{ $info['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
            @if ($q !== '' || $role !== '')
                <a href="{{ route('users.index') }}" class="btn btn--ghost">Reset</a>
            @endif
        </form>

        @if ($users->isEmpty())
            <div class="table-empty">
                <strong>Pengguna tidak ditemukan</strong>
                Ubah pencarian atau filter peran.
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Peran</th>
                            <th>Status</th>
                            <th>Terakhir Masuk</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $u)
                            <tr>
                                <td>
                                    <div class="table__main">
                                        <span class="avatar">{{ $u->inisial() }}</span>
                                        <div>
                                            <span class="table__name">{{ $u->name }}</span>
                                            <span class="table__sub">{{ $u->email }} &middot; {{ '@' . $u->username }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge badge--role">{{ $u->roleLabel() }}</span></td>
                                <td>
                                    @if ($u->is_active)
                                        <span class="badge badge--aktif">Aktif</span>
                                    @else
                                        <span class="badge badge--nonaktif">Nonaktif</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($u->last_login_at)
                                        {{ tanggal_indo($u->last_login_at) }} {{ $u->last_login_at->format('H:i') }}
                                    @else
                                        <span class="hint">Belum pernah</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="table__actions">
                                        @can('users.manage')
                                            <a href="{{ route('users.edit', $u) }}" class="btn btn--ghost btn--sm">
                                                <x-icon name="edit" /> Ubah
                                            </a>
                                            @if ($u->id !== auth()->id())
                                                <form method="POST" action="{{ route('users.destroy', $u) }}" data-confirm="Hapus pengguna {{ $u->name }}? Tindakan ini tidak dapat dibatalkan.">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn--danger btn--sm" title="Hapus pengguna">
                                                        <x-icon name="trash" />
                                                    </button>
                                                </form>
                                            @endif
                                        @else
                                            <span class="hint">Hanya lihat</span>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $users->links('partials.pagination') }}
        @endif
    </div>
@endsection
