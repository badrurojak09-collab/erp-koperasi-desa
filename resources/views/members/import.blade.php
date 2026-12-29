@extends('layouts.app')

@section('title', 'Impor Anggota')
@section('crumb', 'Data Anggota / Impor')

@section('content')
    <div class="page-head">
        <div>
            <h1>Impor Data Anggota</h1>
            <p class="page-head__sub">Unggah berkas XLSX atau CSV. Nomor anggota dibuat otomatis. Baris dengan data tidak valid atau NIK ganda akan dilewati.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('members.index') }}" class="btn btn--ghost">
                <x-icon name="arrow-left" /> Kembali
            </a>
        </div>
    </div>

    @if (session('hasil_impor'))
        @php($hasil = session('hasil_impor'))
        <div class="card import-result">
            <div class="card__head">
                <div>
                    <h2>Hasil Impor</h2>
                    <p>{{ $hasil['berhasil'] }} berhasil, {{ $hasil['dilewati'] }} dilewati.</p>
                </div>
            </div>
            @if (count($hasil['galat']) > 0)
                <div class="alert alert--warning" style="margin-bottom: 0;">
                    <x-icon name="alert" />
                    <div>
                        <strong>Catatan baris yang dilewati:</strong>
                        <ul>
                            @foreach (array_slice($hasil['galat'], 0, 25) as $galat)
                                <li>{{ $galat }}</li>
                            @endforeach
                        </ul>
                        @if (count($hasil['galat']) > 25)
                            <p class="hint">Dan {{ count($hasil['galat']) - 25 }} baris lain.</p>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    @endif

    <div class="grid grid--2" style="align-items: start;">
        <div class="card">
            <div class="section-title">
                <span class="num">1</span>
                <h2>Unggah Berkas</h2>
            </div>

            <form method="POST" action="{{ route('members.import') }}" enctype="multipart/form-data" novalidate>
                @csrf
                <div class="dropzone">
                    <x-icon name="upload" />
                    <div><strong>Pilih berkas XLSX atau CSV</strong></div>
                    <p class="hint">Ukuran maksimal 2 MB. Kolom pertama harus berupa nama kolom.</p>
                    <input type="file" name="file" id="file" accept=".xlsx,.csv,.txt" required data-file-label="#nama-berkas" class="@error('file') is-invalid @enderror">
                    <div id="nama-berkas" class="hint" style="margin-top: 6px; font-weight: 600;"></div>
                    @error('file') <div class="error-text" style="margin-top: 6px;">{{ $message }}</div> @enderror
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn--primary">
                        <x-icon name="upload" /> Impor Sekarang
                    </button>
                    <a href="{{ route('members.index') }}" class="btn btn--ghost">Batal</a>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="section-title">
                <span class="num">2</span>
                <h2>Format &amp; Template</h2>
            </div>
            <p class="page-head__sub" style="margin-top: 0;">
                Gunakan nama kolom berikut (tidak peka huruf besar/kecil). Kolom <strong>NIK</strong> dan <strong>Nama</strong> wajib ada.
                Tanggal dapat ditulis <code>YYYY-MM-DD</code> atau <code>DD/MM/YYYY</code>.
            </p>
            <div class="col-chips">
                @foreach ($kolom as $k)
                    <span class="chip">{{ $k }}</span>
                @endforeach
            </div>
            <p class="hint" style="margin-top: 12px;">
                Jenis kelamin: <strong>L</strong> / <strong>P</strong> (atau Laki-laki / Perempuan).
                Status: <strong>aktif</strong>, <strong>nonaktif</strong>, atau <strong>keluar</strong> (kosong = aktif).
            </p>
            <div class="form-actions">
                <a href="{{ route('members.template', ['format' => 'xlsx']) }}" class="btn btn--ghost">
                    <x-icon name="download" /> Template XLSX
                </a>
                <a href="{{ route('members.template', ['format' => 'csv']) }}" class="btn btn--ghost">
                    <x-icon name="download" /> Template CSV
                </a>
            </div>
        </div>
    </div>
@endsection
