@extends('layouts.app')

@php
    $judul = $mode === 'tambah' ? 'Catat Surat Masuk' : 'Ubah Surat Masuk';
    $kembali = $mode === 'tambah' ? route('letters.incoming.index') : route('letters.incoming.show', $surat);
@endphp

@section('title', $judul)
@section('crumb', 'Persuratan / Surat Masuk / ' . ($mode === 'tambah' ? 'Baru' : $surat->nomor_agenda))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $judul }}</h1>
            <p class="page-head__sub">
                @if ($mode === 'tambah')
                    Nomor agenda dibuat otomatis per tahun sesuai format di Pengaturan Persuratan. Disposisi awal boleh diisi sekalian atau ditambahkan nanti.
                @else
                    Nomor agenda <strong>{{ $surat->nomor_agenda }}</strong> tidak berubah. Disposisi dikelola di halaman detail surat.
                @endif
            </p>
        </div>
        <div class="page-head__actions">
            <a href="{{ $kembali }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ $mode === 'tambah' ? route('letters.incoming.store') : route('letters.incoming.update', $surat) }}"
          enctype="multipart/form-data" novalidate>
        @csrf
        @if ($mode === 'ubah')
            @method('PUT')
        @endif

        <div class="card">
            <div class="section-title">
                <span class="num">1</span>
                <h2>Data Surat Masuk</h2>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="tanggal_terima">Tanggal Terima</label>
                    <input type="date" id="tanggal_terima" name="tanggal_terima" value="{{ old('tanggal_terima', $surat->tanggal_terima?->toDateString()) }}"
                           class="input @error('tanggal_terima') is-invalid @enderror" required>
                    @error('tanggal_terima') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="jenis_kode">Jenis Surat <span class="opsional">(opsional)</span></label>
                    <select id="jenis_kode" name="jenis_kode" class="select @error('jenis_kode') is-invalid @enderror">
                        <option value="">— Pilih jenis surat —</option>
                        @foreach ($jenisOptions as $j)
                            <option value="{{ $j->kode }}" @selected(old('jenis_kode', $surat->jenis_kode) === $j->kode)>{{ $j->nama }}</option>
                        @endforeach
                    </select>
                    @error('jenis_kode') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="pengirim">Pengirim / Instansi</label>
                    <input type="text" id="pengirim" name="pengirim" value="{{ old('pengirim', $surat->pengirim) }}"
                           class="input @error('pengirim') is-invalid @enderror" maxlength="200" placeholder="Contoh: Kantor Desa Sukamaju / Dinas Koperasi" required>
                    @error('pengirim') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="nomor_surat">Nomor Surat Asli</label>
                    <input type="text" id="nomor_surat" name="nomor_surat" value="{{ old('nomor_surat', $surat->nomor_surat) }}"
                           class="input @error('nomor_surat') is-invalid @enderror" maxlength="100" placeholder="Contoh: 012/DS-SM/II/2026" required>
                    @error('nomor_surat') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="tanggal_surat">Tanggal Surat Asli</label>
                    <input type="date" id="tanggal_surat" name="tanggal_surat" value="{{ old('tanggal_surat', $surat->tanggal_surat?->toDateString()) }}"
                           class="input @error('tanggal_surat') is-invalid @enderror" required>
                    @error('tanggal_surat') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full">
                    <label for="perihal">Perihal</label>
                    <input type="text" id="perihal" name="perihal" value="{{ old('perihal', $surat->perihal) }}"
                           class="input @error('perihal') is-invalid @enderror" maxlength="255" required>
                    @error('perihal') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full">
                    <label for="ringkasan">Ringkasan Isi <span class="opsional">(opsional)</span></label>
                    <textarea id="ringkasan" name="ringkasan" class="textarea @error('ringkasan') is-invalid @enderror" rows="3" maxlength="3000"
                              placeholder="Tuliskan inti isi surat agar mudah dibaca petugas lain">{{ old('ringkasan', $surat->ringkasan) }}</textarea>
                    @error('ringkasan') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full">
                    <label for="berkas">Berkas Scan Surat <span class="opsional">(opsional, PDF/gambar/Word/Excel, maks 4 MB)</span></label>
                    @if ($mode === 'ubah' && $surat->berkas_path)
                        <div class="info-box" style="margin-bottom: 8px;">
                            Berkas saat ini: <strong>{{ $surat->berkas_nama ?: basename($surat->berkas_path) }}</strong>
                            <label class="checkbox" style="margin-left: 10px;">
                                <input type="checkbox" name="hapus_berkas" value="1"> Hapus berkas
                            </label>
                        </div>
                    @endif
                    <input type="file" id="berkas" name="berkas" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
                           class="input @error('berkas') is-invalid @enderror">
                    @error('berkas') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        @if ($mode === 'tambah')
            <div class="card">
                <div class="section-title">
                    <span class="num">2</span>
                    <h2>Disposisi Awal <span class="opsional" style="font-size: 13px; font-weight: 400;">(opsional)</span></h2>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="penerima_id">Penerima Disposisi</label>
                        <select id="penerima_id" name="penerima_id" class="select @error('penerima_id') is-invalid @enderror">
                            <option value="">— Belum ada disposisi —</option>
                            @foreach ($pengguna as $p)
                                <option value="{{ $p->id }}" @selected((string) old('penerima_id') === (string) $p->id)>{{ $p->name }} — {{ $p->roleLabel() }}</option>
                            @endforeach
                        </select>
                        <span class="hint">Kosongkan bila disposisi akan ditambahkan nanti di halaman detail.</span>
                        @error('penerima_id') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label for="status_awal_disposisi">Status Disposisi</label>
                        <select id="status_awal_disposisi" name="status_awal_disposisi" class="select">
                            @foreach (\App\Models\IncomingLetter::daftarStatus() as $kode => $label)
                                <option value="{{ $kode }}" @selected(old('status_awal_disposisi', 'baru') === $kode)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field field--full">
                        <label for="instruksi">Instruksi Disposisi</label>
                        <textarea id="instruksi" name="instruksi" class="textarea @error('instruksi') is-invalid @enderror" rows="2" maxlength="1000"
                                  placeholder="Contoh: Mohon dipelajari dan siapkan laporan untuk rapat pengurus">{{ old('instruksi') }}</textarea>
                        @error('instruksi') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>
        @endif

        <div class="card">
            <div class="form-actions" style="border-top: 0; padding-top: 0; margin-top: 0;">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> {{ $mode === 'tambah' ? 'Simpan Surat Masuk' : 'Simpan Perubahan' }}</button>
                <a href="{{ $kembali }}" class="btn btn--ghost">Batal</a>
            </div>
        </div>
    </form>
@endsection
