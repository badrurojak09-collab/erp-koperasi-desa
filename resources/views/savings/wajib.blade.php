@extends('layouts.app')

@section('title', 'Simpanan Wajib Massal')
@section('crumb', 'Simpanan / Wajib Massal')

@section('content')
    <div class="page-head">
        <div>
            <h1>Simpanan Wajib Massal</h1>
            <p class="page-head__sub">Catat simpanan wajib bulanan untuk banyak anggota aktif sekaligus. Satu anggota dan satu bulan menghasilkan satu transaksi. Bulan yang sudah tercatat otomatis dilewati.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('savings.index') }}" class="btn btn--ghost">
                <x-icon name="arrow-left" /> Kembali
            </a>
        </div>
    </div>

    @if ($hasil)
        <div class="card import-result">
            <div class="card__head">
                <div>
                    <h2>Hasil Pencatatan</h2>
                    <p>Periode {{ bulan_tahun_indo($hasil['mulai'] ?? $hasil['bulan_mulai']) }} selama {{ $hasil['jumlah_bulan'] }} bulan.</p>
                </div>
                <a href="{{ route('savings.index', ['jenis' => 'wajib']) }}" class="card__link">Lihat transaksi wajib &rarr;</a>
            </div>

            <div class="summary-row">
                <div class="summary-box summary-box--success">
                    <div class="summary-box__label">Berhasil Dicatat</div>
                    <div class="summary-box__value">{{ angka($hasil['berhasil']) }} transaksi</div>
                </div>
                <div class="summary-box">
                    <div class="summary-box__label">Total Nominal</div>
                    <div class="summary-box__value">{{ rupiah($hasil['total']) }}</div>
                </div>
                <div class="summary-box summary-box--danger">
                    <div class="summary-box__label">Dilewati / Gagal</div>
                    <div class="summary-box__value">{{ angka($hasil['dilewati']) }}</div>
                </div>
            </div>

            @if (count($hasil['rincian']) > 0)
                <div class="alert alert--warning" style="margin-bottom: 0;">
                    <x-icon name="alert" />
                    <div>
                        <strong>Rincian yang dilewati atau gagal:</strong>
                        <ul>
                            @foreach (array_slice($hasil['rincian'], 0, 60) as $baris)
                                <li>{{ $baris['pesan'] }}</li>
                            @endforeach
                        </ul>
                        @if (count($hasil['rincian']) > 60)
                            <p class="hint">Dan {{ count($hasil['rincian']) - 60 }} catatan lain.</p>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    @endif

    <form method="POST" action="{{ route('savings.wajib.store') }}" novalidate
          data-wajib-form
          data-nominal="{{ (string) (int) $nominalWajib }}"
          data-jumlah-aktif="{{ count($anggotaAktif) }}"
          data-confirm="Catat simpanan wajib untuk anggota yang dipilih? Transaksi yang sudah tercatat pada bulan yang sama akan dilewati.">
        @csrf

        <div class="card">
            <div class="section-title">
                <span class="num">1</span>
                <h2>Periode &amp; Jumlah Bulan</h2>
            </div>

            <div class="form-grid form-grid--3">
                <div class="field">
                    <label for="bulan_mulai">Bulan Mulai</label>
                    <input type="month" id="bulan_mulai" name="bulan_mulai" value="{{ old('bulan_mulai', $bulanIni) }}"
                           class="input @error('bulan_mulai') is-invalid @enderror" required>
                    @error('bulan_mulai') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="jumlah_bulan">Jumlah Bulan</label>
                    <select id="jumlah_bulan" name="jumlah_bulan" class="select @error('jumlah_bulan') is-invalid @enderror" required>
                        @for ($b = 1; $b <= 12; $b++)
                            <option value="{{ $b }}" @selected((int) old('jumlah_bulan', 1) === $b)>{{ $b }} bulan</option>
                        @endfor
                    </select>
                    @error('jumlah_bulan') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label>Nominal per Bulan</label>
                    <div class="input-group">
                        <input type="text" class="input" value="{{ rupiah($nominalWajib) }}" readonly>
                        <span class="input-group__addon">dari Pengaturan</span>
                    </div>
                    <span class="hint">Tanggal transaksi diset tanggal 10 setiap bulan.</span>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title">
                <span class="num">2</span>
                <h2>Pilih Anggota</h2>
            </div>

            <div class="radio-row">
                <label class="checkbox">
                    <input type="radio" name="pilihan" value="semua" @checked($pilihan !== 'terpilih') data-wajib-pilihan>
                    Semua anggota aktif ({{ count($anggotaAktif) }} anggota)
                </label>
                <label class="checkbox">
                    <input type="radio" name="pilihan" value="terpilih" @checked($pilihan === 'terpilih') data-wajib-pilihan>
                    Pilih anggota tertentu
                </label>
            </div>
            @error('pilihan') <span class="error-text">{{ $message }}</span> @enderror
            @error('member_ids') <span class="error-text">{{ $message }}</span> @enderror

            <div class="picker {{ $pilihan === 'terpilih' ? '' : 'is-hidden' }}" data-picker>
                <div class="picker__head">
                    <div class="search-input" style="flex: 1 1 220px;">
                        <x-icon name="search" />
                        <input type="text" class="input" placeholder="Cari nama atau nomor anggota" data-picker-search aria-label="Cari anggota">
                    </div>
                    <label class="checkbox">
                        <input type="checkbox" data-picker-all> Pilih semua yang tampil
                    </label>
                </div>
                <div class="picker__list">
                    @forelse ($anggotaAktif as $a)
                        <label class="picker__item" data-picker-item data-teks="{{ strtolower($a->nama . ' ' . $a->nomor_anggota . ' ' . $a->desa) }}">
                            <input type="checkbox" name="member_ids[]" value="{{ $a->id }}" @checked(in_array($a->id, $anggotaTerpilih, true)) data-picker-check>
                            <span>{{ $a->nama }} <small>{{ $a->nomor_anggota }} &middot; {{ $a->desa ?: '-' }}</small></span>
                        </label>
                    @empty
                        <p class="hint" style="padding: 10px;">Belum ada anggota aktif.</p>
                    @endforelse
                </div>
            </div>

            <div class="info-box">
                <strong>Estimasi:</strong>
                <span data-wajib-estimasi>—</span>
                <div class="hint" style="margin-top: 4px;">Anggota yang sudah tercatat pada bulan yang sama akan dilewati dan dilaporkan di hasil ringkas.</div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary">
                    <x-icon name="check" /> Proses Simpanan Wajib
                </button>
                <a href="{{ route('savings.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </div>
    </form>
@endsection
