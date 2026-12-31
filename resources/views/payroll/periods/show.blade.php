@extends('layouts.app')

@section('title', 'Periode Gaji ' . $periode->nama())
@section('crumb', 'Penggajian / Periode Gaji / ' . $periode->nama())

@section('content')
    <div class="page-head">
        <div>
            <h1>Periode Gaji {{ $periode->nama() }}</h1>
            <p class="page-head__sub">
                Status: <span class="badge badge--{{ $periode->statusBadge() }}">{{ $periode->statusLabel() }}</span>
                @if ($periode->catatan) &middot; {{ $periode->catatan }} @endif
            </p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('payroll.periods.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
            @if ($ringkasan['jumlah'] > 0)
                <a href="{{ route('payroll.periods.export', $periode) }}" class="btn btn--ghost"><x-icon name="download" /> Ekspor CSV</a>
                <a href="{{ route('payroll.periods.recap', $periode) }}" class="btn btn--ghost" target="_blank" rel="noopener"><x-icon name="file" /> Cetak Rekap</a>
            @endif
            @can('payroll.manage')
                @if ($periode->isDraf())
                    <form method="POST" action="{{ route('payroll.periods.hitung', $periode) }}" data-confirm="Hitung ulang draf gaji untuk semua pegawai aktif? Rincian draf yang ada akan diganti.">
                        @csrf
                        <button type="submit" class="btn btn--ghost"><x-icon name="reports" /> Hitung Gaji</button>
                    </form>
                    @if ($ringkasan['jumlah'] > 0)
                        <form method="POST" action="{{ route('payroll.periods.finalize', $periode) }}" data-confirm="Finalisasi periode {{ $periode->nama() }}? Setelah final, rincian terkunci dan jurnal beban gaji dicatat.">
                            @csrf
                            <button type="submit" class="btn btn--primary"><x-icon name="check" /> Finalisasi</button>
                        </form>
                    @endif
                @endif
            @endcan
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert--success" role="status"><x-icon name="check" /><div>{{ session('status') }}</div></div>
    @endif
    @if (session('info'))
        <div class="alert alert--info" role="status"><x-icon name="eye" /><div>{{ session('info') }}</div></div>
    @endif
    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Status Periode</div>
            <div class="summary-box__value" style="font-size: 1.1rem;">{{ $periode->statusLabel() }}</div>
            <div class="summary-box__note">
                @if ($periode->isDraf())
                    Draf, dapat dihitung ulang dan diedit.
                @elseif ($periode->isFinal())
                    Terkunci, menunggu pembayaran.
                @else
                    Seluruh rincian sudah dibayar.
                @endif
            </div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Pegawai &amp; Pembayaran</div>
            <div class="summary-box__value">{{ angka($ringkasan['dibayar']) }} / {{ angka($ringkasan['jumlah']) }}</div>
            <div class="summary-box__note">Rincian gaji yang sudah dibayar.</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Total Pendapatan</div>
            <div class="summary-box__value" style="font-size: 1.05rem;">{{ rupiah($ringkasan['pendapatan']) }}</div>
            <div class="summary-box__note">Gaji pokok, tunjangan tetap, dan tidak tetap.</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Gaji Bersih</div>
            <div class="summary-box__value" style="font-size: 1.05rem;">{{ rupiah($ringkasan['bersih']) }}</div>
            <div class="summary-box__note">Total potongan {{ rupiah($ringkasan['potongan']) }}.</div>
        </div>
    </div>

    @if ($periode->isDraf())
        <div class="alert alert--info mt-4">
            <x-icon name="eye" />
            <div><strong>Periode masih draf.</strong> Klik <strong>Hitung Gaji</strong> untuk membuat draf rincian seluruh pegawai aktif. Rincian tiap pegawai dapat diubah sebelum finalisasi. Finalisasi mengunci periode dan mencatat jurnal beban gaji terhadap utang gaji.</div>
        </div>
    @elseif ($periode->isFinal())
        <div class="alert alert--info mt-4">
            <x-icon name="check" />
            <div><strong>Periode sudah final dan terkunci.</strong> Jurnal beban gaji dan tunjangan sudah dicatat. Catat pembayaran per pegawai atau massal; pembayaran dicatat sebagai pelunasan utang gaji terhadap kas/bank.</div>
        </div>
    @else
        <div class="alert alert--success mt-4">
            <x-icon name="check" />
            <div><strong>Periode selesai dan sudah dibayar.</strong> Seluruh rincian gaji sudah dibayar dan jurnal pembayaran sudah tercatat. Slip, rekap, dan ekspor CSV tetap dapat diunduh.</div>
        </div>
    @endif

    @can('payroll.manage')
        @if (! $periode->isDraf() && $ringkasan['jumlah'] > 0 && $ringkasan['dibayar'] < $ringkasan['jumlah'])
            <div class="card mt-4">
                <div class="card__head">
                    <div>
                        <h2>Pembayaran Massal</h2>
                        <p>Bayar semua rincian yang belum dibayar. Rincian yang sudah dibayar dilewati sehingga tidak ada jurnal dobel.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('payroll.periods.pay-massal', $periode) }}" novalidate>
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="massal-tanggal">Tanggal Pembayaran</label>
                            <input type="date" id="massal-tanggal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="input @error('tanggal') is-invalid @enderror" required>
                            @error('tanggal') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="field">
                            <label for="massal-metode">Metode Pembayaran</label>
                            <select id="massal-metode" name="metode" class="select @error('metode') is-invalid @enderror" required>
                                @foreach (\App\Models\PayrollPayment::daftarMetode() as $kode => $label)
                                    <option value="{{ $kode }}" @selected(old('metode', 'transfer') === $kode)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('metode') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="field field--full">
                            <label for="massal-catatan">Catatan Pembayaran <span class="opsional">(opsional)</span></label>
                            <input type="text" id="massal-catatan" name="catatan" value="{{ old('catatan') }}" class="input" maxlength="255" placeholder="Contoh: Transfer payroll bank tanggal 25">
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary" data-confirm="Bayar massal semua rincian gaji yang belum dibayar?"><x-icon name="savings" /> Bayar Semua yang Belum Dibayar ({{ angka($ringkasan['jumlah'] - $ringkasan['dibayar']) }})</button>
                    </div>
                </form>
            </div>
        @endif
    @endcan

    <div class="card mt-4">
        <div class="card__head">
            <div>
                <h2>Rincian Gaji Pegawai</h2>
                <p>{{ angka($ringkasan['jumlah']) }} rincian gaji pada periode {{ $periode->nama() }}.</p>
            </div>
        </div>

        @if ($items->isEmpty())
            <div class="table-empty">
                <strong>Belum ada rincian gaji</strong>
                @if ($periode->isDraf())
                    Klik <strong>Hitung Gaji</strong> untuk membuat draf rincian seluruh pegawai aktif.
                @else
                    Periode ini tidak memiliki rincian gaji.
                @endif
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pegawai</th>
                            <th class="num">Gaji Pokok</th>
                            <th class="num">Tunj. Tetap</th>
                            <th class="num">Tunj. Tidak Tetap</th>
                            <th class="num">Total Pendapatan</th>
                            <th class="num">Potongan</th>
                            <th class="num">Gaji Bersih</th>
                            <th>Status Bayar</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $it)
                            <tr>
                                <td>
                                    <span class="table__name">{{ $it->employee?->nama ?? '-' }}</span>
                                    <span class="table__sub">{{ $it->employee?->jabatanLabel() ?? '-' }} &middot; {{ $it->employee?->unit ?: 'Tanpa unit' }}</span>
                                    @if ($it->catatan)<span class="table__sub">{{ $it->catatan }}</span>@endif
                                </td>
                                <td class="num">{{ rupiah($it->gaji_pokok) }}</td>
                                <td class="num">{{ rupiah($it->total_tunjangan_tetap) }}</td>
                                <td class="num">{{ rupiah($it->total_tunjangan_tidak_tetap) }}</td>
                                <td class="num">{{ rupiah($it->total_pendapatan) }}</td>
                                <td class="num">{{ rupiah($it->total_potongan) }}</td>
                                <td class="num"><strong>{{ rupiah($it->gaji_bersih) }}</strong></td>
                                <td>
                                    <span class="badge badge--{{ $it->dibayar ? 'lunas' : 'menunggu' }}">{{ $it->statusBayarLabel() }}</span>
                                    @if ($it->dibayar)
                                        <span class="table__sub">{{ tanggal_indo($it->tanggal_bayar) }} &middot; {{ $it->metodeLabel() }}</span>
                                        @if ($it->payment)<span class="table__sub">{{ $it->payment->nomor }}</span>@endif
                                    @endif
                                </td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('payroll.periods.slip', [$periode, $it]) }}" class="btn btn--ghost btn--sm" target="_blank" rel="noopener"><x-icon name="file" /> Slip</a>
                                        @can('payroll.manage')
                                            @if ($periode->isDraf())
                                                <a href="{{ route('payroll.periods.items.edit', [$periode, $it]) }}" class="btn btn--ghost btn--sm"><x-icon name="edit" /> Ubah</a>
                                            @else
                                                <details style="margin-top: 6px; text-align: left;">
                                                    <summary class="btn btn--ghost btn--sm" style="list-style: none; cursor: pointer;">{{ $it->dibayar ? 'Ubah Bayar' : 'Bayar' }}</summary>
                                                    <form method="POST" action="{{ route('payroll.periods.items.pay', [$periode, $it]) }}" class="stack" style="margin-top: 8px; min-width: 220px;" novalidate>
                                                        @csrf
                                                        <div class="field">
                                                            <label>Tanggal</label>
                                                            <input type="date" name="tanggal" value="{{ $it->tanggal_bayar?->toDateString() ?? now()->toDateString() }}" class="input" required aria-label="Tanggal pembayaran {{ $it->employee?->nama }}">
                                                        </div>
                                                        <div class="field">
                                                            <label>Metode</label>
                                                            <select name="metode" class="select" aria-label="Metode pembayaran {{ $it->employee?->nama }}">
                                                                @foreach (\App\Models\PayrollPayment::daftarMetode() as $kode => $label)
                                                                    <option value="{{ $kode }}" @selected(($it->metode_pembayaran ?? 'tunai') === $kode)>{{ $label }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="field">
                                                            <label>Catatan</label>
                                                            <input type="text" name="catatan" value="{{ $it->catatan_pembayaran }}" class="input" maxlength="255" placeholder="Opsional" aria-label="Catatan pembayaran {{ $it->employee?->nama }}">
                                                        </div>
                                                        <button type="submit" class="btn btn--primary btn--sm"><x-icon name="savings" /> {{ $it->dibayar ? 'Simpan Perubahan' : 'Catat Pembayaran' }}</button>
                                                    </form>
                                                </details>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th>Total</th>
                            <th class="num">{{ rupiah((float) $items->sum('gaji_pokok')) }}</th>
                            <th class="num">{{ rupiah((float) $items->sum('total_tunjangan_tetap')) }}</th>
                            <th class="num">{{ rupiah((float) $items->sum('total_tunjangan_tidak_tetap')) }}</th>
                            <th class="num">{{ rupiah((float) $items->sum('total_pendapatan')) }}</th>
                            <th class="num">{{ rupiah((float) $items->sum('total_potongan')) }}</th>
                            <th class="num">{{ rupiah((float) $items->sum('gaji_bersih')) }}</th>
                            <th colspan="2"></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>

    <div class="card">
        <div class="card__head">
            <div>
                <h2>Jurnal Otomatis Penggajian</h2>
                <p>Jurnal finalisasi (Beban Gaji dan Beban Tunjangan vs Utang Gaji) dan jurnal pembayaran (Utang Gaji vs Kas/Bank).</p>
            </div>
        </div>
        @if ($jurnal->isEmpty())
            <div class="table-empty">
                <strong>Belum ada jurnal penggajian</strong>
                Jurnal dicatat otomatis saat finalisasi dan saat pembayaran gaji.
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Nomor &amp; Tanggal</th><th>Keterangan</th><th>Rincian Akun</th><th class="num">Total</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($jurnal as $j)
                            <tr>
                                <td>
                                    <span class="table__name">{{ $j->nomor }}</span>
                                    <span class="table__sub">{{ tanggal_indo($j->tanggal) }}</span>
                                </td>
                                <td>
                                    {{ $j->keterangan ?: '-' }}
                                    <span class="table__sub">Ref: {{ $j->referensi ?: '-' }}</span>
                                </td>
                                <td>
                                    @foreach ($j->lines as $line)
                                        <span class="table__sub" style="display: block;">
                                            {{ $line->account?->nama ?? 'Akun' }}:
                                            @if ((float) $line->debit > 0) D {{ rupiah($line->debit) }} @endif
                                            @if ((float) $line->kredit > 0) K {{ rupiah($line->kredit) }} @endif
                                        </span>
                                    @endforeach
                                </td>
                                <td class="num"><strong>{{ rupiah($j->totalDebit()) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
