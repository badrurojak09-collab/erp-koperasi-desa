@extends('layouts.app')

@section('title', 'Surat Masuk')
@section('crumb', 'Persuratan / Surat Masuk')

@section('content')
    <div class="page-head">
        <div>
            <h1>Surat Masuk</h1>
            <p class="page-head__sub">Catat surat masuk dengan nomor agenda otomatis, lalu teruskan disposisi kepada pengurus atau petugas yang dituju.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('letters.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Persuratan</a>
            @can('letters.manage')
                <a href="{{ route('letters.incoming.create') }}" class="btn btn--primary"><x-icon name="plus" /> Catat Surat Masuk</a>
            @endcan
        </div>
    </div>

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Total (filter)</div>
            <div class="summary-box__value">{{ angka($ringkasan['total']) }}</div>
            <div class="summary-box__note">Seluruh surat masuk tercatat</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Baru</div>
            <div class="summary-box__value">{{ angka($ringkasan['baru']) }}</div>
            <div class="summary-box__note">Belum ditindaklanjuti</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Diproses</div>
            <div class="summary-box__value">{{ angka($ringkasan['diproses']) }}</div>
            <div class="summary-box__note">Sedang ditangani penerima disposisi</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Selesai</div>
            <div class="summary-box__value">{{ angka($ringkasan['selesai']) }}</div>
            <div class="summary-box__note">Sudah ditindaklanjuti</div>
        </div>
    </div>

    <div class="card mt-4">
        <form method="GET" action="{{ route('letters.incoming.index') }}" class="filter-bar">
            <div class="field field--search">
                <label for="q">Cari surat masuk</label>
                <div class="search-input">
                    <x-icon name="search" />
                    <input type="text" id="q" name="q" value="{{ $filter['q'] }}" class="input" placeholder="Nomor agenda, nomor surat, pengirim, perihal, atau ringkasan">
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
                <label for="status">Status Disposisi</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua status</option>
                    @foreach ($statusOptions as $kode => $label)
                        <option value="{{ $kode }}" @selected($filter['status'] === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
            @if ($filter['q'] !== '' || $filter['tahun'] > 0 || $filter['jenis'] !== '' || $filter['status'] !== '')
                <a href="{{ route('letters.incoming.index') }}" class="btn btn--ghost">Reset</a>
            @endif
        </form>

        @if ($daftar->isEmpty())
            <div class="table-empty">
                <strong>Belum ada surat masuk</strong>
                @if ($filter['q'] !== '' || $filter['tahun'] > 0 || $filter['jenis'] !== '' || $filter['status'] !== '')
                    Tidak ada surat masuk yang cocok dengan filter. Ubah kata kunci atau filter pencarian.
                @else
                    Catat surat masuk pertama agar nomor agenda, disposisi, dan arsipnya tercatat rapi.
                @endif
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nomor Agenda</th>
                            <th>Surat Asli</th>
                            <th>Pengirim &amp; Perihal</th>
                            <th>Disposisi</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftar as $s)
                            @php $d = $s->disposisi->first(); @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('letters.incoming.show', $s) }}" class="table__name">{{ $s->nomor_agenda }}</a>
                                    <span class="table__sub">Terima {{ tanggal_indo($s->tanggal_terima) }} &middot; {{ $s->jenisNama() }}</span>
                                </td>
                                <td>
                                    {{ $s->nomor_surat }}
                                    <span class="table__sub">{{ tanggal_indo($s->tanggal_surat) }}</span>
                                </td>
                                <td>
                                    {{ $s->pengirim }}
                                    <span class="table__sub">{{ \Illuminate\Support\Str::limit($s->perihal, 70) }}</span>
                                </td>
                                <td>
                                    @if ($d)
                                        {{ $d->penerima?->name ?? 'Penerima dihapus' }}
                                        <span class="table__sub">{{ \Illuminate\Support\Str::limit($d->instruksi, 55) }}</span>
                                    @else
                                        <span class="text-muted">Belum ada disposisi</span>
                                    @endif
                                </td>
                                <td><span class="badge badge--{{ $s->statusBadge() }}">{{ $s->statusLabel() }}</span></td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('letters.incoming.show', $s) }}" class="btn btn--ghost btn--sm"><x-icon name="eye" /> Detail</a>
                                        @if ($s->berkas_path)
                                            <a href="{{ route('letters.incoming.attachment', $s) }}" class="btn btn--ghost btn--sm" title="Unduh berkas"><x-icon name="download" /></a>
                                        @endif
                                        @can('letters.manage')
                                            <a href="{{ route('letters.incoming.edit', $s) }}" class="btn btn--ghost btn--sm" title="Ubah surat"><x-icon name="edit" /></a>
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
