@extends('layouts.app')

@section('title', 'Simpanan Anggota')
@section('crumb', 'Simpanan / ' . $anggota->nomor_anggota)

@section('content')
    <div class="page-head">
        <div>
            <h1>Simpanan Anggota</h1>
            <p class="page-head__sub">
                {{ $anggota->nomor_anggota }} &middot; {{ $anggota->nama }}
                <span class="badge badge--{{ $anggota->status }}">{{ $anggota->statusLabel() }}</span>
            </p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('members.show', $anggota) }}" class="btn btn--ghost">
                <x-icon name="arrow-left" /> Profil Anggota
            </a>
            @if ($anggota->no_hp)
                @php
                    $notifWa = app(\App\Services\NotifikasiService::class);
                    $waUrl = $notifWa->tautanWhatsApp($anggota->no_hp, 'Halo '.$anggota->nama.' ('.$anggota->nomor_anggota.'), total simpanan Anda saat ini '.rupiah($saldo['total']).' di '.\App\Support\Pengaturan::get('nama_koperasi').'. Terima kasih.');
                @endphp
                <a href="{{ $waUrl }}" class="btn btn--ghost" target="_blank" rel="noopener">
                    <x-icon name="whatsapp" /> WhatsApp
                </a>
            @endif
            @can('savings.close')
                @if ($anggota->status === 'aktif')
                    <a href="{{ route('members.closure', $anggota) }}" class="btn btn--ghost">
                        <x-icon name="lock" /> Tutup Keanggotaan
                    </a>
                @endif
            @endcan
            @can('savings.manage')
                @if ($anggota->status !== 'keluar')
                    <a href="{{ route('savings.create', ['member_id' => $anggota->id]) }}" class="btn btn--primary">
                        <x-icon name="plus" /> Catat Transaksi
                    </a>
                @endif
            @endcan
        </div>
    </div>

    @if ($anggota->status === 'keluar')
        <div class="alert alert--info">
            <x-icon name="alert" />
            <div>Anggota ini sudah keluar sejak {{ tanggal_indo($anggota->tanggal_keluar) }}. Transaksi simpanan baru tidak dapat dibuat sampai anggota diaktifkan kembali.</div>
        </div>
    @endif

    @if ($transaksiTerakhir)
        <div class="alert alert--info no-print">
            <x-icon name="file" />
            <div>
                Transaksi terakhir yang baru dicatat:
                <strong>{{ $transaksiTerakhir->nomor_transaksi }}</strong> &middot; {{ $transaksiTerakhir->jenisLabel() }} &middot; {{ rupiah($transaksiTerakhir->jumlah) }}.
                <a href="{{ route('savings.print', $transaksiTerakhir) }}" class="btn btn--primary btn--sm" style="margin-left: 6px;" target="_blank" rel="noopener">
                    <x-icon name="printer" /> Cetak Bukti
                </a>
            </div>
        </div>
    @endif

    <div class="grid grid--stats">
        <div class="card stat">
            <div class="stat__top">
                <span class="stat__label">Simpanan Pokok</span>
                <span class="stat__icon"><x-icon name="sparkle" /></span>
            </div>
            <div class="stat__value stat__value--sm">{{ rupiah($saldo['pokok']) }}</div>
            <div class="stat__meta">Dibayar sekali saat menjadi anggota</div>
        </div>

        <div class="card stat">
            <div class="stat__top">
                <span class="stat__label">Simpanan Wajib</span>
                <span class="stat__icon"><x-icon name="calendar" /></span>
            </div>
            <div class="stat__value stat__value--sm">{{ rupiah($saldo['wajib']) }}</div>
            <div class="stat__meta">Setoran bulanan anggota</div>
        </div>

        <div class="card stat">
            <div class="stat__top">
                <span class="stat__label">Simpanan Sukarela</span>
                <span class="stat__icon stat__icon--gold"><x-icon name="savings" /></span>
            </div>
            <div class="stat__value stat__value--sm">{{ rupiah($saldo['sukarela']) }}</div>
            <div class="stat__meta">Saldo yang dapat ditarik anggota</div>
        </div>

        <div class="card stat">
            <div class="stat__top">
                <span class="stat__label">Total Simpanan</span>
                <span class="stat__icon"><x-icon name="reports" /></span>
            </div>
            <div class="stat__value stat__value--sm">{{ rupiah($saldo['total']) }}</div>
            <div class="stat__meta">Pokok + Wajib + Sukarela</div>
        </div>
    </div>

    <div class="card">
        <div class="card__head">
            <div>
                <h2>Buku Simpanan</h2>
                <p>Riwayat seluruh transaksi anggota. Kolom saldo sukarela menunjukkan saldo berjalan setelah transaksi sukarela atau penarikan.</p>
            </div>
            <a href="{{ route('savings.index', ['anggota' => $anggota->nomor_anggota]) }}" class="card__link">Semua transaksi &rarr;</a>
        </div>

        <form method="GET" action="{{ route('savings.member', $anggota) }}" class="filter-bar">
            <div class="field">
                <label for="tanggal_mulai">Tanggal mulai</label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ $filter['tanggal_mulai'] }}" class="input">
            </div>
            <div class="field">
                <label for="tanggal_selesai">Tanggal selesai</label>
                <input type="date" id="tanggal_selesai" name="tanggal_selesai" value="{{ $filter['tanggal_selesai'] }}" class="input">
            </div>
            <div class="field">
                <label for="jenis">Jenis</label>
                <select id="jenis" name="jenis" class="select">
                    <option value="">Semua jenis</option>
                    @foreach ($jenisOptions as $kode => $label)
                        <option value="{{ $kode }}" @selected($filter['jenis'] === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
            @if (array_filter($filter, fn ($v) => $v !== '') !== [])
                <a href="{{ route('savings.member', $anggota) }}" class="btn btn--ghost">Reset</a>
            @endif
        </form>

        @if ($riwayat->isEmpty())
            <div class="table-empty">
                <strong>Belum ada transaksi</strong>
                @if (array_filter($filter, fn ($v) => $v !== '') !== [])
                    Tidak ada transaksi yang cocok dengan filter tanggal atau jenis.
                @else
                    Anggota ini belum memiliki catatan simpanan.
                @endif
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Nomor</th>
                            <th>Jenis</th>
                            <th>Keterangan</th>
                            <th>Petugas</th>
                            <th class="num">Setoran</th>
                            <th class="num">Penarikan</th>
                            <th class="num">Saldo Sukarela</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($riwayat as $t)
                            @php $menunggu = $t->isSah() ? $t->correctionMenunggu() : null; @endphp
                            <tr class="{{ $t->isSah() ? '' : 'row-void' }}">
                                <td class="nowrap">{{ tanggal_indo($t->tanggal) }}</td>
                                <td class="nowrap"><strong>{{ $t->nomor_transaksi }}</strong></td>
                                <td><span class="badge badge--tanpa-titik">{{ $t->jenisLabel() }}</span></td>
                                <td>{{ $t->keterangan ?: '-' }}</td>
                                <td class="nowrap">{{ $t->creator?->name ?? 'Sistem' }}</td>
                                <td class="num">
                                    @if (! $t->isPenarikan())
                                        <span class="amount--plus">+ {{ rupiah($t->jumlah) }}</span>
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                                <td class="num">
                                    @if ($t->isPenarikan())
                                        <span class="amount--minus">&minus; {{ rupiah($t->jumlah) }}</span>
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                                <td class="num">
                                    @if ($t->menyentuhSukarela() && $t->isSah())
                                        {{ rupiah($t->saldo_sukarela_setelah) }}
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                                <td>
                                    <span class="badge badge--{{ $t->status }}">{{ $t->statusLabel() }}</span>
                                    @if ($menunggu)
                                        <span class="badge badge--menunggu">Menunggu koreksi</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('savings.print', $t) }}" class="btn btn--ghost btn--sm" title="Cetak bukti" target="_blank" rel="noopener">
                                            <x-icon name="printer" />
                                        </a>
                                        @can('savings.correct')
                                            @if ($t->isSah() && ! $menunggu)
                                                <a href="{{ route('savings.corrections.create', $t) }}" class="btn btn--ghost btn--sm" title="Koreksi atau batalkan transaksi">
                                                    <x-icon name="edit" />
                                                </a>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $riwayat->links('partials.pagination') }}
        @endif
    </div>
@endsection
