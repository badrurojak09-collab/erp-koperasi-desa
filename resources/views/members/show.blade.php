@extends('layouts.app')

@section('title', 'Detail Anggota')
@section('crumb', 'Data Anggota / ' . $anggota->nomor_anggota)

@section('content')
    <div class="page-head">
        <div>
            <h1>Detail Anggota</h1>
            <p class="page-head__sub">{{ $anggota->nomor_anggota }} &middot; {{ $anggota->nama }}</p>
        </div>
        <div class="page-head__actions">
            <a href="{{ route('members.index') }}" class="btn btn--ghost">
                <x-icon name="arrow-left" /> Kembali
            </a>
            @can('savings.view')
                <a href="{{ route('savings.member', $anggota) }}" class="btn btn--ghost">
                    <x-icon name="savings" /> Buku Simpanan
                </a>
            @endcan
            @can('loans.view')
                <a href="{{ route('loans.index', ['anggota' => $anggota->nomor_anggota]) }}" class="btn btn--ghost">
                    <x-icon name="loans" /> Pinjaman Anggota
                </a>
            @endcan
            @can('savings.manage')
                <a href="{{ route('savings.create', ['member_id' => $anggota->id]) }}" class="btn btn--ghost">
                    <x-icon name="plus" /> Catat Simpanan
                </a>
            @endcan
            @can('members.update')
                <a href="{{ route('members.edit', $anggota) }}" class="btn btn--primary">
                    <x-icon name="edit" /> Ubah Data
                </a>
            @endcan
            @can('members.delete')
                <form method="POST" action="{{ route('members.destroy', $anggota) }}" data-confirm="Hapus anggota {{ $anggota->nama }} ({{ $anggota->nomor_anggota }})? Tindakan ini tidak dapat dibatalkan.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn--danger">
                        <x-icon name="trash" /> Hapus
                    </button>
                </form>
            @endcan
        </div>
    </div>

    <div class="card">
        <div class="profile-grid">
            <div>
                <div class="profile-photo">
                    @if ($anggota->foto_path)
                        <img src="{{ asset($anggota->foto_path) }}" alt="Foto {{ $anggota->nama }}" style="width: 100%; aspect-ratio: 3 / 4; object-fit: cover;">
                    @else
                        <div class="avatar avatar--xl">{{ $anggota->inisial() }}</div>
                    @endif
                </div>
                <div class="profile-name">
                    <h2>{{ $anggota->nama }}</h2>
                    <p>{{ $anggota->nomor_anggota }}</p>
                    <div style="margin-top: 8px;">
                        <span class="badge badge--{{ $anggota->status }}">{{ $anggota->statusLabel() }}</span>
                    </div>
                </div>
            </div>

            <div>
                <div class="summary-row">
                    <div class="summary-box">
                        <div class="summary-box__label">Total Simpanan</div>
                        <div class="summary-box__value">{{ rupiah($totalSimpanan) }}</div>
                    </div>
                    <div class="summary-box">
                        <div class="summary-box__label">Sisa Pinjaman</div>
                        <div class="summary-box__value">{{ rupiah($sisaPinjaman) }}</div>
                    </div>
                    <div class="summary-box">
                        <div class="summary-box__label">Tanggal Masuk</div>
                        <div class="summary-box__value" style="font-size: 16px;">{{ tanggal_indo($anggota->tanggal_masuk) }}</div>
                    </div>
                </div>

                <div class="section-title">
                    <h2>Data Pribadi</h2>
                </div>
                <dl class="dl">
                    <div>
                        <dt>NIK</dt>
                        <dd>{{ $anggota->nik }}</dd>
                    </div>
                    <div>
                        <dt>Jenis Kelamin</dt>
                        <dd>{{ $anggota->jenisKelaminLabel() }}</dd>
                    </div>
                    <div>
                        <dt>Tempat, Tanggal Lahir</dt>
                        <dd>
                            {{ $anggota->tempat_lahir ?: '-' }}
                            @if ($anggota->tanggal_lahir)
                                , {{ tanggal_indo($anggota->tanggal_lahir) }}
                                @if ($anggota->usia() !== null)
                                    <span class="hint">({{ $anggota->usia() }} tahun)</span>
                                @endif
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt>Pekerjaan</dt>
                        <dd>{{ $anggota->pekerjaan ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt>Nomor HP</dt>
                        <dd>{{ $anggota->no_hp ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt>Alamat</dt>
                        <dd>
                            {{ $anggota->alamat ?: '-' }}
                            @if ($anggota->rt || $anggota->rw)
                                <br><span class="hint">RT {{ $anggota->rt ?: '-' }} / RW {{ $anggota->rw ?: '-' }}</span>
                            @endif
                            @if ($anggota->desa || $anggota->kecamatan)
                                <br><span class="hint">{{ collect([$anggota->desa, $anggota->kecamatan])->filter()->implode(', ') }}</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt>Catatan</dt>
                        <dd>{{ $anggota->catatan ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt>Terdaftar Oleh</dt>
                        <dd>
                            {{ $anggota->creator?->name ?? 'Sistem' }}
                            <br><span class="hint">{{ tanggal_indo($anggota->created_at) }}</span>
                        </dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card__head">
            <div>
                <h2>Riwayat Pinjaman</h2>
                <p>Data pinjaman anggota. Klik nomor pinjaman untuk membuka detail, jadwal angsuran, dan pembayaran.</p>
            </div>
        </div>

        @if ($pinjaman->isEmpty())
            <div class="table-empty">
                <strong>Belum ada pinjaman</strong>
                Anggota ini belum memiliki catatan pinjaman.
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nomor Pinjaman</th>
                            <th>Tanggal Akad</th>
                            <th class="num">Pokok</th>
                            <th class="num">Sisa Pokok</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pinjaman as $p)
                            <tr>
                                <td>
                                    @can('loans.view')
                                        <a href="{{ route('loans.show', $p) }}"><strong>{{ $p->nomor_pinjaman }}</strong></a>
                                    @else
                                        <strong>{{ $p->nomor_pinjaman }}</strong>
                                    @endcan
                                </td>
                                <td>{{ tanggal_indo($p->tanggal_akad) }}</td>
                                <td class="num">{{ rupiah($p->pokok) }}</td>
                                <td class="num">{{ rupiah($p->sisa_pokok) }}</td>
                                <td><span class="badge badge--{{ $p->status }}">{{ \App\Models\Loan::daftarStatus()[$p->status] ?? $p->status }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
