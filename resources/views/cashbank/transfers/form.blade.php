@extends('layouts.app')

@section('title', 'Catat Transfer')
@section('crumb', 'Kas & Bank / Transfer / Baru')

@section('content')
    <div class="page-head">
        <div>
            <h1>Catat Transfer Antar Kas/Bank</h1>
            <p class="page-head__sub">Nomor bukti dibuat otomatis. Jurnal akan mencatat kas tujuan debit dan kas asal kredit.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('cashbank.transfers.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <form method="POST" action="{{ route('cashbank.transfers.store') }}" novalidate>
        @csrf
        <div class="card">
            <div class="section-title"><span class="num">1</span><h2>Data Transfer</h2></div>
            <div class="form-grid">
                <div class="field">
                    <label for="tanggal">Tanggal Transfer</label>
                    <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', optional($transfer->tanggal)->toDateString() ?? $transfer->tanggal) }}" class="input @error('tanggal') is-invalid @enderror" required>
                    @error('tanggal') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="jumlah">Jumlah Transfer</label>
                    <div class="input-group">
                        <span class="input-group__addon">Rp</span>
                        <input type="number" id="jumlah" name="jumlah" value="{{ old('jumlah', $transfer->jumlah) }}" class="input @error('jumlah') is-invalid @enderror" min="1" step="1" required>
                    </div>
                    @error('jumlah') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="dari_account_id">Dari Akun Kas / Bank</label>
                    <select id="dari_account_id" name="dari_account_id" class="select @error('dari_account_id') is-invalid @enderror" required>
                        <option value="">Pilih akun asal</option>
                        @foreach ($akun as $a)
                            <option value="{{ $a->id }}" @selected((string) old('dari_account_id', $transfer->dari_account_id) === (string) $a->id)>
                                {{ $a->kode }} — {{ $a->nama }}{{ $a->cashSetting?->bank ? ' ('.$a->cashSetting->bank.')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('dari_account_id') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="ke_account_id">Ke Akun Kas / Bank</label>
                    <select id="ke_account_id" name="ke_account_id" class="select @error('ke_account_id') is-invalid @enderror" required>
                        <option value="">Pilih akun tujuan</option>
                        @foreach ($akun as $a)
                            <option value="{{ $a->id }}" @selected((string) old('ke_account_id', $transfer->ke_account_id) === (string) $a->id)>
                                {{ $a->kode }} — {{ $a->nama }}{{ $a->cashSetting?->bank ? ' ('.$a->cashSetting->bank.')' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('ke_account_id') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field field--full">
                    <label for="keterangan">Keterangan <span class="opsional">(opsional)</span></label>
                    <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan', $transfer->keterangan) }}" class="input @error('keterangan') is-invalid @enderror" maxlength="500" placeholder="Contoh: Setoran kas ke rekening bank">
                    @error('keterangan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Transfer</button>
                <a href="{{ route('cashbank.transfers.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </div>
    </form>
@endsection
