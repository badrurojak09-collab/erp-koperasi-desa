@extends('layouts.app')

@section('title', 'Akun Kas & Bank')
@section('crumb', 'Kas & Bank / Akun')

@section('content')
    <div class="page-head">
        <div>
            <h1>Akun Kas &amp; Bank</h1>
            <p class="page-head__sub">Akun diambil dari bagan akun bertipe kas/bank. Tandai akun yang tampil di menu dan simpan data rekeningnya.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('cashbank.book') }}" class="btn btn--ghost"><x-icon name="savings" /> Buku Kas / Bank</a>
            @can('accounting.journal')
                <a href="{{ route('accounting.accounts.index') }}" class="btn btn--ghost"><x-icon name="settings" /> Bagan Akun</a>
            @endcan
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    @foreach ($akun as $a)
        <form id="form-akun-{{ $a->id }}" method="POST" action="{{ route('cashbank.accounts.update', $a) }}">
            @csrf
            @method('PUT')
        </form>
    @endforeach

    <div class="card">
        @if ($akun->isEmpty())
            <div class="table-empty"><strong>Belum ada akun kas atau bank</strong>Tandai akun sebagai kas/bank di Bagan Akun terlebih dahulu.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Akun</th>
                            <th>Tampil di Menu</th>
                            <th>Bank</th>
                            <th>Nomor Rekening</th>
                            <th>Nama Pemilik Rekening</th>
                            <th class="num">Saldo</th>
                            @can('cashbank.manage')
                                <th style="text-align: right;">Aksi</th>
                            @endcan
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($akun as $a)
                            @php $set = $a->cashSetting; @endphp
                            <tr>
                                <td>
                                    <span class="table__name">{{ $a->kode }} — {{ $a->nama }}</span>
                                    <span class="table__sub">
                                        {{ $a->is_active ? 'Aktif' : 'Nonaktif' }}
                                        @if ($set && ! $set->tampil_di_menu) &middot; Disembunyikan dari menu @endif
                                    </span>
                                </td>
                                <td>
                                    @can('cashbank.manage')
                                        <input type="hidden" form="form-akun-{{ $a->id }}" name="tampil_di_menu" value="0">
                                        <input type="checkbox" form="form-akun-{{ $a->id }}" name="tampil_di_menu" value="1" @checked($set?->tampil_di_menu ?? true)>
                                    @else
                                        <span class="badge badge--{{ ($set?->tampil_di_menu ?? true) ? 'aktif' : 'nonaktif' }}">{{ ($set?->tampil_di_menu ?? true) ? 'Tampil' : 'Tersembunyi' }}</span>
                                    @endcan
                                </td>
                                <td>
                                    @can('cashbank.manage')
                                        <input type="text" form="form-akun-{{ $a->id }}" name="bank" value="{{ old('bank', $set?->bank) }}" class="input" maxlength="100" placeholder="Nama bank">
                                    @else
                                        {{ $set?->bank ?: '-' }}
                                    @endcan
                                </td>
                                <td>
                                    @can('cashbank.manage')
                                        <input type="text" form="form-akun-{{ $a->id }}" name="nomor_rekening" value="{{ old('nomor_rekening', $set?->nomor_rekening) }}" class="input" maxlength="50" placeholder="Nomor rekening">
                                    @else
                                        {{ $set?->nomor_rekening ?: '-' }}
                                    @endcan
                                </td>
                                <td>
                                    @can('cashbank.manage')
                                        <input type="text" form="form-akun-{{ $a->id }}" name="nama_pemilik" value="{{ old('nama_pemilik', $set?->nama_pemilik) }}" class="input" maxlength="150" placeholder="Nama pemilik rekening">
                                    @else
                                        {{ $set?->nama_pemilik ?: '-' }}
                                    @endcan
                                </td>
                                <td class="num"><strong>{{ rupiah($saldo[$a->id] ?? 0) }}</strong></td>
                                @can('cashbank.manage')
                                    <td style="text-align: right;">
                                        <button type="submit" form="form-akun-{{ $a->id }}" class="btn btn--primary btn--sm"><x-icon name="check" /> Simpan</button>
                                    </td>
                                @endcan
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
