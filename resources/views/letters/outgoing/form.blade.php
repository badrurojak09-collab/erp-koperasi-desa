@extends('layouts.app')

@php
    $judul = $mode === 'tambah' ? 'Buat Surat Keluar' : 'Ubah Surat Keluar';
    $kembali = $mode === 'tambah' ? route('letters.outgoing.index') : route('letters.outgoing.show', $surat);
@endphp

@section('title', $judul)
@section('crumb', 'Persuratan / Surat Keluar / ' . ($mode === 'tambah' ? 'Baru' : $surat->nomor))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $judul }}</h1>
            <p class="page-head__sub">
                @if ($mode === 'tambah')
                    Nomor surat dibuat otomatis per jenis dan per tahun. Pilih template untuk mengisi perihal dan isi surat, lalu sesuaikan.
                @else
                    Nomor surat <strong>{{ $surat->nomor }}</strong> tetap dipakai selama jenis dan tahun surat tidak diubah.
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

    <form method="POST" action="{{ $mode === 'tambah' ? route('letters.outgoing.store') : route('letters.outgoing.update', $surat) }}"
          enctype="multipart/form-data" novalidate id="form-surat">
        @csrf
        @if ($mode === 'ubah')
            @method('PUT')
        @endif

        <div class="card">
            <div class="section-title">
                <span class="num">1</span>
                <h2>Data Surat</h2>
            </div>
            <div class="form-grid">
                @if ($templateOptions->isNotEmpty())
                    <div class="field field--full">
                        <label for="template">Gunakan Template <span class="opsional">(opsional)</span></label>
                        <select id="template" class="select">
                            <option value="">— Tanpa template, tulis sendiri —</option>
                            @foreach ($templateOptions as $t)
                                <option value="{{ $t->kode }}" @selected($templateDipilih === $t->kode)>{{ $t->nama }}@if ($t->perihal) — {{ $t->perihal }}@endif</option>
                            @endforeach
                        </select>
                        <span class="hint">Memilih template akan mengisi jenis surat, perihal, dan isi surat. Template dapat diubah di Pengaturan &gt; Persuratan.</span>
                    </div>
                @endif

                <div class="field">
                    <label for="jenis">Jenis Surat</label>
                    <select id="jenis" name="jenis" class="select @error('jenis') is-invalid @enderror" required>
                        @foreach ($jenisOptions as $j)
                            <option value="{{ $j->kode }}" @selected(old('jenis', $surat->jenis) === $j->kode)>{{ $j->nama }} ({{ $j->kode_klasifikasi ?: '-' }})</option>
                        @endforeach
                    </select>
                    @error('jenis') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="tanggal_surat">Tanggal Surat</label>
                    <input type="date" id="tanggal_surat" name="tanggal_surat" value="{{ old('tanggal_surat', $surat->tanggal_surat?->toDateString()) }}"
                           class="input @error('tanggal_surat') is-invalid @enderror" required>
                    @error('tanggal_surat') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full">
                    <label for="perihal">Perihal</label>
                    <input type="text" id="perihal" name="perihal" value="{{ old('perihal', $surat->perihal) }}"
                           class="input @error('perihal') is-invalid @enderror" maxlength="255" placeholder="Contoh: Undangan Rapat Anggota" required>
                    @error('perihal') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="tujuan_tipe">Tipe Tujuan</label>
                    <select id="tujuan_tipe" name="tujuan_tipe" class="select @error('tujuan_tipe') is-invalid @enderror" required>
                        @foreach (\App\Models\OutgoingLetter::daftarTujuan() as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('tujuan_tipe', $surat->tujuan_tipe) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('tujuan_tipe') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="tujuan">Tujuan / Penerima</label>
                    <input type="text" id="tujuan" name="tujuan" value="{{ old('tujuan', $surat->tujuan) }}"
                           class="input @error('tujuan') is-invalid @enderror" maxlength="255" placeholder="Contoh: Seluruh Anggota / Kepala Desa Sukamaju" required>
                    <span class="hint">Isi nama anggota, pengurus, instansi luar, atau teks bebas penerima surat.</span>
                    @error('tujuan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title">
                <span class="num">2</span>
                <h2>Isi Surat</h2>
            </div>
            <div class="field field--full">
                <label for="editor-isi">Isi Surat</label>
                <div class="editor">
                    <div class="editor__toolbar" role="toolbar" aria-label="Format teks surat">
                        <button type="button" class="editor__btn" data-command="bold" title="Tebal"><strong>B</strong></button>
                        <button type="button" class="editor__btn" data-command="italic" title="Miring"><em>I</em></button>
                        <button type="button" class="editor__btn" data-command="insertUnorderedList" title="Daftar berpoin">• Daftar</button>
                        <button type="button" class="editor__btn" data-command="insertOrderedList" title="Daftar bernomor">1. Daftar</button>
                    </div>
                    <div id="editor-isi" class="editor__area" contenteditable="true" role="textbox" aria-multiline="true"
                         aria-label="Isi surat" data-placeholder="Tulis isi surat di sini...">{!! old('isi', $surat->isi) !!}</div>
                </div>
                <textarea id="isi" name="isi" hidden>{{ old('isi', $surat->isi) }}</textarea>
                <noscript><textarea name="isi" class="textarea @error('isi') is-invalid @enderror" rows="8">{{ old('isi', $surat->isi) }}</textarea></noscript>
                <span class="hint">Gunakan tombol tebal, miring, dan daftar di atas. Teks yang ditempel dari luar akan dibersihkan otomatis.</span>
                @error('isi') <span class="error-text">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="card">
            <div class="section-title">
                <span class="num">3</span>
                <h2>Penandatangan, Tembusan &amp; Lampiran</h2>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="penandatangan_id">Pilih Penandatangan <span class="opsional">(dari pengguna)</span></label>
                    <select id="penandatangan_id" name="penandatangan_id" class="select @error('penandatangan_id') is-invalid @enderror">
                        <option value="">— Tulis nama penandatangan —</option>
                        @foreach ($pengguna as $p)
                            <option value="{{ $p->id }}" data-nama="{{ $p->name }}" data-jabatan="{{ $p->role === 'ketua' ? 'Ketua Koperasi' : $p->roleLabel() }}"
                                    @selected((string) old('penandatangan_id', $surat->penandatangan_id) === (string) $p->id)>{{ $p->name }} — {{ $p->roleLabel() }}</option>
                        @endforeach
                    </select>
                    <span class="hint">Pilih ketua atau pengurus. Nama dan jabatan di bawah akan terisi otomatis dan masih dapat diubah.</span>
                    @error('penandatangan_id') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="penandatangan_jabatan">Jabatan Penandatangan</label>
                    <input type="text" id="penandatangan_jabatan" name="penandatangan_jabatan" value="{{ old('penandatangan_jabatan', $surat->penandatangan_jabatan) }}"
                           class="input @error('penandatangan_jabatan') is-invalid @enderror" maxlength="120" placeholder="Contoh: Ketua Koperasi" required>
                    @error('penandatangan_jabatan') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="penandatangan_nama">Nama Penandatangan</label>
                    <input type="text" id="penandatangan_nama" name="penandatangan_nama" value="{{ old('penandatangan_nama', $surat->penandatangan_nama) }}"
                           class="input @error('penandatangan_nama') is-invalid @enderror" maxlength="120" required>
                    @error('penandatangan_nama') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="penandatangan_nip">NIP Penandatangan <span class="opsional">(opsional)</span></label>
                    <input type="text" id="penandatangan_nip" name="penandatangan_nip" value="{{ old('penandatangan_nip', $surat->penandatangan_nip) }}"
                           class="input @error('penandatangan_nip') is-invalid @enderror" maxlength="50">
                    @error('penandatangan_nip') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full">
                    <label for="tembusan">Tembusan <span class="opsional">(opsional, satu pihak per baris)</span></label>
                    <textarea id="tembusan" name="tembusan" class="textarea @error('tembusan') is-invalid @enderror" rows="2" maxlength="1000"
                              placeholder="Contoh: 1. Arsip&#10;2. Bendahara">{{ old('tembusan', $surat->tembusan) }}</textarea>
                    @error('tembusan') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full">
                    <label for="lampiran">Lampiran Berkas <span class="opsional">(opsional, PDF/gambar/Word/Excel, maks 4 MB)</span></label>
                    @if ($mode === 'ubah' && $surat->lampiran_path)
                        <div class="info-box" style="margin-bottom: 8px;">
                            Lampiran saat ini: <strong>{{ $surat->lampiran_nama ?: basename($surat->lampiran_path) }}</strong>
                            <label class="checkbox" style="margin-left: 10px;">
                                <input type="checkbox" name="hapus_lampiran" value="1"> Hapus lampiran
                            </label>
                        </div>
                    @endif
                    <input type="file" id="lampiran" name="lampiran" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
                           class="input @error('lampiran') is-invalid @enderror">
                    @error('lampiran') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                @if ($bisaTandaTangan)
                    <div class="field">
                        <label for="status">Status Surat</label>
                        <select id="status" name="status" class="select @error('status') is-invalid @enderror">
                            @foreach (\App\Models\OutgoingLetter::daftarStatus() as $kode => $label)
                                <option value="{{ $kode }}" @selected(old('status', $surat->status ?? 'draf') === $kode)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <span class="hint">Hanya ketua dan super admin yang dapat menandatangani dan mengubah status.</span>
                        @error('status') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label for="tanggal_kirim">Tanggal Kirim <span class="opsional">(diisi bila status terkirim)</span></label>
                        <input type="date" id="tanggal_kirim" name="tanggal_kirim" value="{{ old('tanggal_kirim', $surat->tanggal_kirim?->toDateString()) }}"
                               class="input @error('tanggal_kirim') is-invalid @enderror">
                        @error('tanggal_kirim') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                @else
                    <div class="field field--full">
                        <div class="alert alert--info" style="margin: 0;">
                            <x-icon name="eye" />
                            <div>Surat akan disimpan sebagai <strong>Draf</strong>. Penandatanganan dan pengiriman dilakukan oleh ketua atau super admin.</div>
                        </div>
                    </div>
                @endif
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> {{ $mode === 'tambah' ? 'Simpan Surat' : 'Simpan Perubahan' }}</button>
                <a href="{{ $kembali }}" class="btn btn--ghost">Batal</a>
            </div>
        </div>
    </form>

    @if ($templateOptions->isNotEmpty())
        <script type="application/json" id="data-template-surat">{!! json_encode($templatesJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @endif

    <script>
        (function () {
            var editor = document.getElementById('editor-isi');
            var isi = document.getElementById('isi');
            var form = document.getElementById('form-surat');

            function sync() {
                if (editor && isi) { isi.value = editor.innerHTML.trim(); }
            }

            if (editor && isi) {
                editor.addEventListener('input', sync);
                form.addEventListener('submit', sync);

                document.querySelectorAll('.editor__btn').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        editor.focus();
                        var command = btn.getAttribute('data-command');
                        try {
                            document.execCommand(command, false, null);
                        } catch (e) {
                            if (command === 'bold') { document.execCommand('insertHTML', false, '<strong>' + (window.getSelection() || '') + '</strong>'); }
                        }
                        sync();
                    });
                });
            }

            var selectTemplate = document.getElementById('template');
            if (selectTemplate) {
                selectTemplate.addEventListener('change', function () {
                    var dataNode = document.getElementById('data-template-surat');
                    if (!dataNode) { return; }
                    var daftar = JSON.parse(dataNode.textContent || '[]');
                    var pilih = daftar.find(function (t) { return t.kode === selectTemplate.value; });
                    if (!pilih) { return; }
                    if (pilih.jenis_kode) {
                        var jenis = document.getElementById('jenis');
                        if (jenis) { jenis.value = pilih.jenis_kode; }
                    }
                    var perihal = document.getElementById('perihal');
                    if (perihal && pilih.perihal) { perihal.value = pilih.perihal; }
                    if (editor) { editor.innerHTML = pilih.isi || ''; }
                    sync();
                });
            }

            var penandatangan = document.getElementById('penandatangan_id');
            if (penandatangan) {
                penandatangan.addEventListener('change', function () {
                    var opt = penandatangan.options[penandatangan.selectedIndex];
                    if (!opt || !opt.value) { return; }
                    var nama = document.getElementById('penandatangan_nama');
                    var jabatan = document.getElementById('penandatangan_jabatan');
                    if (nama && opt.getAttribute('data-nama')) { nama.value = opt.getAttribute('data-nama'); }
                    if (jabatan && opt.getAttribute('data-jabatan')) { jabatan.value = opt.getAttribute('data-jabatan'); }
                });
            }
        })();
    </script>
@endsection
