@extends('layouts.app')

@section('title', 'Notifikasi WhatsApp')
@section('crumb', 'Notifikasi WA')

@section('content')
    @php
        $notif = app(\App\Services\NotifikasiService::class);
    @endphp
    <div class="page-head">
        <div>
            <h1>Notifikasi WhatsApp</h1>
            <p class="page-head__sub">Antrean dan riwayat pesan siap kirim. Semua pesan hanya membuka wa.me dengan teks siap kirim, tidak ada pengiriman otomatis.</p>
        </div>
        <div class="page-head__actions">
            @can('wa.manage')
                <form method="POST" action="{{ route('notifications.reminder') }}">
                    @csrf
                    <button type="submit" class="btn btn--primary" data-confirm-button="Buat pengingat WhatsApp untuk semua angsuran jatuh tempo H-3 sampai lewat jatuh tempo?">
                        <x-icon name="whatsapp" /> Buat Pengingat Massal
                    </button>
                </form>
            @endcan
            <a href="{{ route('settings.wa.index') }}" class="btn btn--ghost"><x-icon name="settings" /> Pengaturan WhatsApp</a>
        </div>
    </div>

    @if (! $waAktifPengingat)
        <div class="alert alert--info"><x-icon name="alert" /><div>Notifikasi pengingat angsuran jatuh tempo sedang nonaktif di <a href="{{ route('settings.wa.index') }}">Pengaturan WhatsApp</a>.</div></div>
    @endif

    <div class="grid grid--stats" style="margin-bottom: 16px;">
        <div class="card stat">
            <div class="stat__top"><span class="stat__label">Total Sesuai Filter</span><span class="stat__icon"><x-icon name="whatsapp" /></span></div>
            <div class="stat__value stat__value--sm">{{ angka($ringkasan['total']) }}</div>
            <div class="stat__meta">Seluruh antrean: <strong>{{ angka($ringkasan['semua_antre']) }}</strong></div>
        </div>
        <div class="card stat">
            <div class="stat__top"><span class="stat__label">Antre</span><span class="stat__icon stat__icon--gold"><x-icon name="calendar" /></span></div>
            <div class="stat__value stat__value--sm">{{ angka($ringkasan['antre']) }}</div>
            <div class="stat__meta">Belum ditandai terkirim</div>
        </div>
        <div class="card stat">
            <div class="stat__top"><span class="stat__label">Terkirim</span><span class="stat__icon"><x-icon name="check-circle" /></span></div>
            <div class="stat__value stat__value--sm">{{ angka($ringkasan['terkirim']) }}</div>
            <div class="stat__meta">Sudah ditandai terkirim</div>
        </div>
    </div>

    <div class="card" style="margin-bottom: 16px;">
        <form method="GET" action="{{ route('notifications.index') }}" class="form-grid">
            <div class="field">
                <label for="jenis">Jenis Notifikasi</label>
                <select id="jenis" name="jenis" class="select">
                    <option value="">— Semua jenis —</option>
                    @foreach ($jenisOptions as $kode => $label)
                        <option value="{{ $kode }}" @selected($filter['jenis'] === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="tanggal_mulai">Tanggal Mulai</label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ $filter['tanggal_mulai'] }}" class="input">
            </div>
            <div class="field">
                <label for="tanggal_selesai">Tanggal Selesai</label>
                <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ $filter['tanggal_selesai'] }}" class="input">
            </div>
            <div class="field" style="align-self: end;">
                <div class="btn-row">
                    <button type="submit" class="btn btn--primary"><x-icon name="search" /> Filter</button>
                    <a href="{{ route('notifications.index') }}" class="btn btn--ghost">Reset</a>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card__head">
            <div>
                <h2>Daftar Pesan WhatsApp</h2>
                <p>Pesan dibuat otomatis dari kejadian simpanan/pinjaman atau lewat tombol pengingat massal.</p>
            </div>
        </div>
        @if ($pesan->isEmpty())
            <div class="table-empty">
                <strong>Belum ada pesan WhatsApp</strong>
                Pesan akan muncul di sini saat ada kejadian simpanan/pinjaman atau setelah pengingat massal dibuat.
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Penerima</th>
                            <th>Nomor Tujuan</th>
                            <th>Pesan</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pesan as $m)
                            <tr>
                                <td class="nowrap">{{ tanggal_indo($m->tanggal) }}</td>
                                <td><span class="badge badge--tanpa-titik">{{ $m->jenisLabel() }}</span></td>
                                <td>
                                    <strong>{{ $m->nama_penerima ?: '-' }}</strong>
                                    @if ($m->member)
                                        <span class="table__sub">{{ $m->member->nomor_anggota }}</span>
                                    @endif
                                </td>
                                <td class="nowrap">{{ $m->nomor_tujuan }}</td>
                                <td style="min-width: 260px; white-space: pre-line;">{{ $m->pesan }}</td>
                                <td>
                                    <span class="badge badge--{{ $m->status === 'terkirim' ? 'lunas' : 'menunggu' }}">{{ $m->statusLabel() }}</span>
                                    @if ($m->status === 'terkirim' && $m->dikirim_at)
                                        <span class="table__sub">{{ tanggal_indo($m->dikirim_at) }} {{ $m->dikirim_at->format('H:i') }}</span>
                                        <span class="table__sub">{{ $m->penanda?->name ?? 'Sistem' }}</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ $notif->tautanWhatsApp($m->nomor_tujuan, $m->pesan) }}" class="btn btn--primary btn--sm" target="_blank" rel="noopener">
                                            <x-icon name="whatsapp" /> Buka WhatsApp
                                        </a>
                                        @can('wa.manage')
                                            @if ($m->status === 'antre')
                                                <form method="POST" action="{{ route('notifications.sent', $m) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn--ghost btn--sm" data-confirm-button="Tandai pesan untuk {{ $m->nama_penerima }} sebagai terkirim?">
                                                        <x-icon name="check" /> Tandai Terkirim
                                                    </button>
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
            {{ $pesan->links('partials.pagination') }}
        @endif
    </div>
@endsection
