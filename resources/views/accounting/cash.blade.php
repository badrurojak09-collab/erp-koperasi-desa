@extends('layouts.app')

@section('title', 'Input Kas Masuk / Keluar')
@section('crumb', 'Kas & Akuntansi / Input Kas')

@section('content')
    <div class="page-head">
        <div>
            <h1>Input Kas Masuk / Keluar</h1>
            <p class="page-head__sub">Catat penerimaan atau pengeluaran kas dan bank. Transaksi otomatis menjadi jurnal umum yang seimbang.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('accounting.cashbook') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Buku Kas</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            <x-icon name="alert" />
            <div>{{ $errors->first() }}</div>
        </div>
    @endif

    <div class="card">
        <form method="POST" action="{{ route('accounting.cash.store') }}" novalidate>
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="tanggal">Tanggal</label>
                    <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="input" required>
                </div>
                <div class="field">
                    <label for="jenis">Jenis Kas</label>
                    <select id="jenis" name="jenis" class="select" required>
                        <option value="masuk" @selected(old('jenis', 'masuk') === 'masuk')>Kas Masuk (penerimaan)</option>
                        <option value="keluar" @selected(old('jenis') === 'keluar')>Kas Keluar (pengeluaran)</option>
                    </select>
                </div>
                <div class="field">
                    <label for="akun_kas_id">Akun Kas / Bank</label>
                    <select id="akun_kas_id" name="akun_kas_id" class="select" required>
                        @foreach ($akunKas as $a)
                            <option value="{{ $a->id }}" @selected((int) old('akun_kas_id') === $a->id)>{{ $a->kode }} — {{ $a->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="akun_lawan_id">Akun Lawan</label>
                    <select id="akun_lawan_id" name="akun_lawan_id" class="select" required>
                        <option value="">— Pilih akun lawan —</option>
                        @foreach ($akunLawan as $a)
                            <option value="{{ $a->id }}" @selected((int) old('akun_lawan_id') === $a->id)>{{ $a->kode }} — {{ $a->nama }}</option>
                        @endforeach
                    </select>
                    <span class="hint">Kas masuk: lawan biasanya pendapatan atau modal. Kas keluar: lawan biasanya beban atau utang.</span>
                </div>
                <div class="field">
                    <label for="jumlah">Jumlah</label>
                    <div class="input-group">
                        <input type="number" id="jumlah" name="jumlah" value="{{ old('jumlah') }}" min="1" step="100" class="input" required>
                        <span class="input-group__addon">Rupiah</span>
                    </div>
                </div>
                <div class="field field--full">
                    <label for="keterangan">Keterangan</label>
                    <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan') }}" class="input" maxlength="255" placeholder="Contoh: Bayar listrik kantor bulan ini" required>
                </div>
            </div>
            <div class="info-box">
                Jurnal dibuat otomatis: kas masuk mendebit akun kas/bank dan mengkredit akun lawan; kas keluar sebaliknya.
                Periode yang sudah ditutup buku tidak dapat diisi.
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Transaksi Kas</button>
                <a href="{{ route('accounting.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>
    </div>
@endsection
