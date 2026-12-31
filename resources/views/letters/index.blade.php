@extends('layouts.app')

@section('title', 'Persuratan')
@section('crumb', 'Persuratan')

@section('content')
    <div class="page-head">
        <div>
            <h1>Administrasi &amp; Persuratan</h1>
            <p class="page-head__sub">Kelola surat keluar, surat masuk, disposisi, arsip, dan buku agenda koperasi dalam satu tempat.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('letters.agenda.index') }}" class="btn btn--ghost"><x-icon name="clipboard" /> Buku Agenda</a>
            <a href="{{ route('letters.archive.index') }}" class="btn btn--ghost"><x-icon name="box" /> Arsip Surat</a>
            @can('letters.manage')
                <a href="{{ route('letters.incoming.create') }}" class="btn btn--ghost"><x-icon name="download" /> Catat Surat Masuk</a>
                <a href="{{ route('letters.outgoing.create') }}" class="btn btn--primary"><x-icon name="plus" /> Buat Surat Keluar</a>
            @endcan
        </div>
    </div>

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Surat Keluar</div>
            <div class="summary-box__value">{{ angka($ringkasan['keluar']) }}</div>
            <div class="summary-box__note">{{ angka($ringkasan['keluar_draf']) }} draf &middot; {{ angka($ringkasan['keluar_ditandatangani']) }} ditandatangani &middot; {{ angka($ringkasan['keluar_terkirim']) }} terkirim &middot; {{ angka($ringkasan['keluar_diarsipkan']) }} diarsipkan</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Surat Masuk</div>
            <div class="summary-box__value">{{ angka($ringkasan['masuk']) }}</div>
            <div class="summary-box__note">{{ angka($ringkasan['masuk_baru']) }} baru &middot; {{ angka($ringkasan['masuk_diproses']) }} diproses &middot; {{ angka($ringkasan['masuk_selesai']) }} selesai</div>
        </div>
        <div class="summary-box {{ ($ringkasan['masuk_baru'] + $ringkasan['masuk_diproses']) > 0 ? 'summary-box--danger' : 'summary-box--success' }}">
            <div class="summary-box__label">Disposisi Belum Selesai</div>
            <div class="summary-box__value">{{ angka($ringkasan['masuk_baru'] + $ringkasan['masuk_diproses']) }}</div>
            <div class="summary-box__note">Surat masuk yang masih perlu ditindaklanjuti.</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Arsip Permanen</div>
            <div class="summary-box__value">{{ angka($ringkasan['arsip_permanen']) }}</div>
            <div class="summary-box__note">{{ angka($jumlahJenis) }} jenis surat &middot; {{ angka($jumlahTemplate) }} template siap pakai</div>
        </div>
    </div>

    <div class="grid grid--2 mt-4" style="align-items: start;">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Surat Keluar Terbaru</h2>
                    <p>Lima surat keluar dengan tanggal surat terakhir.</p>
                </div>
                <a href="{{ route('letters.outgoing.index') }}" class="card__link">Lihat semua &rarr;</a>
            </div>
            @if ($keluarTerbaru->isEmpty())
                <div class="table-empty">
                    <strong>Belum ada surat keluar</strong>
                    Buat surat keluar pertama dengan nomor otomatis dan template siap pakai.
                </div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>Nomor &amp; Perihal</th><th>Tanggal</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($keluarTerbaru as $s)
                                <tr>
                                    <td>
                                        <a href="{{ route('letters.outgoing.show', $s) }}" class="table__name">{{ $s->nomor }}</a>
                                        <span class="table__sub">{{ $s->perihal }} &middot; {{ $s->jenisNama() }}</span>
                                    </td>
                                    <td class="nowrap">{{ tanggal_indo($s->tanggal_surat) }}</td>
                                    <td><span class="badge badge--{{ $s->statusBadge() }}">{{ $s->statusLabel() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Surat Masuk Terbaru</h2>
                    <p>Lima surat masuk dengan tanggal terima terakhir.</p>
                </div>
                <a href="{{ route('letters.incoming.index') }}" class="card__link">Lihat semua &rarr;</a>
            </div>
            @if ($masukTerbaru->isEmpty())
                <div class="table-empty">
                    <strong>Belum ada surat masuk</strong>
                    Catat surat masuk beserta disposisi agar mudah ditindaklanjuti.
                </div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>Agenda &amp; Pengirim</th><th>Tanggal Terima</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($masukTerbaru as $s)
                                <tr>
                                    <td>
                                        <a href="{{ route('letters.incoming.show', $s) }}" class="table__name">{{ $s->nomor_agenda }}</a>
                                        <span class="table__sub">{{ $s->pengirim }} &middot; {{ \Illuminate\Support\Str::limit($s->perihal, 55) }}</span>
                                    </td>
                                    <td class="nowrap">{{ tanggal_indo($s->tanggal_terima) }}</td>
                                    <td><span class="badge badge--{{ $s->statusBadge() }}">{{ $s->statusLabel() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card mt-4">
        <div class="card__head">
            <div>
                <h2>Menu Persuratan</h2>
                <p>Pintasan ke seluruh layanan administrasi surat.</p>
            </div>
        </div>
        <div class="btn-row" style="flex-wrap: wrap;">
            <a href="{{ route('letters.outgoing.index') }}" class="btn btn--ghost"><x-icon name="upload" /> Surat Keluar</a>
            <a href="{{ route('letters.incoming.index') }}" class="btn btn--ghost"><x-icon name="download" /> Surat Masuk</a>
            <a href="{{ route('letters.archive.index') }}" class="btn btn--ghost"><x-icon name="box" /> Arsip Surat</a>
            <a href="{{ route('letters.agenda.index') }}" class="btn btn--ghost"><x-icon name="clipboard" /> Buku Agenda Surat</a>
            @can('letters.manage')
                <a href="{{ route('letters.types.index') }}" class="btn btn--ghost"><x-icon name="settings" /> Jenis Surat</a>
            @endcan
            @can('letters.settings')
                <a href="{{ route('settings.persuratan.index') }}" class="btn btn--ghost"><x-icon name="edit" /> Pengaturan Persuratan</a>
            @endcan
        </div>
    </div>
@endsection
