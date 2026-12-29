@extends('layouts.app')

@section('title', 'Kategori Aset')
@section('crumb', 'Manajemen Aset / Kategori')

@section('content')
    <div class="page-head">
        <div>
            <h1>Kategori Aset</h1>
            <p class="page-head__sub">Kategori menentukan umur ekonomis dan metode penyusutan bawaan untuk aset baru.</p>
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
            <div class="card__head"><div><h2>Tambah Kategori</h2><p>Contoh: Peralatan Kantor (garis lurus 5 tahun), Kendaraan (saldo menurun 8 tahun).</p></div></div>
            @can('assets.manage')
                <form method="POST" action="{{ route('assets.categories.store') }}" novalidate>
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="kode">Kode Kategori</label>
                            <input type="text" id="kode" name="kode" value="{{ old('kode') }}" class="input" maxlength="20" placeholder="AST-KTR" required>
                        </div>
                        <div class="field">
                            <label for="nama">Nama Kategori</label>
                            <input type="text" id="nama" name="nama" value="{{ old('nama') }}" class="input" maxlength="120" placeholder="Peralatan Kantor" required>
                        </div>
                        <div class="field">
                            <label for="umur_ekonomis">Umur Ekonomis (tahun)</label>
                            <input type="number" id="umur_ekonomis" name="umur_ekonomis" value="{{ old('umur_ekonomis', 5) }}" min="1" max="50" class="input" required>
                        </div>
                        <div class="field">
                            <label for="metode">Metode Penyusutan</label>
                            <select id="metode" name="metode" class="select" required>
                                @foreach ($metode as $kode => $label)
                                    <option value="{{ $kode }}" @selected(old('metode') === $kode)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field field--full">
                            <label for="keterangan">Keterangan <span class="opsional label">(opsional)</span></label>
                            <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan') }}" class="input" maxlength="255">
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Kategori</button>
                    </div>
                </form>
            @endcan
        </div>

        <div class="card">
            <div class="card__head"><div><h2>Daftar Kategori</h2><p>{{ $kategori->count() }} kategori aset.</p></div></div>
            @if ($kategori->isEmpty())
                <div class="table-empty"><strong>Belum ada kategori</strong>Tambahkan kategori terlebih dahulu sebelum mencatat aset.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Kode</th><th>Nama</th><th class="num">Umur</th><th>Metode</th><th>Tarif/Tahun</th><th class="num">Aset</th><th style="text-align:right;">Aksi</th></tr></thead>
                        <tbody>
                            @foreach ($kategori as $k)
                                <tr>
                                    <td><strong>{{ $k->kode }}</strong></td>
                                    <td>{{ $k->nama }}</td>
                                    <td class="num">{{ $k->umur_ekonomis }} th</td>
                                    <td>{{ $k->metodeLabel() }}</td>
                                    <td>{{ angka($k->tarifTahunan(), 2) }}%</td>
                                    <td class="num">{{ angka($k->assets_count) }}</td>
                                    <td>
                                        <div class="table__actions">
                                            @can('assets.manage')
                                                <a href="{{ route('assets.categories.edit', $k) }}" class="btn btn--ghost btn--sm"><x-icon name="edit" /> Ubah</a>
                                            @endcan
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
