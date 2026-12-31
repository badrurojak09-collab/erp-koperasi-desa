@extends('layouts.app')

@section('title', 'Catat Transaksi Simpanan')
@section('crumb', 'Simpanan / Catat Transaksi')

@section('content')
    <div class="page-head">
        <div>
            <h1>Catat Transaksi Simpanan</h1>
            <p class="page-head__sub">Nomor transaksi dibuat otomatis berdasarkan tahun tanggal transaksi, contoh SIM-{{ now()->year }}-000001. Petugas yang mencatat tersimpan di riwayat.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('savings.index') }}" class="btn btn--ghost">
                <x-icon name="arrow-left" /> Kembali
            </a>
        </div>
    </div>

    @if ($errors->has('umum'))
        <div class="alert alert--error" role="alert">
            <x-icon name="alert" />
            <div>{{ $errors->first('umum') }}</div>
        </div>
    @endif

    <form method="POST" action="{{ route('savings.store') }}" novalidate>
        @csrf

        <div class="card">
            <div class="section-title">
                <span class="num">1</span>
                <h2>Data Transaksi</h2>
            </div>

            <div class="form-grid">
                <div class="field">
                    <label for="member_id">Anggota</label>
                    <select id="member_id" name="member_id" class="select @error('member_id') is-invalid @enderror" required>
                        <option value="">— Pilih anggota —</option>
                        @foreach ($anggota as $a)
                            <option value="{{ $a->id }}" @selected((int) old('member_id', $anggotaTerpilih) === $a->id)>
                                {{ $a->nomor_anggota }} — {{ $a->nama }}@if ($a->status !== 'aktif') ({{ $a->statusLabel() }})@endif
                            </option>
                        @endforeach
                    </select>
                    @error('member_id') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="tanggal">Tanggal Transaksi</label>
                    <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}"
                           class="input @error('tanggal') is-invalid @enderror" required>
                    @error('tanggal') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="jenis">Jenis Transaksi</label>
                    <select id="jenis" name="jenis" class="select @error('jenis') is-invalid @enderror"
                            data-nominal-target="#jumlah"
                            data-nominal-map="{{ json_encode(['pokok' => (string) (int) $nominalPokok, 'wajib' => (string) (int) $nominalWajib]) }}"
                            required>
                        @foreach (\App\Models\SavingsTransaction::daftarJenis() as $kode => $label)
                            @continue($kode === 'penutupan')
                            <option value="{{ $kode }}" @selected(old('jenis', $jenisTerpilih) === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('jenis') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="jumlah">Jumlah</label>
                    <div class="input-group">
                        <input type="number" id="jumlah" name="jumlah" value="{{ old('jumlah') }}" min="1" step="1000"
                               class="input @error('jumlah') is-invalid @enderror" inputmode="numeric" placeholder="Contoh: 50000" required>
                        <span class="input-group__addon">Rupiah</span>
                    </div>
                    @error('jumlah') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full">
                    <label for="keterangan">Keterangan <span class="opsional label">(opsional)</span></label>
                    <textarea id="keterangan" name="keterangan" class="textarea @error('keterangan') is-invalid @enderror" maxlength="255"
                              placeholder="Contoh: Setoran tunai simpanan sukarela">{{ old('keterangan') }}</textarea>
                    @error('keterangan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="info-box">
                <strong>Ketentuan dari Pengaturan:</strong>
                <ul>
                    <li>Simpanan Pokok: <strong>{{ rupiah($nominalPokok) }}</strong>, dibayar sekali saat menjadi anggota.</li>
                    <li>Simpanan Wajib: <strong>{{ rupiah($nominalWajib) }}</strong> per bulan.</li>
                    <li>Simpanan Sukarela: bebas, dapat ditarik kapan saja. Penarikan Sukarela tidak boleh melebihi saldo Simpanan Sukarela anggota.</li>
                </ul>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary">
                    <x-icon name="check" /> Simpan Transaksi
                </button>
                <a href="{{ route('savings.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </div>
    </form>
@endsection
