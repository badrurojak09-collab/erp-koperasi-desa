@extends('layouts.app')

@section('title', 'Mutasi Aset')
@section('crumb', 'Manajemen Aset / Mutasi')

@section('content')
    <div class="page-head">
        <div>
            <h1>Mutasi Aset</h1>
            <p class="page-head__sub">Catat perbaikan (beban + jurnal), pindah lokasi, dan disposal aset (jurnal pelepasan aset).</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('assets.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Daftar Aset</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="grid grid--2" style="align-items: start;">
        <div class="card">
            <div class="card__head"><div><h2>Catat Mutasi Baru</h2><p>Pilih jenis mutasi; isian yang relevan saja yang perlu diisi.</p></div></div>
            @can('assets.manage')
                <form method="POST" action="{{ route('assets.mutations.store') }}" novalidate>
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="asset_id">Aset Aktif</label>
                            <select id="asset_id" name="asset_id" class="select" required>
                                <option value="">— Pilih aset —</option>
                                @foreach ($aset as $a)
                                    <option value="{{ $a->id }}" @selected((int) old('asset_id') === $a->id)>{{ $a->kode }} — {{ $a->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="jenis">Jenis Mutasi</label>
                            <select id="jenis" name="jenis" class="select" data-toggle-target="[data-mutasi-biaya],[data-mutasi-lokasi],[data-mutasi-jual]" data-show-values="perbaikan,pindah_lokasi,disposal" required>
                                @foreach ($jenis as $kode => $label)
                                    <option value="{{ $kode }}" @selected(old('jenis') === $kode)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="tanggal">Tanggal</label>
                            <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="input" required>
                        </div>
                        <div class="field" data-toggle-target="[data-mutasi-biaya]" data-show-values="perbaikan">
                            <label for="biaya">Biaya Perbaikan</label>
                            <input type="number" id="biaya" name="biaya" value="{{ old('biaya') }}" min="1" step="100" class="input" placeholder="0">
                        </div>
                        <div class="field" data-mutasi-lokasi>
                            <label for="lokasi_baru">Lokasi Baru</label>
                            <input type="text" id="lokasi_baru" name="lokasi_baru" value="{{ old('lokasi_baru') }}" class="input" maxlength="150">
                        </div>
                        <div class="field" data-mutasi-jual>
                            <label for="nilai_jual">Nilai Jual (0 bila dihapus)</label>
                            <input type="number" id="nilai_jual" name="nilai_jual" value="{{ old('nilai_jual') }}" min="0" step="100" class="input" placeholder="0">
                        </div>
                        <div class="field field--full">
                            <label for="keterangan">Keterangan</label>
                            <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan') }}" class="input" maxlength="255">
                        </div>
                    </div>
                    <div class="info-box">Disposal tidak dapat dibatalkan dari aplikasi. Pastikan nilai jual dan tanggal sudah benar.</div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary" data-confirm-button="Simpan mutasi aset ini?"><x-icon name="check" /> Simpan Mutasi</button>
                    </div>
                </form>
            @endcan
        </div>

        <div class="card">
            <div class="card__head"><div><h2>Riwayat Mutasi</h2><p>{{ $mutasi->total() }} catatan.</p></div></div>
            @if ($mutasi->isEmpty())
                <div class="table-empty"><strong>Belum ada mutasi</strong>Riwayat perbaikan, pindah lokasi, dan disposal tampil di sini.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Tanggal</th><th>Aset</th><th>Jenis</th><th>Keterangan</th><th class="num">Biaya / Nilai</th><th>Jurnal</th></tr></thead>
                        <tbody>
                            @foreach ($mutasi as $m)
                                <tr>
                                    <td class="nowrap">{{ tanggal_indo($m->tanggal) }}</td>
                                    <td>{{ $m->asset?->kode }}<span class="table__sub">{{ $m->asset?->nama }}</span></td>
                                    <td><span class="badge badge--belum">{{ ucfirst(str_replace('_', ' ', $m->jenis)) }}</span></td>
                                    <td>
                                        {{ $m->keterangan ?: '-' }}
                                        @if ($m->lokasi_baru)<span class="table__sub">&rarr; {{ $m->lokasi_baru }}</span>@endif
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
                {{ $mutasi->links('partials.pagination') }}
            @endif
        </div>
    </div>
@endsection
