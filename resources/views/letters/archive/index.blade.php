@extends('layouts.app')

@section('title', 'Arsip Surat')
@section('crumb', 'Persuratan / Arsip Surat')

@section('content')
    <div class="page-head">
        <div>
            <h1>Arsip Surat</h1>
            <p class="page-head__sub">Daftar gabungan surat masuk dan surat keluar. Saring berdasarkan tahun, jenis, status, atau kata kunci, lalu unduh berkas atau ekspor CSV.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('letters.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Persuratan</a>
            <a href="{{ route('letters.archive.export', request()->query()) }}" class="btn btn--primary"><x-icon name="download" /> Ekspor CSV</a>
        </div>
    </div>

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Total (filter)</div>
            <div class="summary-box__value">{{ angka($total) }}</div>
            <div class="summary-box__note">Gabungan surat masuk dan keluar</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Surat Keluar</div>
            <div class="summary-box__value">{{ angka($ringkasan['keluar']) }}</div>
            <div class="summary-box__note">Bernomor surat otomatis</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Surat Masuk</div>
            <div class="summary-box__value">{{ angka($ringkasan['masuk']) }}</div>
            <div class="summary-box__note">Bernomor agenda otomatis</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Arsip Permanen</div>
            <div class="summary-box__value">{{ angka($ringkasan['permanen']) }}</div>
            <div class="summary-box__note">Sisanya mengikuti jadwal retensi</div>
        </div>
    </div>

    <div class="card mt-4">
        <form method="GET" action="{{ route('letters.archive.index') }}" class="filter-bar">
            <div class="field field--search">
                <label for="q">Cari arsip</label>
                <div class="search-input">
                    <x-icon name="search" />
                    <input type="text" id="q" name="q" value="{{ $filter['q'] }}" class="input" placeholder="Nomor, perihal, pengirim, tujuan, atau ringkasan">
                </div>
            </div>
            <div class="field">
                <label for="tahun">Tahun</label>
                <select id="tahun" name="tahun" class="select">
                    <option value="0">Semua tahun</option>
                    @foreach ($tahunOptions as $t)
                        <option value="{{ $t }}" @selected($filter['tahun'] === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="jenis">Jenis Arsip</label>
                <select id="jenis" name="jenis" class="select">
                    <option value="">Semua jenis</option>
                    <option value="keluar" @selected($filter['jenis'] === 'keluar')>Surat Keluar</option>
                    <option value="masuk" @selected($filter['jenis'] === 'masuk')>Surat Masuk</option>
                </select>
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
            <button type="submit" class="btn btn--primary">Terapkan</button>
            @if ($filter['q'] !== '' || $filter['tahun'] > 0 || $filter['jenis'] !== '' || $filter['status'] !== '')
                <a href="{{ route('letters.archive.index') }}" class="btn btn--ghost">Reset</a>
            @endif
        </form>

        @if ($arsip->isEmpty())
            <div class="table-empty">
                <strong>Arsip surat tidak ditemukan</strong>
                @if ($filter['q'] !== '' || $filter['tahun'] > 0 || $filter['jenis'] !== '' || $filter['status'] !== '')
                    Ubah kata kunci atau filter pencarian Anda.
                @else
                    Surat masuk dan surat keluar yang sudah dicatat akan tampil di arsip ini.
                @endif
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Jenis &amp; Nomor</th>
                            <th>Tanggal</th>
                            <th>Perihal &amp; Pihak</th>
                            <th>Status</th>
                            <th>Ketentuan Arsip</th>
                            <th>Berkas</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($arsip as $baris)
                            <tr>
                                <td>
                                    <a href="{{ $baris['detail_url'] }}" class="table__name">{{ $baris['nomor'] }}</a>
                                    <span class="table__sub">{{ $baris['jenis_label'] }} &middot; {{ $baris['tipe_label'] }}</span>
                                </td>
                                <td class="nowrap">{{ tanggal_indo($baris['tanggal']) }}</td>
                                <td>
                                    {{ $baris['perihal'] }}
                                    <span class="table__sub">{{ $baris['pihak'] }}</span>
                                </td>
                                <td><span class="badge badge--{{ $baris['status_badge'] }}">{{ $baris['status_label'] }}</span></td>
                                <td>
                                    @if ($baris['arsip_permanen'])
                                        <span class="badge badge--permanen">Permanen</span>
                                    @elseif ($baris['retensi_sampai'])
                                        <span class="badge badge--retensi">Retensi</span>
                                        <span class="table__sub">Sampai {{ tanggal_indo($baris['retensi_sampai']) }}</span>
                                    @else
                                        <span class="text-muted">Belum ditentukan</span>
                                    @endif

                                    @can('letters.manage')
                                        <details class="retensi-detail">
                                            <summary>Atur</summary>
                                            <form method="POST" action="{{ route('letters.archive.retention') }}" class="retensi-form">
                                                @csrf
                                                <input type="hidden" name="jenis" value="{{ $baris['jenis_arsip'] }}">
                                                <input type="hidden" name="id" value="{{ $baris['id'] }}">
                                                <label class="checkbox">
                                                    <input type="checkbox" name="arsip_permanen" value="1" @checked($baris['arsip_permanen'])> Arsip permanen
                                                </label>
                                                <label for="retensi-{{ $baris['jenis_arsip'] }}-{{ $baris['id'] }}" class="text-muted" style="font-size: 12px;">Retensi sampai</label>
                                                <input type="date" id="retensi-{{ $baris['jenis_arsip'] }}-{{ $baris['id'] }}" name="retensi_sampai"
                                                       value="{{ $baris['retensi_sampai']?->format('Y-m-d') }}" class="input">
                                                <button type="submit" class="btn btn--ghost btn--sm">Simpan</button>
                                            </form>
                                        </details>
                                    @endcan
                                </td>
                                <td>
                                    @if ($baris['unduh_url'])
                                        <a href="{{ $baris['unduh_url'] }}" class="btn btn--ghost btn--sm"><x-icon name="download" /> Unduh</a>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ $baris['detail_url'] }}" class="btn btn--ghost btn--sm"><x-icon name="eye" /> Detail</a>
                                        @if ($baris['print_url'])
                                            <a href="{{ $baris['print_url'] }}" class="btn btn--ghost btn--sm" target="_blank" rel="noopener"><x-icon name="printer" /> Cetak</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $arsip->links('partials.pagination') }}
        @endif
    </div>
@endsection
