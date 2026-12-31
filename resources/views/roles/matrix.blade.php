@extends('layouts.app')

@section('title', 'Matriks Izin')
@section('crumb', 'Peran / Matriks Izin')

@section('content')
    <div class="page-head">
        <div>
            <h1>Matriks Izin</h1>
            <p class="page-head__sub">Centang izin untuk setiap peran, lalu simpan sekali klik. Super admin selalu memiliki semua izin.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('roles.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Daftar Peran</a>
            @can('roles.manage')
                <button type="submit" form="form-matriks" class="btn btn--primary"><x-icon name="check" /> Simpan Matriks</button>
            @endcan
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    @if (! auth()->user()->hasPermission('roles.manage'))
        <div class="alert alert--info"><x-icon name="lock" /><div>Anda hanya dapat melihat matriks izin.</div></div>
    @else
        <form method="POST" action="{{ route('roles.matrix.update') }}" id="form-matriks">
            @csrf
            @method('PUT')
            <input type="hidden" name="semua_peran" value="1">
    @endif

    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th style="min-width: 280px;">Izin</th>
                        @foreach ($roles as $r)
                            <th style="text-align: center; min-width: 120px;">
                                {{ $r->nama }}
                                <span class="table__sub">{{ $r->is_builtin ? 'Bawaan' : 'Kustom' }}</span>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($grupIzin as $grup => $daftar)
                        <tr>
                            <td colspan="{{ $roles->count() + 1 }}" style="background: var(--surface-2); font-weight: 700;">{{ $grup }}</td>
                        </tr>
                        @foreach ($daftar as $kode => $label)
                            <tr>
                                <td>
                                    <span class="table__name">{{ $label }}</span>
                                    <span class="table__sub"><code>{{ $kode }}</code>
                                        @if (in_array($kode, $izinTerlindungi, true))
                                            <span class="badge badge--permanen">Dilindungi</span>
                                        @endif
                                    </span>
                                </td>
                                @foreach ($roles as $r)
                                    @php
                                        $dimiliki = in_array('*', $izinPeran[$r->id] ?? [], true) || in_array($kode, $izinPeran[$r->id] ?? [], true);
                                    @endphp
                                    <td style="text-align: center;">
                                        @if ($r->isSuperAdmin())
                                            <input type="checkbox" checked disabled title="Super admin selalu memiliki semua izin">
                                        @else
                                            <input type="checkbox"
                                                   name="izin[{{ $r->id }}][]"
                                                   value="{{ $kode }}"
                                                   @checked($dimiliki)
                                                   @disabled(! auth()->user()->hasPermission('roles.manage'))>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if (auth()->user()->hasPermission('roles.manage'))
        <div class="form-actions">
            <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Matriks</button>
            <a href="{{ route('roles.index') }}" class="btn btn--ghost">Kembali</a>
        </div>
        </form>
    @endif
@endsection
