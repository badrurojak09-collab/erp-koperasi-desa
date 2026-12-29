@extends('layouts.app')

@section('title', 'Koreksi & Pembatalan Simpanan')
@section('crumb', 'Simpanan / Koreksi')

@section('content')
    <div class="page-head">
        <div>
            <h1>Koreksi &amp; Pembatalan Simpanan</h1>
            <p class="page-head__sub">Pengajuan koreksi atau pembatalan dari bendahara/super admin. Perubahan berlaku setelah disetujui ketua/super admin. Transaksi asli tidak dihapus dari riwayat.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('savings.index') }}" class="btn btn--ghost">
                <x-icon name="arrow-left" /> Kembali ke Simpanan
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            <x-icon name="alert" />
            <div>
                <strong>Pengajuan tidak dapat diproses:</strong>
                <ul>
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="card">
        <form method="GET" action="{{ route('savings.corrections.index') }}" class="filter-bar">
            <div class="field">
                <label for="status">Status pengajuan</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua status</option>
                    @foreach ($statusOptions as $kode => $label)
                        <option value="{{ $kode }}" @selected($filter['status'] === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn--primary">Terapkan</button>
            @if ($filter['status'] !== '')
                <a href="{{ route('savings.corrections.index') }}" class="btn btn--ghost">Reset</a>
            @endif
        </form>

        <div class="mini-stats">
            <span>Menunggu persetujuan: <strong>{{ angka($jumlahMenunggu) }}</strong></span>
            @cannot('savings.approve')
                <span>Persetujuan dilakukan oleh ketua atau super admin.</span>
            @endcannot
        </div>

        @if ($koreksi->isEmpty())
            <div class="table-empty">
                <strong>Belum ada pengajuan koreksi</strong>
                Pengajuan pembatalan atau koreksi transaksi simpanan akan tampil di sini.
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Transaksi Asal</th>
                            <th>Tipe</th>
                            <th>Alasan &amp; Data Baru</th>
                            <th>Diajukan</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($koreksi as $k)
                            @php $trx = $k->transaction; @endphp
                            <tr>
                                <td>
                                    <strong>{{ $trx?->nomor_transaksi ?? '-' }}</strong>
                                    <span class="table__sub">
                                        {{ $trx?->member?->nama ?? 'Anggota dihapus' }} &middot; {{ $trx?->member?->nomor_anggota ?? '-' }}
                                    </span>
                                    @if ($trx)
                                        <span class="table__sub">
                                            {{ $trx->jenisLabel() }} &middot; {{ rupiah($trx->jumlah) }}
                                            @if ($trx->tanggal) &middot; {{ tanggal_indo($trx->tanggal) }} @endif
                                        </span>
                                    @endif
                                </td>
                                <td><span class="badge badge--tanpa-titik">{{ $k->tipeLabel() }}</span></td>
                                <td>
                                    {{ $k->alasan }}
                                    @if ($k->tipe === 'koreksi')
                                        <div class="koreksi-detail">
                                            <strong>Data baru:</strong>
                                            jumlah {{ rupiah($k->dataBaru('jumlah', $trx?->jumlah)) }},
                                            tanggal {{ tanggal_indo($k->dataBaru('tanggal', $trx?->tanggal)) }}@if ($k->dataBaru('keterangan')) ,
                                            keterangan "{{ $k->dataBaru('keterangan') }}"@endif
                                        </div>
                                    @endif
                                </td>
                                <td class="nowrap">
                                    {{ $k->pengaju?->name ?? 'Sistem' }}
                                    <span class="table__sub">{{ tanggal_indo($k->created_at) }} {{ $k->created_at?->format('H:i') }}</span>
                                </td>
                                <td>
                                    <span class="badge badge--{{ $k->status }}">{{ $k->statusLabel() }}</span>
                                    @if ($k->diputuskan_at)
                                        <span class="table__sub">
                                            {{ $k->pemutus?->name ?? 'Sistem' }} &middot; {{ tanggal_indo($k->diputuskan_at) }}
                                        </span>
                                    @endif
                                    @if ($k->catatan_keputusan)
                                        <span class="table__sub">Catatan: {{ $k->catatan_keputusan }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($k->status === 'menunggu' && auth()->user()->can('savings.approve'))
                                        <details class="details-review">
                                            <summary>Tinjau</summary>
                                            <form method="POST" action="{{ route('savings.corrections.approve', $k) }}">
                                                @csrf
                                                <textarea name="catatan_keputusan" class="textarea" maxlength="500"
                                                          placeholder="Catatan keputusan (opsional)"></textarea>
                                                <div class="btn-row">
                                                    <button type="submit" class="btn btn--primary btn--sm">
                                                        <x-icon name="check" /> Setujui
                                                    </button>
                                                    <button type="submit" class="btn btn--danger btn--sm"
                                                            formaction="{{ route('savings.corrections.reject', $k) }}"
                                                            data-confirm-button="Tolak pengajuan koreksi ini? Transaksi asal tidak akan berubah.">
                                                        <x-icon name="trash" /> Tolak
                                                    </button>
                                                </div>
                                            </form>
                                        </details>
                                    @elseif ($k->status === 'menunggu')
                                        <span class="hint">Menunggu persetujuan ketua</span>
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $koreksi->links('partials.pagination') }}
        @endif
    </div>
@endsection
