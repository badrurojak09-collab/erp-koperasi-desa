@extends('layouts.app')

@section('title', 'Riwayat Perjalanan Kendaraan')
@section('crumb', 'Manajemen Aset / Riwayat Perjalanan')

@section('content')
    <div class="page-head">
        <div>
            <h1>Riwayat Perjalanan Kendaraan</h1>
            <p class="page-head__sub">Catatan perjalanan kendaraan dinas koperasi beserta surat jalan bernomor otomatis, jarak tempuh, dan biaya.</p>
        </div>
        <div class="page-head__actions">
            @can('assets.view')
                <a href="{{ route('assets.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Daftar Aset</a>
            @endcan
            @can('assets.trips.manage')
                <a href="{{ route('assets.trips.create') }}" class="btn btn--primary"><x-icon name="plus" /> Catat Perjalanan</a>
            @endcan
        </div>
    </div>

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Total Perjalanan (filter)</div>
            <div class="summary-box__value">{{ angka($ringkasan['total']) }}</div>
        </div>
        <div class="summary-box summary-box--danger">
            <div class="summary-box__label">Masih Di Jalan</div>
            <div class="summary-box__value">{{ angka($ringkasan['jalan']) }}</div>
            <div class="summary-box__note">{{ angka($ringkasan['selesai']) }} perjalanan selesai</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Total Jarak Tempuh</div>
            <div class="summary-box__value">{{ angka($ringkasan['jarak'], 2) }} km</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Total Biaya Perjalanan</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['biaya']) }}</div>
            <div class="summary-box__note">Bahan bakar &amp; lain-lain</div>
        </div>
    </div>

    <div class="card" style="margin-top: 16px;">
        <form method="GET" action="{{ route('assets.trips.index') }}" class="filter-bar">
            <div class="field">
                <label for="asset">Kendaraan</label>
                <select id="asset" name="asset" class="select">
                    <option value="0">Semua kendaraan</option>
                    @foreach ($kendaraan as $k)
                        <option value="{{ $k->id }}" @selected($assetId === $k->id)>{{ $k->nama }} ({{ $k->kode }})</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="driver">Driver</label>
                <select id="driver" name="driver" class="select">
                    <option value="">Semua driver</option>
                    @foreach ($daftarDriver as $d)
                        <option value="{{ $d }}" @selected($driver === $d)>{{ $d }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\AssetTrip::daftarStatus() as $kode => $label)
                        <option value="{{ $kode }}" @selected($status === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="dari">Dari Tanggal</label>
                <input type="date" id="dari" name="dari" value="{{ $dari }}" class="input">
            </div>
            <div class="field">
                <label for="sampai">Sampai Tanggal</label>
                <input type="date" id="sampai" name="sampai" value="{{ $sampai }}" class="input">
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
        </form>

        @if ($perjalanan->isEmpty())
            <div class="table-empty"><strong>Belum ada perjalanan</strong>Catat perjalanan kendaraan untuk membuat surat jalan dan riwayat jarak tempuh.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Nomor Surat Jalan</th><th>Keluar</th><th>Kendaraan</th><th>Driver</th><th>Tujuan &amp; Keperluan</th><th class="num">Jarak</th><th class="num">Biaya</th><th>Status</th><th style="text-align:right;">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($perjalanan as $t)
                            <tr>
                                <td><a href="{{ route('assets.trips.show', $t) }}" class="table__name">{{ $t->nomor }}</a>@if ($t->isSelesai())<span class="table__sub">Kembali {{ tanggal_indo($t->tanggal_kembali) }} {{ $t->jam_kembali }}</span>@endif</td>
                                <td class="nowrap">{{ tanggal_indo($t->tanggal_keluar) }}<span class="table__sub">Pukul {{ $t->jam_keluar }}</span></td>
                                <td>{{ $t->asset?->nama ?? '-' }}<span class="table__sub">{{ $t->asset?->kode }} &middot; {{ $t->asset?->nomor_polisi ?: 'Tanpa nomor polisi' }}</span></td>
                                <td>{{ $t->driver_nama }}</td>
                                <td>{{ $t->tujuan }}<span class="table__sub">{{ \Illuminate\Support\Str::limit($t->keperluan, 70) }}</span></td>
                                <td class="num">{{ ($t->km_berangkat !== null && $t->km_kembali !== null) ? angka($t->jarakTempuh(), 2).' km' : '-' }}</td>
                                <td class="num">{{ $t->biaya !== null ? rupiah($t->biaya) : '-' }}</td>
                                <td><span class="badge badge--{{ $t->isSelesai() ? 'lunas' : 'menunggu' }}">{{ $t->statusLabel() }}</span></td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('assets.trips.show', $t) }}" class="btn btn--ghost btn--sm"><x-icon name="eye" /> Detail</a>
                                        <a href="{{ route('assets.trips.surat', $t) }}" class="btn btn--ghost btn--sm" target="_blank" rel="noopener"><x-icon name="printer" /> Surat Jalan</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
