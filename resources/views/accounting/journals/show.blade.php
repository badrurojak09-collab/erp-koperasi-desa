@extends('layouts.app')

@section('title', 'Detail Jurnal ' . $jurnal->nomor)
@section('crumb', 'Kas & Akuntansi / Jurnal / ' . $jurnal->nomor)

@section('content')
    <div class="page-head">
        <div>
            <h1>Detail Jurnal</h1>
            <p class="page-head__sub">{{ $jurnal->nomor }} &middot; {{ tanggal_indo($jurnal->tanggal) }} &middot; {{ $jurnal->sumberLabel() }}</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('accounting.journals.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Jurnal Umum</a>
            @can('accounting.journal')
                <a href="{{ route('accounting.journals.create') }}" class="btn btn--ghost"><x-icon name="plus" /> Jurnal Manual</a>
            @endcan
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="grid grid--2" style="align-items: start;">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Informasi Jurnal</h2>
                    <p>Jurnal tidak dapat dihapus. Gunakan jurnal balik untuk mengoreksi.</p>
                </div>
            </div>
            <dl class="dl">
                <div><dt>Nomor Jurnal</dt><dd><strong>{{ $jurnal->nomor }}</strong></dd></div>
                <div><dt>Tanggal</dt><dd>{{ tanggal_indo($jurnal->tanggal) }}</dd></div>
                <div><dt>Sumber</dt><dd>{{ $jurnal->sumberLabel() }}</dd></div>
                <div><dt>Referensi</dt><dd>{{ $jurnal->referensi ?: '-' }}</dd></div>
                <div><dt>Keterangan</dt><dd>{{ $jurnal->keterangan ?: '-' }}</dd></div>
                <div><dt>Pembuat</dt><dd>{{ $jurnal->creator?->name ?? 'Sistem' }}</dd></div>
                <div>
                    <dt>Status</dt>
                    <dd>
                        @if ($sudahDibalik)
                            <span class="badge badge--dibatalkan">Dibalik</span>
                        @else
                            <span class="badge badge--sah">Sah</span>
                        @endif
                    </dd>
                </div>
                @if ($jurnal->jurnalAsal)
                    <div>
                        <dt>Jurnal Asal (yang dibalik)</dt>
                        <dd><a href="{{ route('accounting.journals.show', $jurnal->jurnalAsal) }}">{{ $jurnal->jurnalAsal->nomor }}</a></dd>
                    </div>
                @endif
                @if ($jurnal->jurnalBalik)
                    <div>
                        <dt>Jurnal Balik</dt>
                        <dd>
                            <a href="{{ route('accounting.journals.show', $jurnal->jurnalBalik) }}">{{ $jurnal->jurnalBalik->nomor }}</a>
                            <span class="hint">({{ $jurnal->jurnalBalik->creator?->name ?? 'Sistem' }}, {{ tanggal_indo($jurnal->jurnalBalik->tanggal) }})</span>
                        </dd>
                    </div>
                @endif
            </dl>
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Rincian Debit &amp; Kredit</h2>
                    <p>Total debit harus sama dengan total kredit.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Akun</th><th class="num">Debit</th><th class="num">Kredit</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($jurnal->lines as $l)
                            <tr>
                                <td>
                                    {{ $l->account?->kode }} — {{ $l->account?->nama }}
                                    @if ($l->keterangan)<span class="table__sub">{{ $l->keterangan }}</span>@endif
                                </td>
                                <td class="num">{{ (float) $l->debit > 0 ? rupiah($l->debit) : '-' }}</td>
                                <td class="num">{{ (float) $l->kredit > 0 ? rupiah($l->kredit) : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th>Jumlah</th>
                            <th class="num">{{ rupiah($jurnal->totalDebit()) }}</th>
                            <th class="num">{{ rupiah($jurnal->totalKredit()) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @can('accounting.journal')
                @unless ($sudahDibalik)
                    <div class="info-box">
                        <strong>Koreksi dengan jurnal balik:</strong> sistem membuat jurnal baru dengan debit dan kredit ditukar, jurnal asli tetap tersimpan.
                    </div>
                    <form method="POST" action="{{ route('accounting.journals.reverse', $jurnal) }}" style="margin-top: 12px;">
                        @csrf
                        <div class="field">
                            <label for="alasan">Alasan Pembalikan</label>
                            <textarea id="alasan" name="alasan" class="textarea" maxlength="500" placeholder="Contoh: Salah input akun biaya listrik" required>{{ old('alasan') }}</textarea>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn--danger" data-confirm-button="Buat jurnal balik untuk {{ $jurnal->nomor }}?">
                                <x-icon name="edit" /> Buat Jurnal Balik
                            </button>
                        </div>
                    </form>
                @endunless
            @endcan
        </div>
    </div>
@endsection
