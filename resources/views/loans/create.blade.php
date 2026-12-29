@extends('layouts.app')

@section('title', 'Ajukan Pinjaman')
@section('crumb', 'Pinjaman / Ajukan')

@section('content')
    <div class="page-head">
        <div>
            <h1>Ajukan Pinjaman</h1>
            <p class="page-head__sub">Nomor pinjaman dibuat otomatis dengan format PIN-{{ now()->year }}-0001. Setelah diajukan, bendahara memeriksa lalu ketua menyetujui atau menolak.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('loans.simulasi', ['jumlah' => old('pokok'), 'tenor_bulan' => old('tenor_bulan', 12), 'jenis_bunga' => old('jenis_bunga', 'flat'), 'bunga_persen' => old('bunga_persen', $bungaDefault)]) }}" class="btn btn--ghost" target="_blank" rel="noopener">
                <x-icon name="reports" /> Simulasi Angsuran
            </a>
            <a href="{{ route('loans.index') }}" class="btn btn--ghost">
                <x-icon name="arrow-left" /> Kembali
            </a>
        </div>
    </div>

    @if ($errors->has('umum'))
        <div class="alert alert--error" role="alert">
            <x-icon name="alert" />
            <div>{{ $errors->first('umum') }}</div>
        </div>
    @endif

    <form method="POST" action="{{ route('loans.store') }}" enctype="multipart/form-data" novalidate>
        @csrf

        <div class="card">
            <div class="section-title">
                <span class="num">1</span>
                <h2>Data Pinjaman</h2>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="member_id">Anggota</label>
                    <select id="member_id" name="member_id" class="select @error('member_id') is-invalid @enderror" required>
                        <option value="">— Pilih anggota aktif —</option>
                        @foreach ($anggota as $a)
                            <option value="{{ $a->id }}" @selected((int) old('member_id', $anggotaTerpilih) === $a->id)>
                                {{ $a->nomor_anggota }} — {{ $a->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('member_id') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="tanggal_pengajuan">Tanggal Pengajuan</label>
                    <input type="date" id="tanggal_pengajuan" name="tanggal_pengajuan" value="{{ old('tanggal_pengajuan', now()->toDateString()) }}"
                           class="input @error('tanggal_pengajuan') is-invalid @enderror" required>
                    @error('tanggal_pengajuan') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="pokok">Jumlah Pinjaman</label>
                    <div class="input-group">
                        <input type="number" id="pokok" name="pokok" value="{{ old('pokok') }}" min="1000" step="1000"
                               class="input @error('pokok') is-invalid @enderror" inputmode="numeric" placeholder="Contoh: 3000000" required>
                        <span class="input-group__addon">Rupiah</span>
                    </div>
                    @error('pokok') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="tenor_bulan">Tenor</label>
                    <div class="input-group">
                        <input type="number" id="tenor_bulan" name="tenor_bulan" value="{{ old('tenor_bulan', 12) }}" min="1" max="120"
                               class="input @error('tenor_bulan') is-invalid @enderror" inputmode="numeric" required>
                        <span class="input-group__addon">Bulan</span>
                    </div>
                    @error('tenor_bulan') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="jenis_bunga">Jenis Bunga</label>
                    <select id="jenis_bunga" name="jenis_bunga" class="select @error('jenis_bunga') is-invalid @enderror" required>
                        @foreach ($jenisBungaOptions as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('jenis_bunga', 'flat') === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <span class="hint">Flat: bunga dihitung dari pokok awal. Efektif: bunga menurun mengikuti sisa pokok.</span>
                    @error('jenis_bunga') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="bunga_persen">Bunga per Tahun <span class="opsional label">(kosong = default Pengaturan: {{ angka($bungaDefault, 2) }}%)</span></label>
                    <div class="input-group">
                        <input type="number" id="bunga_persen" name="bunga_persen" value="{{ old('bunga_persen', $bungaDefault) }}" min="0" max="100" step="0.01"
                               class="input @error('bunga_persen') is-invalid @enderror">
                        <span class="input-group__addon">% / tahun</span>
                    </div>
                    @error('bunga_persen') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full">
                    <label for="tujuan">Tujuan Pinjaman</label>
                    <input type="text" id="tujuan" name="tujuan" value="{{ old('tujuan') }}" maxlength="255"
                           class="input @error('tujuan') is-invalid @enderror" placeholder="Contoh: Modal usaha, biaya pendidikan anak" required>
                    @error('tujuan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title">
                <span class="num">2</span>
                <h2>Agunan &amp; Catatan <span class="opsional label">(opsional)</span></h2>
            </div>

            <div class="form-grid">
                <div class="field field--full">
                    <label for="agunan">Keterangan Agunan <span class="opsional label">(teks)</span></label>
                    <textarea id="agunan" name="agunan" class="textarea @error('agunan') is-invalid @enderror" maxlength="1000"
                              placeholder="Contoh: Sertifikat tanah, BPKB sepeda motor">{{ old('agunan') }}</textarea>
                    @error('agunan') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="agunan_file">Berkas Agunan <span class="opsional label">(PDF/JPG/PNG, maks 2 MB)</span></label>
                    <input type="file" id="agunan_file" name="agunan_file" accept=".pdf,.jpg,.jpeg,.png"
                           class="input @error('agunan_file') is-invalid @enderror">
                    @error('agunan_file') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="keterangan">Catatan Tambahan</label>
                    <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan') }}" maxlength="255"
                           class="input @error('keterangan') is-invalid @enderror">
                    @error('keterangan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="info-box">
                <strong>Alur persetujuan:</strong> Pengajuan disimpan berstatus <em>Diajukan</em> → diperiksa bendahara → disetujui atau ditolak ketua dengan alasan.
                Jadwal angsuran baru dibuat setelah disetujui. Gunakan menu <strong>Simulasi</strong> untuk melihat perkiraan angsuran sebelum mengajukan.
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary">
                    <x-icon name="check" /> Simpan Pengajuan
                </button>
                <a href="{{ route('loans.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </div>
    </form>
@endsection
