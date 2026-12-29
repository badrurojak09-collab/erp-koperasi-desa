@extends('layouts.app')

@section('title', 'Tutup Buku & Saldo Awal')
@section('crumb', 'Kas & Akuntansi / Tutup Buku')

@section('content')
    <div class="page-head">
        <div>
            <h1>Tutup Buku &amp; Saldo Awal</h1>
            <p class="page-head__sub">Kunci periode tahun buku dan pindahkan laba/rugi ke akun SHU, serta catat saldo awal akun neraca saat pertama memakai aplikasi.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('accounting.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="grid grid--2" style="align-items: start;">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Penutupan Tahun Buku</h2>
                    <p>Setelah ditutup, periode tidak bisa diisi transaksi atau jurnal baru. Laba/rugi dipindahkan ke akun SHU Tahun Berjalan ({{ \App\Services\AccountingService::SHU_TAHUN_BERJALAN }}).</p>
                </div>
            </div>
            <form method="POST" action="{{ route('accounting.closing.store') }}" novalidate>
                @csrf
                <div class="form-grid">
                    <div class="field">
                        <label for="tahun">Tahun Buku</label>
                        <input type="number" id="tahun" name="tahun" value="{{ old('tahun', $tahunBuku) }}" class="input" min="2000" max="2100" required>
                    </div>
                    <div class="field">
                        <label for="tanggal_mulai">Tanggal Mulai Periode</label>
                        <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai', old('tahun', $tahunBuku).'-01-01') }}" class="input" required>
                    </div>
                    <div class="field">
                        <label for="tanggal_selesai">Tanggal Selesai Periode</label>
                        <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ old('tanggal_selesai', old('tahun', $tahunBuku).'-12-31') }}" class="input" required>
                    </div>
                    <div class="field field--full">
                        <label for="catatan">Catatan <span class="opsional label">(opsional)</span></label>
                        <input type="text" id="catatan" name="catatan" value="{{ old('catatan') }}" class="input" maxlength="500">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn--primary" data-confirm-button="Tutup buku periode ini? Setelah ditutup, transaksi di periode tersebut tidak dapat diubah.">
                        <x-icon name="lock" /> Tutup Buku
                    </button>
                </div>
            </form>

            @if ($penutupan->isEmpty())
                <div class="table-empty"><strong>Belum ada periode ditutup</strong>Daftar penutupan tahun buku akan tampil di sini.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Tahun</th><th>Periode</th><th>Jurnal Penutup</th><th>Ditutup Oleh</th></tr></thead>
                        <tbody>
                            @foreach ($penutupan as $p)
                                <tr>
                                    <td><strong>{{ $p->tahun }}</strong></td>
                                    <td class="nowrap">{{ tanggal_indo($p->tanggal_mulai) }} &ndash; {{ tanggal_indo($p->tanggal_selesai) }}</td>
                                    <td>
                                        @if ($p->jurnalPenutup)
                                            <a href="{{ route('accounting.journals.show', $p->jurnalPenutup) }}">{{ $p->jurnalPenutup->nomor }}</a>
                                        @else
                                            &mdash;
                                        @endif
                                    </td>
                                    <td>{{ $p->penutup?->name ?? 'Sistem' }}<span class="table__sub">{{ tanggal_indo($p->created_at) }}</span></td>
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
                    <h2>Saldo Awal Pembukuan</h2>
                    <p>Isi saldo awal akun aset, kewajiban, dan ekuitas. Selisih debit dan kredit otomatis masuk ke akun Modal Awal &amp; Penyertaan ({{ \App\Services\AccountingService::MODAL }}).</p>
                </div>
            </div>

            @if ($sudahSaldoAwal)
                <div class="alert alert--info">
                    <x-icon name="check-circle" />
                    <div>
                        Saldo awal sudah dicatat pada jurnal
                        <a href="{{ route('accounting.journals.show', $jurnalSaldoAwal) }}"><strong>{{ $jurnalSaldoAwal->nomor }}</strong></a>
                        tanggal {{ tanggal_indo($jurnalSaldoAwal->tanggal) }}. Koreksi saldo awal dapat dilakukan lewat jurnal umum manual.
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Akun</th><th class="num">Debit</th><th class="num">Kredit</th></tr></thead>
                        <tbody>
                            @foreach ($jurnalSaldoAwal->lines as $l)
                                <tr>
                                    <td>{{ $l->account?->kode }} — {{ $l->account?->nama }}</td>
                                    <td class="num">{{ (float) $l->debit > 0 ? rupiah($l->debit) : '-' }}</td>
                                    <td class="num">{{ (float) $l->kredit > 0 ? rupiah($l->kredit) : '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <form method="POST" action="{{ route('accounting.opening.store') }}" novalidate>
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="tanggal_awal">Tanggal Saldo Awal</label>
                            <input type="date" id="tanggal_awal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="input" required>
                        </div>
                        <div class="field">
                            <label for="catatan_awal">Catatan <span class="opsional label">(opsional)</span></label>
                            <input type="text" id="catatan_awal" name="catatan" value="{{ old('catatan') }}" class="input" maxlength="255">
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Akun Neraca</th><th class="num">Debit</th><th class="num">Kredit</th></tr></thead>
                            <tbody>
                                @foreach ($akunNeraca as $i => $a)
                                    <tr>
                                        <td>{{ $a->kode }} — {{ $a->nama }}</td>
                                        <td style="width: 170px;">
                                            <input type="hidden" name="saldo[{{ $i }}][account_id]" value="{{ $a->id }}">
                                            <input type="number" name="saldo[{{ $i }}][debit]" value="{{ old('saldo.'.$i.'.debit') }}" min="0" step="100" class="input" placeholder="0">
                                        </td>
                                        <td style="width: 170px;">
                                            <input type="number" name="saldo[{{ $i }}][kredit]" value="{{ old('saldo.'.$i.'.kredit') }}" min="0" step="100" class="input" placeholder="0">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Saldo Awal</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
@endsection
