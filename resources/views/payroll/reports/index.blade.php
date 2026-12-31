@extends('layouts.app')

@section('title', 'Laporan Penggajian')
@section('crumb', 'Penggajian / Laporan Gaji')

@section('content')
    @php
        $queryCetak = array_filter([
            'tahun' => $filter['tahun'] ?? null,
            'periode_id' => $filter['periode_id'] ?? null,
            'unit' => $filter['unit'] ?? null,
            'jabatan' => $filter['jabatan'] ?? null,
            'status' => $filter['status'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');
    @endphp

    <div class="page-head">
        <div>
            <h1>Laporan Penggajian</h1>
            <p class="page-head__sub">Daftar gaji per periode, rekap per unit dan jabatan, serta total pengeluaran gaji per tahun. Laporan pengeluaran memakai periode final dan dibayar.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('payroll.periods.index') }}" class="btn btn--ghost"><x-icon name="calendar" /> Periode Gaji</a>
            <a href="{{ route('payroll.reports.print', $queryCetak) }}" class="btn btn--primary" target="_blank" rel="noopener"><x-icon name="file" /> Cetak Laporan</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="card">
        <div class="card__head">
            <div>
                <h2>Filter Laporan</h2>
                <p>Pilih tahun, periode, unit, jabatan, atau status untuk mempersempit laporan.</p>
            </div>
        </div>
        <form method="GET" action="{{ route('payroll.reports.index') }}" class="filter-bar">
            <div class="field">
                <label for="tahun">Tahun</label>
                <select id="tahun" name="tahun" class="select">
                    <option value="">— Semua tahun —</option>
                    @foreach ($daftarTahun as $t)
                        <option value="{{ $t }}" @selected((string) ($filter['tahun'] ?? '') === (string) $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="periode_id">Periode</label>
                <select id="periode_id" name="periode_id" class="select">
                    <option value="">— Semua periode —</option>
                    @foreach ($opsiPeriode as $p)
                        <option value="{{ $p->id }}" @selected((string) ($filter['periode_id'] ?? '') === (string) $p->id)>{{ $p->nama() }} ({{ $p->statusLabel() }})</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="unit">Unit / Bagian</label>
                <select id="unit" name="unit" class="select">
                    <option value="">— Semua unit —</option>
                    @foreach ($daftarUnit as $u)
                        <option value="{{ $u }}" @selected(($filter['unit'] ?? '') === $u)>{{ $u }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="jabatan">Jabatan</label>
                <select id="jabatan" name="jabatan" class="select">
                    <option value="">— Semua jabatan —</option>
                    @foreach ($daftarJabatan as $kode => $label)
                        <option value="{{ $kode }}" @selected(($filter['jabatan'] ?? '') === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status Periode</label>
                <select id="status" name="status" class="select">
                    <option value="">— Semua status —</option>
                    @foreach (\App\Models\PayrollPeriod::daftarStatus() as $kode => $label)
                        <option value="{{ $kode }}" @selected(($filter['status'] ?? '') === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" style="justify-content: flex-end;">
                <button type="submit" class="btn btn--primary"><x-icon name="search" /> Terapkan</button>
            </div>
            @if (! empty($queryCetak))
                <div class="field" style="justify-content: flex-end;">
                    <a href="{{ route('payroll.reports.index') }}" class="btn btn--ghost">Reset</a>
                </div>
            @endif
        </form>
    </div>

    <div class="summary-row summary-row--4 mt-4">
        <div class="summary-box">
            <div class="summary-box__label">Pegawai &amp; Rincian</div>
            <div class="summary-box__value">{{ angka($ringkasan['jumlah_pegawai']) }}</div>
            <div class="summary-box__note">{{ angka($ringkasan['jumlah_item']) }} rincian gaji pada periode final/dibayar sesuai filter.</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Total Pendapatan</div>
            <div class="summary-box__value" style="font-size: 1.05rem;">{{ rupiah($ringkasan['total_pendapatan']) }}</div>
            <div class="summary-box__note">Gaji pokok dan seluruh tunjangan.</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Total Potongan</div>
            <div class="summary-box__value" style="font-size: 1.05rem;">{{ rupiah($ringkasan['total_potongan']) }}</div>
            <div class="summary-box__note">BPJS, pajak, koperasi, dan potongan lain.</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Total Gaji Bersih</div>
            <div class="summary-box__value" style="font-size: 1.05rem;">{{ rupiah($ringkasan['gaji_bersih']) }}</div>
            <div class="summary-box__note">Pengeluaran gaji sesuai filter.</div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card__head">
            <div>
                <h2>Daftar Gaji per Periode</h2>
                <p>Seluruh periode sesuai filter, termasuk yang masih draf.</p>
            </div>
        </div>
        @if ($daftarPeriode->isEmpty())
            <div class="table-empty"><strong>Belum ada periode</strong>Belum ada periode penggajian sesuai filter yang dipilih.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Periode</th>
                            <th class="num">Pegawai</th>
                            <th class="num">Total Pendapatan</th>
                            <th class="num">Potongan</th>
                            <th class="num">Gaji Bersih</th>
                            <th>Status</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftarPeriode as $p)
                            <tr>
                                <td><a href="{{ route('payroll.periods.show', $p) }}" class="table__name">{{ $p->nama() }}</a></td>
                                <td class="num">{{ angka($p->items_count) }}</td>
                                <td class="num">{{ rupiah((float) $p->items_sum_total_pendapatan) }}</td>
                                <td class="num">{{ rupiah((float) $p->items_sum_total_potongan) }}</td>
                                <td class="num"><strong>{{ rupiah((float) $p->items_sum_gaji_bersih) }}</strong></td>
                                <td><span class="badge badge--{{ $p->statusBadge() }}">{{ $p->statusLabel() }}</span></td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('payroll.periods.show', $p) }}" class="btn btn--ghost btn--sm"><x-icon name="eye" /> Detail</a>
                                        @if ($p->items_count > 0)
                                            <a href="{{ route('payroll.periods.recap', $p) }}" class="btn btn--ghost btn--sm" target="_blank" rel="noopener"><x-icon name="file" /> Rekap</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="grid grid--2 mt-4" style="align-items: start;">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Rekap per Unit / Bagian</h2>
                    <p>Hanya periode final dan dibayar.</p>
                </div>
            </div>
            @if (empty($rekapUnit))
                <div class="table-empty"><strong>Belum ada data unit</strong>Rekap muncul setelah periode final atau dibayar.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>Unit / Bagian</th><th class="num">Pegawai</th><th class="num">Pendapatan</th><th class="num">Potongan</th><th class="num">Gaji Bersih</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($rekapUnit as $r)
                                <tr>
                                    <td>
                                        <span class="table__name">{{ $r['nama'] }}</span>
                                        <span class="table__sub">{{ angka($r['jumlah_item']) }} rincian gaji</span>
                                    </td>
                                    <td class="num">{{ angka($r['jumlah_pegawai']) }}</td>
                                    <td class="num">{{ rupiah($r['total_pendapatan']) }}</td>
                                    <td class="num">{{ rupiah($r['total_potongan']) }}</td>
                                    <td class="num"><strong>{{ rupiah($r['gaji_bersih']) }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th>Total</th>
                                <th class="num">{{ angka(collect($rekapUnit)->sum('jumlah_pegawai')) }}</th>
                                <th class="num">{{ rupiah(collect($rekapUnit)->sum('total_pendapatan')) }}</th>
                                <th class="num">{{ rupiah(collect($rekapUnit)->sum('total_potongan')) }}</th>
                                <th class="num">{{ rupiah(collect($rekapUnit)->sum('gaji_bersih')) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Rekap per Jabatan</h2>
                    <p>Hanya periode final dan dibayar.</p>
                </div>
            </div>
            @if (empty($rekapJabatan))
                <div class="table-empty"><strong>Belum ada data jabatan</strong>Rekap muncul setelah periode final atau dibayar.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>Jabatan</th><th class="num">Pegawai</th><th class="num">Pendapatan</th><th class="num">Potongan</th><th class="num">Gaji Bersih</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($rekapJabatan as $r)
                                <tr>
                                    <td>
                                        <span class="table__name">{{ $r['nama'] }}</span>
                                        <span class="table__sub">{{ angka($r['jumlah_item']) }} rincian gaji</span>
                                    </td>
                                    <td class="num">{{ angka($r['jumlah_pegawai']) }}</td>
                                    <td class="num">{{ rupiah($r['total_pendapatan']) }}</td>
                                    <td class="num">{{ rupiah($r['total_potongan']) }}</td>
                                    <td class="num"><strong>{{ rupiah($r['gaji_bersih']) }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th>Total</th>
                                <th class="num">{{ angka(collect($rekapJabatan)->sum('jumlah_pegawai')) }}</th>
                                <th class="num">{{ rupiah(collect($rekapJabatan)->sum('total_pendapatan')) }}</th>
                                <th class="num">{{ rupiah(collect($rekapJabatan)->sum('total_potongan')) }}</th>
                                <th class="num">{{ rupiah(collect($rekapJabatan)->sum('gaji_bersih')) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card__head">
            <div>
                <h2>Total Pengeluaran Gaji per Tahun</h2>
                <p>Akumulasi periode final dan dibayar. Filter unit dan jabatan tetap dipakai; filter tahun dan periode tidak membatasi tabel ini.</p>
            </div>
        </div>
        @if ($perTahun->isEmpty())
            <div class="table-empty"><strong>Belum ada pengeluaran gaji</strong>Total tahunan muncul setelah periode final atau dibayar.</div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Tahun</th><th class="num">Jumlah Periode</th><th class="num">Jumlah Pegawai</th><th class="num">Total Pendapatan</th><th class="num">Total Potongan</th><th class="num">Total Gaji Bersih</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($perTahun as $t)
                            <tr>
                                <td><span class="table__name">{{ $t['tahun'] }}</span></td>
                                <td class="num">{{ angka($t['jumlah_periode']) }}</td>
                                <td class="num">{{ angka($t['jumlah_pegawai']) }}</td>
                                <td class="num">{{ rupiah($t['total_pendapatan']) }}</td>
                                <td class="num">{{ rupiah($t['total_potongan']) }}</td>
                                <td class="num"><strong>{{ rupiah($t['gaji_bersih']) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
