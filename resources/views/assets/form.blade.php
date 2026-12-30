@extends('layouts.app')

@section('title', $aset->exists ? 'Ubah Aset' : 'Tambah Aset')
@section('crumb', 'Manajemen Aset / ' . ($aset->exists ? 'Ubah' : 'Tambah'))

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $aset->exists ? 'Ubah Aset '.$aset->kode : 'Tambah Aset Tetap' }}</h1>
            <p class="page-head__sub">Aset baru dicatat dengan jurnal: Aset Tetap (debit), Kas (kredit) sebesar harga perolehan.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('assets.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Daftar Aset</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="card">
        <form method="POST" action="{{ $aset->exists ? route('assets.update', $aset) : route('assets.store') }}" novalidate>
            @csrf
            @if ($aset->exists) @method('PUT') @endif
            <div class="form-grid">
                <div class="field">
                    <label for="asset_category_id">Kategori Aset</label>
                    <select id="asset_category_id" name="asset_category_id" class="select" required>
                        <option value="">— Pilih kategori —</option>
                        @foreach ($kategori as $k)
                            <option value="{{ $k->id }}" data-umur="{{ $k->umur_ekonomis }}" data-metode="{{ $k->metode }}" @selected((int) old('asset_category_id', $aset->asset_category_id) === $k->id)>{{ $k->kode }} — {{ $k->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="nama">Nama Aset</label>
                    <input type="text" id="nama" name="nama" value="{{ old('nama', $aset->nama) }}" class="input" maxlength="150" placeholder="Contoh: Laptop Kasir" required>
                </div>
                <div class="field">
                    <label for="merek_tipe">Merek / Tipe <span class="opsional label">(opsional, untuk kendaraan)</span></label>
                    <input type="text" id="merek_tipe" name="merek_tipe" value="{{ old('merek_tipe', $aset->merek_tipe) }}" class="input" maxlength="100" placeholder="Contoh: Honda Supra X 125">
                </div>
                <div class="field">
                    <label for="nomor_polisi">Nomor Polisi / Identitas <span class="opsional label">(opsional)</span></label>
                    <input type="text" id="nomor_polisi" name="nomor_polisi" value="{{ old('nomor_polisi', $aset->nomor_polisi) }}" class="input" maxlength="30" placeholder="Contoh: R 4567 AB">
                </div>
                <div class="field">
                    <label for="tanggal_perolehan">Tanggal Perolehan</label>
                    <input type="date" id="tanggal_perolehan" name="tanggal_perolehan" value="{{ old('tanggal_perolehan', $aset->tanggal_perolehan?->toDateString() ?? now()->toDateString()) }}" class="input" required>
                </div>
                <div class="field">
                    <label for="harga_perolehan">Harga Perolehan</label>
                    <input type="number" id="harga_perolehan" name="harga_perolehan" value="{{ old('harga_perolehan', (float) $aset->harga_perolehan) }}" min="1" step="100" class="input" required>
                </div>
                <div class="field">
                    <label for="nilai_sisa">Nilai Sisa</label>
                    <input type="number" id="nilai_sisa" name="nilai_sisa" value="{{ old('nilai_sisa', (float) $aset->nilai_sisa) }}" min="0" step="100" class="input">
                    <span class="hint">Nilai sisa tidak disusutkan. Boleh Rp 0.</span>
                </div>
                <div class="field">
                    <label for="umur_ekonomis">Umur Ekonomis (tahun)</label>
                    <input type="number" id="umur_ekonomis" name="umur_ekonomis" value="{{ old('umur_ekonomis', $aset->umur_ekonomis ?? 5) }}" min="1" max="50" class="input" required>
                </div>
                <div class="field">
                    <label for="metode">Metode Penyusutan</label>
                    <select id="metode" name="metode" class="select" required>
                        @foreach (\App\Models\Asset::daftarMetode() as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('metode', $aset->metode ?? 'garis_lurus') === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="select" required>
                        @foreach (\App\Models\Asset::daftarStatus() as $kode => $label)
                            <option value="{{ $kode }}" @selected(old('status', $aset->status ?? 'aktif') === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="lokasi">Lokasi</label>
                    <input type="text" id="lokasi" name="lokasi" value="{{ old('lokasi', $aset->lokasi) }}" class="input" maxlength="150" placeholder="Kantor Koperasi">
                </div>
                <div class="field">
                    <label for="penanggung_jawab">Penanggung Jawab</label>
                    <input type="text" id="penanggung_jawab" name="penanggung_jawab" value="{{ old('penanggung_jawab', $aset->penanggung_jawab) }}" class="input" maxlength="120">
                </div>
                <div class="field field--full">
                    <label for="keterangan">Keterangan</label>
                    <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan', $aset->keterangan) }}" class="input" maxlength="255">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> {{ $aset->exists ? 'Simpan Perubahan' : 'Simpan Aset' }}</button>
                <a href="{{ route('assets.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>
    </div>

    <script>
        (function () {
            var kategori = document.getElementById('asset_category_id');
            if (!kategori) { return; }
            kategori.addEventListener('change', function () {
                var opt = kategori.options[kategori.selectedIndex];
                if (!opt || !opt.value) { return; }
                var umur = document.getElementById('umur_ekonomis');
                var metode = document.getElementById('metode');
                if (umur) { umur.value = opt.getAttribute('data-umur') || umur.value; }
                if (metode) { metode.value = opt.getAttribute('data-metode') || metode.value; }
            });
        })();
    </script>
@endsection
