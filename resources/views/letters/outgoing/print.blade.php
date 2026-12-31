@extends('layouts.print')

@section('title', 'Surat Keluar ' . $surat->nomor)
@section('kembali', route('letters.outgoing.show', $surat))

@section('content')
    <div class="doc-title">
        @php $judulJenis = strtoupper($surat->jenisNama()); @endphp
        <h1>{{ str_starts_with($judulJenis, 'SURAT') ? $judulJenis : 'SURAT '.$judulJenis }}</h1>
        <div class="doc-title__no">Nomor: {{ $surat->nomor }}</div>
    </div>

    <table class="table-info">
        <tr><td class="label">Perihal</td><td class="value">{{ $surat->perihal }}</td></tr>
        <tr><td class="label">Tanggal Surat</td><td class="value">{{ tanggal_indo($surat->tanggal_surat) }}</td></tr>
        @if ($surat->lampiran_nama)
            <tr><td class="label">Lampiran</td><td class="value">{{ $surat->lampiran_nama }}</td></tr>
        @endif
    </table>

    <p style="margin: 0 0 4px;">Kepada Yth.</p>
    <p style="margin: 0 0 14px;"><strong>{{ $surat->tujuan }}</strong></p>

    <div class="surat-isi">{!! $isi !!}</div>

    @if ($surat->tembusan)
        <div class="surat-tembusan">
            <strong>Tembusan:</strong>
            {!! nl2br(e($surat->tembusan)) !!}
        </div>
    @endif

    <div class="ttd-wilayah">
        <div class="ttd-wilayah__tanggal">{{ $tempat }}, {{ tanggal_indo($surat->tanggal_surat) }}</div>
        <div class="ttd-tunggal">
            <div class="ttd__jabatan">{{ $surat->penandatangan_jabatan }}</div>
            <div class="ttd__ruang"></div>
            <div class="ttd__nama">{{ $surat->penandatangan_nama }}</div>
            @if ($surat->penandatangan_nip)
                <div class="kecil">NIP. {{ $surat->penandatangan_nip }}</div>
            @endif
        </div>
    </div>

    @if ($kaki !== '')
        <div class="kaki-surat">{{ $kaki }}</div>
    @endif
@endsection
