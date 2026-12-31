@extends('layouts.app')

@section('title', 'Jenis Surat')
@section('crumb', 'Persuratan / Jenis Surat')

@section('content')
    <div class="page-head">
        <div>
            <h1>Jenis Surat</h1>
            <p class="page-head__sub">Kelola jenis surat beserta kode klasifikasinya. Nomor surat keluar dihitung per jenis dan per tahun.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('letters.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Persuratan</a>
            @can('letters.settings')
                <a href="{{ route('settings.persuratan.index') }}" class="btn btn--ghost"><x-icon name="settings" /> Pengaturan Persuratan</a>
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
                    <h2>Daftar Jenis Surat</h2>
                    <p>{{ angka($jenis->count()) }} jenis surat terdaftar.</p>
                </div>
            </div>

            @if ($jenis->isEmpty())
                <div class="table-empty">
                    <strong>Belum ada jenis surat</strong>
                    Tambahkan jenis surat baru untuk mulai membuat surat keluar.
                </div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Jenis Surat</th>
                                <th>Klasifikasi</th>
                                <th class="num">Dipakai</th>
                                <th>Status</th>
                                <th style="text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($jenis as $j)
                                <tr>
                                    <td>
                                        <span class="table__name">{{ $j->nama }}</span>
                                        <span class="table__sub">{{ $j->kode }}</span>
                                    </td>
                                    <td>{{ $j->kode_klasifikasi ?: '-' }}</td>
                                    <td class="num">{{ angka($j->surat_keluar_count + $j->surat_masuk_count) }}</td>
                                    <td><span class="badge badge--{{ $j->aktif ? 'aktif' : 'nonaktif' }}">{{ $j->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                                    <td>
                                        <div class="table__actions">
                                            <a href="{{ route('letters.types.edit', $j) }}" class="btn btn--ghost btn--sm"><x-icon name="edit" /> Ubah</a>
                                            <form method="POST" action="{{ route('letters.types.destroy', $j) }}" data-confirm="Hapus jenis surat {{ $j->nama }}?">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn--danger btn--sm" title="Hapus jenis surat"><x-icon name="trash" /></button>
                                            </form>
                                        </div>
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
                    <h2>Tambah Jenis Surat</h2>
                    <p>Jenis surat baru dapat langsung dipilih pada formulir surat keluar.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('letters.types.store') }}" novalidate>
                @csrf
                <div class="form-grid">
                    <div class="field field--full">
                        <label for="nama">Nama Jenis Surat</label>
                        <input type="text" id="nama" name="nama" value="{{ old('nama') }}" class="input @error('nama') is-invalid @enderror"
                               maxlength="100" placeholder="Contoh: Surat Permohonan" required>
                        @error('nama') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label for="kode">Kode Jenis <span class="opsional">(opsional)</span></label>
                        <input type="text" id="kode" name="kode" value="{{ old('kode') }}" class="input @error('kode') is-invalid @enderror"
                               maxlength="50" placeholder="otomatis dari nama">
                        <span class="hint">Huruf kecil, angka, garis bawah, atau tanda hubung.</span>
                        @error('kode') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label for="kode_klasifikasi">Kode Klasifikasi</label>
                        <input type="text" id="kode_klasifikasi" name="kode_klasifikasi" value="{{ old('kode_klasifikasi') }}"
                               class="input @error('kode_klasifikasi') is-invalid @enderror" maxlength="30" placeholder="Contoh: 005">
                        @error('kode_klasifikasi') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="field field--full">
                        <input type="hidden" name="aktif" value="0">
                        <label class="checkbox">
                            <input type="checkbox" name="aktif" value="1" @checked(old('aktif', '1') === '1')> Aktif dan dapat dipilih saat membuat surat
                        </label>
                        @error('aktif') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn--primary"><x-icon name="plus" /> Simpan Jenis Surat</button>
                </div>
            </form>
        </div>
    </div>
@endsection
