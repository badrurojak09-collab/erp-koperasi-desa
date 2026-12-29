@extends('layouts.app')

@section('title', 'Perhitungan & Pembagian SHU')
@section('crumb', 'Kas & Akuntansi / SHU')

@section('content')
    <div class="page-head">
        <div>
            <h1>Perhitungan &amp; Pembagian SHU</h1>
            <p class="page-head__sub">Sisa Hasil Usaha tahun buku {{ $tahun }} = total pendapatan dikurangi total beban. Jasa anggota berdasarkan partisipasi transaksi, jasa modal berdasarkan simpanan anggota.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('accounting.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
            <a href="{{ route('accounting.shu.print', array_filter(['tahun' => $tahun, 'q' => $q, 'hanya' => $hanya ? 1 : null], fn ($v) => $v !== null && $v !== '' && $v !== false)) }}" class="btn btn--ghost" target="_blank" rel="noopener"><x-icon name="printer" /> Cetak</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="card">
        <form method="GET" action="{{ route('accounting.shu.index') }}" class="filter-bar">
            <div class="field">
                <label for="tahun">Tahun Buku</label>
                <select id="tahun" name="tahun" class="select">
                    @foreach ($tahunOptions as $t)
                        <option value="{{ $t }}" @selected($tahun === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn--primary">Tampilkan</button>
            @if ($distribusi && ! $final)
                <span class="hint" style="align-self:center;">Draf tersimpan: {{ tanggal_indo($distribusi->updated_at) }} oleh {{ $distribusi->penghitung?->name ?? 'Sistem' }}. <span class="badge badge--diajukan">Draf</span></span>
            @endif
            @if ($final)
                <span class="hint" style="align-self:center;">Status: <span class="badge badge--sah">Final</span> oleh {{ $distribusi->pemfinalisasi?->name ?? 'Ketua' }} pada {{ tanggal_indo($distribusi->difinalisasi_at) }}.</span>
            @endif
        </form>

        <div class="summary-row summary-row--4" style="margin-top: 14px;">
            <div class="summary-box summary-box--success">
                <div class="summary-box__label">Total Pendapatan {{ $tahun }}</div>
                <div class="summary-box__value">{{ rupiah($total_pendapatan) }}</div>
            </div>
            <div class="summary-box summary-box--danger">
                <div class="summary-box__label">Total Beban {{ $tahun }}</div>
                <div class="summary-box__value">{{ rupiah($total_beban) }}</div>
            </div>
            <div class="summary-box {{ $total_shu < 0 ? 'summary-box--danger' : '' }}">
                <div class="summary-box__label">Total SHU {{ $total_shu < 0 ? '(Rugi)' : '' }}</div>
                <div class="summary-box__value">{{ rupiah($total_shu) }}</div>
            </div>
            <div class="summary-box">
                <div class="summary-box__label">Terbagi ke Anggota</div>
                <div class="summary-box__value">{{ rupiah($total_dibagikan) }}</div>
                <div class="hint">Jasa anggota + jasa modal</div>
            </div>
        </div>

        @if (! $final && auth()->user()->can('accounting.journal'))
            <form method="POST" action="{{ route('accounting.shu.draft') }}" style="margin-top: 12px;">
                @csrf
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Hitung &amp; Simpan Draf SHU {{ $tahun }}</button>
            </form>
        @endif

        @if ($final && auth()->user()->can('accounting.shu_finalize'))
            <div class="info-box">SHU {{ $tahun }} sudah final. Rincian di bawah memakai angka final yang tersimpan.</div>
        @endif
    </div>

    <div class="grid grid--2" style="align-items: start; margin-top: 18px;">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Pembagian SHU per Pos</h2>
                    <p>Persentase diatur di Pengaturan Koperasi.</p>
                </div>
                <a href="{{ route('settings.index') }}" class="card__link">Pengaturan &rarr;</a>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Pos Pembagian</th><th class="num">Persen</th><th class="num">Nominal</th></tr></thead>
                    <tbody>
                        @foreach ($daftarPersenLabel as $key => $label)
                            <tr>
                                <td>{{ $label }}</td>
                                <td class="num">{{ angka($persen[$key] ?? 0, 2) }}%</td>
                                <td class="num">{{ rupiah($pool[$key] ?? 0) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th>Jumlah</th>
                            <th class="num">{{ angka(array_sum($persen), 2) }}%</th>
                            <th class="num">{{ rupiah(array_sum($pool)) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="info-box">
                Total simpanan anggota per {{ tanggal_indo($sampai) }}: <strong>{{ rupiah($total_simpanan) }}</strong>.
                Total partisipasi anggota tahun {{ $tahun }}: <strong>{{ rupiah($total_partisipasi) }}</strong>.
                Pos di luar jasa anggota dan jasa modal (cadangan, pengurus, pegawai, pembangunan, sosial) tidak dibagikan per anggota.
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Rincian Per Anggota</h2>
                    <p>{{ count($anggota) }} anggota ditampilkan.</p>
                </div>
            </div>
            <form method="GET" action="{{ route('accounting.shu.index') }}" class="filter-bar">
                <input type="hidden" name="tahun" value="{{ $tahun }}">
                <div class="field field--search">
                    <label for="q">Cari anggota</label>
                    <div class="search-input"><x-icon name="search" /><input type="text" id="q" name="q" value="{{ $q }}" class="input" placeholder="Nama atau nomor anggota"></div>
                </div>
                <div class="field">
                    <label class="checkbox"><input type="checkbox" name="hanya" value="1" @checked($hanya)> Hanya yang mendapat SHU</label>
                </div>
                <button type="submit" class="btn btn--primary">Filter</button>
            </form>

            @if (auth()->user()->can('accounting.shu_finalize') && $distribusi && ! $final)
                <form method="POST" action="{{ route('accounting.shu.finalize', $distribusi) }}" style="margin-bottom: 12px;">
                    @csrf
                    <div class="field">
                        <label for="catatan">Catatan Finalisasi <span class="opsional label">(opsional)</span></label>
                        <input type="text" id="catatan" name="catatan" class="input" maxlength="500" placeholder="Contoh: Disetujui pada rapat anggota">
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary" data-confirm-button="Finalisasi SHU tahun {{ $tahun }}? Setelah final tidak dapat dihitung ulang.">
                            <x-icon name="check-circle" /> Finalisasi SHU {{ $tahun }}
                        </button>
                    </div>
                </form>
            @elseif (! $final)
                <div class="info-box">Status masih draf/perhitungan. Finalisasi dilakukan oleh <strong>Ketua</strong> setelah bendahara menyimpan draf.</div>
            @endif

            @if ($anggota === [])
                <div class="table-empty"><strong>Tidak ada anggota</strong>Tidak ada anggota yang memenuhi filter atau belum ada data simpanan/partisipasi.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Anggota</th>
                                <th class="num">Simpanan</th>
                                <th class="num">Partisipasi</th>
                                <th class="num">Jasa Modal</th>
                                <th class="num">Jasa Anggota</th>
                                <th class="num">Total SHU</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($anggota as $a)
                                <tr>
                                    <td>
                                        <strong>{{ $a['nama'] }}</strong>
                                        <span class="table__sub">{{ $a['nomor_anggota'] ?? '-' }}</span>
                                    </td>
                                    <td class="num">{{ rupiah($a['total_simpanan']) }}</td>
                                    <td class="num">{{ rupiah($a['partisipasi']) }}</td>
                                    <td class="num">{{ rupiah($a['jasa_modal']) }}</td>
                                    <td class="num">{{ rupiah($a['jasa_anggota']) }}</td>
                                    <td class="num"><strong>{{ rupiah($a['total']) }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
