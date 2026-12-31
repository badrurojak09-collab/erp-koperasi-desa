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
            font-size: 13.5px;
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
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
            padding: 11px 20px;
            background: #1f2b25;
            color: #eef4ef;
            box-shadow: 0 4px 16px rgba(0, 0, 0, .18);
        }

        .print-toolbar__info { font-size: 12.5px; opacity: .88; line-height: 1.4; }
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
            width: min(820px, 100%);
            margin: 22px auto 36px;
            background: #fff;
            padding: 34px 38px 34px;
            border-radius: 4px;
            box-shadow: 0 10px 34px rgba(20, 30, 25, .16);
        }

        /* Kop surat dari Pengaturan */
        .kop { padding-bottom: 12px; border-bottom: 3px double #1c1c1c; margin-bottom: 20px; }

        .kop-img { width: 100%; max-height: 150px; object-fit: contain; object-position: left center; }

        .kop-text { display: flex; align-items: center; gap: 16px; }

        .kop-logo {
            width: 68px;
            height: 68px;
            flex: 0 0 68px;
            object-fit: contain;
        }

        .kop-center { flex: 1; text-align: center; min-width: 0; }

        .kop-nama {
            font-family: var(--font-serif, Georgia, "Times New Roman", serif);
            font-size: 20px;
            font-weight: 700;
            letter-spacing: .015em;
            line-height: 1.25;
            text-transform: uppercase;
        }

        .kop-alamat, .kop-kontak, .kop-hukum {
            font-size: 11.5px;
            color: #333;
            margin-top: 2px;
            line-height: 1.4;
        }

        .doc-title { text-align: center; margin-bottom: 18px; }

        .doc-title h1 {
            margin: 0;
            font-family: var(--font-serif, Georgia, "Times New Roman", serif);
            font-size: 17px;
            letter-spacing: .05em;
            line-height: 1.35;
            text-decoration: underline;
            text-underline-offset: 4px;
        }

        .doc-title__no { margin-top: 4px; font-size: 12.5px; color: #444; }

        .surat-isi {
            margin: 4px 0 16px;
            line-height: 1.65;
            overflow-wrap: anywhere;
        }

        .surat-isi p { margin: 0 0 9px; }
        .surat-isi ul, .surat-isi ol { margin: 0 0 9px; padding-left: 22px; }

        .surat-tembusan {
            margin-top: 12px;
            font-size: 11.5px;
            color: #333;
            line-height: 1.5;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .ttd-tunggal {
            width: min(300px, 100%);
            margin-left: auto;
            text-align: center;
        }

        .ttd-tunggal .ttd__jabatan {
            min-height: 0;
            display: block;
        }

        .kaki-surat {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px dashed #bdbdbd;
            font-size: 10.5px;
            color: #555;
            text-align: center;
            line-height: 1.45;
            page-break-inside: avoid;
            break-inside: avoid;
        }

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

        .table-info td { padding: 6px 0; vertical-align: top; border-bottom: 1px solid #e4e4e4; overflow-wrap: anywhere; }

        .table-info td.label { width: 32%; color: #555; padding-right: 14px; }

        .table-info td.value { font-weight: 500; }

        .table-info tr.total td { border-bottom: 2px solid #1c1c1c; }

        .table-info tr.total td.value {
            font-family: var(--font-serif, Georgia, serif);
            font-size: 21px;
            font-weight: 700;
        }

        .terbilang { font-style: italic; color: #333; margin: 6px 0 14px; }

        .table-wrap { width: 100%; overflow: visible; }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 12px;
            table-layout: auto;
        }

        .table th, .table td {
            padding: 6px 7px;
            vertical-align: top;
            text-align: left;
            border-bottom: 1px solid #e4e4e4;
            overflow-wrap: anywhere;
        }

        .table thead th {
            border-top: 1.5px solid #1c1c1c;
            border-bottom: 1.5px solid #1c1c1c;
            background: #f6f3ea;
            font-size: 10.5px;
            text-transform: uppercase;
            letter-spacing: .035em;
            color: #2b2b2b;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .table tbody tr:nth-child(even) td {
            background: #fbf9f4;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .table tfoot th, .table tfoot td {
            border-top: 2px solid #1c1c1c;
            border-bottom: 0;
            font-weight: 700;
            background: transparent;
        }

        .table .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .table .nowrap { white-space: nowrap; }
        .table .table__sub, .kecil { display: block; font-size: 10.5px; color: #555; line-height: 1.35; }

        .laporan-head { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 10px; font-size: 12.5px; }

        .hint { font-size: 11.5px; color: #555; line-height: 1.45; }

        .sub-judul { font-family: var(--font-serif, Georgia, serif); font-size: 13.5px; margin: 16px 0 8px; }

        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 600;
            border: 1px solid #1f5d43;
            color: #1f5d43;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .badge--dibatalkan { border-color: #b42318; color: #b42318; }

        .grid--2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; align-items: start; }

        .saldo-box {
            border: 1px solid #cfcfcf;
            background: #f7f6f2;
            border-radius: 8px;
            padding: 11px 15px;
            margin: 4px 0 16px;
            display: flex;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            font-size: 13px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .saldo-box strong { font-size: 15px; }

        .catatan {
            border-left: 3px solid #b42318;
            background: #fdf1ef;
            padding: 10px 14px;
            border-radius: 0 8px 8px 0;
            font-size: 12.5px;
            margin-bottom: 15px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .catatan--info {
            border-left-color: var(--accent, #1f5d43);
            background: #f1f6f3;
        }

        .ttd-wilayah {
            margin-top: 26px;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .ttd-wilayah__tanggal { text-align: right; margin-bottom: 8px; font-size: 12.5px; }

        .ttd-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px 28px;
            align-items: start;
            text-align: center;
        }

        .ttd-grid--3 { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }

        .ttd-grid > div { min-width: 0; }

        .ttd__jabatan {
            font-weight: 600;
            font-size: 12.5px;
            line-height: 1.35;
            min-height: 2.7em;
            display: flex;
            align-items: flex-end;
            justify-content: center;
        }

        .ttd__ruang { height: 62px; }

        .ttd__nama {
            display: inline-block;
            min-width: 168px;
            max-width: 100%;
            padding: 4px 8px 0;
            border-top: 1px solid #1c1c1c;
            font-weight: 600;
            font-size: 12px;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .doc-foot {
            margin-top: 24px;
            padding-top: 9px;
            border-top: 1px solid #e4e4e4;
            font-size: 10.5px;
            color: #666;
            text-align: center;
            line-height: 1.45;
        }

        @page {
            size: A4;
            margin: 15mm 13mm 17mm;
            @bottom-right {
                content: "Halaman " counter(page) " dari " counter(pages);
                font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
                font-size: 9px;
                color: #666;
            }
        }

        @media (max-width: 640px) {
            .sheet { padding: 22px 16px 26px; margin: 12px auto 24px; }
            .kop-text { flex-direction: column; text-align: center; gap: 8px; }
            .ttd-grid, .ttd-grid--3 { grid-template-columns: 1fr; gap: 16px; }
            .stamp { top: 160px; }
            .table { font-size: 11px; }
            .table th, .table td { padding: 5px; }
            .grid--2 { grid-template-columns: 1fr; }
        }

        @media print {
            body { background: #fff; font-size: 12.5px; }
            .no-print { display: none !important; }
            .sheet {
                width: auto;
                max-width: none;
                margin: 0;
                padding: 0;
                box-shadow: none;
                border-radius: 0;
            }
            a { color: inherit; text-decoration: none; }
            .table { page-break-inside: auto; break-inside: auto; }
            .table tr, .table-info tr { page-break-inside: avoid; break-inside: avoid; }
            .table thead { display: table-header-group; }
            .table tfoot { display: table-footer-group; }
            .doc-title, .laporan-head, .catatan, .saldo-box, .ttd-wilayah, .ttd-grid > div {
                page-break-inside: avoid;
                break-inside: avoid;
            }
            .saldo-box, .catatan, .table thead th, .table tbody tr:nth-child(even) td, .badge, .table-info {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <div class="print-toolbar no-print">
        <div class="print-toolbar__info">{{ $koperasi['nama_koperasi'] }} &middot; Cetak dokumen (ukuran A4)</div>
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
            Dicetak dari sistem koperasi pada {{ tanggal_indo(now()) }} pukul {{ now()->format('H:i') }}.
        </div>
    </div>
</body>
</html>
