@extends('layouts.app')

@section('title', 'Catat Pembayaran ' . $pinjaman->nomor_pinjaman)
@section('crumb', 'Pinjaman / ' . $pinjaman->nomor_pinjaman . ' / Bayar')

@section('content')
    <div class="page-head">
        <div>
            <h1>Catat Pembayaran Angsuran</h1>
            <p class="page-head__sub">Pinjaman {{ $pinjaman->nomor_pinjaman }} &middot; {{ $pinjaman->member?->nama }} ({{ $pinjaman->member?->nomor_anggota }}). Nomor kwitansi dibuat otomatis dengan format BYR-{{ now()->year }}-000001.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('loans.show', $pinjaman) }}" class="btn btn--ghost">
                <x-icon name="arrow-left" /> Kembali
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert">
            <x-icon name="alert" />
            <div>
                <ul style="margin: 0;">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="summary-row summary-row--4">
        <div class="summary-box">
            <div class="summary-box__label">Sisa Pokok</div>
            <div class="summary-box__value">{{ rupiah($pinjaman->sisa_pokok) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Sisa Pokok + Bunga Angsuran</div>
            <div class="summary-box__value">{{ rupiah($sisaKewajiban['pokok_bunga']) }}</div>
        </div>
        <div class="summary-box summary-box--danger">
            <div class="summary-box__label">Denda Belum Dibayar</div>
            <div class="summary-box__value">{{ rupiah($sisaKewajiban['denda']) }}</div>
        </div>
        <div class="summary-box">
            <div class="summary-box__label">Total Bisa Dibayar (Angsuran)</div>
            <div class="summary-box__value">{{ rupiah($sisaKewajiban['total']) }}</div>
        </div>
    </div>

    <div class="grid grid--2" style="align-items: start; margin-top: 18px;">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Form Pembayaran</h2>
                    <p>Pembayaran sebagian diperbolehkan. Denda dilunasi lebih dulu, lalu bunga, lalu pokok.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('loans.payment.store', $pinjaman) }}" novalidate>
                @csrf

                <div class="form-grid">
                    <div class="field">
                        <label for="jenis">Jenis Pembayaran</label>
                        <select id="jenis" name="jenis" class="select @error('jenis') is-invalid @enderror"
                                data-toggle-target="[data-angsuran-saja]" data-show-values="angsuran" required>
                            @foreach (\App\Models\LoanPayment::daftarJenis() as $kode => $label)
                                <option value="{{ $kode }}" @selected(old('jenis', 'angsuran') === $kode)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('jenis') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div class="field">
                        <label for="tanggal_bayar">Tanggal Bayar</label>
                        <input type="date" id="tanggal_bayar" name="tanggal_bayar" value="{{ old('tanggal_bayar', $tanggalDefault) }}"
                               class="input @error('tanggal_bayar') is-invalid @enderror" required>
                        <span class="hint">Denda dihitung dari selisih tanggal bayar dengan tanggal jatuh tempo.</span>
                        @error('tanggal_bayar') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div class="field field--full" data-angsuran-saja>
                        <label for="jumlah">Jumlah Bayar <span class="opsional label">(boleh sebagian)</span></label>
                        <div class="input-group">
                            <input type="number" id="jumlah" name="jumlah" value="{{ old('jumlah') }}" min="1" step="1000" inputmode="numeric"
                                   class="input @error('jumlah') is-invalid @enderror" placeholder="Contoh: 500000">
                            <span class="input-group__addon">Rupiah</span>
                        </div>
                        <span class="hint">Maksimal {{ rupiah($sisaKewajiban['total']) }} (pokok + bunga tersisa + denda). Jumlah lebih besar ditolak.</span>
                        @error('jumlah') <span class="error-text">{{ $message }}</span> @enderror
                    </div>

                    <div class="field field--full">
                        <label for="keterangan">Keterangan <span class="opsional label">(opsional)</span></label>
                        <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan') }}" maxlength="255" class="input" placeholder="Contoh: Bayar tunai di kantor koperasi">
                    </div>
                </div>

                <div class="info-box">
                    <strong>Pelunasan dipercepat (per {{ tanggal_indo(now()) }}):</strong><br>
                    Sisa pokok {{ rupiah($pelunasan['sisa_pokok']) }} + bunga berjalan {{ rupiah($pelunasan['bunga_berjalan']) }} ({{ $pelunasan['hari'] }} hari)
                    + denda {{ rupiah($pelunasan['denda']) }} = <strong>{{ rupiah($pelunasan['total']) }}</strong>.
                    <div class="hint" style="margin-top: 4px;">Pilih jenis <em>Pelunasan Dipercepat</em>; jumlah dihitung otomatis oleh sistem sesuai tanggal bayar. Sisa pinjaman langsung ditandai Lunas.</div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn--primary">
                        <x-icon name="check" /> Simpan Pembayaran
                    </button>
                    <a href="{{ route('loans.show', $pinjaman) }}" class="btn btn--ghost">Batal</a>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Jadwal Angsuran</h2>
                    <p>Angsuran paling lama dilunasi lebih dulu.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Ke</th>
                            <th>Jatuh Tempo</th>
                            <th class="num">Total</th>
                            <th class="num">Sisa</th>
                            <th class="num">Denda</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($jadwal as $baris)
                            @php $ins = $baris['model']; @endphp
                            <tr>
                                <td><strong>{{ $ins->ke }}</strong></td>
                                <td class="nowrap">{{ tanggal_indo($ins->tanggal_jatuh_tempo) }}</td>
                                <td class="num">{{ rupiah($ins->total) }}</td>
                                <td class="num">{{ rupiah($ins->sisaPokokBunga()) }}</td>
                                <td class="num">
                                    @if ($baris['denda_outstanding'] > 0)
                                        <span class="amount--minus">{{ rupiah($baris['denda_outstanding']) }}</span>
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                                <td><span class="badge badge--{{ $baris['status'] }}">{{ \App\Models\LoanInstallment::daftarStatus()[$baris['status']] ?? $baris['status'] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
