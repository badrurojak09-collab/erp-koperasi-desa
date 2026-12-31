@extends('layouts.app')

@section('title', 'Detail Pinjaman ' . $pinjaman->nomor_pinjaman)
@section('crumb', 'Pinjaman / ' . $pinjaman->nomor_pinjaman)

@php
    $anggota = $pinjaman->member;
    $bisaMulai = auth()->user()->can('loans.approve') && ($pinjaman->status === 'diperiksa' || ($pinjaman->status === 'diajukan' && auth()->user()->role === 'super_admin'));
    $anggaranPerBulan = $jadwal->first()['model']->total ?? 0;
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>Detail Pinjaman</h1>
            <p class="page-head__sub">
                {{ $pinjaman->nomor_pinjaman }} &middot; {{ $anggota?->nama ?? 'Anggota dihapus' }} ({{ $anggota?->nomor_anggota ?? '-' }})
                <span class="badge badge--{{ $pinjaman->status }}">{{ $pinjaman->statusLabel() }}</span>
            </p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('loans.index') }}" class="btn btn--ghost">
                <x-icon name="arrow-left" /> Kembali
            </a>
            <a href="{{ route('loans.kartu', $pinjaman) }}" class="btn btn--ghost" target="_blank" rel="noopener">
                <x-icon name="printer" /> Cetak Kartu Pinjaman
            </a>
            @if ($anggota && $anggota->no_hp)
                @php
                    $notifWa = app(\App\Services\NotifikasiService::class);
                    $waUrl = $notifWa->tautanWhatsApp($anggota->no_hp, 'Halo '.$anggota->nama.' ('.$anggota->nomor_anggota.'), informasi pinjaman '.$pinjaman->nomor_pinjaman.': status '.$pinjaman->statusLabel().', sisa pokok '.rupiah($pinjaman->sisa_pokok).'. — '.\App\Support\Pengaturan::get('nama_koperasi'));
                @endphp
                <a href="{{ $waUrl }}" class="btn btn--ghost" target="_blank" rel="noopener">
                    <x-icon name="whatsapp" /> WhatsApp
                </a>
            @endif
            @if ($pinjaman->status === 'berjalan')
                @can('loans.manage')
                    <a href="{{ route('loans.payment.create', $pinjaman) }}" class="btn btn--primary">
                        <x-icon name="savings" /> Catat Pembayaran
                    </a>
                @endcan
            @endif
        </div>
    </div>

    @if (session('pembayaran_terakhir'))
        @php $terakhir = \App\Models\LoanPayment::find(session('pembayaran_terakhir')); @endphp
        @if ($terakhir)
            <div class="alert alert--info no-print">
                <x-icon name="file" />
                <div>
                    Pembayaran terakhir: <strong>{{ $terakhir->nomor_kwitansi }}</strong> &middot; {{ $terakhir->jenisLabel() }} &middot; {{ rupiah($terakhir->jumlah) }}.
                    <a href="{{ route('loans.payment.kwitansi', $terakhir) }}" class="btn btn--primary btn--sm" style="margin-left: 6px;" target="_blank" rel="noopener">
                        <x-icon name="printer" /> Cetak Kwitansi
                    </a>
                </div>
            </div>
        @endif
    @endif

    @if ($pinjaman->status === 'ditolak')
        <div class="alert alert--error" role="alert">
            <x-icon name="alert" />
            <div>
                <strong>Pengajuan ditolak.</strong> Alasan: {{ $pinjaman->alasan_penolakan ?: '-' }}
                @if ($pinjaman->pemutus)
                    <span class="hint">({{ $pinjaman->pemutus->name }}, {{ tanggal_indo($pinjaman->diputuskan_at) }})</span>
                @endif
            </div>
        </div>
    @endif

    <div class="grid grid--2" style="align-items: start;">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Data Pinjaman</h2>
                    <p>Diajukan oleh {{ $pinjaman->pengaju?->name ?? $pinjaman->creator?->name ?? 'Sistem' }} pada {{ tanggal_indo($pinjaman->tanggal_pengajuan ?? $pinjaman->tanggal_akad) }}.</p>
                </div>
            </div>
            <dl class="dl">
                <div>
                    <dt>Anggota</dt>
                    <dd>{{ $anggota?->nama ?? '-' }} <span class="hint">({{ $anggota?->nomor_anggota ?? '-' }})</span></dd>
                </div>
                <div>
                    <dt>Jumlah Pinjaman</dt>
                    <dd><strong>{{ rupiah($pinjaman->pokok) }}</strong></dd>
                </div>
                <div>
                    <dt>Tenor</dt>
                    <dd>{{ $pinjaman->tenor_bulan }} bulan</dd>
                </div>
                <div>
                    <dt>Jenis &amp; Bunga</dt>
                    <dd>{{ $pinjaman->jenisBungaLabels() }} &middot; {{ angka($pinjaman->bunga_persen, 2) }}% per tahun</dd>
                </div>
                <div>
                    <dt>Tujuan</dt>
                    <dd>{{ $pinjaman->tujuan ?: '-' }}</dd>
                </div>
                <div>
                    <dt>Agunan</dt>
                    <dd>
                        {{ $pinjaman->agunan ?: '-' }}
                        @if ($pinjaman->agunan_path)
                            <br><a href="{{ asset($pinjaman->agunan_path) }}" target="_blank" rel="noopener">Lihat berkas agunan</a>
                        @endif
                    </dd>
                </div>
                @if ($pinjaman->tanggal_mulai)
                    <div>
                        <dt>Tanggal Mulai Angsuran</dt>
                        <dd>{{ tanggal_indo($pinjaman->tanggal_mulai) }}</dd>
                    </div>
                @endif
                @if ($pinjaman->catatan_pemeriksaan)
                    <div>
                        <dt>Catatan Pemeriksaan Bendahara</dt>
                        <dd>{{ $pinjaman->catatan_pemeriksaan }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        <div class="stack">
            <div class="card">
                <div class="card__head">
                    <div>
                        <h2>Alur Persetujuan</h2>
                        <p>Pengajuan → diperiksa bendahara → diputuskan ketua.</p>
                    </div>
                </div>
                <ul class="timeline">
                    <li class="timeline__item is-done">
                        <span class="timeline__dot"></span>
                        <div>
                            <strong>Diajukan</strong>
                            <div class="timeline__meta">{{ $pinjaman->pengaju?->name ?? $pinjaman->creator?->name ?? 'Sistem' }} &middot; {{ tanggal_indo($pinjaman->created_at) }} {{ $pinjaman->created_at?->format('H:i') }}</div>
                        </div>
                    </li>
                    <li class="timeline__item {{ $pinjaman->diperiksa_at ? 'is-done' : '' }}">
                        <span class="timeline__dot"></span>
                        <div>
                            <strong>Diperiksa Bendahara</strong>
                            @if ($pinjaman->diperiksa_at)
                                <div class="timeline__meta">{{ $pinjaman->pemeriksa?->name ?? 'Bendahara' }} &middot; {{ tanggal_indo($pinjaman->diperiksa_at) }} {{ $pinjaman->diperiksa_at?->format('H:i') }}</div>
                            @else
                                <div class="timeline__meta">Menunggu pemeriksaan bendahara.</div>
                            @endif
                        </div>
                    </li>
                    <li class="timeline__item {{ in_array($pinjaman->status, ['berjalan', 'lunas']) ? 'is-done' : ($pinjaman->status === 'ditolak' ? 'is-danger' : '') }}">
                        <span class="timeline__dot"></span>
                        <div>
                            <strong>Keputusan Ketua / Super Admin</strong>
                            @if ($pinjaman->status === 'ditolak')
                                <div class="timeline__meta">Ditolak oleh {{ $pinjaman->pemutus?->name ?? 'Ketua' }} &middot; {{ tanggal_indo($pinjaman->diputuskan_at) }}</div>
                            @elseif ($pinjaman->disetujui_at)
                                <div class="timeline__meta">Disetujui oleh {{ $pinjaman->penyetuju?->name ?? 'Ketua' }} &middot; {{ tanggal_indo($pinjaman->disetujui_at) }} {{ $pinjaman->disetujui_at?->format('H:i') }}</div>
                            @else
                                <div class="timeline__meta">Menunggu keputusan.</div>
                            @endif
                        </div>
                    </li>
                </ul>
            </div>

            @if ($pinjaman->status === 'diajukan' && auth()->user()->can('loans.review'))
                <div class="card">
                    <div class="card__head">
                        <div>
                            <h2>Pemeriksaan Bendahara</h2>
                            <p>Periksa kelengkapan data lalu teruskan ke ketua untuk diputuskan.</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('loans.periksa', $pinjaman) }}">
                        @csrf
                        <div class="field">
                            <label for="catatan_pemeriksaan">Catatan Pemeriksaan <span class="opsional label">(opsional)</span></label>
                            <textarea id="catatan_pemeriksaan" name="catatan_pemeriksaan" class="textarea" maxlength="500" placeholder="Contoh: Data dan agunan sudah sesuai.">{{ old('catatan_pemeriksaan') }}</textarea>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn--primary">
                                <x-icon name="check" /> Periksa &amp; Teruskan ke Ketua
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            @if ($bisaMulai)
                <div class="card">
                    <div class="card__head">
                        <div>
                            <h2>Keputusan Pengajuan</h2>
                            <p>Setujui untuk membuat jadwal angsuran otomatis, atau tolak dengan alasan.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('loans.setujui', $pinjaman) }}" style="margin-bottom: 16px;">
                        @csrf
                        <div class="field">
                            <label for="tanggal_mulai">Tanggal Mulai Angsuran</label>
                            <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai', now()->toDateString()) }}"
                                   class="input @error('tanggal_mulai') is-invalid @enderror" required>
                            <span class="hint">Angsuran ke-1 jatuh tempo satu bulan setelah tanggal ini.</span>
                            @error('tanggal_mulai') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="field" style="margin-top: 10px;">
                            <label for="catatan">Catatan Persetujuan <span class="opsional label">(opsional)</span></label>
                            <input type="text" id="catatan" name="catatan" value="{{ old('catatan') }}" class="input" maxlength="500">
                        </div>
                        <div class="form-grid" style="margin-top: 10px;">
                            <div class="field">
                                <label for="mode_pencairan">Mode Pencairan</label>
                                <select id="mode_pencairan" name="mode_pencairan" class="select">
                                    <option value="penuh" @selected(old('mode_pencairan', 'penuh') === 'penuh')>Penuh (langsung cair seluruhnya)</option>
                                    <option value="bertahap" @selected(old('mode_pencairan') === 'bertahap')>Bertahap (cairkan setelah disetujui)</option>
                                </select>
                                <span class="hint">Pencairan bertahap: jadwal angsuran dibuat dari jumlah yang benar-benar dicairkan.</span>
                            </div>
                            <div class="field">
                                <label for="metode_pencairan">Metode Pencairan Penuh</label>
                                <select id="metode_pencairan" name="metode_pencairan" class="select">
                                    <option value="tunai" @selected(old('metode_pencairan', 'tunai') === 'tunai')>Tunai (Kas)</option>
                                    <option value="transfer" @selected(old('metode_pencairan') === 'transfer')>Transfer Bank</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn--primary" data-confirm-button="Setujui pengajuan {{ $pinjaman->nomor_pinjaman }} dan buat jadwal angsuran?">
                                <x-icon name="check-circle" /> Setujui &amp; Buat Jadwal
                            </button>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('loans.tolak', $pinjaman) }}">
                        @csrf
                        <div class="field">
                            <label for="alasan">Alasan Penolakan <span class="opsional label">(wajib bila ditolak)</span></label>
                            <textarea id="alasan" name="alasan" class="textarea @error('alasan') is-invalid @enderror" maxlength="500" placeholder="Contoh: Kemampuan angsuran belum memadai.">{{ old('alasan') }}</textarea>
                            @error('alasan') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn--danger" data-confirm-button="Tolak pengajuan {{ $pinjaman->nomor_pinjaman }}?">
                                <x-icon name="trash" /> Tolak Pengajuan
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>

    @if ($jadwal->isNotEmpty())
        <div class="grid grid--stats" style="margin-top: 18px;">
            <div class="card stat">
                <div class="stat__top"><span class="stat__label">Pokok Pinjaman</span><span class="stat__icon"><x-icon name="loans" /></span></div>
                <div class="stat__value stat__value--sm">{{ rupiah($pinjaman->pokok) }}</div>
                <div class="stat__meta">Sisa pokok: <strong>{{ rupiah($pinjaman->sisa_pokok) }}</strong></div>
            </div>
            <div class="card stat">
                <div class="stat__top"><span class="stat__label">Total Bunga</span><span class="stat__icon"><x-icon name="reports" /></span></div>
                <div class="stat__value stat__value--sm">{{ rupiah($pinjaman->total_bunga) }}</div>
                <div class="stat__meta">Angsuran/bulan: <strong>{{ rupiah($anggaranPerBulan) }}</strong></div>
            </div>
            <div class="card stat">
                <div class="stat__top"><span class="stat__label">Total Bayar</span><span class="stat__icon"><x-icon name="calendar" /></span></div>
                <div class="stat__value stat__value--sm">{{ rupiah($pinjaman->total_bayar) }}</div>
                <div class="stat__meta">{{ $pinjaman->tenor_bulan }} angsuran</div>
            </div>
            <div class="card stat">
                <div class="stat__top"><span class="stat__label">Sudah Dibayar</span><span class="stat__icon stat__icon--gold"><x-icon name="savings" /></span></div>
                <div class="stat__value stat__value--sm">{{ rupiah($ringkasanBayar['pokok'] + $ringkasanBayar['bunga'] + $ringkasanBayar['denda']) }}</div>
                <div class="stat__meta">Pokok {{ rupiah($ringkasanBayar['pokok']) }} &middot; Bunga {{ rupiah($ringkasanBayar['bunga']) }} &middot; Denda {{ rupiah($ringkasanBayar['denda']) }}</div>
            </div>
        </div>

        @if ($pinjaman->status === 'berjalan')
            <div class="summary-row" style="margin-top: 18px;">
                <div class="summary-box summary-box--danger">
                    <div class="summary-box__label">Tunggakan (Pokok + Bunga Lewat Tempo)</div>
                    <div class="summary-box__value">{{ rupiah($sisaKewajiban['pokok_bunga']) }}</div>
                </div>
                <div class="summary-box summary-box--danger">
                    <div class="summary-box__label">Denda Belum Dibayar</div>
                    <div class="summary-box__value">{{ rupiah($sisaKewajiban['denda']) }}</div>
                </div>
                <div class="summary-box">
                    <div class="summary-box__label">Estimasi Pelunasan Dipercepat</div>
                    <div class="summary-box__value">{{ rupiah($pelunasan['total']) }}</div>
                    <div class="hint">Sisa pokok {{ rupiah($pelunasan['sisa_pokok']) }} + bunga berjalan {{ rupiah($pelunasan['bunga_berjalan']) }} + denda {{ rupiah($pelunasan['denda']) }}</div>
                </div>
            </div>
        @endif

        <div class="card" style="margin-top: 18px;">
            <div class="card__head">
                <div>
                    <h2>Jadwal Angsuran</h2>
                    <p>Status angsuran: belum bayar, lunas, atau terlambat. Denda dihitung otomatis per hari keterlambatan.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Ke</th>
                            <th>Jatuh Tempo</th>
                            <th class="num">Pokok</th>
                            <th class="num">Bunga</th>
                            <th class="num">Total</th>
                            <th class="num">Sudah Dibayar</th>
                            <th class="num">Denda</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($jadwal as $baris)
                            @php $ins = $baris['model']; @endphp
                            <tr>
                                <td><strong>{{ $ins->ke }}</strong></td>
                                <td class="nowrap">{{ tanggal_indo($ins->tanggal_jatuh_tempo) }}</td>
                                <td class="num">{{ rupiah($ins->pokok) }}</td>
                                <td class="num">{{ rupiah($ins->bunga) }}</td>
                                <td class="num"><strong>{{ rupiah($ins->total) }}</strong></td>
                                <td class="num">{{ rupiah($ins->terbayarPokokBunga()) }}</td>
                                <td class="num">
                                    @if ($baris['denda_outstanding'] > 0)
                                        <span class="amount--minus">{{ rupiah($baris['denda_outstanding']) }}</span>
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                                <td><span class="badge badge--{{ $baris['status'] }}">{{ \App\Models\LoanInstallment::daftarStatus()[$baris['status']] ?? $baris['status'] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="card" style="margin-top: 18px;">
        <div class="card__head">
            <div>
                <h2>Riwayat Pembayaran</h2>
                <p>Semua pembayaran tersimpan. Pembayaran yang dibatalkan tetap tampil dengan status Dibatalkan.</p>
            </div>
        </div>

        @if ($pembayaran->isEmpty())
            <div class="table-empty">
                <strong>Belum ada pembayaran</strong>
                Pembayaran angsuran akan tampil di sini beserta nomor kwitansinya.
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Nomor Kwitansi</th>
                            <th>Jenis</th>
                            <th class="num">Jumlah</th>
                            <th class="num">Pokok / Bunga / Denda</th>
                            <th>Petugas</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pembayaran as $b)
                            <tr class="{{ $b->isSah() ? '' : 'row-void' }}">
                                <td class="nowrap">{{ tanggal_indo($b->tanggal_bayar) }}</td>
                                <td class="nowrap"><strong>{{ $b->nomor_kwitansi }}</strong></td>
                                <td>{{ $b->jenisLabel() }}</td>
                                <td class="num"><span class="amount--plus">+ {{ rupiah($b->jumlah) }}</span></td>
                                <td class="num">
                                    {{ rupiah($b->pokok_dibayar) }} / {{ rupiah($b->bunga_dibayar) }} / {{ rupiah($b->denda_dibayar) }}
                                </td>
                                <td class="nowrap">{{ $b->creator?->name ?? 'Sistem' }}</td>
                                <td>
                                    <span class="badge badge--{{ $b->status }}">{{ $b->statusLabel() }}</span>
                                    @if (! $b->isSah())
                                        <span class="table__sub">Alasan: {{ $b->alasan_pembatalan }}</span>
                                        <span class="table__sub">{{ $b->pembatal?->name ?? 'Sistem' }} &middot; {{ tanggal_indo($b->dibatalkan_at) }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('loans.payment.kwitansi', $b) }}" class="btn btn--ghost btn--sm" target="_blank" rel="noopener">
                                            <x-icon name="printer" /> Kwitansi
                                        </a>
                                        @can('loans.correct')
                                            @if ($b->isSah())
                                                <details class="details-review">
                                                    <summary>Batalkan</summary>
                                                    <form method="POST" action="{{ route('loans.payment.batalkan', $b) }}">
                                                        @csrf
                                                        <textarea name="alasan" class="textarea" maxlength="500" placeholder="Alasan pembatalan (wajib)" required></textarea>
                                                        <div class="btn-row">
                                                            <button type="submit" class="btn btn--danger btn--sm" data-confirm-button="Batalkan pembayaran {{ $b->nomor_kwitansi }}?">
                                                                <x-icon name="trash" /> Batalkan
                                                            </button>
                                                        </div>
                                                    </form>
                                                </details>
                                            @endif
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

    @php
        $sisaBelumDicairkan = $pinjaman->sisaBelumDicairkan();
        $bisaDicairkan = $pinjaman->bisaDicairkan();
    @endphp

    @if ($pinjaman->disbursements->isNotEmpty() || in_array($pinjaman->status, ['disetujui', 'berjalan', 'lunas'], true))
        <div class="card no-print" style="margin-top: 16px;">
            <div class="card__head">
                <div>
                    <h2>Pencairan Pinjaman</h2>
                    <p>Pencairan penuh atau bertahap. Setiap pencairan dicatat dengan nomor CR dan jurnal Kas/Bank vs Piutang Pinjaman.</p>
                </div>
            </div>
            <div class="grid grid--stats" style="margin-bottom: 16px;">
                <div class="card stat">
                    <div class="stat__top"><span class="stat__label">Pokok Disetujui</span><span class="stat__icon"><x-icon name="loans" /></span></div>
                    <div class="stat__value stat__value--sm">{{ rupiah($pinjaman->pokok) }}</div>
                </div>
                <div class="card stat">
                    <div class="stat__top"><span class="stat__label">Sudah Dicairkan</span><span class="stat__icon stat__icon--gold"><x-icon name="savings" /></span></div>
                    <div class="stat__value stat__value--sm">{{ rupiah($pinjaman->total_dicairkan) }}</div>
                </div>
                <div class="card stat">
                    <div class="stat__top"><span class="stat__label">Belum Dicairkan</span><span class="stat__icon"><x-icon name="calendar" /></span></div>
                    <div class="stat__value stat__value--sm">{{ rupiah($sisaBelumDicairkan) }}</div>
                </div>
            </div>

            @if ($pinjaman->disbursements->isEmpty())
                <div class="table-empty"><strong>Belum ada pencairan</strong>Pinjaman disetujui bertahap. Catat pencairan pertama untuk membuat jadwal angsuran.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>Nomor</th><th>Tanggal</th><th class="num">Jumlah</th><th>Metode</th><th>Bukti</th><th>Keterangan</th><th>Petugas</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($pinjaman->disbursements as $d)
                                <tr>
                                    <td><strong>{{ $d->nomor }}</strong></td>
                                    <td class="nowrap">{{ tanggal_indo($d->tanggal) }}</td>
                                    <td class="num">{{ rupiah($d->jumlah) }}</td>
                                    <td>{{ $d->metodeLabel() }}</td>
                                    <td>
                                        @if ($d->bukti_path)
                                            <a href="{{ asset($d->bukti_path) }}" target="_blank" rel="noopener" class="btn btn--ghost btn--sm"><x-icon name="file" /> Lihat</a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>{{ $d->keterangan ?: '-' }}</td>
                                    <td>{{ $d->creator?->name ?? 'Sistem' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($bisaDicairkan && auth()->user()->can('loans.disburse'))
                <form method="POST" action="{{ route('loans.disbursement.store', $pinjaman) }}" enctype="multipart/form-data" style="margin-top: 16px;">
                    @csrf
                    <h3 style="margin: 0 0 10px; font-family: var(--font-serif, Georgia, serif);">Catat Pencairan</h3>
                    <div class="form-grid">
                        <div class="field">
                            <label for="disb_tanggal">Tanggal Pencairan</label>
                            <input type="date" id="disb_tanggal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="input @error('tanggal') is-invalid @enderror" required>
                            @error('tanggal') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="field">
                            <label for="disb_jumlah">Jumlah Pencairan</label>
                            <div class="input-group">
                                <input type="number" id="disb_jumlah" name="jumlah" value="{{ old('jumlah', (float) $sisaBelumDicairkan) }}" min="1" max="{{ (float) $sisaBelumDicairkan }}" step="1000" class="input @error('jumlah') is-invalid @enderror" required>
                                <span class="input-group__addon">Rupiah</span>
                            </div>
                            <span class="hint">Maksimal {{ rupiah($sisaBelumDicairkan) }} (sisa belum dicairkan).</span>
                            @error('jumlah') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="field">
                            <label for="disb_metode">Metode Pencairan</label>
                            <select id="disb_metode" name="metode" class="select @error('metode') is-invalid @enderror" required>
                                <option value="tunai" @selected(old('metode', 'tunai') === 'tunai')>Tunai (Kas)</option>
                                <option value="transfer" @selected(old('metode') === 'transfer')>Transfer Bank</option>
                            </select>
                            @error('metode') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="field">
                            <label for="disb_bukti">Bukti Pencairan <span class="opsional label">(opsional)</span></label>
                            <input type="file" id="disb_bukti" name="bukti" accept="application/pdf,image/jpeg,image/png" class="input @error('bukti') is-invalid @enderror">
                            <span class="hint">PDF, JPG, atau PNG. Maksimal 2 MB.</span>
                            @error('bukti') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="field field--full">
                            <label for="disb_keterangan">Keterangan <span class="opsional label">(opsional)</span></label>
                            <input type="text" id="disb_keterangan" name="keterangan" value="{{ old('keterangan') }}" class="input" maxlength="255">
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary" data-confirm-button="Catat pencairan pinjaman {{ $pinjaman->nomor_pinjaman }}?"><x-icon name="check" /> Simpan Pencairan</button>
                    </div>
                </form>
            @endif
        </div>
    @endif

    <div class="card no-print" style="margin-top: 16px;">
        <div class="card__head">
            <div>
                <h2>Agunan</h2>
                <p>Agunan melekat pada pinjaman. Agunan dapat dialihkan atau dikembalikan setelah pinjaman asal berstatus Lunas.</p>
            </div>
        </div>

        @if ($pinjaman->collaterals->isEmpty())
            <div class="table-empty"><strong>Belum ada agunan</strong>Tambahkan agunan berupa tanah, bangunan, kendaraan, atau barang lainnya.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Nama Agunan</th><th>Jenis</th><th class="num">Estimasi Nilai</th><th>Nomor Bukti</th><th>Status</th><th>Foto</th><th>Keterangan</th><th style="text-align: right;">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($pinjaman->collaterals as $agunan)
                            <tr>
                                <td><strong>{{ $agunan->nama }}</strong>@if ($agunan->diterima_oleh) <span class="table__sub">Diterima: {{ $agunan->diterima_oleh }}</span>@endif</td>
                                <td>{{ $agunan->jenis ?: '-' }}</td>
                                <td class="num">{{ rupiah($agunan->estimasi_nilai) }}</td>
                                <td>{{ $agunan->nomor_bukti ?: '-' }}</td>
                                <td><span class="badge badge--tanpa-titik">{{ $agunan->statusLabel() }}</span></td>
                                <td>
                                    @if ($agunan->fotoUrl())
                                        <a href="{{ $agunan->fotoUrl() }}" target="_blank" rel="noopener" class="btn btn--ghost btn--sm"><x-icon name="file" /> Foto</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ $agunan->keterangan ?: '-' }}</td>
                                <td>
                                    <div class="table__actions">
                                        @can('loans.collateral')
                                            @if ($agunan->bisaDialihkan())
                                                <form method="POST" action="{{ route('loans.collateral.transfer', $agunan) }}" style="display: grid; gap: 6px; min-width: 220px; text-align: left;">
                                                    @csrf
                                                    <select name="loan_tujuan_id" class="select" required>
                                                        <option value="">— Pilih pinjaman tujuan —</option>
                                                        @foreach ($pinjamanTujuan as $tujuan)
                                                            <option value="{{ $tujuan->id }}">{{ $tujuan->nomor_pinjaman }} — {{ $tujuan->member?->nama ?? 'Anggota dihapus' }} ({{ $tujuan->statusLabel() }})</option>
                                                        @endforeach
                                                    </select>
                                                    <input type="date" name="tanggal" value="{{ now()->toDateString() }}" class="input" title="Tanggal pengalihan">
                                                    <input type="text" name="alasan" class="input" placeholder="Alasan pengalihan (wajib)" required maxlength="500">
                                                    <input type="text" name="catatan" class="input" placeholder="Catatan (wajib bila beda anggota)" maxlength="1000">
                                                    <button type="submit" class="btn btn--ghost btn--sm" @disabled($pinjamanTujuan->isEmpty()) data-confirm-button="Alihkan agunan {{ $agunan->nama }} ke pinjaman tujuan?"><x-icon name="arrow-right" /> Alihkan Agunan</button>
                                                </form>
                                                <form method="POST" action="{{ route('loans.collateral.return', $agunan) }}" style="display: grid; gap: 6px; min-width: 220px; text-align: left;">
                                                    @csrf
                                                    <input type="date" name="tanggal_kembali" value="{{ now()->toDateString() }}" class="input" title="Tanggal pengembalian">
                                                    <input type="text" name="diterima_oleh" class="input" placeholder="Nama penerima agunan (wajib)" required maxlength="150">
                                                    <input type="text" name="catatan" class="input" placeholder="Catatan pengembalian (opsional)" maxlength="1000">
                                                    <button type="submit" class="btn btn--ghost btn--sm" data-confirm-button="Kembalikan agunan {{ $agunan->nama }} kepada anggota?"><x-icon name="check" /> Kembalikan Agunan</button>
                                                </form>
                                            @else
                                                <span class="hint">Agunan dapat dialihkan atau dikembalikan setelah pinjaman asal Lunas.</span>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @if ($agunan->transfers->isNotEmpty())
                                <tr>
                                    <td colspan="8" style="background: rgba(0,0,0,0.02);">
                                        <strong style="font-size: 13px;">Riwayat Pengalihan / Pengembalian Agunan {{ $agunan->nama }}</strong>
                                        <div class="table-wrap" style="margin-top: 6px;">
                                            <table class="table">
                                                <thead><tr><th>Tanggal</th><th>Jenis</th><th>Dari Pinjaman</th><th>Ke Pinjaman</th><th>Alasan</th><th>Catatan</th><th>Petugas</th><th>Aksi</th></tr></thead>
                                                <tbody>
                                                    @foreach ($agunan->transfers as $tf)
                                                        <tr>
                                                            <td class="nowrap">{{ tanggal_indo($tf->tanggal) }}</td>
                                                            <td>{{ $tf->isPengembalian() ? 'Pengembalian' : 'Pengalihan' }}</td>
                                                            <td>{{ $tf->dariLoan?->nomor_pinjaman ?? '-' }}@if ($tf->dariLoan?->member)<span class="table__sub">{{ $tf->dariLoan->member->nama }}</span>@endif</td>
                                                            <td>{{ $tf->keLoan?->nomor_pinjaman ?? '-' }}@if ($tf->keLoan?->member)<span class="table__sub">{{ $tf->keLoan->member->nama }}</span>@endif</td>
                                                            <td>{{ $tf->alasan }}</td>
                                                            <td>{{ $tf->catatan ?: '-' }}</td>
                                                            <td>{{ $tf->petugas?->name ?? '-' }}</td>
                                                            <td>
                                                                @can('loans.view')
                                                                    <a href="{{ route('loans.collateral.print', [$agunan, $tf]) }}" class="btn btn--ghost btn--sm" target="_blank" rel="noopener"><x-icon name="printer" /> {{ $tf->isPengembalian() ? 'Tanda Terima' : 'Berita Acara' }}</a>
                                                                @endcan
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @can('loans.collateral')
            @if (! $pinjaman->isLunas())
                <form method="POST" action="{{ route('loans.collateral.store', $pinjaman) }}" enctype="multipart/form-data" style="margin-top: 16px;">
                    @csrf
                    <h3 style="margin: 0 0 10px; font-family: var(--font-serif, Georgia, serif);">Tambah Agunan</h3>
                    <div class="form-grid">
                        <div class="field">
                            <label for="agunan_nama">Nama Agunan</label>
                            <input type="text" id="agunan_nama" name="nama" value="{{ old('nama') }}" class="input @error('nama') is-invalid @enderror" maxlength="150" required placeholder="Contoh: Sertifikat Tanah No. 123">
                            @error('nama') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="field">
                            <label for="agunan_jenis">Jenis <span class="opsional label">(opsional)</span></label>
                            <input type="text" id="agunan_jenis" name="jenis" value="{{ old('jenis') }}" class="input" maxlength="50" placeholder="Tanah, Bangunan, Kendaraan, dll.">
                        </div>
                        <div class="field">
                            <label for="agunan_nilai">Estimasi Nilai <span class="opsional label">(opsional)</span></label>
                            <div class="input-group">
                                <input type="number" id="agunan_nilai" name="estimasi_nilai" value="{{ old('estimasi_nilai', 0) }}" min="0" step="1000" class="input @error('estimasi_nilai') is-invalid @enderror">
                                <span class="input-group__addon">Rupiah</span>
                            </div>
                            @error('estimasi_nilai') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="field">
                            <label for="agunan_bukti">Nomor Bukti <span class="opsional label">(opsional)</span></label>
                            <input type="text" id="agunan_bukti" name="nomor_bukti" value="{{ old('nomor_bukti') }}" class="input" maxlength="100" placeholder="Nomor sertifikat / BPKB / bukti">
                        </div>
                        <div class="field">
                            <label for="agunan_foto">Foto <span class="opsional label">(opsional)</span></label>
                            <input type="file" id="agunan_foto" name="foto" accept="image/jpeg,image/png,image/webp" class="input @error('foto') is-invalid @enderror">
                            <span class="hint">JPG, PNG, atau WEBP. Maksimal 2 MB.</span>
                            @error('foto') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="field field--full">
                            <label for="agunan_keterangan">Keterangan <span class="opsional label">(opsional)</span></label>
                            <textarea id="agunan_keterangan" name="keterangan" class="textarea" maxlength="1000">{{ old('keterangan') }}</textarea>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary"><x-icon name="plus" /> Tambah Agunan</button>
                    </div>
                </form>
            @endif
        @endcan
    </div>

    @if ($pinjaman->restructurings->isNotEmpty() || $pinjaman->status === 'berjalan')
        <div class="card no-print" style="margin-top: 16px;">
            <div class="card__head">
                <div>
                    <h2>Restrukturisasi Pinjaman</h2>
                    <p>Ubah tenor, bunga, atau jadwal angsuran pinjaman aktif. Perubahan berlaku setelah disetujui ketua.</p>
                </div>
            </div>

            @if ($pinjaman->restructurings->isNotEmpty())
                <div class="table-wrap" style="margin-bottom: 16px;">
                    <table class="table">
                        <thead>
                            <tr><th>Tanggal</th><th>Sebelum</th><th>Sesudah</th><th>Alasan</th><th>Status</th><th>Diputuskan</th><th style="text-align: right;">Aksi</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($pinjaman->restructurings as $r)
                                <tr>
                                    <td class="nowrap">{{ tanggal_indo($r->tanggal) }}</td>
                                    <td>Tenor {{ $r->tenor_lama }} bln<br>{{ \App\Models\Loan::daftarJenisBunga()[$r->jenis_bunga_lama] ?? $r->jenis_bunga_lama }} {{ angka($r->bunga_lama, 2) }}%</td>
                                    <td>Tenor {{ $r->tenor_baru }} bln<br>{{ \App\Models\Loan::daftarJenisBunga()[$r->jenis_bunga_baru] ?? $r->jenis_bunga_baru }} {{ angka($r->bunga_baru, 2) }}%</td>
                                    <td>{{ $r->alasan }}@if ($r->alasan_penolakan)<span class="table__sub">Ditolak: {{ $r->alasan_penolakan }}</span>@endif</td>
                                    <td><span class="badge badge--{{ $r->status === 'disetujui' ? 'lunas' : ($r->status === 'ditolak' ? 'ditolak' : 'menunggu') }}">{{ $r->statusLabel() }}</span></td>
                                    <td>
                                        {{ $r->pemutus?->name ?? '-' }}
                                        @if ($r->diputuskan_at)<span class="table__sub">{{ tanggal_indo($r->diputuskan_at) }}</span>@endif
                                    </td>
                                    <td>
                                        <div class="table__actions">
                                            @can('loans.restructure.approve')
                                                @if ($r->status === 'menunggu')
                                                    <form method="POST" action="{{ route('loans.restructure.approve', $r) }}">
                                                        @csrf
                                                        <button type="submit" class="btn btn--primary btn--sm" data-confirm-button="Setujui restrukturisasi pinjaman {{ $pinjaman->nomor_pinjaman }}? Jadwal angsuran dihitung ulang."><x-icon name="check" /> Setujui</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('loans.restructure.reject', $r) }}" style="display: inline-flex; gap: 6px;">
                                                        @csrf
                                                        <input type="text" name="alasan_penolakan" class="input" placeholder="Alasan penolakan" required maxlength="1000" style="min-width: 160px;">
                                                        <button type="submit" class="btn btn--danger btn--sm"><x-icon name="trash" /> Tolak</button>
                                                    </form>
                                                @endif
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @can('loans.restructure')
                @if ($pinjaman->status === 'berjalan' && ! $pinjaman->restructurings->where('status', 'menunggu')->count())
                    <form method="POST" action="{{ route('loans.restructure.store', $pinjaman) }}">
                        @csrf
                        <h3 style="margin: 0 0 10px; font-family: var(--font-serif, Georgia, serif);">Ajukan Restrukturisasi</h3>
                        <div class="form-grid">
                            <div class="field">
                                <label for="res_tanggal">Tanggal Berlaku</label>
                                <input type="date" id="res_tanggal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="input @error('tanggal') is-invalid @enderror">
                                @error('tanggal') <span class="error-text">{{ $message }}</span> @enderror
                            </div>
                            <div class="field">
                                <label for="res_tenor">Tenor Baru (bulan)</label>
                                <input type="number" id="res_tenor" name="tenor_bulan" value="{{ old('tenor_bulan', $pinjaman->tenor_bulan) }}" min="1" max="120" class="input @error('tenor_bulan') is-invalid @enderror" required>
                                @error('tenor_bulan') <span class="error-text">{{ $message }}</span> @enderror
                            </div>
                            <div class="field">
                                <label for="res_jenis">Jenis Bunga Baru</label>
                                <select id="res_jenis" name="jenis_bunga" class="select @error('jenis_bunga') is-invalid @enderror" required>
                                    @foreach (\App\Models\Loan::daftarJenisBunga() as $kode => $label)
                                        <option value="{{ $kode }}" @selected(old('jenis_bunga', $pinjaman->jenis_bunga) === $kode)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('jenis_bunga') <span class="error-text">{{ $message }}</span> @enderror
                            </div>
                            <div class="field">
                                <label for="res_bunga">Bunga Baru (% per tahun)</label>
                                <input type="number" id="res_bunga" name="bunga_persen" value="{{ old('bunga_persen', (float) $pinjaman->bunga_persen) }}" min="0" max="100" step="0.01" class="input @error('bunga_persen') is-invalid @enderror" required>
                                @error('bunga_persen') <span class="error-text">{{ $message }}</span> @enderror
                            </div>
                            <div class="field field--full">
                                <label for="res_alasan">Alasan Restrukturisasi</label>
                                <textarea id="res_alasan" name="alasan" class="textarea @error('alasan') is-invalid @enderror" maxlength="1000" required placeholder="Contoh: Penurunan kemampuan bayar anggota karena musim panen gagal">{{ old('alasan') }}</textarea>
                                @error('alasan') <span class="error-text">{{ $message }}</span> @enderror
                            </div>
                            <div class="field field--full">
                                <label for="res_catatan">Catatan <span class="opsional label">(opsional)</span></label>
                                <input type="text" id="res_catatan" name="catatan" value="{{ old('catatan') }}" class="input" maxlength="1000">
                            </div>
                        </div>
                        <div class="hint">Jadwal dihitung ulang dari sisa pokok berjalan setelah disetujui. Pokok pinjaman tidak berubah sehingga tidak ada jurnal penyesuaian.</div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn--primary" data-confirm-button="Ajukan restrukturisasi pinjaman {{ $pinjaman->nomor_pinjaman }}?"><x-icon name="check" /> Ajukan Restrukturisasi</button>
                        </div>
                    </form>
                @endif
            @endcan
        </div>
    @endif
@endsection
