@extends('layouts.app')

@section('title', $mode === 'tambah' ? 'Buat Rekonsiliasi' : 'Ubah Rekonsiliasi')
@section('crumb', 'Kas & Bank / Rekonsiliasi / '.($mode === 'tambah' ? 'Baru' : 'Ubah'))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $mode === 'tambah' ? 'Buat Rekonsiliasi Bank' : 'Ubah Rekonsiliasi '.$rekonsiliasi->nomor }}</h1>
            <p class="page-head__sub">Selisih dihitung otomatis: saldo menurut buku dikurangi saldo menurut rekening bank.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('cashbank.reconciliations.index', ['account_id' => $rekonsiliasi->account_id]) }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ $mode === 'tambah' ? route('cashbank.reconciliations.store') : route('cashbank.reconciliations.update', $rekonsiliasi) }}" novalidate>
        @csrf
        @if ($mode === 'ubah')
            @method('PUT')
        @endif
        <div class="card">
            <div class="section-title"><span class="num">1</span><h2>Data Rekonsiliasi</h2></div>
            <div class="form-grid">
                <div class="field">
                    <label for="account_id">Akun Kas / Bank</label>
                    <select id="account_id" name="account_id" class="select @error('account_id') is-invalid @enderror" required>
                        <option value="">Pilih akun</option>
                        @foreach ($akun as $a)
                            <option value="{{ $a->id }}" @selected((string) old('account_id', $rekonsiliasi->account_id) === (string) $a->id)>{{ $a->kode }} — {{ $a->nama }}</option>
                        @endforeach
                    </select>
                    @error('account_id') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="tanggal">Tanggal Rekonsiliasi</label>
                    <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', optional($rekonsiliasi->tanggal)->toDateString() ?? $rekonsiliasi->tanggal) }}" class="input @error('tanggal') is-invalid @enderror" required>
                    @error('tanggal') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="tanggal_rekening_koran">Tanggal Rekening Koran <span class="opsional">(opsional)</span></label>
                    <input type="date" id="tanggal_rekening_koran" name="tanggal_rekening_koran" value="{{ old('tanggal_rekening_koran', optional($rekonsiliasi->tanggal_rekening_koran)->toDateString() ?? $rekonsiliasi->tanggal_rekening_koran) }}" class="input @error('tanggal_rekening_koran') is-invalid @enderror">
                    @error('tanggal_rekening_koran') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="select @error('status') is-invalid @enderror">
                        <option value="draf" @selected(old('status', $rekonsiliasi->status) !== 'selesai')>Draf</option>
                        <option value="selesai" @selected(old('status', $rekonsiliasi->status) === 'selesai')>Selesai</option>
                    </select>
                    @error('status') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="saldo_buku">Saldo Menurut Buku</label>
                    <div class="input-group">
                        <span class="input-group__addon">Rp</span>
                        <input type="number" id="saldo_buku" name="saldo_buku" value="{{ old('saldo_buku', $rekonsiliasi->saldo_buku ?? 0) }}" class="input @error('saldo_buku') is-invalid @enderror" step="1">
                    </div>
                    <span class="hint">Kosongkan untuk menghitung otomatis dari saldo buku pada tanggal rekonsiliasi.</span>
                    @error('saldo_buku') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="saldo_bank">Saldo Menurut Rekening Bank</label>
                    <div class="input-group">
                        <span class="input-group__addon">Rp</span>
                        <input type="number" id="saldo_bank" name="saldo_bank" value="{{ old('saldo_bank', $rekonsiliasi->saldo_bank ?? 0) }}" class="input @error('saldo_bank') is-invalid @enderror" step="1" required>
                    </div>
                    @error('saldo_bank') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                @if ($mode === 'ubah')
                    <div class="field">
                        <label>Selisih Terhitung</label>
                        <div class="summary-box" style="margin: 0;">
                            <div class="summary-box__value">{{ rupiah($rekonsiliasi->selisih) }}</div>
                        </div>
                    </div>
                @endif
                <div class="field field--full">
                    <label for="catatan">Catatan Penjelasan <span class="opsional">(opsional)</span></label>
                    <textarea id="catatan" name="catatan" class="input @error('catatan') is-invalid @enderror" rows="4" maxlength="2000" placeholder="Jelaskan penyebab selisih, misalnya setoran belum tercatat atau biaya administrasi bank.">{{ old('catatan', $rekonsiliasi->catatan) }}</textarea>
                    @error('catatan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> {{ $mode === 'tambah' ? 'Simpan Rekonsiliasi' : 'Perbarui Rekonsiliasi' }}</button>
                <a href="{{ route('cashbank.reconciliations.index', ['account_id' => $rekonsiliasi->account_id]) }}" class="btn btn--ghost">Batal</a>
            </div>
        </div>
    </form>
@endsection
