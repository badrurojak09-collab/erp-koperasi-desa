@php
    use App\Support\Pengaturan;

    $koperasi = Pengaturan::semua();
    $variabel = Pengaturan::variabelTampilan();
    $logo = trim((string) ($koperasi['logo_path'] ?? ''));
    $kopSurat = trim((string) ($koperasi['kop_surat_path'] ?? ''));
    $alamatLengkap = collect([
        $koperasi['alamat'] ?? '',
        ! empty($koperasi['desa']) ? 'Desa ' . $koperasi['desa'] : '',
        ! empty($koperasi['kecamatan']) ? 'Kec. ' . $koperasi['kecamatan'] : '',
        ! empty($koperasi['kabupaten']) ? 'Kab. ' . $koperasi['kabupaten'] : '',
        ! empty($koperasi['provinsi']) ? $koperasi['provinsi'] : '',
        $koperasi['kode_pos'] ?? '',
    ])->filter()->implode(', ');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Cetak') &middot; {{ $koperasi['nama_koperasi'] }}</title>
    <style>
        :root {
            @foreach ($variabel as $nama => $nilai)
                {{ $nama }}: {{ $nilai }};
            @endforeach
        }

        * { box-sizing: border-box; }

        html { -webkit-text-size-adjust: 100%; }

        body {
            margin: 0;
            background: #e9e4d8;
            color: #1c1c1c;
            font-family: var(--font-sans, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif);
            font-size: 14px;
            line-height: 1.5;
        }

        .print-toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            padding: 12px 20px;
            background: #1f2b25;
            color: #eef4ef;
            box-shadow: 0 4px 16px rgba(0, 0, 0, .18);
        }

        .print-toolbar__info { font-size: 13px; opacity: .85; }

        .print-toolbar__actions { display: flex; gap: 8px; flex-wrap: wrap; }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid rgba(255, 255, 255, .25);
            background: transparent;
            color: #fff;
            font: inherit;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            white-space: nowrap;
        }

        .btn:hover { background: rgba(255, 255, 255, .1); }

        .btn--primary {
            background: var(--accent, #1f5d43);
            border-color: var(--accent, #1f5d43);
            color: #fff;
        }

        .btn--primary:hover { background: var(--accent-dark, #143d2c); }

        .sheet {
            width: min(800px, 100%);
            margin: 22px auto 36px;
            background: #fff;
            padding: 34px 40px 38px;
            border-radius: 4px;
            box-shadow: 0 10px 34px rgba(20, 30, 25, .16);
        }

        /* Kop surat dari Pengaturan */
        .kop { padding-bottom: 12px; border-bottom: 3px double #1c1c1c; margin-bottom: 22px; }

        .kop-img { width: 100%; max-height: 150px; object-fit: contain; object-position: left center; }

        .kop-text { display: flex; align-items: center; gap: 16px; }

        .kop-logo {
            width: 74px;
            height: 74px;
            flex: 0 0 74px;
            object-fit: contain;
        }

        .kop-center { flex: 1; text-align: center; min-width: 0; }

        .kop-nama {
            font-family: var(--font-serif, Georgia, "Times New Roman", serif);
            font-size: 21px;
            font-weight: 700;
            letter-spacing: .01em;
            line-height: 1.25;
            text-transform: uppercase;
        }

        .kop-alamat, .kop-kontak, .kop-hukum {
            font-size: 12px;
            color: #333;
            margin-top: 2px;
        }

        .doc-title { text-align: center; margin-bottom: 20px; }

        .doc-title h1 {
            margin: 0;
            font-family: var(--font-serif, Georgia, "Times New Roman", serif);
            font-size: 18px;
            letter-spacing: .06em;
            text-decoration: underline;
            text-underline-offset: 4px;
        }

        .doc-title__no { margin-top: 4px; font-size: 13px; color: #444; }

        .doc-body { position: relative; }

        .stamp {
            position: absolute;
            top: 120px;
            right: 10px;
            transform: rotate(-14deg);
            border: 3px solid #b42318;
            color: #b42318;
            font-family: var(--font-serif, Georgia, serif);
            font-size: 22px;
            font-weight: 700;
            letter-spacing: .08em;
            padding: 6px 16px;
            border-radius: 6px;
            opacity: .78;
            pointer-events: none;
        }

        .table-info { width: 100%; border-collapse: collapse; margin-bottom: 16px; }

        .table-info td { padding: 7px 0; vertical-align: top; border-bottom: 1px solid #e4e4e4; }

        .table-info td.label { width: 34%; color: #555; padding-right: 14px; }

        .table-info td.value { font-weight: 500; }

        .table-info tr.total td { border-bottom: 2px solid #1c1c1c; }

        .table-info tr.total td.value {
            font-family: var(--font-serif, Georgia, serif);
            font-size: 21px;
            font-weight: 700;
        }

        .terbilang { font-style: italic; color: #333; }

        .table { width: 100%; border-collapse: collapse; margin-bottom: 14px; font-size: 12.5px; }

        .table th, .table td { padding: 5px 6px; vertical-align: top; text-align: left; border-bottom: 1px solid #e4e4e4; }

        .table thead th { border-bottom: 2px solid #1c1c1c; font-size: 11.5px; text-transform: uppercase; letter-spacing: .02em; }

        .table tfoot th { border-top: 2px solid #1c1c1c; border-bottom: 0; }

        .table .num { text-align: right; white-space: nowrap; }

        .table .nowrap { white-space: nowrap; }

        .table .table__sub, .kecil { display: block; font-size: 11px; color: #555; }

        .laporan-head { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 10px; font-size: 13px; }

        .hint { font-size: 12px; color: #555; }

        .sub-judul { font-family: var(--font-serif, Georgia, serif); font-size: 14px; margin: 16px 0 8px; }

        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; border: 1px solid #1f5d43; color: #1f5d43; }

        .badge--dibatalkan { border-color: #b42318; color: #b42318; }

        .grid--2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; align-items: start; }

        .table-wrap { width: 100%; }

        .saldo-box {
            border: 1px solid #cfcfcf;
            background: #f7f6f2;
            border-radius: 8px;
            padding: 12px 16px;
            margin: 4px 0 18px;
            display: flex;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            font-size: 13.5px;
        }

        .saldo-box strong { font-size: 15px; }

        .catatan {
            border-left: 3px solid #b42318;
            background: #fdf1ef;
            padding: 10px 14px;
            border-radius: 0 8px 8px 0;
            font-size: 13px;
            margin-bottom: 16px;
        }

        .catatan--info {
            border-left-color: var(--accent, #1f5d43);
            background: #f1f6f3;
        }

        .ttd-wilayah { margin-top: 26px; }

        .ttd-wilayah__tanggal { text-align: right; margin-bottom: 8px; }

        .ttd-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            text-align: center;
        }

        .ttd-grid--3 { grid-template-columns: repeat(3, 1fr); gap: 18px; }

        .ttd__jabatan { font-weight: 600; font-size: 13.5px; }

        .ttd__ruang { height: 70px; }

        .ttd__nama {
            display: inline-block;
            min-width: 180px;
            padding-top: 4px;
            border-top: 1px solid #1c1c1c;
            font-weight: 600;
        }

        .doc-foot {
            margin-top: 26px;
            padding-top: 10px;
            border-top: 1px solid #e4e4e4;
            font-size: 11px;
            color: #777;
            text-align: center;
        }

        @page { size: A4; margin: 14mm; }

        @media (max-width: 640px) {
            .sheet { padding: 22px 18px 26px; margin: 12px auto 24px; }
            .kop-text { flex-direction: column; text-align: center; }
            .ttd-grid, .ttd-grid--3 { grid-template-columns: 1fr; gap: 18px; }
            .stamp { top: 160px; }
        }

        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .sheet {
                width: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
                border-radius: 0;
            }
            .saldo-box, .catatan { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="print-toolbar no-print">
        <div class="print-toolbar__info">{{ $koperasi['nama_koperasi'] }} &middot; Cetak bukti transaksi</div>
        <div class="print-toolbar__actions">
            <a href="@yield('kembali', route('savings.index'))" class="btn">&larr; Kembali</a>
            <button type="button" class="btn btn--primary" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="sheet">
        <header class="kop">
            @if ($kopSurat !== '')
                <img src="{{ asset($kopSurat) }}" alt="Kop surat {{ $koperasi['nama_koperasi'] }}" class="kop-img">
            @else
                <div class="kop-text">
                    @if ($logo !== '')
                        <img src="{{ asset($logo) }}" alt="Logo {{ $koperasi['nama_koperasi'] }}" class="kop-logo">
                    @endif
                    <div class="kop-center">
                        <div class="kop-nama">{{ $koperasi['nama_koperasi'] }}</div>
                        @if ($alamatLengkap !== '')
                            <div class="kop-alamat">{{ $alamatLengkap }}</div>
                        @endif
                        <div class="kop-kontak">
                            @if (! empty($koperasi['telepon'])) Telp. {{ $koperasi['telepon'] }} @endif
                            @if (! empty($koperasi['telepon']) && ! empty($koperasi['email'])) &middot; @endif
                            @if (! empty($koperasi['email'])) Email: {{ $koperasi['email'] }} @endif
                        </div>
                        @if (! empty($koperasi['badan_hukum_nomor']))
                            <div class="kop-hukum">
                                Badan Hukum: {{ $koperasi['badan_hukum_nama'] ?? '' }}@if (! empty($koperasi['badan_hukum_nama'])) No. @endif{{ $koperasi['badan_hukum_nomor'] }}
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </header>

        <main class="doc-body">
            @yield('content')
        </main>

        <div class="doc-foot">
            Dicetak dari sistem ERP Koperasi Desa pada {{ tanggal_indo(now()) }} pukul {{ now()->format('H:i') }}.
        </div>
    </div>
</body>
</html>
