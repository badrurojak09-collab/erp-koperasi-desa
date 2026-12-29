@extends('layouts.app')

@section('title', 'Setoran Kas Unit Usaha')
@section('crumb', 'Unit Usaha / Setoran Kas')

@section('content')
    <div class="page-head">
        <div>
            <h1>Setoran Kas Unit Usaha</h1>
            <p class="page-head__sub">Setoran hasil unit usaha ke bank koperasi. Total setoran: <strong>{{ rupiah($total) }}</strong>. Jurnal otomatis: Bank (debit), Kas (kredit).</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('business.index') }}" class="btn btn--ghost"><x-icon name="arrow-left" /> Unit Usaha</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="grid grid--2" style="align-items: start;">
        <div class="card">
            <div class="card__head"><div><h2>Catat Setoran</h2><p>Setor kas unit usaha ke rekening bank koperasi.</p></div></div>
            @can('business.manage')
                <form method="POST" action="{{ route('business.deposits.store') }}" novalidate>
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="business_unit_id">Unit Usaha</label>
                            <select id="business_unit_id" name="business_unit_id" class="select" required>
                                @foreach ($unit as $u)
                                    <option value="{{ $u->id }}" @selected((int) old('business_unit_id') === $u->id)>{{ $u->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="tanggal">Tanggal</label>
                            <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="input" required>
                        </div>
                        <div class="field">
                            <label for="jumlah">Jumlah Setoran</label>
                            <input type="number" id="jumlah" name="jumlah" value="{{ old('jumlah') }}" min="1" step="100" class="input" required>
                        </div>
                        <div class="field">
                            <label for="keterangan">Keterangan</label>
                            <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan') }}" class="input" maxlength="255" placeholder="Setoran harian unit usaha">
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Setoran</button>
                    </div>
                </form>
            @endcan
        </div>

        <div class="card">
            <div class="card__head"><div><h2>Riwayat Setoran</h2><p>{{ $setoran->total() }} setoran.</p></div></div>
            @if ($setoran->isEmpty())
                <div class="table-empty"><strong>Belum ada setoran</strong>Setoran unit usaha tampil di sini.</div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Nomor</th><th>Tanggal</th><th>Unit</th><th class="num">Jumlah</th><th>Keterangan</th></tr></thead>
                        <tbody>
                            @foreach ($setoran as $s)
                                <tr>
                                    <td><strong>{{ $s->nomor }}</strong></td>
                                    <td class="nowrap">{{ tanggal_indo($s->tanggal) }}</td>
                                    <td>{{ $s->unit?->nama ?? '-' }}</td>
                                    <td class="num">{{ rupiah($s->jumlah) }}</td>
                                    <td>{{ $s->keterangan ?: '-' }}<span class="table__sub">{{ $s->creator?->name }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $setoran->links('partials.pagination') }}
            @endif
        </div>
    </div>
@endsection
