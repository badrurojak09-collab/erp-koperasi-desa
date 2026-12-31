@extends('layouts.app')

@section('title', 'Surat Keluar ' . $surat->nomor)
@section('crumb', 'Persuratan / Surat Keluar / ' . $surat->nomor)

@section('content')
    <div class="page-head">
        <div>
            <h1>Surat Keluar {{ $surat->nomor }}</h1>
            <p class="page-head__sub">{{ $surat->jenisNama() }} &middot; {{ tanggal_indo($surat->tanggal_surat) }} &middot; {{ $surat->perihal }}</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('letters.outgoing.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Surat Keluar</a>
            <a href="{{ route('letters.outgoing.print', $surat) }}" class="btn btn--primary" target="_blank" rel="noopener"><x-icon name="printer" /> Cetak Surat</a>
            @can('letters.manage')
                <a href="{{ route('letters.outgoing.edit', $surat) }}" class="btn btn--ghost"><x-icon name="edit" /> Ubah</a>
            @endcan
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Status Surat</div>
            <div class="summary-box__value" style="font-size: 20px;"><span class="badge badge--{{ $surat->statusBadge() }}">{{ $surat->statusLabel() }}</span></div>
            <div class="summary-box__note">
                @if ($surat->ditandatangani_at)
                    Ditandatangani {{ tanggal_indo($surat->ditandatangani_at) }} oleh {{ $surat->penandatanganUser?->name ?? 'Sistem' }}
                @else
                    Belum ditandatangani
                @endif
            </div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Nomor Urut</div>
            <div class="summary-box__value">{{ str_pad((string) $surat->nomor_urut, 3, '0', STR_PAD_LEFT) }}</div>
            <div class="summary-box__note">Ke-{{ $surat->nomor_urut }} untuk jenis {{ $surat->jenisNama() }} tahun {{ $surat->tahun }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Tujuan</div>
            <div class="summary-box__value" style="font-size: 18px;">{{ $surat->tujuanTipeLabel() }}</div>
            <div class="summary-box__note">{{ $surat->tujuan }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Tanggal Kirim</div>
            <div class="summary-box__value" style="font-size: 20px;">{{ $surat->tanggal_kirim ? tanggal_indo($surat->tanggal_kirim) : '-' }}</div>
            <div class="summary-box__note">{{ $surat->lampiran_path ? 'Ada lampiran berkas' : 'Tanpa lampiran' }}</div>
        </div>
    </div>

    <div class="grid grid--2 mt-4" style="align-items: start;">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Data Surat</h2>
                    <p>Rincian surat keluar dan penandatangan.</p>
                </div>
            </div>
            <dl class="dl">
                <div><dt>Nomor Surat</dt><dd>{{ $surat->nomor }}</dd></div>
                <div><dt>Jenis Surat</dt><dd>{{ $surat->jenisNama() }}</dd></div>
                <div><dt>Kode Klasifikasi</dt><dd>{{ $surat->kode_klasifikasi ?: '-' }}</dd></div>
                <div><dt>Tanggal Surat</dt><dd>{{ tanggal_indo($surat->tanggal_surat) }}</dd></div>
                <div><dt>Perihal</dt><dd>{{ $surat->perihal }}</dd></div>
                <div><dt>Tujuan</dt><dd>{{ $surat->tujuanTipeLabel() }} &middot; {{ $surat->tujuan }}</dd></div>
                <div><dt>Penandatangan</dt><dd>{{ $surat->penandatangan_nama }}<br><span class="text-muted">{{ $surat->penandatangan_jabatan }}@if ($surat->penandatangan_nip) &middot; NIP. {{ $surat->penandatangan_nip }}@endif</span></dd></div>
                <div><dt>Tembusan</dt><dd>@if ($surat->tembusan) {!! nl2br(e($surat->tembusan)) !!} @else - @endif</dd></div>
                <div>
                    <dt>Lampiran</dt>
                    <dd>
                        @if ($surat->lampiran_path)
                            <a href="{{ route('letters.outgoing.attachment', $surat) }}" class="card__link"><x-icon name="download" /> {{ $surat->lampiran_nama ?: 'Unduh lampiran' }}</a>
                        @else
                            -
                        @endif
                    </dd>
                </div>
                <div><dt>Dibuat Oleh</dt><dd>{{ $surat->creator?->name ?? 'Sistem' }}</dd></div>
            </dl>
        </div>

        <div class="stack">
            <div class="card">
                <div class="card__head">
                    <div>
                        <h2>Alur Surat</h2>
                        <p>Draf &rarr; Ditandatangani &rarr; Terkirim &rarr; Diarsipkan.</p>
                    </div>
                </div>

                @if ($errors->has('umum'))
                    <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first('umum') }}</div></div>
                @endif

                <div class="stack stack--sm">
                    @can('letters.sign')
                        @if ($surat->bisaDitandatangani())
                            <form method="POST" action="{{ route('letters.outgoing.sign', $surat) }}" data-confirm="Tandatangani surat {{ $surat->nomor }}?">
                                @csrf
                                <button type="submit" class="btn btn--primary btn--block"><x-icon name="check" /> Tandatangani Surat</button>
                            </form>
                        @endif
                    @endcan

                    @if ($surat->status === 'draf' && ! auth()->user()->hasPermission('letters.sign'))
                        <div class="info-box">Surat masih berstatus draf. Ketua atau super admin akan menandatangani sebelum surat dikirim.</div>
                    @endif

                    @can('letters.manage')
                        @if ($surat->bisaDikirim())
                            <form method="POST" action="{{ route('letters.outgoing.send', $surat) }}" class="form-grid">
                                @csrf
                                <div class="field field--full">
                                    <label for="tanggal_kirim">Tanggal Kirim</label>
                                    <input type="date" id="tanggal_kirim" name="tanggal_kirim" value="{{ old('tanggal_kirim', now()->toDateString()) }}" class="input">
                                    <span class="hint">Kosongkan untuk memakai tanggal hari ini.</span>
                                </div>
                                <div class="field field--full">
                                    <button type="submit" class="btn btn--primary btn--block"><x-icon name="upload" /> Tandai Terkirim</button>
                                </div>
                            </form>
                        @endif
                        @if ($surat->status !== 'diarsipkan')
                            <form method="POST" action="{{ route('letters.outgoing.archive', $surat) }}" data-confirm="Arsipkan surat {{ $surat->nomor }}?">
                                @csrf
                                <button type="submit" class="btn btn--ghost btn--block"><x-icon name="box" /> Arsipkan Surat</button>
                            </form>
                        @endif
                    @endcan

                    @if ($surat->status === 'terkirim')
                        <div class="info-box">Surat sudah terkirim pada {{ tanggal_indo($surat->tanggal_kirim) }}.</div>
                    @elseif ($surat->status === 'diarsipkan')
                        <div class="info-box">Surat sudah diarsipkan. Ketentuan arsip permanen atau retensi dapat diatur di menu Arsip Surat.</div>
                    @elseif ($surat->status === 'ditandatangani')
                        <div class="info-box">Surat sudah ditandatangani dan siap ditandai terkirim.</div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card__head">
                    <div>
                        <h2>Isi Surat</h2>
                        <p>Pratinjau isi surat yang tercetak pada dokumen berkop.</p>
                    </div>
                </div>
                <div class="surat-preview">{!! $surat->isi !!}</div>
            </div>

            @can('letters.manage')
                <div class="card">
                    <div class="card__head">
                        <div>
                            <h2>Hapus Surat</h2>
                            <p>Menghapus surat juga menghapus lampirannya.</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('letters.outgoing.destroy', $surat) }}" data-confirm="Hapus surat {{ $surat->nomor }}? Tindakan ini tidak dapat dibatalkan.">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn--danger"><x-icon name="trash" /> Hapus Surat</button>
                    </form>
                </div>
            @endcan
        </div>
    </div>
@endsection
