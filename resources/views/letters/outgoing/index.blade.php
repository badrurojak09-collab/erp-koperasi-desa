@extends('layouts.app')

@section('title', 'Surat Keluar')
@section('crumb', 'Persuratan / Surat Keluar')

@section('content')
    <div class="page-head">
        <div>
            <h1>Surat Keluar</h1>
            <p class="page-head__sub">Surat keluar bernomor otomatis per jenis dan per tahun sesuai format di Pengaturan Persuratan.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('letters.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Persuratan</a>
            @can('letters.manage')
                <a href="{{ route('letters.outgoing.create') }}" class="btn btn--primary"><x-icon name="plus" /> Buat Surat Keluar</a>
            @endcan
        </div>
    </div>

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Total (filter)</div>
            <div class="summary-box__value">{{ angka($ringkasan['total']) }}</div>
            <div class="summary-box__note">{{ angka($ringkasan['diarsipkan']) }} diarsipkan</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Draf</div>
            <div class="summary-box__value">{{ angka($ringkasan['draf']) }}</div>
            <div class="summary-box__note">Belum ditandatangani</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Ditandatangani</div>
            <div class="summary-box__value">{{ angka($ringkasan['ditandatangani']) }}</div>
            <div class="summary-box__note">Siap dikirim</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Terkirim</div>
            <div class="summary-box__value">{{ angka($ringkasan['terkirim']) }}</div>
            <div class="summary-box__note">Sudah memiliki tanggal kirim</div>
        </div>
    </div>

    <div class="card mt-4">
        <form method="GET" action="{{ route('letters.outgoing.index') }}" class="filter-bar">
            <div class="field field--search">
                <label for="q">Cari surat</label>
                <div class="search-input">
                    <x-icon name="search" />
                    <input type="text" id="q" name="q" value="{{ $filter['q'] }}" class="input" placeholder="Nomor, perihal, tujuan, atau tembusan">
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
                <label for="jenis">Jenis Surat</label>
                <select id="jenis" name="jenis" class="select">
                    <option value="">Semua jenis</option>
                    @foreach ($jenisOptions as $j)
                        <option value="{{ $j->kode }}" @selected($filter['jenis'] === $j->kode)>{{ $j->nama }}</option>
                    @endforeach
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
                <a href="{{ route('letters.outgoing.index') }}" class="btn btn--ghost">Reset</a>
            @endif
        </form>

        @if ($daftar->isEmpty())
            <div class="table-empty">
                <strong>Belum ada surat keluar</strong>
                @if ($filter['q'] !== '' || $filter['tahun'] > 0 || $filter['jenis'] !== '' || $filter['status'] !== '')
                    Tidak ada surat yang cocok dengan filter. Ubah kata kunci atau filter pencarian.
                @else
                    Buat surat keluar pertama. Nomor surat akan dibuat otomatis dan Anda dapat memilih template siap pakai.
                @endif
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nomor &amp; Jenis</th>
                            <th>Tanggal Surat</th>
                            <th>Perihal &amp; Tujuan</th>
                            <th>Penandatangan</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftar as $s)
                            <tr>
                                <td>
                                    <a href="{{ route('letters.outgoing.show', $s) }}" class="table__name">{{ $s->nomor }}</a>
                                    <span class="table__sub">{{ $s->jenisNama() }} &middot; Klasifikasi {{ $s->kode_klasifikasi ?: '-' }}</span>
                                </td>
                                <td class="nowrap">
                                    {{ tanggal_indo($s->tanggal_surat) }}
                                    @if ($s->tanggal_kirim)
                                        <span class="table__sub">Kirim {{ tanggal_indo($s->tanggal_kirim) }}</span>
                                    @endif
                                </td>
                                <td>
                                    {{ $s->perihal }}
                                    <span class="table__sub">{{ $s->tujuanTipeLabel() }}: {{ $s->tujuan }}</span>
                                </td>
                                <td>
                                    {{ $s->penandatangan_nama }}
                                    <span class="table__sub">{{ $s->penandatangan_jabatan }}</span>
                                </td>
                                <td><span class="badge badge--{{ $s->statusBadge() }}">{{ $s->statusLabel() }}</span></td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('letters.outgoing.show', $s) }}" class="btn btn--ghost btn--sm"><x-icon name="eye" /> Detail</a>
                                        <a href="{{ route('letters.outgoing.print', $s) }}" class="btn btn--ghost btn--sm" target="_blank" rel="noopener"><x-icon name="printer" /> Cetak</a>
                                        @can('letters.manage')
                                            <a href="{{ route('letters.outgoing.edit', $s) }}" class="btn btn--ghost btn--sm" title="Ubah surat"><x-icon name="edit" /></a>
                                        @endcan
                                        @can('letters.sign')
                                            @if ($s->bisaDitandatangani())
                                                <form method="POST" action="{{ route('letters.outgoing.sign', $s) }}" data-confirm="Tandatangani surat {{ $s->nomor }}?">
                                                    @csrf
                                                    <button type="submit" class="btn btn--primary btn--sm" title="Tandatangani surat"><x-icon name="check" /> Tanda Tangani</button>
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
            {{ $daftar->links('partials.pagination') }}
        @endif
    </div>
@endsection
