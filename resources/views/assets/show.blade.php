@extends('layouts.app')

@section('title', 'Aset ' . $aset->kode)
@section('crumb', 'Manajemen Aset / ' . $aset->kode)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $aset->nama }}</h1>
            <p class="page-head__sub">{{ $aset->kode }} &middot; {{ $aset->category?->nama ?? '-' }} &middot; {{ $aset->metodeLabel() }} {{ $aset->umur_ekonomis }} tahun</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('assets.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Daftar Aset</a>
            @can('assets.manage')
                <a href="{{ route('assets.edit', $aset) }}" class="btn btn--ghost"><x-icon name="edit" /> Ubah</a>
            @endcan
            <a href="{{ route('assets.report.print', ['sampai' => now()->toDateString()]) }}" class="btn btn--ghost" target="_blank" rel="noopener"><x-icon name="printer" /> Cetak Laporan</a>
        </div>
    </div>

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Harga Perolehan</div>
            <div class="summary-box__value">{{ rupiah($aset->harga_perolehan) }}</div>
        </div>
        <div class="summary-box summary-box--danger">
            <div class="summary-box__label">Akumulasi Penyusutan</div>
            <div class="summary-box__value">{{ rupiah($akumulasi) }}</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Nilai Buku</div>
            <div class="summary-box__value">{{ rupiah($nilaiBuku) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Status</div>
            <div class="summary-box__value" style="font-size: 20px;">{{ $aset->statusLabel() }}</div>
        </div>
    </div>

    <div class="grid grid--2" style="align-items: start; margin-top: 16px;">
        <div class="card">
            <div class="card__head"><div><h2>Informasi Aset</h2><p>Data perolehan dan penanggung jawab.</p></div></div>
            <dl class="dl">
                <div><dt>Tanggal Perolehan</dt><dd>{{ tanggal_indo($aset->tanggal_perolehan) }}</dd></div>
                <div><dt>Nilai Sisa</dt><dd>{{ rupiah($aset->nilai_sisa) }}</dd></div>
                <div><dt>Metode</dt><dd>{{ $aset->metodeLabel() }}</dd></div>
                <div><dt>Lokasi</dt><dd>{{ $aset->lokasi ?: '-' }}</dd></div>
                <div><dt>Penanggung Jawab</dt><dd>{{ $aset->penanggung_jawab ?: '-' }}</dd></div>
                <div><dt>Keterangan</dt><dd>{{ $aset->keterangan ?: '-' }}</dd></div>
                <div><dt>Dicatat Oleh</dt><dd>{{ $aset->creator?->name ?? 'Sistem' }}</dd></div>
            </dl>
        </div>

        <div class="card">
            <div class="card__head"><div><h2>Riwayat Penyusutan</h2><p>Penyusutan dijalankan per periode di menu Penyusutan per Periode.</p></div></div>
            @if ($aset->depreciations->isEmpty())
                <div class="table-empty"><strong>Belum ada penyusutan</strong>Jalankan penyusutan per periode untuk menghitung beban dan jurnalnya.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Periode</th><th class="num">Beban</th><th class="num">Akumulasi</th><th class="num">Nilai Buku</th><th>Jurnal</th></tr></thead>
                        <tbody>
                            @foreach ($aset->depreciations as $d)
                                <tr>
                                    <td>{{ $d->periode }}</td>
                                    <td class="num">{{ rupiah($d->beban) }}</td>
                                    <td class="num">{{ rupiah($d->akumulasi) }}</td>
                                    <td class="num">{{ rupiah($d->nilai_buku) }}</td>
                                    <td>
                                        @if ($d->journal)
                                            <a href="{{ route('accounting.journals.show', $d->journal) }}">{{ $d->journal->nomor }}</a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card" style="margin-top: 16px;">
        <div class="card__head"><div><h2>Riwayat Mutasi</h2><p>Perbaikan, pindah lokasi, dan disposal aset.</p></div></div>
        @if ($aset->mutations->isEmpty())
            <div class="table-empty"><strong>Belum ada mutasi</strong>Catat perbaikan, pindah lokasi, atau disposal di menu Mutasi.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Tanggal</th><th>Jenis</th><th>Keterangan</th><th class="num">Biaya / Nilai</th><th>Jurnal</th></tr></thead>
                    <tbody>
                        @foreach ($aset->mutations as $m)
                            <tr>
                                <td class="nowrap">{{ tanggal_indo($m->tanggal) }}</td>
                                <td>{{ $m->jenisLabel() }}</td>
                                <td>
                                    {{ $m->keterangan ?: '-' }}
                                    @if ($m->lokasi_baru)<span class="table__sub">Lokasi baru: {{ $m->lokasi_baru }}</span>@endif
                                </td>
                                <td class="num">
                                    @if ($m->jenis === 'perbaikan')
                                        {{ rupiah($m->biaya) }}
                                    @elseif ($m->jenis === 'disposal')
                                        {{ rupiah($m->nilai_jual) }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    @if ($m->journal)
                                        <a href="{{ route('accounting.journals.show', $m->journal) }}">{{ $m->journal->nomor }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
