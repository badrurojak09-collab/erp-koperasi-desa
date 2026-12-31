@extends('layouts.app')

@section('title', 'Gaji & Komponen Pegawai')
@section('crumb', 'Penggajian / Pegawai / Gaji')

@section('content')
    <div class="page-head">
        <div>
            <h1>Gaji &amp; Komponen: {{ $pegawai->nama }}</h1>
            <p class="page-head__sub">Atur gaji pokok, tunjangan tetap, tunjangan tidak tetap, dan potongan. Komponen master dapat dipilih, atau isi komponen manual khusus pegawai ini.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('payroll.employees.show', $pegawai) }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
            <a href="{{ route('payroll.components.index') }}" class="btn btn--ghost"><x-icon name="settings" /> Komponen Master</a>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert--success" role="status"><x-icon name="check" /><div>{{ session('status') }}</div></div>
    @endif
    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ route('payroll.employees.salary.update', $pegawai) }}" novalidate>
        @csrf
        @method('PUT')

        <div class="card">
            <div class="section-title">
                <span class="num">1</span>
                <h2>Gaji Pokok</h2>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="gaji_pokok">Gaji Pokok per Bulan</label>
                    <input type="number" id="gaji_pokok" name="gaji_pokok" value="{{ old('gaji_pokok', (float) $pegawai->gaji_pokok) }}" class="input @error('gaji_pokok') is-invalid @enderror" min="1" step="1000" required>
                    <span class="hint">Wajib lebih dari Rp 0. Setiap perubahan tercatat di riwayat gaji.</span>
                    @error('gaji_pokok') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label>Pegawai</label>
                    <div class="info-box">{{ $pegawai->nama }} &middot; {{ $pegawai->jabatanLabel() }} &middot; {{ $pegawai->unit ?: 'Tanpa unit' }}</div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title">
                <span class="num">2</span>
                <h2>Komponen Gaji dari Master</h2>
            </div>
            <p class="hint" style="margin-bottom: 10px;">Centang komponen yang dipakai pegawai ini, lalu isi nominalnya. Komponen master dikelola di menu Komponen Gaji.</p>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Pakai</th><th>Komponen</th><th>Jenis</th><th>Nominal Default</th><th>Nominal Pegawai</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($master as $m)
                            @php
                                $ter = $terpasang->get($m->id);
                                $aktif = old("komponen.{$m->id}.aktif", $ter ? '1' : '0');
                                $nominal = old("komponen.{$m->id}.nominal", $ter?->nominal ?? $m->nominal_default);
                            @endphp
                            <tr>
                                <td>
                                    <input type="hidden" name="komponen[{{ $m->id }}][aktif]" value="0">
                                    <label class="checkbox">
                                        <input type="checkbox" name="komponen[{{ $m->id }}][aktif]" value="1" @checked((string) $aktif === '1' || $aktif === true)>
                                        <span class="sr-only">Pakai {{ $m->nama }}</span>
                                    </label>
                                </td>
                                <td>
                                    <span class="table__name">{{ $m->nama }}</span>
                                    <span class="table__sub">{{ $m->kode }} @if (! $m->aktif) &middot; nonaktif @endif</span>
                                </td>
                                <td><span class="badge badge--{{ $m->jenisBadge() }}">{{ $m->jenisLabel() }}</span></td>
                                <td class="num">{{ rupiah($m->nominal_default) }}</td>
                                <td>
                                    <input type="number" name="komponen[{{ $m->id }}][nominal]" value="{{ $nominal }}" min="0" step="1000" class="input @error('komponen.'.$m->id.'.nominal') is-invalid @enderror" aria-label="Nominal {{ $m->nama }}">
                                    @error('komponen.'.$m->id.'.nominal') <span class="error-text">{{ $message }}</span> @enderror
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="section-title">
                <span class="num">3</span>
                <h2>Komponen Manual Khusus Pegawai</h2>
            </div>
            <p class="hint" style="margin-bottom: 10px;">Isi komponen yang tidak ada di master, misalnya honor rapat, lembur, atau potongan khusus. Kosongkan nama atau nominal nol untuk baris yang tidak dipakai.</p>

            @if ($manual->isNotEmpty())
                <h3 style="font-size: .92rem; margin: 6px 0 8px;">Komponen manual tersimpan</h3>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>Nama Komponen</th><th>Jenis</th><th>Nominal</th><th>Hapus</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($manual as $c)
                                <tr>
                                    <td><input type="text" name="manual[{{ $c->id }}][nama]" value="{{ old('manual.'.$c->id.'.nama', $c->nama) }}" class="input @error('manual.'.$c->id.'.nama') is-invalid @enderror" maxlength="100" aria-label="Nama komponen manual"></td>
                                    <td>
                                        <select name="manual[{{ $c->id }}][jenis]" class="select" aria-label="Jenis komponen manual">
                                            @foreach (\App\Models\SalaryComponent::daftarJenis() as $kode => $label)
                                                <option value="{{ $kode }}" @selected(old('manual.'.$c->id.'.jenis', $c->jenis) === $kode)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><input type="number" name="manual[{{ $c->id }}][nominal]" value="{{ old('manual.'.$c->id.'.nominal', (float) $c->nominal) }}" min="0" step="1000" class="input @error('manual.'.$c->id.'.nominal') is-invalid @enderror" aria-label="Nominal komponen manual"></td>
                                    <td>
                                        <input type="hidden" name="manual[{{ $c->id }}][hapus]" value="0">
                                        <label class="checkbox"><input type="checkbox" name="manual[{{ $c->id }}][hapus]" value="1" @checked(old('manual.'.$c->id.'.hapus') === '1')> Hapus</label>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <h3 style="font-size: .92rem; margin: 12px 0 8px;">Tambah komponen manual baru</h3>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Nama Komponen</th><th>Jenis</th><th>Nominal</th></tr>
                    </thead>
                    <tbody>
                        @for ($i = 0; $i < 2; $i++)
                            <tr>
                                <td><input type="text" name="manual_baru[{{ $i }}][nama]" value="{{ old('manual_baru.'.$i.'.nama') }}" class="input @error('manual_baru.'.$i.'.nama') is-invalid @enderror" maxlength="100" placeholder="Contoh: Honor Rapat" aria-label="Nama komponen manual baru"></td>
                                <td>
                                    <select name="manual_baru[{{ $i }}][jenis]" class="select" aria-label="Jenis komponen manual baru">
                                        @foreach (\App\Models\SalaryComponent::daftarJenis() as $kode => $label)
                                            <option value="{{ $kode }}" @selected(old('manual_baru.'.$i.'.jenis', 'tunjangan_tidak_tetap') === $kode)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input type="number" name="manual_baru[{{ $i }}][nominal]" value="{{ old('manual_baru.'.$i.'.nominal') }}" min="0" step="1000" class="input @error('manual_baru.'.$i.'.nominal') is-invalid @enderror" placeholder="0" aria-label="Nominal komponen manual baru"></td>
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Gaji &amp; Komponen</button>
                <a href="{{ route('payroll.employees.show', $pegawai) }}" class="btn btn--ghost">Batal</a>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="card__head">
            <div>
                <h2>Riwayat Perubahan Gaji</h2>
                <p>Setiap perubahan gaji pokok atau komponen dicatat lengkap dengan nilai lama dan baru.</p>
            </div>
        </div>
        @if ($riwayatGaji->isEmpty())
            <div class="table-empty"><strong>Belum ada riwayat</strong>Simpan perubahan gaji untuk melihat riwayatnya.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Tanggal</th><th>Gaji Pokok Lama</th><th>Gaji Pokok Baru</th><th>Perubahan Komponen</th><th>Keterangan</th><th>Oleh</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($riwayatGaji as $h)
                            <tr>
                                <td class="nowrap">{{ tanggal_indo($h->tanggal) }}</td>
                                <td class="num">{{ rupiah($h->gaji_pokok_lama) }}</td>
                                <td class="num"><strong>{{ rupiah($h->gaji_pokok_baru) }}</strong></td>
                                <td>
                                    @if ($h->komponen_lama !== $h->komponen_baru)
                                        <span class="badge badge--proses">Berubah</span>
                                        <span class="table__sub">{{ count($h->komponen_lama ?? []) }} &rarr; {{ count($h->komponen_baru ?? []) }} komponen</span>
                                    @else
                                        <span class="text-muted">Tetap</span>
                                    @endif
                                </td>
                                <td>{{ $h->keterangan ?: '-' }}</td>
                                <td>{{ $h->creator?->name ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
