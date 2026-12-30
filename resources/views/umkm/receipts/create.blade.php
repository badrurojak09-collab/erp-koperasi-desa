@extends('layouts.app')

@section('title', 'Barang Masuk Baru')
@section('crumb', 'UMKM / Barang Masuk / Baru')

@section('content')
    <div class="page-head">
        <div>
            <h1>Barang Masuk dari UMKM</h1>
            <p class="page-head__sub">Isi data UMKM pemasok dan rincian barang. Total dihitung otomatis. Harga modal dan harga jual wajib lebih dari Rp 0.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('umkm.receipts.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Barang Masuk</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    @php
        $kosong = ['nama_barang' => '', 'kategori' => '', 'satuan' => '', 'qty' => '', 'harga_modal' => '', 'harga_jual' => ''];
        $baris = array_values(old('items', [$kosong, $kosong, $kosong]));
    @endphp

    <div class="card">
        <form method="POST" action="{{ route('umkm.receipts.store') }}" novalidate data-bm-form>
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="umkm_id">UMKM Pemasok</label>
                    <select id="umkm_id" name="umkm_id" class="select" required>
                        <option value="">— Pilih UMKM —</option>
                        @foreach ($mitra as $u)
                            <option value="{{ $u->id }}" @selected((int) old('umkm_id', $umkmAwal) === $u->id)>{{ $u->nama_umkm }} — {{ $u->nama_pemilik }} ({{ $u->jenis_usaha ?: 'UMKM' }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="tanggal">Tanggal Barang Masuk</label>
                    <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="input" required>
                </div>
                <div class="field">
                    <label for="bayar_langsung">Bayar Langsung ke UMKM <span class="opsional label">(opsional)</span></label>
                    <input type="number" id="bayar_langsung" name="bayar_langsung" value="{{ old('bayar_langsung', 0) }}" min="0" step="100" class="input" placeholder="0">
                    <span class="hint">Bagian yang dibayar saat barang diterima. Sisanya menjadi utang usaha ke UMKM.</span>
                </div>
                <div class="field">
                    <label for="metode_bayar">Metode Bayar Langsung</label>
                    <select id="metode_bayar" name="metode_bayar" class="select">
                        <option value="">— Hanya bila bayar langsung &gt; 0 —</option>
                        <option value="tunai" @selected(old('metode_bayar') === 'tunai')>Tunai (Kas)</option>
                        <option value="transfer" @selected(old('metode_bayar') === 'transfer')>Transfer (Bank)</option>
                    </select>
                </div>
                <div class="field field--full">
                    <label for="catatan">Catatan <span class="opsional label">(opsional)</span></label>
                    <input type="text" id="catatan" name="catatan" value="{{ old('catatan') }}" class="input" maxlength="1000" placeholder="Contoh: titip jual, kualitas A">
                </div>
            </div>

            <div class="table-wrap" style="margin-top: 12px;">
                <table class="table" data-bm-tabel>
                    <thead>
                        <tr>
                            <th style="width:22%;">Nama Barang</th>
                            <th>Kategori</th>
                            <th style="width:8%;">Satuan</th>
                            <th style="width:9%;">Qty</th>
                            <th style="width:13%;">Harga Modal (Rp)</th>
                            <th style="width:13%;">Harga Jual (Rp)</th>
                            <th class="num">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($baris as $i => $row)
                            <tr>
                                <td><input type="text" name="items[{{ $i }}][nama_barang]" value="{{ $row['nama_barang'] ?? '' }}" list="daftar-barang" class="input" maxlength="150" data-bm-nama placeholder="Nama barang"></td>
                                <td><input type="text" name="items[{{ $i }}][kategori]" value="{{ $row['kategori'] ?? '' }}" class="input" maxlength="80" data-bm-kategori placeholder="Makanan, Kerajinan, dll"></td>
                                <td><input type="text" name="items[{{ $i }}][satuan]" value="{{ $row['satuan'] ?? '' }}" class="input" maxlength="20" data-bm-satuan placeholder="pcs"></td>
                                <td><input type="number" name="items[{{ $i }}][qty]" value="{{ $row['qty'] ?? '' }}" min="0" step="0.01" class="input" data-bm-qty placeholder="0"></td>
                                <td><input type="number" name="items[{{ $i }}][harga_modal]" value="{{ $row['harga_modal'] ?? '' }}" min="0" step="100" class="input" data-bm-modal placeholder="0"></td>
                                <td><input type="number" name="items[{{ $i }}][harga_jual]" value="{{ $row['harga_jual'] ?? '' }}" min="0" step="100" class="input" data-bm-jual placeholder="0"></td>
                                <td class="num" data-bm-subtotal>Rp 0</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><th colspan="6">Total Barang Masuk</th><th class="num" data-bm-total>Rp 0</th></tr></tfoot>
                </table>
            </div>

            <datalist id="daftar-barang">
                @foreach ($produk as $p)
                    <option value="{{ $p->nama }}"></option>
                @endforeach
            </datalist>

            <template data-bm-template>
                <tr>
                    <td><input type="text" name="items[__INDEX__][nama_barang]" list="daftar-barang" class="input" maxlength="150" data-bm-nama placeholder="Nama barang"></td>
                    <td><input type="text" name="items[__INDEX__][kategori]" class="input" maxlength="80" data-bm-kategori placeholder="Makanan, Kerajinan, dll"></td>
                    <td><input type="text" name="items[__INDEX__][satuan]" class="input" maxlength="20" data-bm-satuan placeholder="pcs"></td>
                    <td><input type="number" name="items[__INDEX__][qty]" min="0" step="0.01" class="input" data-bm-qty placeholder="0"></td>
                    <td><input type="number" name="items[__INDEX__][harga_modal]" min="0" step="100" class="input" data-bm-modal placeholder="0"></td>
                    <td><input type="number" name="items[__INDEX__][harga_jual]" min="0" step="100" class="input" data-bm-jual placeholder="0"></td>
                    <td class="num" data-bm-subtotal>Rp 0</td>
                </tr>
            </template>

            <div class="btn-row" style="margin-top: 10px;">
                <button type="button" class="btn btn--ghost btn--sm" data-bm-tambah><x-icon name="plus" /> Tambah Baris</button>
            </div>

            <div class="info-box">
                Jurnal otomatis saat simpan: Persediaan (debit) sebesar total barang masuk; Kas atau Bank (kredit) untuk bayar langsung; Utang Usaha (kredit) untuk sisanya.
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Barang Masuk</button>
                <a href="{{ route('umkm.receipts.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>
    </div>

    <script>
        (function () {
            var form = document.querySelector('[data-bm-form]');
            if (!form) { return; }
            var tbody = form.querySelector('[data-bm-tabel] tbody');
            var tmpl = form.querySelector('[data-bm-template]');
            var index = {{ count($baris) }};
            var produk = @json($produk->mapWithKeys(fn ($p) => [mb_strtolower($p->nama) => ['kategori' => $p->kategori ?: '', 'satuan' => $p->satuan, 'harga_jual' => (float) $p->harga_jual]]));
            function rp(n) { return 'Rp ' + Math.round(n || 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
            function hitung() {
                var total = 0;
                tbody.querySelectorAll('tr').forEach(function (tr) {
                    var q = parseFloat((tr.querySelector('[data-bm-qty]') || {}).value || 0);
                    var h = parseFloat((tr.querySelector('[data-bm-modal]') || {}).value || 0);
                    var sub = q * h;
                    total += sub;
                    var sel = tr.querySelector('[data-bm-subtotal]');
                    if (sel) { sel.textContent = rp(sub); }
                });
                form.querySelector('[data-bm-total]').textContent = rp(total);
            }
            form.addEventListener('input', hitung);
            form.addEventListener('change', function (e) {
                var el = e.target;
                if (el && el.matches('[data-bm-nama]')) {
                    var kunci = (el.value || '').trim().toLowerCase();
                    var data = produk[kunci];
                    var tr = el.closest('tr');
                    if (data && tr) {
                        var kat = tr.querySelector('[data-bm-kategori]');
                        var sat = tr.querySelector('[data-bm-satuan]');
                        var jual = tr.querySelector('[data-bm-jual]');
                        if (kat && !kat.value) { kat.value = data.kategori; }
                        if (sat && !sat.value) { sat.value = data.satuan; }
                        if (jual && !jual.value) { jual.value = data.harga_jual; }
                    }
                }
                hitung();
            });
            var tambah = form.querySelector('[data-bm-tambah]');
            if (tambah) {
                tambah.addEventListener('click', function () {
                    tbody.insertAdjacentHTML('beforeend', tmpl.innerHTML.replace(/__INDEX__/g, index++));
                    hitung();
                });
            }
            hitung();
        })();
    </script>
@endsection
