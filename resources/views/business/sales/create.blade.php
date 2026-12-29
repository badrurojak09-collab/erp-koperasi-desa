@extends('layouts.app')

@section('title', 'Penjualan Baru')
@section('crumb', 'Unit Usaha / Penjualan / Baru')

@section('content')
    <div class="page-head">
        <div>
            <h1>Penjualan Baru</h1>
            <p class="page-head__sub">Stok otomatis berkurang, kembalian dihitung, dan jurnal penjualan dibuat seimbang.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('business.sales.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Penjualan</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    @php
        $baris = array_values(old('items', array_fill(0, 3, ['product_id' => '', 'qty' => ''])));
    @endphp

    <div class="card">
        <form method="POST" action="{{ route('business.sales.store') }}" novalidate data-jual-form>
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="business_unit_id">Unit Usaha</label>
                    <select id="business_unit_id" name="business_unit_id" class="select" required>
                        @foreach ($unit as $u)
                            <option value="{{ $u->id }}" @selected((int) old('business_unit_id') === $u->id)>{{ $u->kode }} — {{ $u->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="tanggal">Tanggal</label>
                    <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="input" required>
                </div>
                <div class="field">
                    <label for="nama_pembeli">Nama Pembeli <span class="opsional label">(opsional)</span></label>
                    <input type="text" id="nama_pembeli" name="nama_pembeli" value="{{ old('nama_pembeli') }}" class="input" maxlength="100" placeholder="Umum">
                </div>
                <div class="field">
                    <label for="bayar">Uang Bayar</label>
                    <input type="number" id="bayar" name="bayar" value="{{ old('bayar') }}" min="0" step="100" class="input" data-jual-bayar required>
                </div>
            </div>

            <div class="table-wrap" style="margin-top: 12px;">
                <table class="table" data-jual-tabel>
                    <thead><tr><th style="width:55%;">Produk</th><th>Jumlah</th><th class="num">Subtotal</th></tr></thead>
                    <tbody>
                        @foreach ($baris as $i => $row)
                            <tr>
                                <td>
                                    <select name="items[{{ $i }}][product_id]" class="select" data-jual-produk>
                                        <option value="">— Pilih produk —</option>
                                        @foreach ($produk as $p)
                                            <option value="{{ $p->id }}" data-harga="{{ (float) $p->harga_jual }}" data-stok="{{ (float) $p->stok }}" data-unit="{{ $p->business_unit_id }}" @selected((int) ($row['product_id'] ?? 0) === $p->id)>{{ $p->nama }} ({{ $p->kode }}) — Rp {{ number_format((float) $p->harga_jual, 0, ',', '.') }} — stok {{ rtrim(rtrim(number_format((float) $p->stok, 2, ',', '.'), '0'), ',') }} {{ $p->satuan }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input type="number" name="items[{{ $i }}][qty]" value="{{ $row['qty'] ?? '' }}" min="0" step="0.01" class="input" data-jual-qty placeholder="0"></td>
                                <td class="num" data-jual-subtotal>Rp 0</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="2">Total Belanja</th>
                            <th class="num" data-jual-total>Rp 0</th>
                        </tr>
                        <tr>
                            <th colspan="2">Kembalian</th>
                            <th class="num" data-jual-kembalian>Rp 0</th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <template data-jual-template>
                <tr>
                    <td>
                        <select name="items[__INDEX__][product_id]" class="select" data-jual-produk>
                            <option value="">— Pilih produk —</option>
                            @foreach ($produk as $p)
                                <option value="{{ $p->id }}" data-harga="{{ (float) $p->harga_jual }}" data-stok="{{ (float) $p->stok }}" data-unit="{{ $p->business_unit_id }}">{{ $p->nama }} ({{ $p->kode }}) — Rp {{ number_format((float) $p->harga_jual, 0, ',', '.') }} — stok {{ rtrim(rtrim(number_format((float) $p->stok, 2, ',', '.'), '0'), ',') }} {{ $p->satuan }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="number" name="items[__INDEX__][qty]" min="0" step="0.01" class="input" data-jual-qty placeholder="0"></td>
                    <td class="num" data-jual-subtotal>Rp 0</td>
                </tr>
            </template>

            <div class="btn-row" style="margin-top: 10px;">
                <button type="button" class="btn btn--ghost btn--sm" data-jual-tambah><x-icon name="plus" /> Tambah Baris</button>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Penjualan</button>
                <a href="{{ route('business.sales.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>
    </div>

    <script>
        (function () {
            var form = document.querySelector('[data-jual-form]');
            if (!form) { return; }
            var tbody = form.querySelector('[data-jual-tabel] tbody');
            var tmpl = form.querySelector('[data-jual-template]');
            var index = {{ count($baris) }};
            function rp(n) { return 'Rp ' + Math.round(n || 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
            function hitung() {
                var total = 0;
                tbody.querySelectorAll('tr').forEach(function (tr) {
                    var p = tr.querySelector('[data-jual-produk]');
                    var q = tr.querySelector('[data-jual-qty]');
                    var opt = p && p.options[p.selectedIndex];
                    var harga = opt ? parseFloat(opt.getAttribute('data-harga') || 0) : 0;
                    var qty = parseFloat((q && q.value) || 0);
                    var sub = harga * qty;
                    total += sub;
                    var sel = tr.querySelector('[data-jual-subtotal]');
                    if (sel) { sel.textContent = rp(sub); }
                });
                var bayar = parseFloat(form.querySelector('[data-jual-bayar]').value || 0);
                form.querySelector('[data-jual-total]').textContent = rp(total);
                form.querySelector('[data-jual-kembalian]').textContent = rp(Math.max(0, bayar - total));
            }
            form.addEventListener('input', hitung);
            form.addEventListener('change', hitung);
            var tambah = form.querySelector('[data-jual-tambah]');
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
