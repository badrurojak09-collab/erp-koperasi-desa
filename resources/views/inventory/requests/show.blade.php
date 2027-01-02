@extends('layouts.app')

@section('title', 'Detail Permintaan Barang')
@section('crumb', 'Inventaris Kantor / Permintaan / Detail')

@section('content')
    <div class="page-head">
        <div>
            <h1>Permintaan {{ $permintaan->nomor }}</h1>
            <p class="page-head__sub">{{ $permintaan->unit }} &middot; {{ tanggal_indo($permintaan->tanggal) }} &middot; <span class="badge badge--{{ $permintaan->statusBadge() }}">{{ $permintaan->statusLabel() }}</span></p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('inventory.requests.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Kembali</a>
            <a href="{{ route('inventory.requests.print', $permintaan) }}" target="_blank" class="btn btn--ghost"><x-icon name="printer" /> Cetak Permintaan</a>
            <a href="{{ route('inventory.requests.receipt', $permintaan) }}" target="_blank" class="btn btn--primary"><x-icon name="printer" /> Cetak Bukti Terima</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif
    @if (session('status'))
        <div class="alert alert--success" role="status"><x-icon name="check" /><div>{{ session('status') }}</div></div>
    @endif

    <div class="card">
        <div class="card__head"><h2>Data Permintaan</h2></div>
        <div class="table-wrap">
            <table class="table-info">
            <tr>
                <td class="label">Nomor Permintaan</td>
                <td class="value"><strong>{{ $permintaan->nomor }}</strong></td>
                <td class="label">Tanggal</td>
                <td class="value">{{ tanggal_indo($permintaan->tanggal) }}</td>
            </tr>
            <tr>
                <td class="label">Unit / Bagian</td>
                <td class="value">{{ $permintaan->unit }}</td>
                <td class="label">Pemohon</td>
                <td class="value">{{ $permintaan->creator?->name ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Barang</td>
                <td class="value">{{ $permintaan->item?->kode }} — {{ $permintaan->item?->nama }}</td>
                <td class="label">Jumlah</td>
                <td class="value"><strong>{{ jumlah($permintaan->jumlah) }} {{ $permintaan->item?->satuan }}</strong></td>
            </tr>
            <tr>
                <td class="label">Stok Saat Ini</td>
                <td class="value">{{ jumlah($permintaan->item?->stok ?? 0) }} {{ $permintaan->item?->satuan }}</td>
                <td class="label">Status</td>
                <td class="value"><span class="badge badge--{{ $permintaan->statusBadge() }}">{{ $permintaan->statusLabel() }}</span></td>
            </tr>
            <tr>
                <td class="label">Keperluan</td>
                <td class="value" colspan="3">{{ $permintaan->keperluan }}</td>
            </tr>
            @if ($permintaan->penyetuju)
                <tr>
                    <td class="label">{{ $permintaan->status === 'ditolak' ? 'Ditolak Oleh' : 'Disetujui Oleh' }}</td>
                    <td class="value">{{ $permintaan->penyetuju->name }}</td>
                    <td class="label">Tanggal Proses</td>
                    <td class="value">{{ $permintaan->disetujui_at ? tanggal_indo($permintaan->disetujui_at).' '.$permintaan->disetujui_at->format('H:i') : '-' }}</td>
                </tr>
            @endif
            @if ($permintaan->status === 'ditolak')
                <tr>
                    <td class="label">Alasan Penolakan</td>
                    <td class="value" colspan="3">{{ $permintaan->alasan_penolakan ?: '-' }}</td>
                </tr>
            @endif
            @if ($permintaan->status === 'diserahkan')
                <tr>
                    <td class="label">Penerima</td>
                    <td class="value">{{ $permintaan->nama_penerima ?: '-' }}</td>
                    <td class="label">Diserahkan Oleh</td>
                    <td class="value">{{ $permintaan->penyerah?->name ?? '-' }} &middot; {{ $permintaan->diserahkan_at ? tanggal_indo($permintaan->diserahkan_at).' '.$permintaan->diserahkan_at->format('H:i') : '-' }}</td>
                </tr>
            @endif
            </table>
        </div>
    </div>

    @if ($bolehSetujui && $permintaan->bolehDisetujui())
        <div class="grid grid--2" style="align-items: start; margin-top: 18px;">
            <div class="card">
                <div class="card__head"><h2>Setujui Permintaan</h2></div>
                <p class="hint" style="margin-bottom: 12px;">Setelah disetujui, bendahara dapat menyerahkan barang dan mencatat penerima.</p>
                <form method="POST" action="{{ route('inventory.requests.approve', $permintaan) }}">
                    @csrf
                    <button type="submit" class="btn btn--primary"><x-icon name="check" /> Setujui Permintaan</button>
                </form>
            </div>
            <div class="card">
                <div class="card__head"><h2>Tolak Permintaan</h2></div>
                <form method="POST" action="{{ route('inventory.requests.reject', $permintaan) }}">
                    @csrf
                    <div class="field">
                        <label for="alasan">Alasan Penolakan</label>
                        <textarea id="alasan" name="alasan" class="input @error('alasan') is-invalid @enderror" rows="3" maxlength="1000" required placeholder="Tulis alasan penolakan dengan jelas"></textarea>
                        @error('alasan') <span class="error-text">{{ $message }}</span> @enderror
                    </div>
                    <button type="submit" class="btn btn--ghost" style="margin-top: 10px;"><x-icon name="alert" /> Tolak Permintaan</button>
                </form>
            </div>
        </div>
    @endif

    @can('inventory.manage')
        @if ($permintaan->bolehDiserahkan())
            <div class="card" style="margin-top: 18px;">
                <div class="card__head">
                    <div>
                        <h2>Serahkan Barang</h2>
                        <p>Stok barang berkurang sebesar {{ jumlah($permintaan->jumlah) }} {{ $permintaan->item?->satuan }} dan penerima tercatat di riwayat.</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('inventory.requests.deliver', $permintaan) }}">
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="penerima">Nama Penerima Barang</label>
                            <input type="text" id="penerima" name="penerima" value="{{ old('penerima') }}" class="input @error('penerima') is-invalid @enderror" maxlength="150" required placeholder="Nama lengkap penerima">
                            @error('penerima') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary"><x-icon name="check" /> Serahkan Barang &amp; Kurangi Stok</button>
                    </div>
                </form>
            </div>
        @endif
    @endcan
@endsection
