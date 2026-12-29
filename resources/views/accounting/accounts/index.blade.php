@extends('layouts.app')

@section('title', 'Bagan Akun')
@section('crumb', 'Kas & Akuntansi / Bagan Akun')

@section('content')
    <div class="page-head">
        <div>
            <h1>Bagan Akun (Chart of Accounts)</h1>
            <p class="page-head__sub">{{ angka($jumlah) }} akun. Kode, nama, jenis, saldo normal, tanda kas/bank, dan status aktif dapat diubah.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('accounting.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
            @can('accounting.journal')
                <a href="{{ route('accounting.accounts.create') }}" class="btn btn--primary"><x-icon name="plus" /> Tambah Akun</a>
            @endcan
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('accounting.accounts.index') }}" class="filter-bar">
            <div class="field">
                <label for="jenis">Jenis Akun</label>
                <select name="jenis" id="jenis" class="select">
                    <option value="">Semua jenis</option>
                    @foreach ($daftarJenis as $kode => $label)
                        <option value="{{ $kode }}" @selected($jenis === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field field--search">
                <label for="q">Cari akun</label>
                <div class="search-input">
                    <x-icon name="search" />
                    <input type="text" id="q" name="q" value="{{ $q }}" class="input" placeholder="Kode atau nama akun">
                </div>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        @if ($akunPerJenis->isEmpty())
            <div class="table-empty"><strong>Akun tidak ditemukan</strong>Ubah filter atau tambah akun baru.</div>
        @else
            @foreach ($daftarJenis as $kodeJenis => $labelJenis)
                @if ($akunPerJenis->has($kodeJenis))
                    <div class="section-title" style="padding: 12px 16px 0;">
                        <h2>{{ $labelJenis }}</h2>
                    </div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Akun</th>
                                    <th>Saldo Normal</th>
                                    <th>Kas/Bank</th>
                                    <th>Status</th>
                                    <th class="num">Dipakai</th>
                                    <th style="text-align: right;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($akunPerJenis[$kodeJenis] as $a)
                                    <tr>
                                        <td><strong>{{ $a->kode }}</strong></td>
                                        <td>
                                            {{ $a->nama }}
                                            @if ($a->keterangan)<span class="table__sub">{{ $a->keterangan }}</span>@endif
                                        </td>
                                        <td>{{ $a->saldoNormalLabel() }}</td>
                                        <td>{{ $a->is_kas ? 'Ya' : '-' }}</td>
                                        <td><span class="badge badge--{{ $a->is_active ? 'sah' : 'dibatalkan' }}">{{ $a->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                        <td class="num">{{ angka($a->lines_count) }} baris</td>
                                        <td>
                                            <div class="table__actions">
                                                @can('accounting.journal')
                                                    <a href="{{ route('accounting.accounts.edit', $a) }}" class="btn btn--ghost btn--sm"><x-icon name="edit" /> Ubah</a>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            @endforeach
        @endif
    </div>
@endsection
