@extends('layouts.app')

@section('title', $akun->exists ? 'Ubah Akun' : 'Tambah Akun')
@section('crumb', 'Kas & Akuntansi / Bagan Akun / ' . ($akun->exists ? 'Ubah' : 'Tambah'))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $akun->exists ? 'Ubah Akun '.$akun->kode : 'Tambah Akun Baru' }}</h1>
            <p class="page-head__sub">Akun dengan kode yang sudah dipakai jurnal tidak boleh dihapus; nonaktifkan bila tidak dipakai lagi.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('accounting.accounts.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="card">
        <form method="POST" action="{{ $akun->exists ? route('accounting.accounts.update', $akun) : route('accounting.accounts.store') }}" novalidate>
            @csrf
            @if ($akun->exists) @method('PUT') @endif

            <div class="form-grid">
                <div class="field">
                    <label for="kode">Kode Akun</label>
                    <input type="text" id="kode" name="kode" value="{{ old('kode', $akun->kode) }}" class="input" maxlength="20" placeholder="Contoh: 1-1101" required>
                </div>
                <div class="field">
                    <label for="nama">Nama Akun</label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama', $akun->nama) }}" class="input" maxlength="150" required>
                </div>
                <div class="field">
                    <label for="jenis">Jenis Akun</label>
                    <select id="jenis" name="jenis" class="select" required>
                        @foreach ($daftarJenis as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('jenis', $akun->jenis) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="saldo_normal">Saldo Normal</label>
                    <select id="saldo_normal" name="saldo_normal" class="select" required>
                        @foreach ($daftarSaldo as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('saldo_normal', $akun->saldo_normal) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <span class="hint">Aset &amp; beban bersaldo normal debit; kewajiban, ekuitas, pendapatan bersaldo normal kredit.</span>
                </div>
                <div class="field field--full">
                    <label for="keterangan">Keterangan <span class="opsional label">(opsional)</span></label>
                    <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan', $akun->keterangan) }}" class="input" maxlength="255">
                </div>
                <div class="field">
                    <label class="checkbox"><input type="checkbox" name="is_kas" value="1" @checked(old('is_kas', $akun->is_kas))> Tampil di Buku Kas (akun kas/bank)</label>
                </div>
                <div class="field">
                    <label class="checkbox"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $akun->exists ? $akun->is_active : true))> Akun aktif</label>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Akun</button>
                <a href="{{ route('accounting.accounts.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>
    </div>
@endsection
