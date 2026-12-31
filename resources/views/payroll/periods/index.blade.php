@extends('layouts.app')

@section('title', 'Periode Penggajian')
@section('crumb', 'Penggajian / Periode Gaji')

@section('content')
    <div class="page-head">
        <div>
            <h1>Periode Penggajian</h1>
            <p class="page-head__sub">Buat periode bulanan, hitung gaji pegawai aktif, finalisasi untuk mengunci rincian, lalu catat pembayaran per pegawai atau massal.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('payroll.employees.index') }}" class="btn btn--ghost"><x-icon name="users" /> Pegawai</a>
            <a href="{{ route('payroll.reports.index') }}" class="btn btn--ghost"><x-icon name="reports" /> Laporan Gaji</a>
            @can('payroll.manage')
                <a href="{{ route('payroll.periods.create') }}" class="btn btn--primary"><x-icon name="plus" /> Buat Periode</a>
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
            <div class="summary-box__label">Total Periode</div>
            <div class="summary-box__value">{{ angka($ringkasan['total']) }}</div>
            <div class="summary-box__note">Seluruh periode penggajian tercatat.</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Draf</div>
            <div class="summary-box__value">{{ angka($ringkasan['draf']) }}</div>
            <div class="summary-box__note">Masih dapat dihitung ulang dan diedit.</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Final</div>
            <div class="summary-box__value">{{ angka($ringkasan['final']) }}</div>
            <div class="summary-box__note">Terkunci, menunggu pembayaran.</div>
        </div>
        <div class="summary-box summary-box--success">
            <div class="summary-box__label">Dibayar</div>
            <div class="summary-box__value">{{ angka($ringkasan['dibayar']) }}</div>
            <div class="summary-box__note">Seluruh rincian gaji sudah dibayar.</div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card__head">
            <div>
                <h2>Daftar Periode</h2>
                <p>{{ angka($periode->total()) }} periode sesuai filter.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('payroll.periods.index') }}" class="filter-bar">
            <div class="field">
                <label for="tahun">Tahun</label>
                <select id="tahun" name="tahun" class="select">
                    <option value="">— Semua tahun —</option>
                    @foreach ($tahunTersedia as $t)
                        <option value="{{ $t }}" @selected((string) ($filter['tahun'] ?? '') === (string) $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status</label>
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
            @if (! empty(array_filter($filter)))
                <div class="field" style="justify-content: flex-end;">
                    <a href="{{ route('payroll.periods.index') }}" class="btn btn--ghost">Reset</a>
                </div>
            @endif
        </form>

        @if ($periode->isEmpty())
            <div class="table-empty">
                <strong>Belum ada periode penggajian</strong>
                Buat periode bulanan, lalu klik Hitung Gaji untuk membuat draf rincian seluruh pegawai aktif.
            </div>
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
                        @foreach ($periode as $p)
                            <tr>
                                <td>
                                    <a href="{{ route('payroll.periods.show', $p) }}" class="table__name">{{ $p->nama() }}</a>
                                    <span class="table__sub">{{ angka($p->dibayar_count) }} dari {{ angka($p->items_count) }} rincian dibayar @if ($p->catatan) &middot; {{ $p->catatan }} @endif</span>
                                </td>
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
                                        @can('payroll.manage')
                                            @if ($p->isDraf())
                                                <form method="POST" action="{{ route('payroll.periods.destroy', $p) }}" data-confirm="Hapus periode {{ $p->nama() }} beserta draf rinciannya?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn--danger btn--sm" title="Hapus periode"><x-icon name="trash" /></button>
                                                </form>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $periode->links() }}</div>
        @endif
    </div>
@endsection
