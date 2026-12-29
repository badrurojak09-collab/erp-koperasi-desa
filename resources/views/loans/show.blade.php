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
@endsection
