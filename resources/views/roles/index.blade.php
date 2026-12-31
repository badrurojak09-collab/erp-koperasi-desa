@extends('layouts.app')

@section('title', 'Peran & Hak Akses')
@section('crumb', 'Peran & Hak Akses')

@section('content')
    <div class="page-head">
        <div>
            <h1>Peran &amp; Hak Akses</h1>
            <p class="page-head__sub">Kelola peran bawaan dan peran kustom beserta izinnya. Peran bawaan berasal dari <code>config/akses.php</code> dan menjadi acuan aman.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('roles.matrix') }}" class="btn btn--ghost"><x-icon name="settings" /> Matriks Izin</a>
            @can('roles.manage')
                <a href="{{ route('roles.create') }}" class="btn btn--primary"><x-icon name="plus" /> Tambah Peran</a>
            @endcan
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Peran</th>
                        <th>Slug</th>
                        <th>Jenis</th>
                        <th class="num">Pengguna</th>
                        <th class="num">Izin</th>
                        <th style="text-align: right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($roles as $r)
                        <tr>
                            <td>
                                <span class="table__name">{{ $r->nama }}</span>
                                <span class="table__sub">{{ $r->keterangan ?: '-' }}</span>
                            </td>
                            <td><code>{{ $r->slug }}</code></td>
                            <td>
                                @if ($r->isSuperAdmin())
                                    <span class="badge badge--role">Super Admin</span>
                                @elseif ($r->is_builtin)
                                    <span class="badge badge--permanen">Bawaan</span>
                                @else
                                    <span class="badge badge--baru">Kustom</span>
                                @endif
                            </td>
                            <td class="num">{{ $r->users_count }}</td>
                            <td class="num">{{ $r->isSuperAdmin() ? 'Semua' : $r->permissions_count }}</td>
                            <td>
                                <div class="table__actions">
                                    @can('roles.manage')
                                        <a href="{{ route('roles.edit', $r) }}" class="btn btn--ghost btn--sm"><x-icon name="edit" /> Ubah</a>
                                        @if (! $r->is_builtin && ! $r->isSuperAdmin())
                                            <a href="{{ route('roles.create', ['salin' => $r->id]) }}" class="btn btn--ghost btn--sm" title="Salin izin peran ini">Salin</a>
                                            <form method="POST" action="{{ route('roles.destroy', $r) }}" data-confirm="Hapus peran {{ $r->nama }}? Tindakan ini tidak dapat dibatalkan.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn--danger btn--sm" title="Hapus peran"><x-icon name="trash" /></button>
                                            </form>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
