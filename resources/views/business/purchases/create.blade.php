@extends('layouts.app')

@section('title', 'Pembelian Baru')
@section('crumb', 'Unit Usaha / Pembelian / Baru')

@section('content')
    <div class="page-head">
        <div>
            <h1>Pembelian Baru</h1>
            <p class="page-head__sub">Stok bertambah dan harga beli produk diperbarui. Jurnal: Persediaan (debit) dan Kas (kredit) sebesar total pembelian.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('business.purchases.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Pembelian</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    @php
        $baris = array_values(old('items', array_fill(0, 3, ['product_id' => '', 'qty' => '', 'harga' => ''])));
    @endphp

    <div class="card">
        <form method="POST" action="{{ route('business.purchases.store') }}" novalidate data-beli-form>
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
                    <label for="supplier">Supplier <span class="opsional label">(opsional)</span></label>
                    <input type="text" id="supplier" name="supplier" value="{{ old('supplier') }}" class="input" maxlength="150">
                </div>
                <div class="field">
                    <label for="keterangan">Keterangan <span class="opsional label">(opsional)</span></label>
                    <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan') }}" class="input" maxlength="255">
                </div>
            </div>

            <div class="table-wrap" style="margin-top: 12px;">
                <table class="table" data-beli-tabel>
                    <thead><tr><th style="width:45%;">Produk</th><th>Jumlah</th><th>Harga Beli</th><th class="num">Subtotal</th></tr></thead>
                    <tbody>
                        @foreach ($baris as $i => $row)
                            <tr>
                                <td>
                                    <select name="items[{{ $i }}][product_id]" class="select" data-beli-produk>
                                        <option value="">— Pilih produk —</option>
                                        @foreach ($produk as $p)
                                            <option value="{{ $p->id }}" data-harga="{{ (float) $p->harga_beli }}" data-unit="{{ $p->business_unit_id }}" @selected((int) ($row['product_id'] ?? 0) === $p->id)>{{ $p->nama }} ({{ $p->kode }}) — {{ $p->unit?->nama }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input type="number" name="items[{{ $i }}][qty]" value="{{ $row['qty'] ?? '' }}" min="0" step="0.01" class="input" data-beli-qty placeholder="0"></td>
                                <td><input type="number" name="items[{{ $i }}][harga]" value="{{ $row['harga'] ?? '' }}" min="0" step="100" class="input" data-beli-harga placeholder="0"></td>
                                <td class="num" data-beli-subtotal>Rp 0</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><th colspan="3">Total Pembelian</th><th class="num" data-beli-total>Rp 0</th></tr></tfoot>
                </table>
            </div>

            <template data-beli-template>
                <tr>
                    <td>
                        <select name="items[__INDEX__][product_id]" class="select" data-beli-produk>
                            <option value="">— Pilih produk —</option>
                            @foreach ($produk as $p)
                                <option value="{{ $p->id }}" data-harga="{{ (float) $p->harga_beli }}" data-unit="{{ $p->business_unit_id }}">{{ $p->nama }} ({{ $p->kode }}) — {{ $p->unit?->nama }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="number" name="items[__INDEX__][qty]" min="0" step="0.01" class="input" data-beli-qty placeholder="0"></td>
                    <td><input type="number" name="items[__INDEX__][harga]" min="0" step="100" class="input" data-beli-harga placeholder="0"></td>
                    <td class="num" data-beli-subtotal>Rp 0</td>
                </tr>
            </template>

            <div class="btn-row" style="margin-top: 10px;">
                <button type="button" class="btn btn--ghost btn--sm" data-beli-tambah><x-icon name="plus" /> Tambah Baris</button>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Pembelian</button>
                <a href="{{ route('business.purchases.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>
    </div>

    <script>
        (function () {
            var form = document.querySelector('[data-beli-form]');
            if (!form) { return; }
            var tbody = form.querySelector('[data-beli-tabel] tbody');
            var tmpl = form.querySelector('[data-beli-template]');
            var index = {{ count($baris) }};
            function rp(n) { return 'Rp ' + Math.round(n || 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
            function hitung() {
                var total = 0;
                tbody.querySelectorAll('tr').forEach(function (tr) {
                    var q = parseFloat((tr.querySelector('[data-beli-qty]') || {}).value || 0);
                    var h = parseFloat((tr.querySelector('[data-beli-harga]') || {}).value || 0);
                    var sub = q * h;
                    total += sub;
                    var sel = tr.querySelector('[data-beli-subtotal]');
                    if (sel) { sel.textContent = rp(sub); }
                });
                form.querySelector('[data-beli-total]').textContent = rp(total);
            }
            form.addEventListener('input', hitung);
            form.addEventListener('change', function (e) {
                var sel = e.target;
                if (sel && sel.matches('[data-beli-produk]')) {
                    var tr = sel.closest('tr');
                    var opt = sel.options[sel.selectedIndex];
                    var harga = tr.querySelector('[data-beli-harga]');
                    if (harga && opt) { harga.value = opt.getAttribute('data-harga') || ''; }
                }
                hitung();
            });
            var tambah = form.querySelector('[data-beli-tambah]');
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
