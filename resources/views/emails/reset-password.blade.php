<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Reset Kata Sandi</title>
</head>
<body style="margin:0;padding:0;background:#f6f1e4;font-family:Arial,Helvetica,sans-serif;color:#22302a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f1e4;padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#fffdf7;border:1px solid #e3d9c3;border-radius:14px;overflow:hidden;">
                    <tr>
                        <td style="background:#143a2b;padding:20px 26px;color:#fffdf7;">
                            <div style="font-size:18px;font-weight:bold;">{{ $namaKoperasi }}</div>
                            <div style="font-size:12px;opacity:.85;margin-top:2px;">ERP Koperasi Desa</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:26px;">
                            <h1 style="margin:0 0 12px;font-size:20px;color:#143a2b;">Reset Kata Sandi</h1>
                            <p style="margin:0 0 12px;font-size:14px;line-height:1.6;">Halo <strong>{{ $nama }}</strong>,</p>
                            <p style="margin:0 0 18px;font-size:14px;line-height:1.6;">Kami menerima permintaan untuk mereset kata sandi akun Anda di {{ $namaKoperasi }}. Tekan tombol di bawah ini untuk membuat kata sandi baru.</p>
                            <p style="margin:0 0 22px;text-align:center;">
                                <a href="{{ $urlReset }}" style="display:inline-block;background:#1f5d43;color:#fffdf7;text-decoration:none;padding:12px 24px;border-radius:10px;font-size:14px;font-weight:bold;">Buat Kata Sandi Baru</a>
                            </p>
                            <p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:#6d756c;">Tautan ini berlaku selama {{ $menitBerlaku }} menit. Bila tombol tidak dapat dibuka, salin alamat berikut ke browser Anda:</p>
                            <p style="margin:0 0 18px;font-size:12px;word-break:break-all;color:#1f5d43;">{{ $urlReset }}</p>
                            <p style="margin:0;font-size:13px;line-height:1.6;color:#6d756c;">Bila Anda tidak meminta reset kata sandi, abaikan email ini. Kata sandi Anda tidak akan berubah.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 26px;background:#f0e8d6;font-size:12px;color:#6d756c;">
                            Email otomatis dari {{ $namaKoperasi }}. Jangan balas email ini.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
