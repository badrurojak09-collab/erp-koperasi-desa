@extends('layouts.app')

@section('title', 'Koreksi Transaksi Simpanan')
@section('crumb', 'Simpanan / Koreksi ' . $transaksi->nomor_transaksi)

@section('content')
    <div class="page-head">
        <div>
            <h1>Koreksi / Pembatalan Transaksi</h1>
            <p class="page-head__sub">Transaksi {{ $transaksi->nomor_transaksi }}. Pengajuan akan diteruskan ke ketua/super admin untuk disetujui.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('savings.member', $transaksi->member_id) }}" class="btn btn--ghost">
                <x-icon name="arrow-left" /> Kembali
            </a>
        </div>
    </div>

    @if ($tidakBisa)
        <div class="alert alert--warning" role="alert">
            <x-icon name="alert" />
            <div>{{ $tidakBisa }}</div>
        </div>
    @endif

    <div class="card">
        <div class="card__head">
            <div>
                <h2>Transaksi Asal</h2>
                <p>Data transaksi yang akan dikoreksi atau dibatalkan.</p>
            </div>
            <span class="badge badge--{{ $transaksi->status }}">{{ $transaksi->statusLabel() }}</span>
        </div>

        <dl class="dl">
            <div>
                <dt>Nomor Transaksi</dt>
                <dd><strong>{{ $transaksi->nomor_transaksi }}</strong></dd>
            </div>
            <div>
                <dt>Tanggal</dt>
                <dd>{{ tanggal_indo($transaksi->tanggal) }}</dd>
            </div>
            <div>
                <dt>Anggota</dt>
                <dd>{{ $transaksi->member?->nama ?? '-' }} <span class="hint">({{ $transaksi->member?->nomor_anggota ?? '-' }})</span></dd>
            </div>
            <div>
                <dt>Jenis</dt>
                <dd>{{ $transaksi->jenisLabel() }}</dd>
            </div>
            <div>
                <dt>Jumlah</dt>
                <dd><strong>{{ rupiah($transaksi->jumlah) }}</strong></dd>
            </div>
            <div>
                <dt>Petugas Pencatat</dt>
                <dd>{{ $transaksi->creator?->name ?? 'Sistem' }}</dd>
            </div>
            <div>
                <dt>Keterangan</dt>
                <dd>{{ $transaksi->keterangan ?: '-' }}</dd>
            </div>
        </dl>
    </div>

    @if (! $tidakBisa)
        <form method="POST" action="{{ route('savings.corrections.store', $transaksi) }}" novalidate>
            @csrf

            <div class="card">
                <div class="section-title">
                    <span class="num">1</span>
                    <h2>Pengajuan</h2>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label for="tipe">Tipe Pengajuan</label>
                        <select id="tipe" name="tipe" class="select @error('tipe') is-invalid @enderror"
                                data-toggle-target="[data-koreksi-baris]" data-show-values="koreksi" required>
                            @foreach ($tipeOptions as $kode => $label)
                                <option value="{{ $kode }}" @selected(old('tipe', 'pembatalan') === $kode)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <span class="hint">Pembatalan: transaksi asal tidak dihitung lagi. Koreksi data: dibuat transaksi pengganti dengan data baru.</span>
                        @error('tipe') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div class="field field--full">
                        <label for="alasan">Alasan <span class="opsional label">(wajib, minimal 5 karakter)</span></label>
                        <textarea id="alasan" name="alasan" class="textarea @error('alasan') is-invalid @enderror" maxlength="500"
                                  placeholder="Contoh: Salah input jumlah setoran, seharusnya Rp 250.000." required>{{ old('alasan') }}</textarea>
                        @error('alasan') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div class="field @if (old('tipe', 'pembatalan') !== 'koreksi') is-hidden @endif" data-koreksi-baris>
                        <label for="jumlah">Jumlah Baru</label>
                        <div class="input-group">
                            <input type="number" id="jumlah" name="jumlah" min="1" step="1000" inputmode="numeric"
                                   value="{{ old('jumlah', (int) $transaksi->jumlah) }}"
                                   class="input @error('jumlah') is-invalid @enderror">
                            <span class="input-group__addon">Rupiah</span>
                        </div>
                        @error('jumlah') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div class="field @if (old('tipe', 'pembatalan') !== 'koreksi') is-hidden @endif" data-koreksi-baris>
                        <label for="tanggal">Tanggal Baru</label>
                        <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', $transaksi->tanggal->format('Y-m-d')) }}"
                               class="input @error('tanggal') is-invalid @enderror">
                        @error('tanggal') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div class="field field--full @if (old('tipe', 'pembatalan') !== 'koreksi') is-hidden @endif" data-koreksi-baris>
                        <label for="keterangan">Keterangan Baru <span class="opsional label">(opsional)</span></label>
                        <input type="text" id="keterangan" name="keterangan" maxlength="200" value="{{ old('keterangan', $transaksi->keterangan) }}"
                               class="input @error('keterangan') is-invalid @enderror">
                        @error('keterangan') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="info-box">
                    <strong>Catatan:</strong> Transaksi asli tetap tersimpan di riwayat dengan status
                    <em>Dibatalkan</em> atau <em>Dikoreksi</em>. Perubahan baru dihitung ke saldo setelah disetujui
                    ketua/super admin. Semua pengajuan dan keputusan tercatat di log aktivitas.
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn--primary">
                        <x-icon name="check" /> Kirim Pengajuan
                    </button>
                    <a href="{{ route('savings.member', $transaksi->member_id) }}" class="btn btn--ghost">Batal</a>
                </div>
            </div>
        </form>
    @endif
@endsection
