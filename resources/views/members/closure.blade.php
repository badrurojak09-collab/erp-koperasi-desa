@extends('layouts.app')

@section('title', 'Penutupan Keanggotaan ' . $anggota->nama)
@section('crumb', 'Data Anggota / Penutupan Keanggotaan')

@section('content')
    @php
        $saldo = $ringkasan['saldo'];
        $belumLunas = $ringkasan['pinjaman_belum_lunas'];
        $bisaDitutup = $ringkasan['bisa_ditutup'];
    @endphp

    <div class="page-head">
        <div>
            <h1>Penutupan Keanggotaan</h1>
            <p class="page-head__sub">
                {{ $anggota->nomor_anggota }} &middot; {{ $anggota->nama }}
                <span class="badge badge--{{ $anggota->status }}">{{ $anggota->statusLabel() }}</span>
            </p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('members.show', $anggota) }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    @if ($saldo['total'] > 0 || $belumLunas->isNotEmpty())
        <div class="grid grid--2" style="align-items: start;">
            <div class="card">
                <div class="card__head">
                    <div>
                        <h2>Rincian Simpanan</h2>
                        <p>Semua saldo simpanan sah anggota yang akan dikembalikan.</p>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>Jenis Simpanan</th><th class="num">Saldo</th></tr>
                        </thead>
                        <tbody>
                            <tr><td>Simpanan Pokok</td><td class="num">{{ rupiah($saldo['pokok']) }}</td></tr>
                            <tr><td>Simpanan Wajib</td><td class="num">{{ rupiah($saldo['wajib']) }}</td></tr>
                            <tr><td>Simpanan Sukarela</td><td class="num">{{ rupiah($saldo['sukarela']) }}</td></tr>
                            <tr><td><strong>Total Simpanan</strong></td><td class="num"><strong>{{ rupiah($saldo['total']) }}</strong></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card__head">
                    <div>
                        <h2>Status Pinjaman</h2>
                        <p>Semua pinjaman harus berstatus Lunas atau Ditolak sebelum keanggotaan ditutup.</p>
                    </div>
                </div>
                @if ($belumLunas->isEmpty())
                    <div class="alert alert--success"><x-icon name="check-circle" /><div>Tidak ada pinjaman yang belum lunas. Anggota dapat ditutup keanggotaannya.</div></div>
                @else
                    <div class="alert alert--error" role="alert">
                        <x-icon name="alert" />
                        <div>
                            Masih ada pinjaman yang belum lunas atau belum diputuskan. Selesaikan terlebih dahulu:
                            <ul style="margin: 6px 0 0; padding-left: 18px;">
                                @foreach ($belumLunas as $p)
                                    <li>{{ $p->nomor_pinjaman }} — {{ $p->statusLabel() }} — sisa {{ rupiah($p->sisa_pokok) }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    @if ($anggota->status === 'keluar')
        <div class="card" style="margin-top: 16px;">
            <div class="card__head">
                <div>
                    <h2>Anggota Sudah Keluar</h2>
                    <p>Tanggal keluar {{ tanggal_indo($anggota->tanggal_keluar) }}. Alasan: {{ $anggota->alasan_keluar ?: '-' }}</p>
                </div>
            </div>
            @if ($closureTerakhir ?? $riwayat->first())
                @php $cl = $riwayat->first(); @endphp
                <p>Nomor penutupan <strong>{{ $cl->nomor_penutupan }}</strong> &middot; dikembalikan {{ rupiah($cl->total_dikembalikan) }} &middot; potongan {{ rupiah($cl->total_potongan) }}.</p>
                <a href="{{ route('members.closure.print', [$anggota, $cl]) }}" class="btn btn--ghost" target="_blank" rel="noopener"><x-icon name="printer" /> Cetak Surat Konfirmasi</a>
            @endif
        </div>
    @endif

    @if ($anggota->status === 'aktif')
        <div class="card" style="margin-top: 16px;">
            <div class="card__head">
                <div>
                    <h2>Form Penutupan Keanggotaan</h2>
                    <p>Simpanan dikembalikan setelah dipotong bila ada. Status anggota menjadi Keluar dan tidak dapat membuat transaksi baru.</p>
                </div>
            </div>

            @if ($errors->any())
                <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
            @endif

            @if (! $bisaDitutup)
                <div class="alert alert--info"><x-icon name="alert" /><div>Penutupan belum dapat diproses. {{ $belumLunas->isNotEmpty() ? 'Lunasi atau tolak pinjaman yang tersisa terlebih dahulu.' : 'Status anggota bukan aktif.' }}</div></div>
            @endif

            <form method="POST" action="{{ route('members.closure.store', $anggota) }}" novalidate>
                @csrf
                <div class="form-grid">
                    <div class="field">
                        <label for="tanggal">Tanggal Penutupan</label>
                        <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="input @error('tanggal') is-invalid @enderror" required>
                        @error('tanggal') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label for="metode">Metode Pengembalian</label>
                        <select id="metode" name="metode" class="select @error('metode') is-invalid @enderror" required>
                            <option value="tunai" @selected(old('metode', 'tunai') === 'tunai')>Tunai (Kas)</option>
                            <option value="transfer" @selected(old('metode') === 'transfer')>Transfer Bank</option>
                        </select>
                        @error('metode') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label for="potongan">Potongan <span class="opsional label">(opsional, mis. tunggakan)</span></label>
                        <div class="input-group">
                            <input type="number" id="potongan" name="potongan" value="{{ old('potongan', 0) }}" min="0" step="1000" class="input @error('potongan') is-invalid @enderror" inputmode="numeric">
                            <span class="input-group__addon">Rupiah</span>
                        </div>
                        <span class="hint">Total simpanan {{ rupiah($saldo['total']) }}. Potongan tidak boleh melebihi total simpanan.</span>
                        @error('potongan') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label for="potongan_keterangan">Keterangan Potongan <span class="opsional label">(opsional)</span></label>
                        <input type="text" id="potongan_keterangan" name="potongan_keterangan" value="{{ old('potongan_keterangan') }}" class="input" maxlength="255" placeholder="Contoh: Tunggakan iuran atau biaya administrasi">
                        @error('potongan_keterangan') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                    <div class="field field--full">
                        <label for="alasan">Alasan Keluar</label>
                        <textarea id="alasan" name="alasan" class="textarea @error('alasan') is-invalid @enderror" maxlength="1000" required placeholder="Contoh: Pindah domisili keluar desa">{{ old('alasan') }}</textarea>
                        @error('alasan') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn--danger" @disabled(! $bisaDitutup) data-confirm-button="Tutup keanggotaan {{ $anggota->nama }}? Status anggota menjadi Keluar.">
                        <x-icon name="check" /> Proses Penutupan Keanggotaan
                    </button>
                </div>
            </form>
        </div>
    @endif

    @if ($riwayat->isNotEmpty())
        <div class="card" style="margin-top: 16px;">
            <div class="card__head"><div><h2>Riwayat Penutupan</h2><p>Semua penutupan dan aktivasi kembali tersimpan.</p></div></div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nomor</th><th>Tanggal</th><th class="num">Total Simpanan</th><th class="num">Potongan</th><th class="num">Dikembalikan</th><th>Status</th><th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($riwayat as $cl)
                            <tr>
                                <td><strong>{{ $cl->nomor_penutupan }}</strong></td>
                                <td class="nowrap">{{ tanggal_indo($cl->tanggal) }}</td>
                                <td class="num">{{ rupiah($cl->total_simpanan) }}</td>
                                <td class="num">{{ rupiah($cl->total_potongan) }}</td>
                                <td class="num"><strong>{{ rupiah($cl->total_dikembalikan) }}</strong></td>
                                <td>
                                    @if ($cl->isDibukaKembali())
                                        <span class="badge badge--aktif">Dibuka Kembali</span>
                                        <span class="table__sub">{{ tanggal_indo($cl->dibuka_kembali_at) }}</span>
                                    @else
                                        <span class="badge badge--keluar">Ditutup</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('members.closure.print', [$anggota, $cl]) }}" class="btn btn--ghost btn--sm" target="_blank" rel="noopener"><x-icon name="printer" /> Cetak</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
