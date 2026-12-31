@extends('layouts.app')

@section('title', 'Pengaturan Persuratan')
@section('crumb', 'Pengaturan / Persuratan')

@php
    $nilai = fn (string $key) => old($key, $koperasi[$key] ?? '');
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>Pengaturan Persuratan</h1>
            <p class="page-head__sub">Atur format nomor surat, nomor agenda, penandatangan default, teks kaki surat, kode klasifikasi per jenis surat, dan isi template siap pakai.</p>
        </div>
        <div class="page-head__actions">
            <button type="submit" form="form-persuratan" class="btn btn--primary"><x-icon name="check" /> Simpan Pengaturan</button>
        </div>
    </div>

    @include('settings._tabs')

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ route('settings.persuratan.update') }}" id="form-persuratan" novalidate>
        @csrf
        @method('PUT')

        <div class="card">
            <div class="section-title">
                <span class="num">1</span>
                <h2>Format Nomor &amp; Ketentuan Surat</h2>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="format_nomor_surat">Format Nomor Surat Keluar</label>
                    <input type="text" id="format_nomor_surat" name="format_nomor_surat"
                           value="{{ old('format_nomor_surat', $koperasi['format_nomor_surat'] ?? $formatNomorDefault) }}"
                           class="input @error('format_nomor_surat') is-invalid @enderror" maxlength="100" required>
                    <span class="hint">Placeholder: <code>{nomor}</code> (urut 3 digit), <code>{kode}</code> (klasifikasi), <code>{kode_jenis}</code>, <code>{jenis}</code>, <code>{romawi}</code>, <code>{bulan}</code>, <code>{tahun}</code>. Contoh: 001/005/XII/2026.</span>
                    @error('format_nomor_surat') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="format_agenda_masuk">Format Nomor Agenda Surat Masuk</label>
                    <input type="text" id="format_agenda_masuk" name="format_agenda_masuk"
                           value="{{ old('format_agenda_masuk', $koperasi['format_agenda_masuk'] ?? $formatAgendaDefault) }}"
                           class="input @error('format_agenda_masuk') is-invalid @enderror" maxlength="100" required>
                    <span class="hint">Placeholder: <code>{nomor}</code>, <code>{kode}</code>, <code>{romawi}</code>, <code>{bulan}</code>, <code>{tahun}</code>. Contoh: AG-001/XII/2026.</span>
                    @error('format_agenda_masuk') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="surat_penandatangan_id">Penandatangan Default</label>
                    <select id="surat_penandatangan_id" name="surat_penandatangan_id" class="select @error('surat_penandatangan_id') is-invalid @enderror">
                        <option value="">— Ikuti nama ketua di profil koperasi —</option>
                        @foreach ($pengguna as $p)
                            <option value="{{ $p->id }}" @selected((string) old('surat_penandatangan_id', $koperasi['surat_penandatangan_id'] ?? '') === (string) $p->id)>{{ $p->name }} — {{ $p->roleLabel() }}</option>
                        @endforeach
                    </select>
                    <span class="hint">Biasanya ketua koperasi. Nama dan jabatan ini terisi otomatis saat membuat surat keluar.</span>
                    @error('surat_penandatangan_id') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="surat_penandatangan_jabatan">Jabatan Penandatangan Default</label>
                    <input type="text" id="surat_penandatangan_jabatan" name="surat_penandatangan_jabatan"
                           value="{{ $nilai('surat_penandatangan_jabatan') }}" class="input @error('surat_penandatangan_jabatan') is-invalid @enderror"
                           maxlength="120" placeholder="Contoh: Ketua Koperasi" required>
                    @error('surat_penandatangan_jabatan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="surat_penandatangan_nip">NIP Penandatangan Default <span class="opsional">(opsional)</span></label>
                    <input type="text" id="surat_penandatangan_nip" name="surat_penandatangan_nip"
                           value="{{ $nilai('surat_penandatangan_nip') }}" class="input @error('surat_penandatangan_nip') is-invalid @enderror" maxlength="50">
                    @error('surat_penandatangan_nip') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field field--full">
                    <label for="surat_kaki">Teks Kaki Surat</label>
                    <textarea id="surat_kaki" name="surat_kaki" class="textarea @error('surat_kaki') is-invalid @enderror" rows="2" maxlength="500"
                              placeholder="Contoh: Dokumen ini diterbitkan secara elektronik dan sah tanpa tanda tangan basah.">{{ $nilai('surat_kaki') }}</textarea>
                    <span class="hint">Tampil di bagian bawah surat keluar yang dicetak.</span>
                    @error('surat_kaki') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title">
                <span class="num">2</span>
                <h2>Kode Klasifikasi per Jenis Surat</h2>
            </div>
            <p class="hint" style="margin-bottom: 10px;">Kode klasifikasi dipakai sebagai placeholder <code>{kode}</code> pada format nomor surat. Tambah atau ubah daftar jenis di menu Jenis Surat.</p>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Jenis Surat</th>
                            <th>Kode</th>
                            <th>Kode Klasifikasi</th>
                            <th>Aktif</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($jenis as $j)
                            <tr>
                                <td>
                                    <input type="hidden" name="jenis[{{ $j->id }}][nama]" value="{{ $j->nama }}">
                                    <span class="table__name">{{ $j->nama }}</span>
                                </td>
                                <td><span class="text-muted">{{ $j->kode }}</span></td>
                                <td>
                                    <input type="text" name="jenis[{{ $j->id }}][kode_klasifikasi]"
                                           value="{{ old('jenis.'.$j->id.'.kode_klasifikasi', $j->kode_klasifikasi) }}"
                                           class="input @error('jenis.'.$j->id.'.kode_klasifikasi') is-invalid @enderror" maxlength="30" aria-label="Kode klasifikasi {{ $j->nama }}">
                                </td>
                                <td>
                                    <input type="hidden" name="jenis[{{ $j->id }}][aktif]" value="0">
                                    <label class="checkbox">
                                        <input type="checkbox" name="jenis[{{ $j->id }}][aktif]" value="1" @checked(old('jenis.'.$j->id.'.aktif', $j->aktif ? '1' : '0') === '1' || old('jenis.'.$j->id.'.aktif') === true)> Aktif
                                    </label>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="section-title">
                <span class="num">3</span>
                <h2>Template Surat Siap Pakai</h2>
            </div>
            <p class="hint" style="margin-bottom: 12px;">Isi template boleh memakai placeholder <code>{nama_koperasi}</code>, <code>{tempat}</code>, <code>{tanggal}</code>, <code>{perihal}</code>, dan <code>{tujuan}</code>. HTML sederhana yang didukung: paragraf, tebal, miring, dan daftar.</p>

            <div class="stack">
                @foreach ($template as $t)
                    <div class="card" style="box-shadow: none;">
                        <div class="card__head">
                            <div>
                                <h2>{{ $t->nama }}</h2>
                                <p>Kode template: <code>{{ $t->kode }}</code></p>
                            </div>
                        </div>
                        <div class="form-grid">
                            <div class="field">
                                <label for="template-nama-{{ $t->id }}">Nama Template</label>
                                <input type="text" id="template-nama-{{ $t->id }}" name="template[{{ $t->id }}][nama]"
                                       value="{{ old('template.'.$t->id.'.nama', $t->nama) }}"
                                       class="input @error('template.'.$t->id.'.nama') is-invalid @enderror" maxlength="100" required>
                                @error('template.'.$t->id.'.nama') <span class="error-text">{{ $message }}</span> @enderror
                            </div>
                            <div class="field">
                                <label for="template-jenis-{{ $t->id }}">Jenis Surat</label>
                                <select id="template-jenis-{{ $t->id }}" name="template[{{ $t->id }}][jenis_kode]" class="select">
                                    <option value="">— Tanpa jenis —</option>
                                    @foreach ($jenis as $j)
                                        <option value="{{ $j->kode }}" @selected(old('template.'.$t->id.'.jenis_kode', $t->jenis_kode) === $j->kode)>{{ $j->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field field--full">
                                <label for="template-perihal-{{ $t->id }}">Perihal Bawaan</label>
                                <input type="text" id="template-perihal-{{ $t->id }}" name="template[{{ $t->id }}][perihal]"
                                       value="{{ old('template.'.$t->id.'.perihal', $t->perihal) }}" class="input" maxlength="255">
                            </div>
                            <div class="field field--full">
                                <label for="template-isi-{{ $t->id }}">Isi Dasar Template</label>
                                <textarea id="template-isi-{{ $t->id }}" name="template[{{ $t->id }}][isi]" class="textarea" rows="7">{{ old('template.'.$t->id.'.isi', $t->isi) }}</textarea>
                            </div>
                            <div class="field field--full">
                                <input type="hidden" name="template[{{ $t->id }}][aktif]" value="0">
                                <label class="checkbox">
                                    <input type="checkbox" name="template[{{ $t->id }}][aktif]" value="1" @checked(old('template.'.$t->id.'.aktif', $t->aktif ? '1' : '0') === '1' || old('template.'.$t->id.'.aktif') === true)> Template aktif dan tampil di formulir surat keluar
                                </label>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Pengaturan</button>
                <a href="{{ route('settings.index') }}" class="btn btn--ghost">Kembali ke Pengaturan Umum</a>
            </div>
        </div>
    </form>
@endsection
