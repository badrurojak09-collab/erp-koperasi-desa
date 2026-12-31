@extends('layouts.app')

@section('title', 'Ubah Rincian Gaji')
@section('crumb', 'Penggajian / Periode Gaji / Rincian')

@section('content')
    <div class="page-head">
        <div>
            <h1>Ubah Rincian Gaji</h1>
            <p class="page-head__sub">{{ $item->employee?->nama ?? 'Pegawai' }} &middot; Periode {{ $periode->nama() }}. Rincian hanya dapat diubah selama periode masih draf.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('payroll.periods.show', $periode) }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    @php
        $kosong = ['nama' => '', 'nominal' => ''];
        $tetapRows = old('tunjangan_tetap', $tunjanganTetap->map(fn ($r) => ['nama' => $r['nama'] ?? '', 'nominal' => (float) ($r['nominal'] ?? 0) ?: ''])->all());
        $tetapRows[] = $kosong;
        $tidakTetapRows = old('tunjangan_tidak_tetap', $tunjanganTidakTetap->map(fn ($r) => ['nama' => $r['nama'] ?? '', 'nominal' => (float) ($r['nominal'] ?? 0) ?: ''])->all());
        $tidakTetapRows[] = $kosong;
        $tidakTetapRows[] = $kosong;
        $potonganRows = old('potongan', $potongan->map(fn ($r) => ['nama' => $r['nama'] ?? '', 'nominal' => (float) ($r['nominal'] ?? 0) ?: ''])->all());
        $potonganRows[] = $kosong;
        $potonganRows[] = $kosong;
    @endphp

    <div class="card">
        <div class="card__head">
            <div>
                <h2>Data Pegawai</h2>
                <p>{{ $item->employee?->jabatanLabel() ?? '-' }} &middot; {{ $item->employee?->unit ?: 'Tanpa unit' }} &middot; NIP {{ $item->employee?->nip ?: '-' }}</p>
            </div>
            <span class="badge badge--{{ $periode->statusBadge() }}">{{ $periode->statusLabel() }}</span>
        </div>
        <div class="alert alert--info" style="margin-bottom: 0;">
            <x-icon name="eye" />
            <div>Kosongkan nama atau isi nominal 0 untuk menghapus baris tunjangan/potongan. Baris baru dapat ditambahkan pada kolom yang tersedia. Total dihitung ulang otomatis saat disimpan.</div>
        </div>
    </div>

    <form method="POST" action="{{ route('payroll.periods.items.update', [$periode, $item]) }}" novalidate>
        @csrf
        @method('PUT')

        <div class="card">
            <div class="section-title">
                <span class="num">1</span>
                <h2>Gaji Pokok</h2>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="gaji_pokok">Gaji Pokok</label>
                    <input type="number" id="gaji_pokok" name="gaji_pokok" value="{{ old('gaji_pokok', (float) $item->gaji_pokok) }}" class="input @error('gaji_pokok') is-invalid @enderror" min="1" step="1000" required>
                    <span class="hint">Wajib lebih dari Rp 0.</span>
                    @error('gaji_pokok') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="card">
            <div class="section-title">
                <span class="num">2</span>
                <h2>Tunjangan Tetap</h2>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Nama Tunjangan</th><th>Nominal</th></tr></thead>
                    <tbody>
                        @foreach ($tetapRows as $i => $row)
                            <tr>
                                <td><input type="text" name="tunjangan_tetap[{{ $i }}][nama]" value="{{ $row['nama'] ?? '' }}" class="input @error('tunjangan_tetap.'.$i.'.nama') is-invalid @enderror" maxlength="100" placeholder="Contoh: Tunjangan Jabatan" aria-label="Nama tunjangan tetap"></td>
                                <td><input type="number" name="tunjangan_tetap[{{ $i }}][nominal]" value="{{ $row['nominal'] ?? '' }}" class="input @error('tunjangan_tetap.'.$i.'.nominal') is-invalid @enderror" min="0" step="1000" placeholder="0" aria-label="Nominal tunjangan tetap"></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="section-title">
                <span class="num">3</span>
                <h2>Tunjangan Tidak Tetap (Honor Rapat, Lembur)</h2>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Nama Tunjangan</th><th>Nominal</th></tr></thead>
                    <tbody>
                        @foreach ($tidakTetapRows as $i => $row)
                            <tr>
                                <td><input type="text" name="tunjangan_tidak_tetap[{{ $i }}][nama]" value="{{ $row['nama'] ?? '' }}" class="input @error('tunjangan_tidak_tetap.'.$i.'.nama') is-invalid @enderror" maxlength="100" placeholder="Contoh: Honor Rapat" aria-label="Nama tunjangan tidak tetap"></td>
                                <td><input type="number" name="tunjangan_tidak_tetap[{{ $i }}][nominal]" value="{{ $row['nominal'] ?? '' }}" class="input @error('tunjangan_tidak_tetap.'.$i.'.nominal') is-invalid @enderror" min="0" step="1000" placeholder="0" aria-label="Nominal tunjangan tidak tetap"></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="section-title">
                <span class="num">4</span>
                <h2>Potongan</h2>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Nama Potongan</th><th>Nominal</th></tr></thead>
                    <tbody>
                        @foreach ($potonganRows as $i => $row)
                            <tr>
                                <td><input type="text" name="potongan[{{ $i }}][nama]" value="{{ $row['nama'] ?? '' }}" class="input @error('potongan.'.$i.'.nama') is-invalid @enderror" maxlength="100" placeholder="Contoh: BPJS Kesehatan" aria-label="Nama potongan"></td>
                                <td><input type="number" name="potongan[{{ $i }}][nominal]" value="{{ $row['nominal'] ?? '' }}" class="input @error('potongan.'.$i.'.nominal') is-invalid @enderror" min="0" step="1000" placeholder="0" aria-label="Nominal potongan"></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="form-grid" style="margin-top: 14px;">
                <div class="field field--full">
                    <label for="catatan">Catatan Rincian <span class="opsional">(opsional)</span></label>
                    <textarea id="catatan" name="catatan" class="textarea @error('catatan') is-invalid @enderror" rows="2" maxlength="255" placeholder="Contoh: Honor rapat pengurus tanggal 10">{{ old('catatan', $item->catatan) }}</textarea>
                    @error('catatan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Rincian</button>
                <a href="{{ route('payroll.periods.show', $periode) }}" class="btn btn--ghost">Batal</a>
            </div>
        </div>
    </form>
@endsection
