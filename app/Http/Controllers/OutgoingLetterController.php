<?php

namespace App\Http\Controllers;

use App\Models\LetterTemplate;
use App\Models\LetterType;
use App\Models\OutgoingLetter;
use App\Models\User;
use App\Services\PersuratanNumberGenerator;
use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use App\Support\TeksSurat;
use App\Support\UploadBerkas;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OutgoingLetterController extends Controller
{
    public function __construct(protected PersuratanNumberGenerator $nomor) {}

    public function index(Request $request): View
    {
        $filter = [
            'q' => trim((string) $request->query('q', '')),
            'tahun' => (int) $request->query('tahun', 0),
            'jenis' => (string) $request->query('jenis', ''),
            'status' => (string) $request->query('status', ''),
        ];

        $query = $this->queryFilter($filter);
        $tanpaStatus = clone $query;

        $daftar = $query->with(['jenisSurat', 'penandatangan'])
            ->orderByDesc('tanggal_surat')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $ringkasan = ['total' => (clone $tanpaStatus)->count()];
        foreach (OutgoingLetter::daftarStatus() as $kode => $label) {
            $ringkasan[$kode] = (clone $tanpaStatus)->where('status', $kode)->count();
        }

        return view('letters.outgoing.index', [
            'daftar' => $daftar,
            'filter' => $filter,
            'ringkasan' => $ringkasan,
            'tahunOptions' => $this->tahunOptions(),
            'jenisOptions' => LetterType::orderBy('nama')->get(),
            'statusOptions' => OutgoingLetter::daftarStatus(),
        ]);
    }

    public function create(Request $request): View
    {
        LetterType::pastikanDefault();
        LetterTemplate::pastikanDefault();

        $templates = LetterTemplate::where('aktif', true)->orderBy('nama')->get();
        $jenis = LetterType::where('aktif', true)->orderBy('nama')->get();
        $pengguna = User::aktif()->orderBy('name')->get();

        $defaultPenandatangan = $this->penandatanganDefault($pengguna);
        $tanggal = now()->toDateString();

        $templateDipilih = $request->query('template')
            ? $templates->firstWhere('kode', (string) $request->query('template'))
            : null;

        $placeholder = $this->placeholder($tanggal, '');
        $prefillIsi = $templateDipilih
            ? TeksSurat::gantiPlaceholder((string) $templateDipilih->isi, $placeholder)
            : '';

        $surat = new OutgoingLetter([
            'jenis' => old('jenis', $templateDipilih?->jenis_kode ?: ($jenis->first()?->kode ?? 'undangan')),
            'tanggal_surat' => old('tanggal_surat', $tanggal),
            'perihal' => old('perihal', $templateDipilih?->perihal ?? ''),
            'tujuan_tipe' => old('tujuan_tipe', 'anggota'),
            'tujuan' => old('tujuan', ''),
            'isi' => old('isi', $prefillIsi),
            'tembusan' => old('tembusan', ''),
            'penandatangan_id' => old('penandatangan_id', $defaultPenandatangan?->id),
            'penandatangan_nama' => old('penandatangan_nama', $defaultPenandatangan?->name ?? (string) Pengaturan::get('ketua_nama', '')),
            'penandatangan_jabatan' => old('penandatangan_jabatan', (string) Pengaturan::get('surat_penandatangan_jabatan', 'Ketua Koperasi')),
            'penandatangan_nip' => old('penandatangan_nip', (string) Pengaturan::get('surat_penandatangan_nip', '')),
        ]);

        return view('letters.outgoing.form', [
            'mode' => 'tambah',
            'surat' => $surat,
            'jenisOptions' => $jenis,
            'templateOptions' => $templates,
            'pengguna' => $pengguna,
            'templateDipilih' => $templateDipilih?->kode,
            'templatesJson' => $this->templatesJson($templates, $tanggal),
            'bisaTandaTangan' => $request->user()->hasPermission('letters.sign'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        LetterType::pastikanDefault();
        $data = $this->validasi($request);

        $isi = TeksSurat::bersihkan($data['isi']);
        if (TeksSurat::kosong($isi)) {
            throw ValidationException::withMessages(['isi' => 'Isi surat wajib diisi.']);
        }
        $data['isi'] = $isi;

        $data = $this->rapikanPenandatangan($data, $request);

        $bisaTandaTangan = $request->user()->hasPermission('letters.sign');
        $status = $bisaTandaTangan && ! empty($data['status']) ? $data['status'] : 'draf';
        if (! array_key_exists($status, OutgoingLetter::daftarStatus())) {
            $status = 'draf';
        }
        $data['status'] = $status;
        $data['tanggal_kirim'] = null;
        $data['ditandatangani_at'] = null;
        $data['ditandatangani_oleh'] = null;
        if ($status === 'ditandatangani') {
            $data['ditandatangani_at'] = now();
            $data['ditandatangani_oleh'] = $request->user()->id;
        }
        if ($status === 'terkirim') {
            $data['tanggal_kirim'] = ($data['tanggal_kirim'] ?? null) ?: now()->toDateString();
            $data['ditandatangani_at'] = now();
            $data['ditandatangani_oleh'] = $request->user()->id;
        }
        if ($status !== 'terkirim') {
            $data['tanggal_kirim'] = null;
        }

        if ($request->hasFile('lampiran')) {
            $berkas = UploadBerkas::simpan($request->file('lampiran'), 'persuratan');
            $data['lampiran_path'] = $berkas['path'];
            $data['lampiran_nama'] = $berkas['nama'];
        } else {
            unset($data['lampiran_path'], $data['lampiran_nama']);
        }
        unset($data['lampiran'], $data['hapus_lampiran']);
        $data['created_by'] = $request->user()->id;

        $jenis = LetterType::where('kode', $data['jenis'])->firstOrFail();

        $surat = DB::transaction(function () use ($data, $jenis) {
            $nomor = $this->nomor->suratKeluar($jenis, $data['tanggal_surat']);

            return OutgoingLetter::create(array_merge($data, $nomor));
        });

        ActivityLogger::catat('tambah_surat_keluar', 'Membuat surat keluar '.$surat->nomor.' - '.$surat->perihal, $surat);

        return redirect()->route('letters.outgoing.show', $surat)->with('status', 'Surat keluar '.$surat->nomor.' berhasil dibuat sebagai '.strtolower($surat->statusLabel()).'.');
    }

    public function show(OutgoingLetter $surat): View
    {
        $surat->load(['jenisSurat', 'penandatangan', 'penandatanganUser', 'creator']);

        return view('letters.outgoing.show', ['surat' => $surat]);
    }

    public function edit(OutgoingLetter $surat, Request $request): View
    {
        LetterType::pastikanDefault();
        LetterTemplate::pastikanDefault();
        $surat->load(['jenisSurat', 'penandatangan']);

        $templates = LetterTemplate::where('aktif', true)->orderBy('nama')->get();
        $jenis = LetterType::where('aktif', true)->orderBy('nama')->get();
        if ($surat->jenis && ! $jenis->contains('kode', $surat->jenis)) {
            $jenis->push($surat->jenisSurat);
        }
        $pengguna = User::aktif()->orderBy('name')->get();
        if ($surat->penandatangan_id && ! $pengguna->contains('id', $surat->penandatangan_id)) {
            $pengguna->push($surat->penandatangan);
        }

        $surat->fill([
            'jenis' => old('jenis', $surat->jenis),
            'tanggal_surat' => old('tanggal_surat', $surat->tanggal_surat?->toDateString()),
            'perihal' => old('perihal', $surat->perihal),
            'tujuan_tipe' => old('tujuan_tipe', $surat->tujuan_tipe),
            'tujuan' => old('tujuan', $surat->tujuan),
            'isi' => old('isi', $surat->isi),
            'tembusan' => old('tembusan', $surat->tembusan),
            'penandatangan_id' => old('penandatangan_id', $surat->penandatangan_id),
            'penandatangan_nama' => old('penandatangan_nama', $surat->penandatangan_nama),
            'penandatangan_jabatan' => old('penandatangan_jabatan', $surat->penandatangan_jabatan),
            'penandatangan_nip' => old('penandatangan_nip', $surat->penandatangan_nip),
            'status' => old('status', $surat->status),
            'tanggal_kirim' => old('tanggal_kirim', $surat->tanggal_kirim?->toDateString()),
        ]);

        return view('letters.outgoing.form', [
            'mode' => 'ubah',
            'surat' => $surat,
            'jenisOptions' => $jenis,
            'templateOptions' => $templates,
            'pengguna' => $pengguna,
            'templateDipilih' => null,
            'templatesJson' => $this->templatesJson($templates, $surat->tanggal_surat?->toDateString() ?? now()->toDateString()),
            'bisaTandaTangan' => $request->user()->hasPermission('letters.sign'),
        ]);
    }

    public function update(Request $request, OutgoingLetter $surat): RedirectResponse
    {
        LetterType::pastikanDefault();
        $data = $this->validasi($request);

        $isi = TeksSurat::bersihkan($data['isi']);
        if (TeksSurat::kosong($isi)) {
            throw ValidationException::withMessages(['isi' => 'Isi surat wajib diisi.']);
        }
        $data['isi'] = $isi;
        $data = $this->rapikanPenandatangan($data, $request);

        $bisaTandaTangan = $request->user()->hasPermission('letters.sign');
        if ($bisaTandaTangan) {
            $status = $data['status'] ?? $surat->status;
            if (! array_key_exists($status, OutgoingLetter::daftarStatus())) {
                $status = $surat->status;
            }
            $data['status'] = $status;
            if ($status === 'ditandatangani') {
                if (! $surat->ditandatangani_at) {
                    $data['ditandatangani_at'] = now();
                    $data['ditandatangani_oleh'] = $request->user()->id;
                }
                $data['tanggal_kirim'] = $surat->tanggal_kirim?->toDateString();
            } elseif ($status === 'terkirim') {
                $data['tanggal_kirim'] = ! empty($data['tanggal_kirim'] ?? null) ? $data['tanggal_kirim'] : ($surat->tanggal_kirim?->toDateString() ?? now()->toDateString());
                $data['ditandatangani_at'] = $surat->ditandatangani_at ?? now();
                $data['ditandatangani_oleh'] = $surat->ditandatangani_oleh ?? $request->user()->id;
            } elseif ($status === 'diarsipkan') {
                $data['tanggal_kirim'] = $surat->tanggal_kirim?->toDateString();
            } else {
                $data['tanggal_kirim'] = null;
                $data['ditandatangani_at'] = null;
                $data['ditandatangani_oleh'] = null;
            }
        } else {
            unset($data['status'], $data['tanggal_kirim']);
        }

        if ($request->hasFile('lampiran')) {
            UploadBerkas::hapus($surat->lampiran_path);
            $berkas = UploadBerkas::simpan($request->file('lampiran'), 'persuratan');
            $data['lampiran_path'] = $berkas['path'];
            $data['lampiran_nama'] = $berkas['nama'];
        } elseif ($request->boolean('hapus_lampiran')) {
            UploadBerkas::hapus($surat->lampiran_path);
            $data['lampiran_path'] = null;
            $data['lampiran_nama'] = null;
        }
        unset($data['lampiran'], $data['hapus_lampiran']);

        $tahunBaru = (int) Carbon::parse($data['tanggal_surat'])->year;
        if ($data['jenis'] !== $surat->jenis || $tahunBaru !== (int) $surat->tahun) {
            $jenis = LetterType::where('kode', $data['jenis'])->firstOrFail();
            $data = array_merge($data, $this->nomor->suratKeluar($jenis, $data['tanggal_surat']));
        }

        $surat->update($data);

        ActivityLogger::catat('ubah_surat_keluar', 'Memperbarui surat keluar '.$surat->nomor.' - '.$surat->perihal, $surat);

        return redirect()->route('letters.outgoing.show', $surat)->with('status', 'Surat keluar '.$surat->nomor.' berhasil diperbarui.');
    }

    public function destroy(OutgoingLetter $surat): RedirectResponse
    {
        $nomor = $surat->nomor;
        UploadBerkas::hapus($surat->lampiran_path);
        $surat->delete();
        ActivityLogger::catat('hapus_surat_keluar', 'Menghapus surat keluar '.$nomor, null, null, 'persuratan');

        return redirect()->route('letters.outgoing.index')->with('status', 'Surat keluar '.$nomor.' berhasil dihapus.');
    }

    public function print(OutgoingLetter $surat): View
    {
        $surat->load(['jenisSurat', 'penandatangan']);

        $tempat = $this->tempat();
        $isi = TeksSurat::gantiPlaceholder($surat->isi, $this->placeholder($surat->tanggal_surat?->toDateString(), $surat->perihal, $surat->tujuan, $tempat));

        return view('letters.outgoing.print', [
            'surat' => $surat,
            'isi' => $isi,
            'tempat' => $tempat,
            'kaki' => (string) Pengaturan::get('surat_kaki', config('persuratan.surat_kaki')),
        ]);
    }

    public function attachment(OutgoingLetter $surat): BinaryFileResponse
    {
        $path = (string) $surat->lampiran_path;
        abort_if($path === '' || ! is_file(public_path($path)), 404, 'Lampiran surat tidak ditemukan.');

        return response()->download(public_path($path), $surat->lampiran_nama ?: basename($path));
    }

    public function sign(Request $request, OutgoingLetter $surat): RedirectResponse
    {
        if ($surat->status !== 'draf') {
            throw ValidationException::withMessages(['umum' => 'Hanya surat berstatus draf yang dapat ditandatangani.']);
        }

        $surat->update([
            'status' => 'ditandatangani',
            'ditandatangani_at' => now(),
            'ditandatangani_oleh' => $request->user()->id,
        ]);
        ActivityLogger::catat('tandatangani_surat', 'Menandatangani surat keluar '.$surat->nomor, $surat);

        return redirect()->route('letters.outgoing.show', $surat)->with('status', 'Surat '.$surat->nomor.' telah ditandatangani.');
    }

    public function send(Request $request, OutgoingLetter $surat): RedirectResponse
    {
        if (! $surat->bisaDikirim()) {
            throw ValidationException::withMessages(['umum' => $surat->status === 'draf' ? 'Tandatangani surat terlebih dahulu sebelum menandai terkirim.' : 'Surat ini tidak dapat ditandai terkirim dari status '.strtolower($surat->statusLabel()).'.']);
        }

        $data = $request->validate([
            'tanggal_kirim' => ['nullable', 'date'],
        ], [
            'tanggal_kirim.date' => 'Tanggal kirim tidak valid.',
        ], ['tanggal_kirim' => 'tanggal kirim']);

        $surat->update([
            'status' => 'terkirim',
            'tanggal_kirim' => $data['tanggal_kirim'] ?? now()->toDateString(),
        ]);
        ActivityLogger::catat('kirim_surat', 'Menandai surat keluar '.$surat->nomor.' sebagai terkirim', $surat);

        return redirect()->route('letters.outgoing.show', $surat)->with('status', 'Surat '.$surat->nomor.' ditandai terkirim.');
    }

    public function archive(OutgoingLetter $surat): RedirectResponse
    {
        if ($surat->status === 'diarsipkan') {
            return redirect()->route('letters.outgoing.show', $surat)->with('status', 'Surat '.$surat->nomor.' sudah diarsipkan.');
        }

        $surat->update(['status' => 'diarsipkan']);
        ActivityLogger::catat('arsipkan_surat', 'Mengarsipkan surat keluar '.$surat->nomor, $surat);

        return redirect()->route('letters.outgoing.show', $surat)->with('status', 'Surat '.$surat->nomor.' telah diarsipkan.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validasi(Request $request): array
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::exists('letter_types', 'kode')],
            'tanggal_surat' => ['required', 'date'],
            'perihal' => ['required', 'string', 'max:255'],
            'tujuan_tipe' => ['required', Rule::in(array_keys(OutgoingLetter::daftarTujuan()))],
            'tujuan' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string'],
            'tembusan' => ['nullable', 'string', 'max:1000'],
            'penandatangan_id' => ['nullable', 'exists:users,id'],
            'penandatangan_nama' => ['nullable', 'string', 'max:120'],
            'penandatangan_jabatan' => ['nullable', 'string', 'max:120'],
            'penandatangan_nip' => ['nullable', 'string', 'max:50'],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:4096'],
            'hapus_lampiran' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::in(array_keys(OutgoingLetter::daftarStatus()))],
            'tanggal_kirim' => ['nullable', 'date'],
        ], [
            'jenis.required' => 'Jenis surat wajib dipilih.',
            'jenis.exists' => 'Jenis surat tidak dikenal.',
            'tanggal_surat.required' => 'Tanggal surat wajib diisi.',
            'tanggal_surat.date' => 'Tanggal surat tidak valid.',
            'perihal.required' => 'Perihal surat wajib diisi.',
            'tujuan_tipe.required' => 'Tipe tujuan surat wajib dipilih.',
            'tujuan_tipe.in' => 'Tipe tujuan surat tidak dikenal.',
            'tujuan.required' => 'Tujuan surat wajib diisi.',
            'isi.required' => 'Isi surat wajib diisi.',
            'lampiran.file' => 'Lampiran gagal diunggah.',
            'lampiran.mimes' => 'Lampiran harus berformat PDF, gambar, Word, atau Excel.',
            'lampiran.max' => 'Ukuran lampiran maksimal 4 MB.',
            'status.in' => 'Status surat tidak dikenal.',
            'tanggal_kirim.date' => 'Tanggal kirim tidak valid.',
        ], [
            'jenis' => 'jenis surat', 'tanggal_surat' => 'tanggal surat', 'perihal' => 'perihal',
            'tujuan_tipe' => 'tipe tujuan', 'tujuan' => 'tujuan', 'isi' => 'isi surat',
            'tembusan' => 'tembusan', 'penandatangan_id' => 'penandatangan', 'penandatangan_nama' => 'nama penandatangan',
            'penandatangan_jabatan' => 'jabatan penandatangan', 'penandatangan_nip' => 'NIP penandatangan',
            'lampiran' => 'lampiran', 'status' => 'status', 'tanggal_kirim' => 'tanggal kirim',
        ]);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function rapikanPenandatangan(array $data, Request $request): array
    {
        $user = ! empty($data['penandatangan_id']) ? User::find($data['penandatangan_id']) : null;
        $nama = trim((string) ($data['penandatangan_nama'] ?? ''));
        if ($nama === '') {
            $nama = (string) ($user?->name ?? '');
        }
        if ($nama === '') {
            throw ValidationException::withMessages(['penandatangan_nama' => 'Nama penandatangan wajib diisi.']);
        }

        $jabatan = trim((string) ($data['penandatangan_jabatan'] ?? ''));
        if ($jabatan === '') {
            $jabatan = (string) Pengaturan::get('surat_penandatangan_jabatan', 'Ketua Koperasi');
        }

        $data['penandatangan_nama'] = $nama;
        $data['penandatangan_jabatan'] = $jabatan;
        $data['penandatangan_nip'] = filled($data['penandatangan_nip'] ?? null) ? trim((string) $data['penandatangan_nip']) : null;
        $data['tembusan'] = filled($data['tembusan'] ?? null) ? trim((string) $data['tembusan']) : null;
        unset($data['penandatangan']);

        return $data;
    }

    /**
     * @param  array<string, mixed>  $filter
     */
    protected function queryFilter(array $filter): Builder
    {
        return OutgoingLetter::query()
            ->when($filter['tahun'] > 0, fn (Builder $q) => $q->where('tahun', $filter['tahun']))
            ->when($filter['jenis'] !== '', fn (Builder $q) => $q->where('jenis', $filter['jenis']))
            ->when($filter['status'] !== '' && array_key_exists($filter['status'], OutgoingLetter::daftarStatus()), fn (Builder $q) => $q->where('status', $filter['status']))
            ->when($filter['q'] !== '', function (Builder $q) use ($filter) {
                $pola = '%'.str_replace(['%', '_'], ['\\\\%', '\\\\_'], $filter['q']).'%';
                $q->where(function (Builder $w) use ($pola) {
                    $w->where('nomor', 'like', $pola)
                        ->orWhere('perihal', 'like', $pola)
                        ->orWhere('tujuan', 'like', $pola)
                        ->orWhere('tembusan', 'like', $pola);
                });
            });
    }

    /**
     * @return array<int, int>
     */
    protected function tahunOptions(): array
    {
        return OutgoingLetter::query()->distinct()->orderByDesc('tahun')->pluck('tahun')
            ->merge([(int) now()->year, (int) Pengaturan::get('tahun_buku', now()->year)])
            ->map(fn ($t) => (int) $t)->unique()->sortDesc()->values()->all();
    }

    protected function penandatanganDefault($pengguna): ?User
    {
        $id = (int) Pengaturan::get('surat_penandatangan_id', 0);
        if ($id > 0 && ($user = $pengguna->firstWhere('id', $id))) {
            return $user;
        }

        return $pengguna->firstWhere('role', 'ketua') ?? $pengguna->first();
    }

    protected function tempat(): string
    {
        return (string) (Pengaturan::get('desa') ?: Pengaturan::get('kabupaten') ?: Pengaturan::get('nama_koperasi'));
    }

    /**
     * @return array<string, string>
     */
    protected function placeholder(string $tanggal, string $perihal = '', string $tujuan = '', ?string $tempat = null): array
    {
        return [
            'nama_koperasi' => (string) Pengaturan::get('nama_koperasi', ''),
            'tempat' => $tempat ?? $this->tempat(),
            'tanggal' => tanggal_indo($tanggal),
            'perihal' => $perihal,
            'tujuan' => $tujuan,
        ];
    }

    /**
     * @param  Collection<int, LetterTemplate>  $templates
     */
    protected function templatesJson($templates, string $tanggal): array
    {
        $placeholder = $this->placeholder($tanggal);

        return $templates->map(fn (LetterTemplate $t) => [
            'kode' => $t->kode,
            'nama' => $t->nama,
            'jenis_kode' => $t->jenis_kode,
            'perihal' => $t->perihal,
            'isi' => TeksSurat::gantiPlaceholder((string) $t->isi, $placeholder),
        ])->values()->all();
    }
}
