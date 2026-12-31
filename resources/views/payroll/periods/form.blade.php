@extends('layouts.app')

@section('title', 'Buat Periode Gaji')
@section('crumb', 'Penggajian / Periode Gaji / Baru')

@section('content')
    <div class="page-head">
        <div>
            <h1>Buat Periode Penggajian</h1>
            <p class="page-head__sub">Pilih bulan dan tahun. Setelah periode dibuat, klik Hitung Gaji untuk membuat draf rincian seluruh pegawai aktif.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('payroll.periods.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ route('payroll.periods.store') }}" novalidate>
        @csrf
        <div class="card">
            <div class="section-title">
                <span class="num">1</span>
                <h2>Identitas Periode</h2>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label for="bulan">Bulan</label>
                    <select id="bulan" name="bulan" class="select @error('bulan') is-invalid @enderror" required>
                        @foreach (\App\Models\PayrollPeriod::daftarBulan() as $angkaBulan => $namaBulan)
                            <option value="{{ $angkaBulan }}" @selected((string) old('bulan', $bulanDefault) === (string) $angkaBulan)>{{ $namaBulan }}</option>
                        @endforeach
                    </select>
                    @error('bulan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="tahun">Tahun</label>
                    <input type="number" id="tahun" name="tahun" value="{{ old('tahun', $tahunDefault) }}" class="input @error('tahun') is-invalid @enderror" min="2000" max="2100" step="1" required>
                    <span class="hint">Satu bulan dan tahun hanya dapat dibuat satu periode.</span>
                    @error('tahun') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field field--full">
                    <label for="catatan">Catatan Periode <span class="opsional">(opsional)</span></label>
                    <textarea id="catatan" name="catatan" class="textarea @error('catatan') is-invalid @enderror" rows="2" maxlength="255" placeholder="Contoh: Gaji bulanan pegawai dan honor pengurus">{{ old('catatan') }}</textarea>
                    @error('catatan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Periode</button>
                <a href="{{ route('payroll.periods.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </div>
    </form>
@endsection
