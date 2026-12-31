@extends('layouts.app')

@section('title', 'Surat Masuk ' . $surat->nomor_agenda)
@section('crumb', 'Persuratan / Surat Masuk / ' . $surat->nomor_agenda)

@section('content')
    <div class="page-head">
        <div>
            <h1>Surat Masuk {{ $surat->nomor_agenda }}</h1>
            <p class="page-head__sub">{{ $surat->pengirim }} &middot; {{ tanggal_indo($surat->tanggal_terima) }} &middot; {{ $surat->perihal }}</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('letters.incoming.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Surat Masuk</a>
            @can('letters.manage')
                <a href="{{ route('letters.incoming.edit', $surat) }}" class="btn btn--primary"><x-icon name="edit" /> Ubah Surat</a>
            @endcan
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Status Disposisi</div>
            <div class="summary-box__value" style="font-size: 20px;"><span class="badge badge--{{ $surat->statusBadge() }}">{{ $surat->statusLabel() }}</span></div>
            <div class="summary-box__note">{{ $surat->disposisi->count() }} disposisi tercatat</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Tanggal Terima</div>
            <div class="summary-box__value" style="font-size: 20px;">{{ tanggal_indo($surat->tanggal_terima) }}</div>
            <div class="summary-box__note">Agenda tahun {{ $surat->tahun }} nomor urut {{ $surat->nomor_urut }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Surat Asli</div>
            <div class="summary-box__value" style="font-size: 18px;">{{ $surat->nomor_surat }}</div>
            <div class="summary-box__note">{{ tanggal_indo($surat->tanggal_surat) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Berkas Scan</div>
            <div class="summary-box__value" style="font-size: 18px;">{{ $surat->berkas_path ? 'Tersedia' : '-' }}</div>
            <div class="summary-box__note">
                @if ($surat->berkas_path)
                    <a href="{{ route('letters.incoming.attachment', $surat) }}" class="card__link"><x-icon name="download" /> Unduh berkas</a>
                @else
                    Tidak ada berkas dilampirkan
                @endif
            </div>
        </div>
    </div>

    <div class="grid grid--2 mt-4" style="align-items: start;">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Data Surat Masuk</h2>
                    <p>Rincian surat asli dan pencatatan agenda.</p>
                </div>
            </div>
            <dl class="dl">
                <div><dt>Nomor Agenda</dt><dd>{{ $surat->nomor_agenda }}</dd></div>
                <div><dt>Tanggal Terima</dt><dd>{{ tanggal_indo($surat->tanggal_terima) }}</dd></div>
                <div><dt>Jenis Surat</dt><dd>{{ $surat->jenisNama() }}</dd></div>
                <div><dt>Pengirim / Instansi</dt><dd>{{ $surat->pengirim }}</dd></div>
                <div><dt>Nomor Surat Asli</dt><dd>{{ $surat->nomor_surat }}</dd></div>
                <div><dt>Tanggal Surat Asli</dt><dd>{{ tanggal_indo($surat->tanggal_surat) }}</dd></div>
                <div><dt>Perihal</dt><dd>{{ $surat->perihal }}</dd></div>
                <div><dt>Ringkasan</dt><dd>@if ($surat->ringkasan) {!! nl2br(e($surat->ringkasan)) !!} @else - @endif</dd></div>
                <div><dt>Dicatat Oleh</dt><dd>{{ $surat->creator?->name ?? 'Sistem' }}</dd></div>
            </dl>
        </div>

        <div class="stack">
            @can('letters.manage')
                <div class="card">
                    <div class="card__head">
                        <div>
                            <h2>Tambah Disposisi</h2>
                            <p>Teruskan surat kepada pengurus atau petugas.</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('letters.incoming.disposition.store', $surat) }}" novalidate>
                        @csrf
                        <div class="form-grid">
                            <div class="field">
                                <label for="penerima_id">Penerima Disposisi</label>
                                <select id="penerima_id" name="penerima_id" class="select @error('penerima_id') is-invalid @enderror" required>
                                    <option value="">— Pilih penerima —</option>
                                    @foreach ($pengguna as $p)
                                        <option value="{{ $p->id }}" @selected((string) old('penerima_id') === (string) $p->id)>{{ $p->name }} — {{ $p->roleLabel() }}</option>
                                    @endforeach
                                </select>
                                @error('penerima_id') <span class="error-text">{{ $message }}</span> @enderror
                            </div>
                            <div class="field">
                                <label for="status">Status Disposisi</label>
                                <select id="status" name="status" class="select @error('status') is-invalid @enderror">
                                    @foreach (\App\Models\LetterDisposition::daftarStatus() as $kode => $label)
                                        <option value="{{ $kode }}" @selected(old('status', 'baru') === $kode)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('status') <span class="error-text">{{ $message }}</span> @enderror
                            </div>
                            <div class="field field--full">
                                <label for="instruksi">Instruksi</label>
                                <textarea id="instruksi" name="instruksi" class="textarea @error('instruksi') is-invalid @enderror" rows="2" maxlength="1000"
                                          placeholder="Contoh: Mohon ditindaklanjuti dan laporkan hasilnya" required>{{ old('instruksi') }}</textarea>
                                @error('instruksi') <span class="error-text">{{ $message }}</span> @enderror
                            </div>
                            <div class="field field--full">
                                <label for="catatan">Catatan <span class="opsional">(opsional)</span></label>
                                <input type="text" id="catatan" name="catatan" value="{{ old('catatan') }}" class="input" maxlength="1000">
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn--primary"><x-icon name="plus" /> Tambah Disposisi</button>
                        </div>
                    </form>
                </div>
            @endcan

            @can('letters.manage')
                <div class="card">
                    <div class="card__head">
                        <div>
                            <h2>Hapus Surat Masuk</h2>
                            <p>Menghapus surat juga menghapus disposisi dan berkas scan.</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('letters.incoming.destroy', $surat) }}" data-confirm="Hapus surat masuk {{ $surat->nomor_agenda }}? Tindakan ini tidak dapat dibatalkan.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn--danger"><x-icon name="trash" /> Hapus Surat Masuk</button>
                    </form>
                </div>
            @endcan
        </div>
    </div>

    <div class="card mt-4">
        <div class="card__head">
            <div>
                <h2>Riwayat Disposisi</h2>
                <p>Status surat mengikuti status disposisi terakhir.</p>
            </div>
        </div>

        @if ($surat->disposisi->isEmpty())
            <div class="table-empty">
                <strong>Belum ada disposisi</strong>
                Tambahkan disposisi agar surat dapat ditindaklanjuti oleh pengurus atau petugas yang dituju.
            </div>
        @else
            <div class="daftar-disposisi">
                @foreach ($surat->disposisi as $d)
                    <div class="disposisi-item">
                        <div class="disposisi-item__head">
                            <div>
                                <strong>{{ $d->penerima?->name ?? 'Penerima dihapus' }}</strong>
                                <span class="badge badge--{{ $d->statusBadge() }}">{{ $d->statusLabel() }}</span>
                            </div>
                            <div class="disposisi-item__meta">
                                Ditambahkan {{ $d->creator?->name ?? 'Sistem' }} &middot; {{ tanggal_indo($d->created_at) }} {{ $d->created_at?->format('H:i') }}
                            </div>
                        </div>
                        <p style="margin: 0 0 8px;">{{ $d->instruksi }}</p>
                        @if ($d->catatan)
                            <p class="text-muted" style="margin: 0 0 8px;">Catatan: {{ $d->catatan }}</p>
                        @endif

                        @can('letters.manage')
                            <form method="POST" action="{{ route('letters.incoming.disposition.update', [$surat, $d]) }}" class="form-grid" style="margin-top: 8px;">
                                @csrf
                                @method('PUT')
                                <div class="field">
                                    <label for="status-{{ $d->id }}">Ubah Status</label>
                                    <select id="status-{{ $d->id }}" name="status" class="select">
                                        @foreach (\App\Models\LetterDisposition::daftarStatus() as $kode => $label)
                                            <option value="{{ $kode }}" @selected($d->status === $kode)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="instruksi-{{ $d->id }}">Instruksi</label>
                                    <input type="text" id="instruksi-{{ $d->id }}" name="instruksi" value="{{ $d->instruksi }}" class="input" maxlength="1000">
                                </div>
                                <div class="field">
                                    <label for="catatan-{{ $d->id }}">Catatan</label>
                                    <input type="text" id="catatan-{{ $d->id }}" name="catatan" value="{{ $d->catatan }}" class="input" maxlength="1000" placeholder="Opsional">
                                </div>
                                <div class="field field--full">
                                    <div class="btn-row">
                                        <button type="submit" class="btn btn--primary btn--sm"><x-icon name="check" /> Perbarui Disposisi</button>
                                    </div>
                                </div>
                            </form>
                            <form method="POST" action="{{ route('letters.incoming.disposition.destroy', [$surat, $d]) }}" data-confirm="Hapus disposisi untuk {{ $d->penerima?->name ?? 'penerima ini' }}?" style="margin-top: 8px;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn--danger btn--sm"><x-icon name="trash" /> Hapus Disposisi</button>
                            </form>
                        @endcan
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
