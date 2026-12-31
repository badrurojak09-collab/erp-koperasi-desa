@extends('layouts.app')

@section('title', 'Buku Kas & Bank')
@section('crumb', 'Kas & Bank')

@section('content')
    <div class="page-head">
        <div>
            <h1>Buku Kas &amp; Bank</h1>
            <p class="page-head__sub">Ringkasan saldo kas dan bank, mutasi hari ini, transfer antar akun, serta rekonsiliasi bank yang belum selesai.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('cashbank.book') }}" class="btn btn--ghost"><x-icon name="savings" /> Buku Kas / Bank</a>
            @can('cashbank.transfer')
                <a href="{{ route('cashbank.transfers.create') }}" class="btn btn--primary"><x-icon name="plus" /> Transfer Antar Kas</a>
            @endcan
        </div>
    </div>

    <div class="summary-row summary-row--4">
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Total Saldo Kas &amp; Bank</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['total_saldo']) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Mutasi Hari Ini (Masuk)</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['mutasi_debit']) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Mutasi Hari Ini (Keluar)</div>
            <div class="summary-box__value">{{ rupiah($ringkasan['mutasi_kredit']) }}</div>
        </div>
        <div class="summary-box {{ $ringkasan['jumlah_rekonsiliasi_draf'] > 0 ? 'summary-box--danger' : '' }}">
            <div class="summary-box__label">Rekonsiliasi Belum Selesai</div>
            <div class="summary-box__value">{{ angka($ringkasan['jumlah_rekonsiliasi_draf']) }}</div>
        </div>
    </div>

    <div class="grid grid--2" style="align-items: start; margin-top: 18px;">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Saldo per Akun Kas &amp; Bank</h2>
                    <p>Saldo menurut buku sampai {{ tanggal_indo($ringkasan['tanggal']) }}.</p>
                </div>
                <a href="{{ route('cashbank.accounts.index') }}" class="card__link">Kelola Akun &rarr;</a>
            </div>
            @if (count($ringkasan['saldo_per_akun']) === 0)
                <div class="table-empty"><strong>Belum ada akun kas/bank</strong>Buka Bagan Akun dan tandai akun sebagai kas/bank.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Akun</th><th>Rekening</th><th class="num">Saldo</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($ringkasan['saldo_per_akun'] as $row)
                                <tr>
                                    <td>
                                        <span class="table__name">{{ $row['akun']->kode }} — {{ $row['akun']->nama }}</span>
                                        <span class="table__sub">
                                            @if ($row['pengaturan']?->bank) {{ $row['pengaturan']->bank }} @endif
                                            @if ($row['pengaturan']?->nomor_rekening) &middot; {{ $row['pengaturan']->nomor_rekening }} @endif
                                        </span>
                                    </td>
                                    <td>{{ $row['pengaturan']?->nama_pemilik ?: '-' }}</td>
                                    <td class="num"><strong>{{ rupiah($row['saldo']) }}</strong></td>
                                    <td>
                                        <a href="{{ route('cashbank.book', ['akun_id' => $row['akun']->id]) }}" class="btn btn--ghost btn--sm">Buku</a>
                                    </td>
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
                    <h2>Rekonsiliasi Terakhir Belum Selesai</h2>
                    <p>{{ angka($ringkasan['jumlah_rekonsiliasi_draf']) }} rekonsiliasi berstatus draf.</p>
                </div>
                <a href="{{ route('cashbank.reconciliations.index') }}" class="card__link">Riwayat &rarr;</a>
            </div>
            @if ($ringkasan['rekonsiliasi_belum_selesai']->isEmpty())
                <div class="table-empty"><strong>Tidak ada rekonsiliasi draf</strong>Semua rekonsiliasi bank sudah selesai.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Nomor</th><th>Akun</th><th>Tanggal</th><th class="num">Selisih</th></tr></thead>
                        <tbody>
                            @foreach ($ringkasan['rekonsiliasi_belum_selesai'] as $r)
                                <tr>
                                    <td>
                                        <span class="table__name">{{ $r->nomor }}</span>
                                        <span class="table__sub"><span class="badge badge--{{ $r->statusBadge() }}">{{ $r->statusLabel() }}</span></span>
                                    </td>
                                    <td>{{ $r->account?->nama ?? '-' }}</td>
                                    <td class="nowrap">{{ tanggal_indo($r->tanggal) }}</td>
                                    <td class="num">{{ rupiah($r->selisih) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card" style="margin-top: 18px;">
        <div class="card__head">
            <div>
                <h2>Transfer Antar Kas/Bank Terbaru</h2>
                <p>Mutasi perpindahan saldo antarakun kas dan bank.</p>
            </div>
            <a href="{{ route('cashbank.transfers.index') }}" class="card__link">Semua transfer &rarr;</a>
        </div>
        @if ($transferTerbaru->isEmpty())
            <div class="table-empty"><strong>Belum ada transfer</strong>Transfer antar kas/bank akan tampil di sini.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Nomor</th><th>Tanggal</th><th>Dari</th><th>Ke</th><th class="num">Jumlah</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @foreach ($transferTerbaru as $t)
                            <tr>
                                <td><span class="table__name">{{ $t->nomor }}</span></td>
                                <td class="nowrap">{{ tanggal_indo($t->tanggal) }}</td>
                                <td>{{ $t->dariAkun?->nama ?? '-' }}</td>
                                <td>{{ $t->keAkun?->nama ?? '-' }}</td>
                                <td class="num">{{ rupiah($t->jumlah) }}</td>
                                <td><a href="{{ route('cashbank.transfers.show', $t) }}" class="btn btn--ghost btn--sm">Lihat</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
