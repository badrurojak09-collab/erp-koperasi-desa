@extends('layouts.app')

@section('title', 'Pengaturan Backup Database')
@section('crumb', 'Pengaturan / Backup')

@section('content')
    <div class="page-head">
        <div>
            <h1>Backup Database</h1>
            <p class="page-head__sub">Atur backup otomatis harian atau mingguan, lalu unduh file <code>.sql</code> kapan saja. Berkas disimpan di <code>storage/app/backups</code>.</p>
        </div>
        <div class="page-head__actions">
            <form method="POST" action="{{ route('settings.backup.store') }}">
                @csrf
                <button type="submit" class="btn btn--primary"><x-icon name="download" /> Backup Sekarang</button>
            </form>
        </div>
    </div>

    @include('settings._tabs')

    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="card">
        <div class="card__head">
            <div>
                <h2>Pengaturan Backup Otomatis</h2>
                <p>Perintah <code>php artisan backup:jalankan</code> dijadwalkan setiap hari pukul 02.00 dan memeriksa pengaturan di bawah ini.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('settings.backup.update') }}" novalidate>
            @csrf
            @method('PUT')
            <div class="form-grid">
                <div class="field field--full">
                    <label class="checkbox">
                        <input type="checkbox" name="backup_aktif" value="1" @checked(old('backup_aktif', $koperasi['backup_aktif'] ?? '1') === '1')>
                        Backup otomatis aktif
                    </label>
                    <span class="hint">Bila nonaktif, scheduler melewati backup otomatis. Tombol Backup Sekarang tetap berfungsi.</span>
                </div>
                <div class="field">
                    <label for="backup_jadwal">Jadwal</label>
                    <select id="backup_jadwal" name="backup_jadwal" class="select @error('backup_jadwal') is-invalid @enderror">
                        <option value="harian" @selected(old('backup_jadwal', $koperasi['backup_jadwal'] ?? 'harian') === 'harian')>Harian (sekali sehari)</option>
                        <option value="mingguan" @selected(old('backup_jadwal', $koperasi['backup_jadwal'] ?? 'harian') === 'mingguan')>Mingguan (tiap 7 hari)</option>
                    </select>
                    @error('backup_jadwal') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="backup_jumlah_simpan">Jumlah Backup yang Disimpan</label>
                    <div class="input-group">
                        <input type="number" id="backup_jumlah_simpan" name="backup_jumlah_simpan" value="{{ old('backup_jumlah_simpan', $koperasi['backup_jumlah_simpan'] ?? 7) }}" class="input @error('backup_jumlah_simpan') is-invalid @enderror" min="1" max="30" required>
                        <span class="input-group__addon">file</span>
                    </div>
                    <span class="hint">File backup paling lama akan dihapus otomatis bila jumlahnya melebihi batas.</span>
                    @error('backup_jumlah_simpan') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><x-icon name="check" /> Simpan Pengaturan</button>
            </div>
        </form>
    </div>

    <div class="card" style="margin-top: 16px;">
        <div class="card__head">
            <div>
                <h2>Daftar Backup</h2>
                <p>{{ count($daftar) }} file &middot; total {{ $formatUkuran((int) $totalUkuran) }}.</p>
            </div>
        </div>

        @if (empty($daftar))
            <div class="table-empty">
                <strong>Belum ada file backup</strong>
                Tekan <strong>Backup Sekarang</strong> atau jalankan <code>php artisan backup:jalankan</code>.
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Nama File</th><th>Waktu Dibuat</th><th class="num">Ukuran</th><th style="text-align:right;">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($daftar as $b)
                            <tr>
                                <td><strong>{{ $b['nama'] }}</strong></td>
                                <td class="nowrap">{{ \Illuminate\Support\Carbon::createFromTimestamp($b['waktu'])->format('d-m-Y H:i:s') }}</td>
                                <td class="num">{{ $formatUkuran($b['ukuran']) }}</td>
                                <td>
                                    <div class="table__actions">
                                        <a href="{{ route('settings.backup.download', $b['nama']) }}" class="btn btn--ghost btn--sm"><x-icon name="download" /> Unduh</a>
                                        <form method="POST" action="{{ route('settings.backup.destroy', $b['nama']) }}" data-confirm="Hapus file backup {{ $b['nama'] }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn--danger btn--sm" title="Hapus backup"><x-icon name="trash" /> Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card" style="margin-top: 16px;">
        <div class="card__head"><div><h2>Catatan Cron cPanel</h2><p>Tambahkan satu cron job di cPanel agar scheduler Laravel berjalan tiap menit.</p></div></div>
        <div class="info-box">
            <code>* * * * * cd /home/USER/erp-koperasi-desa &amp;&amp; php artisan schedule:run &gt;&gt; /dev/null 2&gt;&amp;1</code>
        </div>
        <p class="hint" style="margin-top: 8px;">Ganti <code>/home/USER/erp-koperasi-desa</code> dengan folder aplikasi di server. Backup manual dapat dijalankan dengan <code>php artisan backup:jalankan --paksa</code>.</p>
    </div>
@endsection
