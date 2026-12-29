@extends('layouts.app')

@section('title', 'Persiapan RAT')
@section('crumb', 'Laporan / RAT')

@section('content')
    <div class="page-head">
        <div>
            <h1>Rapat Anggota Tahunan (RAT)</h1>
            <p class="page-head__sub">Siapkan administrasi RAT per tahun buku dan cetak laporan pertanggungjawaban pengurus berkop.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('reports.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Laporan</a>
            <a href="{{ route('reports.rat.cetak', ['tahun' => $tahun]) }}" class="btn btn--primary" target="_blank" rel="noopener"><x-icon name="printer" /> Cetak Laporan RAT {{ $tahun }}</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="card">
        <form method="GET" action="{{ route('reports.rat.index') }}" class="filter-bar">
            <div class="field">
                <label for="tahun">Tahun Buku</label>
                <select id="tahun" name="tahun" class="select">
                    @foreach ($tahunOptions as $t)
                        <option value="{{ $t }}" @selected($tahun === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn--primary">Tampilkan</button>
        </form>

        <div class="summary-row summary-row--4" style="margin-top: 14px;">
            <div class="summary-box">
                <div class="summary-box__label">Anggota (Aktif / Baru {{ $tahun }})</div>
                <div class="summary-box__value">{{ angka($ringkasan['anggota_aktif']) }} / {{ angka($ringkasan['anggota_baru']) }}</div>
                <div class="hint">Total anggota: {{ angka($ringkasan['total_anggota']) }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-box__label">Total Simpanan Anggota</div>
                <div class="summary-box__value">{{ rupiah($ringkasan['total_simpanan']) }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-box__label">Pinjaman Dicairkan {{ $tahun }}</div>
                <div class="summary-box__value">{{ rupiah($ringkasan['pinjaman_dicairkan']) }}</div>
                <div class="hint">Sisa pinjaman: {{ rupiah($ringkasan['sisa_pinjaman']) }} &middot; Tunggakan: {{ rupiah($ringkasan['tunggakan']) }}</div>
            </div>
            <div class="summary-box {{ $ringkasan['shu'] < 0 ? 'summary-box--danger' : 'summary-box--success' }}">
                <div class="summary-box__label">SHU Tahun Buku {{ $tahun }}</div>
                <div class="summary-box__value">{{ rupiah($ringkasan['shu']) }}</div>
                <div class="hint">
                    Pendapatan {{ rupiah($ringkasan['total_pendapatan']) }} &middot; Beban {{ rupiah($ringkasan['total_beban']) }}
                    @if ($ringkasan['shu_distribusi'])
                        &middot; SHU {{ $ringkasan['shu_final'] ? 'Final' : 'Draf' }}
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid--2" style="align-items: start; margin-top: 18px;">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Persiapan RAT Tahun Buku {{ $tahun }}</h2>
                    <p>Isi jadwal, tempat, dan status persiapan RAT.</p>
                </div>
            </div>
            @can('reports.manage')
                <form method="POST" action="{{ route('reports.rat.simpan') }}" novalidate>
                    @csrf
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <div class="form-grid">
                        <div class="field field--full">
                            <label for="judul">Judul RAT</label>
                            <input type="text" id="judul" name="judul" value="{{ old('judul', $ratTahunIni->judul) }}" class="input" maxlength="180" placeholder="Rapat Anggota Tahunan Tahun Buku {{ $tahun }}">
                        </div>
                        <div class="field">
                            <label for="tanggal_rat">Tanggal RAT</label>
                            <input type="date" id="tanggal_rat" name="tanggal_rat" value="{{ old('tanggal_rat', $ratTahunIni->tanggal_rat?->toDateString()) }}" class="input">
                        </div>
                        <div class="field">
                            <label for="tempat">Tempat</label>
                            <input type="text" id="tempat" name="tempat" value="{{ old('tempat', $ratTahunIni->tempat) }}" class="input" maxlength="150" placeholder="Balai Desa">
                        </div>
                        <div class="field">
                            <label for="status">Status</label>
                            <select id="status" name="status" class="select" required>
                                @foreach ($statusOptions as $kode => $label)
                                    <option value="{{ $kode }}" @selected(old('status', $ratTahunIni->status) === $kode)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field field--full">
                            <label for="catatan">Catatan / Agenda</label>
                            <textarea id="catatan" name="catatan" class="textarea" maxlength="2000" placeholder="Pembacaan laporan pertanggungjawaban, pengesahan SHU, pemilihan pengurus">{{ old('catatan', $ratTahunIni->catatan) }}</textarea>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Persiapan RAT</button>
                    </div>
                </form>
            @else
                <div class="info-box">Anda hanya dapat melihat data RAT. Penyiapan RAT dilakukan oleh Ketua, Bendahara, atau Pengurus.</div>
            @endcan
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Riwayat Persiapan RAT</h2>
                    <p>{{ $rat->count() }} tahun buku tercatat.</p>
                </div>
            </div>
            @if ($rat->isEmpty())
                <div class="table-empty"><strong>Belum ada persiapan RAT</strong>Simpan persiapan RAT untuk tahun buku pertama.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Tahun</th><th>Judul</th><th>Tanggal</th><th>Tempat</th><th>Status</th><th style="text-align:right;">Aksi</th></tr></thead>
                        <tbody>
                            @foreach ($rat as $r)
                                <tr>
                                    <td><strong>{{ $r->tahun }}</strong></td>
                                    <td>{{ $r->judul }}</td>
                                    <td class="nowrap">{{ $r->tanggal_rat ? tanggal_indo($r->tanggal_rat) : '-' }}</td>
                                    <td>{{ $r->tempat ?: '-' }}</td>
                                    <td><span class="badge badge--{{ $r->status === 'terlaksana' ? 'sah' : 'belum' }}">{{ $r->statusLabel() }}</span></td>
                                    <td>
                                        <div class="table__actions">
                                            <a href="{{ route('reports.rat.index', ['tahun' => $r->tahun]) }}" class="btn btn--ghost btn--sm"><x-icon name="eye" /> Buka</a>
                                            <a href="{{ route('reports.rat.cetak', ['tahun' => $r->tahun]) }}" class="btn btn--ghost btn--sm" target="_blank" rel="noopener"><x-icon name="printer" /> Cetak</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
