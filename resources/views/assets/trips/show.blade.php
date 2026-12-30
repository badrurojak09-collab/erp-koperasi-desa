@extends('layouts.app')

@section('title', 'Perjalanan ' . $trip->nomor)
@section('crumb', 'Manajemen Aset / Riwayat Perjalanan / ' . $trip->nomor)

@section('content')
    <div class="page-head">
        <div>
            <h1>Surat Jalan {{ $trip->nomor }}</h1>
            <p class="page-head__sub">{{ $trip->asset?->nama ?? '-' }} &middot; {{ tanggal_indo($trip->tanggal_keluar) }} pukul {{ $trip->jam_keluar }} &middot; driver {{ $trip->driver_nama }}</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('assets.trips.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Riwayat Perjalanan</a>
            @if ($trip->asset)
                <a href="{{ route('assets.trips.surat', $trip) }}" class="btn btn--primary" target="_blank" rel="noopener"><x-icon name="printer" /> Cetak Surat Jalan</a>
            @endif
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Status Perjalanan</div>
            <div class="summary-box__value" style="font-size: 20px;">{{ $trip->statusLabel() }}</div>
            <div class="summary-box__note">{{ $trip->isSelesai() && $trip->selesai_at ? 'Selesai '.tanggal_indo($trip->selesai_at).' '.$trip->selesai_at->format('H:i') : 'Belum kembali' }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">KM Berangkat</div>
            <div class="summary-box__value">{{ $trip->km_berangkat !== null ? angka($trip->km_berangkat, 2) : '-' }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">KM Setelah Sampai</div>
            <div class="summary-box__value">{{ $trip->km_kembali !== null ? angka($trip->km_kembali, 2) : '-' }}</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Jarak Tempuh</div>
            <div class="summary-box__value">{{ ($trip->km_berangkat !== null && $trip->km_kembali !== null) ? angka($trip->jarakTempuh(), 2).' km' : '-' }}</div>
            <div class="summary-box__note">Biaya: {{ $trip->biaya !== null ? rupiah($trip->biaya) : '-' }}</div>
        </div>
    </div>

    <div class="grid grid--2" style="align-items: start; margin-top: 16px;">
        <div class="card">
            <div class="card__head"><div><h2>Data Perjalanan</h2><p>Rincian surat jalan dan kendaraan.</p></div></div>
            <dl class="dl">
                <div><dt>Nomor Surat Jalan</dt><dd>{{ $trip->nomor }}</dd></div>
                <div><dt>Kendaraan</dt><dd>{{ $trip->asset?->nama ?? '-' }} ({{ $trip->asset?->kode ?? '-' }})</dd></div>
                <div><dt>Merek / Tipe</dt><dd>{{ $trip->asset?->merek_tipe ?: '-' }}</dd></div>
                <div><dt>Nomor Polisi</dt><dd>{{ $trip->asset?->nomor_polisi ?: '-' }}</dd></div>
                <div><dt>Driver</dt><dd>{{ $trip->driver_nama }}</dd></div>
                <div><dt>Tujuan</dt><dd>{{ $trip->tujuan }}</dd></div>
                <div><dt>Tujuan Penggunaan</dt><dd>{{ $trip->keperluan }}</dd></div>
                <div><dt>Keluar</dt><dd>{{ tanggal_indo($trip->tanggal_keluar) }} pukul {{ $trip->jam_keluar }}</dd></div>
                <div><dt>Kembali</dt><dd>{{ $trip->tanggal_kembali ? tanggal_indo($trip->tanggal_kembali).' pukul '.$trip->jam_kembali : 'Belum kembali' }}</dd></div>
                <div><dt>KM Berangkat</dt><dd>{{ $trip->km_berangkat !== null ? angka($trip->km_berangkat, 2) : '-' }}</dd></div>
                <div><dt>KM Setelah Sampai</dt><dd>{{ $trip->km_kembali !== null ? angka($trip->km_kembali, 2) : '-' }}</dd></div>
                <div><dt>Jarak Tempuh</dt><dd>{{ ($trip->km_berangkat !== null && $trip->km_kembali !== null) ? angka($trip->jarakTempuh(), 2).' km' : '-' }}</dd></div>
                <div><dt>Biaya</dt><dd>{{ $trip->biaya !== null ? rupiah($trip->biaya) : '-' }}</dd></div>
                <div><dt>Keterangan</dt><dd>{{ $trip->keterangan ?: '-' }}</dd></div>
                <div><dt>Ketua</dt><dd>{{ $trip->ketuaNama() }}</dd></div>
                <div><dt>Manager</dt><dd>{{ $trip->managerNama() }}</dd></div>
                <div><dt>Dicatat Oleh</dt><dd>{{ $trip->creator?->name ?? 'Sistem' }}</dd></div>
            </dl>
        </div>

        <div class="card">
            @if ($trip->isSelesai())
                <div class="card__head"><div><h2>Perjalanan Selesai</h2><p>Data kembali sudah lengkap dan tercatat pada riwayat kendaraan.</p></div></div>
                <div class="info-box">
                    Kembali {{ tanggal_indo($trip->tanggal_kembali) }} pukul {{ $trip->jam_kembali }}.
                    @if ($trip->km_berangkat !== null && $trip->km_kembali !== null)
                        Jarak tempuh {{ angka($trip->jarakTempuh(), 2) }} km.
                    @endif
                    @if ($trip->biaya !== null) Biaya {{ rupiah($trip->biaya) }}. @endif
                </div>
            @elseif (auth()->user()->hasPermission('assets.trips.manage'))
                <div class="card__head"><div><h2>Lengkapi Perjalanan</h2><p>Kendaraan masih berstatus di jalan. Isi data kembali setelah kendaraan tiba.</p></div></div>
                <form method="POST" action="{{ route('assets.trips.selesai', $trip) }}" novalidate>
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="tanggal_kembali">Tanggal Kembali</label>
                            <input type="date" id="tanggal_kembali" name="tanggal_kembali" value="{{ old('tanggal_kembali', now()->toDateString()) }}" min="{{ $trip->tanggal_keluar->toDateString() }}" class="input" required>
                        </div>
                        <div class="field">
                            <label for="jam_kembali">Jam Kembali</label>
                            <input type="time" id="jam_kembali" name="jam_kembali" value="{{ old('jam_kembali', now()->format('H:i')) }}" class="input" required>
                        </div>
                        <div class="field">
                            <label for="km_kembali">KM Setelah Sampai</label>
                            <input type="number" id="km_kembali" name="km_kembali" value="{{ old('km_kembali') }}" min="{{ $trip->km_berangkat !== null ? (float) $trip->km_berangkat : 0 }}" step="0.1" class="input" placeholder="0">
                            @if ($trip->km_berangkat !== null)
                                <span class="hint">KM berangkat {{ angka($trip->km_berangkat, 2) }}. Nilai tidak boleh lebih kecil.</span>
                            @endif
                        </div>
                        <div class="field">
                            <label for="biaya">Biaya Bahan Bakar / Lain-lain</label>
                            <input type="number" id="biaya" name="biaya" value="{{ old('biaya', $trip->biaya !== null ? (float) $trip->biaya : '') }}" min="0" step="100" class="input" placeholder="0">
                        </div>
                        <div class="field field--full">
                            <label for="keterangan">Keterangan <span class="opsional label">(opsional)</span></label>
                            <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan', $trip->keterangan) }}" class="input" maxlength="1000">
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary" data-confirm-button="Tandai perjalanan {{ $trip->nomor }} selesai?"><x-icon name="check" /> Tandai Selesai</button>
                    </div>
                </form>
            @else
                <div class="card__head"><div><h2>Status Perjalanan</h2><p>Kendaraan masih berstatus di jalan.</p></div></div>
                <div class="info-box">Data kembali belum dilengkapi. Petugas yang berwenang dapat melengkapi KM setelah sampai, jam kembali, dan biaya perjalanan.</div>
            @endif
        </div>
    </div>
@endsection
