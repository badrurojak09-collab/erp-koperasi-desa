@extends('layouts.app')

@section('title', 'Pengaturan Koperasi')
@section('crumb', 'Pengaturan')

@php
    $bisaUbah = auth()->user()->can('settings.manage');
    $nilai = fn (string $key) => old($key, $koperasi[$key] ?? '');
    $tampilanJson = json_encode([
        'tema' => collect($temaOptions)->map(fn ($t) => $t['warna']),
        'aksen' => $aksenOptions,
    ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>Pengaturan Koperasi</h1>
            <p class="page-head__sub">Semua yang diatur sistem: profil koperasi, periode buku, tarif simpan pinjam, dokumen, tema, dan warna aksen.</p>
        </div>
        <div class="page-head__actions">
            @if ($bisaUbah)
                <button type="submit" form="form-pengaturan" class="btn btn--primary">
                    <x-icon name="check" /> Simpan Pengaturan
                </button>
            @endif
        </div>
    </div>

    @include('settings._tabs')

    @unless ($bisaUbah)
        <div class="alert alert--info">
            <x-icon name="eye" />
            <div>Anda hanya dapat melihat pengaturan ini. Hanya super admin, ketua, dan bendahara yang dapat mengubahnya.</div>
        </div>
    @endunless

    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" id="form-pengaturan" novalidate>
        @csrf
        @method('PUT')

        <div class="grid grid--settings">
            <fieldset style="border: 0; padding: 0; margin: 0; min-width: 0;" @disabled(! $bisaUbah)>
                {{-- Profil Koperasi --}}
                <div class="card">
                    <div class="section-title">
                        <span class="num">1</span>
                        <h2>Profil Koperasi</h2>
                    </div>
                    <div class="form-grid">
                        <div class="field field--full">
                            <label for="nama_koperasi">Nama Koperasi</label>
                            <input type="text" id="nama_koperasi" name="nama_koperasi" value="{{ $nilai('nama_koperasi') }}"
                                   class="input @error('nama_koperasi') is-invalid @enderror" maxlength="150" required>
                            @error('nama_koperasi') <span class="error-text">{{ $message }}</span> @enderror
                        </div>

                        <div class="field field--full">
                            <label for="alamat">Alamat Kantor <span class="opsional">(opsional)</span></label>
                            <textarea id="alamat" name="alamat" class="textarea @error('alamat') is-invalid @enderror" maxlength="255">{{ $nilai('alamat') }}</textarea>
                            @error('alamat') <span class="error-text">{{ $message }}</span> @enderror
                        </div>

                        <div class="field">
                            <label for="desa">Desa / Kelurahan</label>
                            <input type="text" id="desa" name="desa" value="{{ $nilai('desa') }}" class="input" maxlength="100">
                        </div>
                        <div class="field">
                            <label for="kecamatan">Kecamatan</label>
                            <input type="text" id="kecamatan" name="kecamatan" value="{{ $nilai('kecamatan') }}" class="input" maxlength="100">
                        </div>
                        <div class="field">
                            <label for="kabupaten">Kabupaten / Kota</label>
                            <input type="text" id="kabupaten" name="kabupaten" value="{{ $nilai('kabupaten') }}" class="input" maxlength="100">
                        </div>
                        <div class="field">
                            <label for="provinsi">Provinsi</label>
                            <input type="text" id="provinsi" name="provinsi" value="{{ $nilai('provinsi') }}" class="input" maxlength="100">
                        </div>
                        <div class="field">
                            <label for="kode_pos">Kode Pos</label>
                            <input type="text" id="kode_pos" name="kode_pos" value="{{ $nilai('kode_pos') }}" class="input" maxlength="10" inputmode="numeric">
                        </div>
                        <div class="field">
                            <label for="telepon">Telepon</label>
                            <input type="text" id="telepon" name="telepon" value="{{ $nilai('telepon') }}" class="input" maxlength="30">
                        </div>
                        <div class="field">
                            <label for="email">Email Koperasi</label>
                            <input type="email" id="email" name="email" value="{{ $nilai('email') }}" class="input @error('email') is-invalid @enderror" maxlength="100">
                            @error('email') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="field">
                            <label for="tanggal_berdiri">Tanggal Berdiri</label>
                            <input type="date" id="tanggal_berdiri" name="tanggal_berdiri" value="{{ $nilai('tanggal_berdiri') }}" class="input">
                        </div>

                        <div class="field">
                            <label for="badan_hukum_nama">Instansi Pemberi Badan Hukum</label>
                            <input type="text" id="badan_hukum_nama" name="badan_hukum_nama" value="{{ $nilai('badan_hukum_nama') }}" class="input" maxlength="150" placeholder="Contoh: Kementerian Hukum dan HAM RI">
                        </div>
                        <div class="field">
                            <label for="badan_hukum_nomor">Nomor Badan Hukum</label>
                            <input type="text" id="badan_hukum_nomor" name="badan_hukum_nomor" value="{{ $nilai('badan_hukum_nomor') }}" class="input" maxlength="150">
                        </div>

                        <div class="field">
                            <label for="ketua_nama">Nama Ketua</label>
                            <input type="text" id="ketua_nama" name="ketua_nama" value="{{ $nilai('ketua_nama') }}" class="input" maxlength="100">
                        </div>
                        <div class="field">
                            <label for="bendahara_nama">Nama Bendahara</label>
                            <input type="text" id="bendahara_nama" name="bendahara_nama" value="{{ $nilai('bendahara_nama') }}" class="input" maxlength="100">
                        </div>
                        <div class="field">
                            <label for="sekretaris_nama">Nama Sekretaris</label>
                            <input type="text" id="sekretaris_nama" name="sekretaris_nama" value="{{ $nilai('sekretaris_nama') }}" class="input" maxlength="100">
                        </div>
                    </div>
                </div>

                {{-- Periode --}}
                <div class="card">
                    <div class="section-title">
                        <span class="num">2</span>
                        <h2>Periode &amp; Tahun Buku</h2>
                    </div>
                    <div class="form-grid form-grid--3">
                        <div class="field">
                            <label for="tahun_buku">Tahun Buku</label>
                            <input type="number" id="tahun_buku" name="tahun_buku" value="{{ $nilai('tahun_buku') }}"
                                   class="input @error('tahun_buku') is-invalid @enderror" min="2000" max="2100" required>
                            @error('tahun_buku') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="field">
                            <label for="periode_mulai">Mulai Periode</label>
                            <input type="date" id="periode_mulai" name="periode_mulai" value="{{ $nilai('periode_mulai') }}"
                                   class="input @error('periode_mulai') is-invalid @enderror" required>
                            @error('periode_mulai') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="field">
                            <label for="periode_selesai">Selesai Periode</label>
                            <input type="date" id="periode_selesai" name="periode_selesai" value="{{ $nilai('periode_selesai') }}"
                                   class="input @error('periode_selesai') is-invalid @enderror" required>
                            @error('periode_selesai') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                {{-- Tarif --}}
                <div class="card">
                    <div class="section-title">
                        <span class="num">3</span>
                        <h2>Tarif &amp; Ketentuan Simpan Pinjam</h2>
                    </div>
                    <div class="form-grid">
                        <div class="field">
                            <label for="simpanan_pokok">Simpanan Pokok</label>
                            <div class="input-group">
                                <input type="number" id="simpanan_pokok" name="simpanan_pokok" value="{{ $nilai('simpanan_pokok') }}"
                                       class="input @error('simpanan_pokok') is-invalid @enderror" min="0" step="1000" required>
                                <span class="input-group__addon">Rupiah</span>
                            </div>
                            <span class="hint">Dibayar sekali saat menjadi anggota.</span>
                            @error('simpanan_pokok') <span class="error-text">{{ $message }}</span> @enderror
                        </div>

                        <div class="field">
                            <label for="simpanan_wajib">Simpanan Wajib per Bulan</label>
                            <div class="input-group">
                                <input type="number" id="simpanan_wajib" name="simpanan_wajib" value="{{ $nilai('simpanan_wajib') }}"
                                       class="input @error('simpanan_wajib') is-invalid @enderror" min="0" step="1000" required>
                                <span class="input-group__addon">Rupiah / bulan</span>
                            </div>
                            @error('simpanan_wajib') <span class="error-text">{{ $message }}</span> @enderror
                        </div>

                        <div class="field">
                            <label for="bunga_pinjaman_default">Bunga Pinjaman Default</label>
                            <div class="input-group">
                                <input type="number" id="bunga_pinjaman_default" name="bunga_pinjaman_default" value="{{ $nilai('bunga_pinjaman_default') }}"
                                       class="input @error('bunga_pinjaman_default') is-invalid @enderror" min="0" max="100" step="0.01" required>
                                <span class="input-group__addon">% per tahun</span>
                            </div>
                            @error('bunga_pinjaman_default') <span class="error-text">{{ $message }}</span> @enderror
                        </div>

                        <div class="field">
                            <label for="denda_keterlambatan_tipe">Cara Hitung Denda Keterlambatan</label>
                            <select id="denda_keterlambatan_tipe" name="denda_keterlambatan_tipe" class="select @error('denda_keterlambatan_tipe') is-invalid @enderror">
                                <option value="persen" @selected(old('denda_keterlambatan_tipe', $nilai('denda_keterlambatan_tipe')) === 'persen')>Persen dari angsuran (per bulan)</option>
                                <option value="nominal" @selected(old('denda_keterlambatan_tipe', $nilai('denda_keterlambatan_tipe')) === 'nominal')>Nominal rupiah tetap per hari</option>
                            </select>
                            <span class="hint">Denda dihitung otomatis per hari lewat dari tanggal jatuh tempo angsuran.</span>
                            @error('denda_keterlambatan_tipe') <span class="error-text">{{ $message }}</span> @enderror
                        </div>

                        <div class="field">
                            <label for="denda_keterlambatan_persen">Denda Persen</label>
                            <div class="input-group">
                                <input type="number" id="denda_keterlambatan_persen" name="denda_keterlambatan_persen" value="{{ $nilai('denda_keterlambatan_persen') }}"
                                       class="input @error('denda_keterlambatan_persen') is-invalid @enderror" min="0" max="100" step="0.01" required>
                                <span class="input-group__addon">% per bulan</span>
                            </div>
                            <span class="hint">Dipakai bila cara hitung = Persen. Contoh: 1% per bulan dari angsuran, dihitung harian (1/30 per hari).</span>
                            @error('denda_keterlambatan_persen') <span class="error-text">{{ $message }}</span> @enderror
                        </div>

                        <div class="field">
                            <label for="denda_keterlambatan_nominal">Denda Nominal per Hari</label>
                            <div class="input-group">
                                <input type="number" id="denda_keterlambatan_nominal" name="denda_keterlambatan_nominal" value="{{ old('denda_keterlambatan_nominal', $nilai('denda_keterlambatan_nominal')) }}"
                                       class="input @error('denda_keterlambatan_nominal') is-invalid @enderror" min="0" step="500">
                                <span class="input-group__addon">Rupiah / hari</span>
                            </div>
                            <span class="hint">Dipakai bila cara hitung = Nominal.</span>
                            @error('denda_keterlambatan_nominal') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                {{-- Pembagian SHU --}}
                <div class="card">
                    <div class="section-title">
                        <span class="num">4</span>
                        <h2>Pembagian SHU Tahunan</h2>
                    </div>
                    <p class="hint" style="margin-bottom: 10px;">Persentase pembagian Sisa Hasil Usaha (SHU). Total seluruh persentase harus 100%.</p>
                    @error('shu') <span class="error-text" style="display:block; margin-bottom: 8px;">{{ $message }}</span> @enderror
                    <div class="form-grid form-grid--3">
                        @foreach ([
                            'shu_jasa_anggota' => 'Jasa Anggota (partisipasi transaksi)',
                            'shu_jasa_modal' => 'Jasa Modal (simpanan anggota)',
                            'shu_cadangan' => 'Cadangan',
                            'shu_pengurus' => 'Pengurus',
                            'shu_pegawai' => 'Pegawai',
                            'shu_pembangunan' => 'Pembangunan Daerah Kerja',
                            'shu_sosial' => 'Sosial & Pendidikan',
                        ] as $keyShu => $labelShu)
                            <div class="field">
                                <label for="{{ $keyShu }}">{{ $labelShu }}</label>
                                <div class="input-group">
                                    <input type="number" id="{{ $keyShu }}" name="{{ $keyShu }}" value="{{ old($keyShu, $koperasi[$keyShu] ?? 0) }}"
                                           class="input @error($keyShu) is-invalid @enderror" min="0" max="100" step="0.01">
                                    <span class="input-group__addon">%</span>
                                </div>
                                @error($keyShu) <span class="error-text">{{ $message }}</span> @enderror
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Dokumen --}}
                <div class="card">
                    <div class="section-title">
                        <span class="num">5</span>
                        <h2>Logo, Kop Surat &amp; QRIS</h2>
                    </div>
                    <div class="form-grid">
                        @foreach ([
                            'logo' => ['key' => 'logo_path', 'label' => 'Logo Koperasi', 'hint' => 'Tampil di sidebar dan halaman masuk.'],
                            'kop_surat' => ['key' => 'kop_surat_path', 'label' => 'Kop Surat', 'hint' => 'Gambar kop surat untuk cetak bukti dan laporan.'],
                            'qris' => ['key' => 'qris_path', 'label' => 'QRIS Statis', 'hint' => 'Gambar QRIS statis untuk pembayaran.'],
                        ] as $input => $info)
                            <div class="field">
                                <label for="{{ $input }}">{{ $info['label'] }} <span class="opsional">(JPG/PNG/WEBP, maks 2 MB)</span></label>
                                <div class="upload-preview">
                                    @if (! empty($koperasi[$info['key']]))
                                        <img src="{{ asset($koperasi[$info['key']]) }}" alt="{{ $info['label'] }}">
                                        <label class="checkbox">
                                            <input type="checkbox" name="hapus_{{ $input }}" value="1">
                                            Hapus
                                        </label>
                                    @endif
                                </div>
                                <input type="file" id="{{ $input }}" name="{{ $input }}" accept="image/jpeg,image/png,image/webp"
                                       class="input @error($input) is-invalid @enderror">
                                <span class="hint">{{ $info['hint'] }}</span>
                                @error($input) <span class="error-text">{{ $message }}</span> @enderror
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Tampilan --}}
                <div class="card">
                    <div class="section-title">
                        <span class="num">6</span>
                        <h2>Tema &amp; Warna Aksen</h2>
                    </div>

                    <div class="field" style="margin-bottom: 16px;">
                        <span class="label">Tema Permukaan</span>
                        <div class="option-grid">
                            @foreach ($temaOptions as $kode => $tema)
                                <div class="option">
                                    <input type="radio" id="tema-{{ $kode }}" name="tema" value="{{ $kode }}"
                                           @checked($nilai('tema') === $kode)>
                                    <label for="tema-{{ $kode }}">
                                        <span class="swatch-row">
                                            <span class="swatch" style="background: {{ $tema['warna']['--bg'] }};"></span>
                                            <span class="swatch" style="background: {{ $tema['warna']['--surface'] }};"></span>
                                            <span class="swatch" style="background: {{ $tema['warna']['--ink'] }};"></span>
                                        </span>
                                        {{ $tema['label'] }}
                                        <span class="option__desc">{{ $tema['deskripsi'] }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        @error('tema') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div class="field">
                        <span class="label">Warna Aksen</span>
                        <div class="option-grid">
                            @foreach ($aksenOptions as $kode => $aksen)
                                <div class="option">
                                    <input type="radio" id="aksen-{{ $kode }}" name="warna_aksen" value="{{ $kode }}"
                                           @checked($nilai('warna_aksen') === $kode)>
                                    <label for="aksen-{{ $kode }}">
                                        <span class="swatch-row">
                                            <span class="swatch" style="background: {{ $aksen['primary'] }};"></span>
                                            <span class="swatch" style="background: {{ $aksen['dark'] }};"></span>
                                            <span class="swatch" style="background: {{ $aksen['soft'] }};"></span>
                                        </span>
                                        {{ $aksen['label'] }}
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        @error('warna_aksen') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                </div>

                @if ($bisaUbah)
                    <div class="form-actions" style="border-top: 0; padding-top: 4px;">
                        <button type="submit" class="btn btn--primary">
                            <x-icon name="check" /> Simpan Pengaturan
                        </button>
                    </div>
                @endif
            </fieldset>

            <div class="stack">
                <div class="card" style="position: sticky; top: 76px;">
                    <div class="card__head">
                        <div>
                            <h2>Pratinjau Tampilan</h2>
                            <p>Contoh kartu dengan tema dan aksen terpilih.</p>
                        </div>
                    </div>
                    <div class="theme-preview" id="preview-tampilan">
                        <div class="theme-preview__bar"></div>
                        <div class="theme-preview__title">{{ $koperasi['nama_koperasi'] }}</div>
                        <div class="theme-preview__text">Ringkasan koperasi desa yang elegan dan ringan.</div>
                        <div class="theme-preview__card">
                            <span>Total Simpanan</span>
                            <span class="theme-preview__btn">Rp 12.500.000</span>
                        </div>
                    </div>
                    <p class="hint" style="margin-top: 12px;">
                        Pilih tema atau aksen untuk melihat pratinjau. Tekan <strong>Simpan Pengaturan</strong> agar berlaku untuk semua halaman.
                    </p>
                </div>

                <div class="card">
                    <div class="card__head">
                        <div>
                            <h2>Identitas Halaman</h2>
                        </div>
                    </div>
                    <dl class="dl dl--full" style="gap: 10px;">
                        <div>
                            <dt>Badan Hukum</dt>
                            <dd>{{ $koperasi['badan_hukum_nomor'] ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt>Ketua</dt>
                            <dd>{{ $koperasi['ketua_nama'] ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt>Bendahara</dt>
                            <dd>{{ $koperasi['bendahara_nama'] ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt>Alamat</dt>
                            <dd>{{ collect([$koperasi['alamat'], $koperasi['desa'], $koperasi['kecamatan'], $koperasi['kabupaten']])->filter()->implode(', ') ?: '-' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </form>

    <script type="application/json" id="data-tampilan">{!! $tampilanJson !!}</script>
@endsection
