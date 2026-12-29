<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 &middot; Akses Ditolak</title>
    <style>
        :root { --bg: #f6f1e4; --surface: #fffdf7; --ink: #22302a; --muted: #6d756c; --line: #e3d9c3; --accent: #1f5d43; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: var(--bg); color: var(--ink); font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; text-align: center; }
        .card { max-width: 460px; background: var(--surface); border: 1px solid var(--line); border-radius: 20px; padding: 36px 30px; box-shadow: 0 18px 40px -22px rgba(20, 45, 34, .35); }
        h1 { margin: 0; font-family: Georgia, "Times New Roman", serif; font-size: 62px; line-height: 1; color: var(--accent); }
        h2 { margin: 12px 0 6px; font-family: Georgia, "Times New Roman", serif; font-size: 21px; }
        p { margin: 0 0 20px; color: var(--muted); font-size: 14px; line-height: 1.55; }
        a { display: inline-block; padding: 10px 18px; border-radius: 10px; background: var(--accent); color: #fff; text-decoration: none; font-weight: 600; font-size: 14px; }
    </style>
</head>
<body>
    <div class="card">
        <h1>403</h1>
        <h2>Akses Ditolak</h2>
        <p>{{ $exception->getMessage() && $exception->getMessage() !== 'This action is unauthorized.' ? $exception->getMessage() : 'Anda tidak memiliki hak akses untuk membuka halaman ini.' }}</p>
        <a href="{{ url('/dasbor') }}">Kembali ke Dasbor</a>
    </div>
</body>
</html>
