@extends('layouts.app')

@section('title', 'Jurnal Umum Manual')
@section('crumb', 'Kas & Akuntansi / Jurnal / Baru')

@section('content')
    <div class="page-head">
        <div>
            <h1>Jurnal Umum Manual</h1>
            <p class="page-head__sub">Catat transaksi manual multi-baris. Total debit harus sama dengan total kredit.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('accounting.journals.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Jurnal Umum</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            <x-icon name="alert" />
            <div>
                <ul style="margin: 0;">
                    @foreach ($errors->all() as $pesan)<li>{{ $pesan }}</li>@endforeach
                </ul>
            </div>
        </div>
    @endif

    @php
        $baris = old('baris', $barisAwal);
        $baris = array_values(is_array($baris) ? $baris : $barisAwal);
    @endphp

    <div class="card">
        <form method="POST" action="{{ route('accounting.journals.store') }}" novalidate data-jurnal-form>
            @csrf
            <div class="form-grid">
                <div class="field">
                    <label for="tanggal">Tanggal Jurnal</label>
                    <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="input" required>
                </div>
                <div class="field field--full">
                    <label for="keterangan">Keterangan</label>
                    <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan') }}" class="input" maxlength="500" placeholder="Contoh: Pembayaran gaji pegawai bulan ini" required>
                </div>
            </div>

            <div class="table-wrap" style="margin-top: 12px;">
                <table class="table" data-jurnal-tabel>
                    <thead>
                        <tr>
                            <th style="width: 40%;">Akun</th>
                            <th style="width: 22%;">Debit</th>
                            <th style="width: 22%;">Kredit</th>
                            <th>Keterangan Baris</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($baris as $i => $row)
                            <tr>
                                <td>
                                    <select name="baris[{{ $i }}][account_id]" class="select">
                                        <option value="">— Pilih akun —</option>
                                        @foreach ($akun as $a)
                                            <option value="{{ $a->id }}" @selected((int) ($row['account_id'] ?? 0) === $a->id)>{{ $a->kode }} — {{ $a->nama }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input type="number" name="baris[{{ $i }}][debit]" value="{{ $row['debit'] ?? '' }}" min="0" step="100" class="input" data-jurnal-debit placeholder="0"></td>
                                <td><input type="number" name="baris[{{ $i }}][kredit]" value="{{ $row['kredit'] ?? '' }}" min="0" step="100" class="input" data-jurnal-kredit placeholder="0"></td>
                                <td><input type="text" name="baris[{{ $i }}][keterangan]" value="{{ $row['keterangan'] ?? '' }}" maxlength="255" class="input"></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th>Total</th>
                            <th class="num" data-jurnal-total-debit>Rp 0</th>
                            <th class="num" data-jurnal-total-kredit>Rp 0</th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <template data-jurnal-template>
                <tr>
                    <td>
                        <select name="baris[__INDEX__][account_id]" class="select">
                            <option value="">— Pilih akun —</option>
                            @foreach ($akun as $a)
                                <option value="{{ $a->id }}">{{ $a->kode }} — {{ $a->nama }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="number" name="baris[__INDEX__][debit]" min="0" step="100" class="input" data-jurnal-debit placeholder="0"></td>
                    <td><input type="number" name="baris[__INDEX__][kredit]" min="0" step="100" class="input" data-jurnal-kredit placeholder="0"></td>
                    <td><input type="text" name="baris[__INDEX__][keterangan]" maxlength="255" class="input"></td>
                </tr>
            </template>

            <div class="btn-row" style="margin-top: 10px;">
                <button type="button" class="btn btn--ghost btn--sm" data-jurnal-tambah><x-icon name="plus" /> Tambah Baris</button>
            </div>

            <div class="info-box">
                Jurnal manual tercatat di log aktivitas. Bila salah, buat jurnal balik dari halaman detail jurnal; riwayat tidak dihapus.
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Jurnal</button>
                <a href="{{ route('accounting.journals.index') }}" class="btn btn--ghost">Batal</a>
            </div>
        </form>
    </div>

    <script>
        (function () {
            var form = document.querySelector('[data-jurnal-form]');
            if (!form) { return; }
            var tbody = form.querySelector('[data-jurnal-tabel] tbody');
            var tmpl = form.querySelector('[data-jurnal-template]');
            var index = {{ count($baris) }};
            function rp(n) { return 'Rp ' + Math.round(n || 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
            function hitung() {
                var d = 0, k = 0;
                form.querySelectorAll('[data-jurnal-debit]').forEach(function (el) { d += parseFloat(el.value || 0); });
                form.querySelectorAll('[data-jurnal-kredit]').forEach(function (el) { k += parseFloat(el.value || 0); });
                form.querySelector('[data-jurnal-total-debit]').textContent = rp(d);
                form.querySelector('[data-jurnal-total-kredit]').textContent = rp(k);
            }
            form.addEventListener('input', hitung);
            var tombol = form.querySelector('[data-jurnal-tambah]');
            if (tombol) {
                tombol.addEventListener('click', function () {
                    tbody.insertAdjacentHTML('beforeend', tmpl.innerHTML.replace(/__INDEX__/g, index++));
                    hitung();
                });
            }
            hitung();
        })();
    </script>
@endsection
