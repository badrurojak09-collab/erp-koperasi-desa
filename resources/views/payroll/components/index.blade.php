@extends('layouts.app')

@section('title', 'Komponen Gaji')
@section('crumb', 'Penggajian / Komponen Gaji')

@section('content')
    <div class="page-head">
        <div>
            <h1>Komponen Gaji</h1>
            <p class="page-head__sub">Kelola komponen master tunjangan tetap, tunjangan tidak tetap, dan potongan. Nominal default dapat diubah di Pengaturan Gaji.</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('payroll.employees.index') }}" class="btn btn--ghost"><x-icon name="users" /> Pegawai</a>
            @can('payroll.manage')
                <a href="{{ route('settings.payroll.index') }}" class="btn btn--ghost"><x-icon name="settings" /> Pengaturan Gaji</a>
            @endcan
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert--success" role="status"><x-icon name="check" /><div>{{ session('status') }}</div></div>
    @endif
    @if ($errors->any())
        <div class="alert alert--error" role="alert"><x-icon name="alert" /><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="grid grid--2" style="align-items: start;">
        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Daftar Komponen Gaji</h2>
                    <p>{{ angka($komponen->count()) }} komponen master terdaftar.</p>
                </div>
            </div>
            @if ($komponen->isEmpty())
                <div class="table-empty">
                    <strong>Belum ada komponen gaji</strong>
                    Tambahkan komponen tunjangan atau potongan terlebih dahulu.
                </div>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Komponen</th>
                                <th>Jenis</th>
                                <th class="num">Nominal Default</th>
                                <th class="num">Dipakai</th>
                                <th>Status</th>
                                <th style="text-align: right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($komponen as $k)
                                <tr>
                                    <td>
                                        <span class="table__name">{{ $k->nama }}</span>
                                        <span class="table__sub">{{ $k->kode }} @if ($k->keterangan) &middot; {{ $k->keterangan }} @endif</span>
                                    </td>
                                    <td><span class="badge badge--{{ $k->jenisBadge() }}">{{ $k->jenisLabel() }}</span></td>
                                    <td class="num">{{ rupiah($k->nominal_default) }}</td>
                                    <td class="num">{{ angka($k->employee_components_count) }}</td>
                                    <td><span class="badge badge--{{ $k->aktif ? 'aktif' : 'nonaktif' }}">{{ $k->aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                                    <td>
                                        <div class="table__actions">
                                            @can('payroll.manage')
                                                <a href="{{ route('payroll.components.edit', $k) }}" class="btn btn--ghost btn--sm"><x-icon name="edit" /> Ubah</a>
                                                <form method="POST" action="{{ route('payroll.components.destroy', $k) }}" data-confirm="Hapus komponen gaji {{ $k->nama }}?">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn--danger btn--sm" title="Hapus komponen"><x-icon name="trash" /></button>
                                                </form>
                                            @else
                                                <span class="text-muted">Hanya lihat</span>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card__head">
                <div>
                    <h2>Tambah Komponen Gaji</h2>
                    <p>Komponen baru dapat dipilih pada halaman gaji pegawai.</p>
                </div>
            </div>
            @can('payroll.manage')
                <form method="POST" action="{{ route('payroll.components.store') }}" novalidate>
                    @csrf
                    <div class="form-grid">
                        <div class="field field--full">
                            <label for="nama">Nama Komponen</label>
                            <input type="text" id="nama" name="nama" value="{{ old('nama') }}" class="input @error('nama') is-invalid @enderror" maxlength="100" placeholder="Contoh: Tunjangan Kesehatan" required>
                            @error('nama') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="field">
                            <label for="jenis">Jenis Komponen</label>
                            <select id="jenis" name="jenis" class="select @error('jenis') is-invalid @enderror" required>
                                @foreach (\App\Models\SalaryComponent::daftarJenis() as $kode => $label)
                                    <option value="{{ $kode }}" @selected(old('jenis') === $kode)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('jenis') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="field">
                            <label for="nominal_default">Nominal Default</label>
                            <input type="number" id="nominal_default" name="nominal_default" value="{{ old('nominal_default', 0) }}" class="input @error('nominal_default') is-invalid @enderror" min="0" step="1000">
                            @error('nominal_default') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="field">
                            <label for="kode">Kode <span class="opsional">(opsional)</span></label>
                            <input type="text" id="kode" name="kode" value="{{ old('kode') }}" class="input @error('kode') is-invalid @enderror" maxlength="50" placeholder="otomatis dari nama">
                            @error('kode') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="field">
                            <label for="urutan">Urutan Tampil</label>
                            <input type="number" id="urutan" name="urutan" value="{{ old('urutan', 10) }}" class="input @error('urutan') is-invalid @enderror" min="0" max="999">
                            @error('urutan') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="field field--full">
                            <label for="keterangan">Keterangan <span class="opsional">(opsional)</span></label>
                            <input type="text" id="keterangan" name="keterangan" value="{{ old('keterangan') }}" class="input @error('keterangan') is-invalid @enderror" maxlength="255">
                            @error('keterangan') <span class="error-text">{{ $message }}</span> @enderror
                        </div>
                        <div class="field field--full">
                            <input type="hidden" name="aktif" value="0">
                            <label class="checkbox">
                                <input type="checkbox" name="aktif" value="1" @checked(old('aktif', '1') === '1' || old('aktif') === true)> Aktif dan dapat dipilih untuk pegawai
                            </label>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary"><x-icon name="plus" /> Simpan Komponen</button>
                    </div>
                </form>
            @else
                <div class="table-empty"><strong>Akses baca saja</strong>Hanya bendahara dan super admin yang dapat mengelola komponen gaji.</div>
            @endcan
        </div>
    </div>
@endsection
