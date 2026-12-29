@php
    $lebar = 32;
    $tengah = function (string $teks, int $lebar = 32): string {
        $teks = mb_substr($teks, 0, $lebar);
        return str_pad($teks, $lebar, ' ', STR_PAD_BOTH);
    };
    $kanan = function (string $label, string $nilai, int $lebar = 32): string {
        $sisa = $lebar - mb_strlen($nilai);
        $label = mb_substr($label, 0, max(0, $sisa - 1));
        return str_pad($label, max(0, $sisa), ' ').$nilai;
    };
    $potong = fn ($teks) => mb_substr((string) $teks, 0, $lebar);
    $garis = str_repeat('-', $lebar);
@endphp
{{ $tengah(strtoupper(\App\Support\Pengaturan::get('nama_koperasi'))) }}
{{ $tengah('Unit: '.($sale->unit?->nama ?? '-')) }}
{{ $tengah('Desa '.\App\Support\Pengaturan::get('desa')) }}
{{ $garis }}
{{ $kanan('No', $sale->nomor) }}
{{ $kanan('Tanggal', $sale->tanggal->format('d/m/Y H:i')) }}
{{ $kanan('Kasir', $sale->creator?->name ?? '-') }}
{{ $kanan('Pembeli', $sale->nama_pembeli ?: 'Umum') }}
{{ $garis }}
@foreach ($sale->items as $item)
{{ $potong($item->nama_produk) }}
{{ $kanan(rtrim(rtrim(number_format((float) $item->qty, 2, ',', '.'), '0'), ',').' x '.(float) $item->harga, number_format((float) $item->subtotal, 0, ',', '.')) }}
@endforeach
{{ $garis }}
{{ $kanan('TOTAL', 'Rp '.number_format((float) $sale->total, 0, ',', '.')) }}
{{ $kanan('BAYAR', 'Rp '.number_format((float) $sale->bayar, 0, ',', '.')) }}
{{ $kanan('KEMBALI', 'Rp '.number_format((float) $sale->kembalian, 0, ',', '.')) }}
{{ $garis }}
@if ($sale->isVoid())
{{ $tengah('*** VOID / DIBATALKAN ***') }}
{{ $garis }}
@endif
{{ $tengah('Terima kasih telah berbelanja') }}
{{ $tengah('Simpan struk ini sebagai bukti') }}
