@extends('layouts.app')

@section('title', 'Simulasi Angsuran Pinjaman')
@section('crumb', 'Pinjaman / Simulasi')

@section('content')
    <div class="page-head">
        <div>
            <h1>Simulasi Angsuran Pinjaman</h1>
            <p class="page-head__sub">Hitung perkiraan angsuran per bulan, total bunga, dan jadwal angsuran. Simulasi tidak disimpan ke database.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('loans.index') }}" class="btn btn--ghost">
                <x-icon name="arrow-left" /> Kembali
            </a>
            @can('loans.manage')
                <a href="{{ route('loans.create', array_filter($input, fn ($v) => $v !== '')) }}" class="btn btn--primary">
                    <x-icon name="plus" /> Ajukan dengan Angka Ini
                </a>
            @endcan
        </div>
    </div>

    <div class="card">
        <div class="card__head">
            <div>
                <h2>Parameter Simulasi</h2>
                <p>Bunga default dari Pengaturan: {{ angka($bungaDefault, 2) }}% per tahun.</p>
            </div>
        </div>
        <form method="GET" action="{{ route('loans.simulasi') }}" class="filter-bar">
            <div class="field">
                <label for="jumlah">Jumlah Pinjaman (Rp)</label>
                <input type="number" id="jumlah" name="jumlah" value="{{ $input['jumlah'] }}" min="1000" step="1000" class="input" placeholder="3000000">
            </div>
            <div class="field">
                <label for="tenor_bulan">Tenor (bulan)</label>
                <input type="number" id="tenor_bulan" name="tenor_bulan" value="{{ $input['tenor_bulan'] }}" min="1" max="120" class="input">
            </div>
            <div class="field">
                <label for="jenis_bunga">Jenis Bunga</label>
                <select id="jenis_bunga" name="jenis_bunga" class="select">
                    @foreach ($jenisBungaOptions as $kode => $label)
                        <option value="{{ $kode }}" @selected($input['jenis_bunga'] === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="bunga_persen">Bunga (% per tahun)</label>
                <input type="number" id="bunga_persen" name="bunga_persen" value="{{ $input['bunga_persen'] }}" min="0" max="100" step="0.01" class="input">
            </div>
            <div class="field">
                <label for="tanggal_mulai">Tanggal Mulai</label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ $input['tanggal_mulai'] }}" class="input">
            </div>
            <button type="submit" class="btn btn--primary">Hitung Simulasi</button>
        </form>
    </div>

    @if ($hasil)
        <div class="summary-row summary-row--4" style="margin-top: 18px;">
            <div class="summary-box">
                <div class="summary-box__label">Angsuran per Bulan</div>
                <div class="summary-box__value">{{ rupiah($hasil['angsuran_per_bulan']) }}</div>
                <div class="hint">{{ $input['jenis_bunga'] === 'flat' ? 'Tetap setiap bulan' : 'Angsuran total tetap, bunga menurun' }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-box__label">Total Pokok</div>
                <div class="summary-box__value">{{ rupiah($hasil['total_pokok']) }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-box__label">Total Bunga</div>
                <div class="summary-box__value">{{ rupiah($hasil['total_bunga']) }}</div>
            </div>
            <div class="summary-box summary-box--success">
                <div class="summary-box__label">Total Bayar</div>
                <div class="summary-box__value">{{ rupiah($hasil['total_bayar']) }}</div>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Rincian Jadwal Angsuran</h2>
                    <p>Simulasi saja. Jadwal sebenarnya dibuat otomatis saat pengajuan disetujui ketua.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Angsuran ke</th>
                            <th>Tanggal Jatuh Tempo</th>
                            <th class="num">Pokok</th>
                            <th class="num">Bunga</th>
                            <th class="num">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($hasil['angsuran'] as $a)
                            <tr>
                                <td><strong>{{ $a['ke'] }}</strong></td>
                                <td class="nowrap">{{ tanggal_indo($a['tanggal']) }}</td>
                                <td class="num">{{ rupiah($a['pokok']) }}</td>
                                <td class="num">{{ rupiah($a['bunga']) }}</td>
                                <td class="num"><strong>{{ rupiah($a['total']) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="2">Jumlah</th>
                            <th class="num">{{ rupiah($hasil['total_pokok']) }}</th>
                            <th class="num">{{ rupiah($hasil['total_bunga']) }}</th>
                            <th class="num">{{ rupiah($hasil['total_bayar']) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @else
        <div class="card" style="margin-top: 18px;">
            <div class="table-empty">
                <strong>Belum ada simulasi</strong>
                Isi jumlah pinjaman, tenor, jenis bunga, dan bunga per tahun, lalu tekan <strong>Hitung Simulasi</strong>.
            </div>
        </div>
    @endif
@endsection
