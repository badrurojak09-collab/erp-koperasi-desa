<?php

namespace App\Http\Controllers;

use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\LetterType;
use App\Models\User;
use App\Services\PersuratanNumberGenerator;
use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use App\Support\UploadBerkas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class IncomingLetterController extends Controller
{
    public function __construct(protected PersuratanNumberGenerator $nomor) {}

    public function index(Request $request): View
    {
        LetterType::pastikanDefault();

        $filter = [
            'q' => trim((string) $request->query('q', '')),
            'tahun' => (int) $request->query('tahun', 0),
            'jenis' => (string) $request->query('jenis', ''),
            'status' => (string) $request->query('status', ''),
        ];

        $query = $this->queryFilter($filter);
        $tanpaStatus = clone $query;

        $daftar = $query->with(['jenisSurat', 'disposisi.penerima', 'creator'])
            ->orderByDesc('tanggal_terima')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $ringkasan = ['total' => (clone $tanpaStatus)->count()];
        foreach (IncomingLetter::daftarStatus() as $kode => $label) {
            $ringkasan[$kode] = (clone $tanpaStatus)->where('status_disposisi', $kode)->count();
        }

        return view('letters.incoming.index', [
            'daftar' => $daftar,
            'filter' => $filter,
            'ringkasan' => $ringkasan,
            'tahunOptions' => $this->tahunOptions(),
            'jenisOptions' => LetterType::orderBy('nama')->get(),
            'statusOptions' => IncomingLetter::daftarStatus(),
        ]);
    }

    public function create(): View
    {
        LetterType::pastikanDefault();
        $pengguna = User::aktif()->orderBy('name')->get();

        $surat = new IncomingLetter([
            'tanggal_terima' => now()->toDateString(),
            'tanggal_surat' => now()->toDateString(),
            'status_disposisi' => 'baru',
            'jenis_kode' => old('jenis_kode', ''),
        ]);

        return view('letters.incoming.form', [
            'mode' => 'tambah',
            'surat' => $surat,
            'jenisOptions' => LetterType::where('aktif', true)->orderBy('nama')->get(),
            'pengguna' => $pengguna,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        LetterType::pastikanDefault();
        $data = $this->validasi($request);

        if ($request->hasFile('berkas')) {
            $berkas = UploadBerkas::simpan($request->file('berkas'), 'persuratan');
            $data['berkas_path'] = $berkas['path'];
            $data['berkas_nama'] = $berkas['nama'];
        }
        unset($data['berkas'], $data['hapus_berkas']);

        $punyaDisposisi = filled($data['penerima_id'] ?? null) && filled($data['instruksi'] ?? null);
        $dataDisposisi = [
            'penerima_id' => $data['penerima_id'] ?? null,
            'instruksi' => trim((string) ($data['instruksi'] ?? '')),
            'status' => $data['status_awal_disposisi'] ?? 'baru',
        ];

        $jenis = ! empty($data['jenis_kode']) ? LetterType::where('kode', $data['jenis_kode'])->first() : null;
        unset($data['penerima_id'], $data['instruksi'], $data['status_awal_disposisi']);
        $data['created_by'] = $request->user()->id;
        $data['status_disposisi'] = 'baru';

        $surat = DB::transaction(function () use ($data, $jenis, $punyaDisposisi, $dataDisposisi, $request) {
            $nomor = $this->nomor->agendaMasuk($data['tanggal_terima'], $jenis);
            $surat = IncomingLetter::create(array_merge($data, $nomor));

            if ($punyaDisposisi) {
                LetterDisposition::create([
                    'incoming_letter_id' => $surat->id,
                    'penerima_id' => $dataDisposisi['penerima_id'],
                    'instruksi' => $dataDisposisi['instruksi'],
                    'status' => $dataDisposisi['status'],
                    'created_by' => $request->user()->id,
                ]);
                $surat->sinkronStatusDisposisi();
            }

            return $surat->fresh();
        });

        ActivityLogger::catat('tambah_surat_masuk', 'Mencatat surat masuk '.$surat->nomor_agenda.' dari '.$surat->pengirim, $surat);

        return redirect()->route('letters.incoming.show', $surat)->with('status', 'Surat masuk '.$surat->nomor_agenda.' berhasil dicatat.');
    }

    public function show(IncomingLetter $masuk): View
    {
        $masuk->load(['jenisSurat', 'creator', 'disposisi.penerima', 'disposisi.creator']);

        return view('letters.incoming.show', [
            'surat' => $masuk,
            'pengguna' => User::aktif()->orderBy('name')->get(),
        ]);
    }

    public function edit(IncomingLetter $masuk): View
    {
        LetterType::pastikanDefault();
        $jenis = LetterType::where('aktif', true)->orderBy('nama')->get();
        if ($masuk->jenis_kode && ! $jenis->contains('kode', $masuk->jenis_kode)) {
            $jenis->push($masuk->jenisSurat);
        }
        $masuk->fill([
            'tanggal_terima' => old('tanggal_terima', $masuk->tanggal_terima?->toDateString()),
            'tanggal_surat' => old('tanggal_surat', $masuk->tanggal_surat?->toDateString()),
            'jenis_kode' => old('jenis_kode', $masuk->jenis_kode),
            'pengirim' => old('pengirim', $masuk->pengirim),
            'nomor_surat' => old('nomor_surat', $masuk->nomor_surat),
            'perihal' => old('perihal', $masuk->perihal),
            'ringkasan' => old('ringkasan', $masuk->ringkasan),
        ]);

        return view('letters.incoming.form', [
            'mode' => 'ubah',
            'surat' => $masuk,
            'jenisOptions' => $jenis,
            'pengguna' => User::aktif()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, IncomingLetter $masuk): RedirectResponse
    {
        LetterType::pastikanDefault();
        $data = $this->validasi($request);

        if ($request->hasFile('berkas')) {
            UploadBerkas::hapus($masuk->berkas_path);
            $berkas = UploadBerkas::simpan($request->file('berkas'), 'persuratan');
            $data['berkas_path'] = $berkas['path'];
            $data['berkas_nama'] = $berkas['nama'];
        } elseif ($request->boolean('hapus_berkas')) {
            UploadBerkas::hapus($masuk->berkas_path);
            $data['berkas_path'] = null;
            $data['berkas_nama'] = null;
        }

        unset($data['berkas'], $data['hapus_berkas'], $data['penerima_id'], $data['instruksi'], $data['status_awal_disposisi']);
        $masuk->update($data);
        ActivityLogger::catat('ubah_surat_masuk', 'Memperbarui surat masuk '.$masuk->nomor_agenda.' - '.$masuk->perihal, $masuk);

        return redirect()->route('letters.incoming.show', $masuk)->with('status', 'Surat masuk '.$masuk->nomor_agenda.' berhasil diperbarui.');
    }

    public function destroy(IncomingLetter $masuk): RedirectResponse
    {
        $nomor = $masuk->nomor_agenda;
        UploadBerkas::hapus($masuk->berkas_path);
        $masuk->delete();
        ActivityLogger::catat('hapus_surat_masuk', 'Menghapus surat masuk '.$nomor, null, null, 'persuratan');

        return redirect()->route('letters.incoming.index')->with('status', 'Surat masuk '.$nomor.' berhasil dihapus.');
    }

    public function attachment(IncomingLetter $masuk): BinaryFileResponse
    {
        $path = (string) $masuk->berkas_path;
        abort_if($path === '' || ! is_file(public_path($path)), 404, 'Berkas surat masuk tidak ditemukan.');

        return response()->download(public_path($path), $masuk->berkas_nama ?: basename($path));
    }

    public function storeDisposition(Request $request, IncomingLetter $masuk): RedirectResponse
    {
        $data = $this->validasiDisposisi($request, true);
        $data['incoming_letter_id'] = $masuk->id;
        $data['created_by'] = $request->user()->id;

        LetterDisposition::create($data);
        $masuk->sinkronStatusDisposisi();
        ActivityLogger::catat('disposisi_surat', 'Menambah disposisi surat masuk '.$masuk->nomor_agenda, $masuk);

        return redirect()->route('letters.incoming.show', $masuk)->with('status', 'Disposisi berhasil ditambahkan.');
    }

    public function updateDisposition(Request $request, IncomingLetter $masuk, LetterDisposition $disposisi): RedirectResponse
    {
        abort_if((int) $disposisi->incoming_letter_id !== (int) $masuk->id, 404);

        $data = $this->validasiDisposisi($request, false);
        $disposisi->update($data);
        $masuk->sinkronStatusDisposisi();
        ActivityLogger::catat('ubah_disposisi_surat', 'Memperbarui disposisi surat masuk '.$masuk->nomor_agenda, $masuk);

        return redirect()->route('letters.incoming.show', $masuk)->with('status', 'Status disposisi berhasil diperbarui.');
    }

    public function destroyDisposition(IncomingLetter $masuk, LetterDisposition $disposisi): RedirectResponse
    {
        abort_if((int) $disposisi->incoming_letter_id !== (int) $masuk->id, 404);

        $disposisi->delete();
        $masuk->sinkronStatusDisposisi();
        ActivityLogger::catat('hapus_disposisi_surat', 'Menghapus disposisi surat masuk '.$masuk->nomor_agenda, $masuk);

        return redirect()->route('letters.incoming.show', $masuk)->with('status', 'Disposisi berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validasi(Request $request): array
    {
        $data = $request->validate([
            'tanggal_terima' => ['required', 'date'],
            'jenis_kode' => ['nullable', Rule::exists('letter_types', 'kode')],
            'pengirim' => ['required', 'string', 'max:200'],
            'nomor_surat' => ['required', 'string', 'max:100'],
            'tanggal_surat' => ['required', 'date'],
            'perihal' => ['required', 'string', 'max:255'],
            'ringkasan' => ['nullable', 'string', 'max:3000'],
            'berkas' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:4096'],
            'hapus_berkas' => ['nullable', 'boolean'],
            'penerima_id' => ['nullable', 'exists:users,id'],
            'instruksi' => ['nullable', 'string', 'max:1000'],
            'status_awal_disposisi' => ['nullable', Rule::in(array_keys(LetterDisposition::daftarStatus()))],
        ], [
            'tanggal_terima.required' => 'Tanggal terima surat wajib diisi.',
            'tanggal_terima.date' => 'Tanggal terima tidak valid.',
            'jenis_kode.exists' => 'Jenis surat tidak dikenal.',
            'pengirim.required' => 'Pengirim atau instansi wajib diisi.',
            'nomor_surat.required' => 'Nomor surat asli wajib diisi.',
            'tanggal_surat.required' => 'Tanggal surat asli wajib diisi.',
            'tanggal_surat.date' => 'Tanggal surat tidak valid.',
            'perihal.required' => 'Perihal surat wajib diisi.',
            'ringkasan.max' => 'Ringkasan maksimal 3000 karakter.',
            'berkas.file' => 'Berkas gagal diunggah.',
            'berkas.mimes' => 'Berkas harus berformat PDF, gambar, Word, atau Excel.',
            'berkas.max' => 'Ukuran berkas maksimal 4 MB.',
            'penerima_id.exists' => 'Penerima disposisi tidak dikenal.',
            'status_awal_disposisi.in' => 'Status disposisi tidak dikenal.',
        ], [
            'tanggal_terima' => 'tanggal terima', 'jenis_kode' => 'jenis surat', 'pengirim' => 'pengirim',
            'nomor_surat' => 'nomor surat', 'tanggal_surat' => 'tanggal surat', 'perihal' => 'perihal',
            'ringkasan' => 'ringkasan', 'berkas' => 'berkas', 'penerima_id' => 'penerima disposisi',
            'instruksi' => 'instruksi disposisi', 'status_awal_disposisi' => 'status disposisi',
        ]);

        if (filled($data['penerima_id'] ?? null) && blank($data['instruksi'] ?? null)) {
            throw ValidationException::withMessages(['instruksi' => 'Instruksi disposisi wajib diisi bila penerima disposisi dipilih.']);
        }
        if (blank($data['penerima_id'] ?? null) && filled($data['instruksi'] ?? null)) {
            throw ValidationException::withMessages(['penerima_id' => 'Penerima disposisi wajib dipilih bila instruksi diisi.']);
        }

        $data['ringkasan'] = filled($data['ringkasan'] ?? null) ? trim((string) $data['ringkasan']) : null;
        $data['instruksi'] = filled($data['instruksi'] ?? null) ? trim((string) $data['instruksi']) : null;

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    protected function validasiDisposisi(Request $request, bool $wajibPenerima): array
    {
        $aturan = [
            'instruksi' => [$wajibPenerima ? 'required' : 'nullable', 'string', 'max:1000'],
            'status' => [$wajibPenerima ? 'nullable' : 'required', Rule::in(array_keys(LetterDisposition::daftarStatus()))],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
        if ($wajibPenerima) {
            $aturan['penerima_id'] = ['required', 'exists:users,id'];
        }

        $data = $request->validate($aturan, [
            'penerima_id.required' => 'Penerima disposisi wajib dipilih.',
            'penerima_id.exists' => 'Penerima disposisi tidak dikenal.',
            'instruksi.required' => 'Instruksi disposisi wajib diisi.',
            'status.required' => 'Status disposisi wajib dipilih.',
            'status.in' => 'Status disposisi tidak dikenal.',
        ], [
            'penerima_id' => 'penerima disposisi', 'instruksi' => 'instruksi disposisi',
            'status' => 'status disposisi', 'catatan' => 'catatan disposisi',
        ]);

        if ($wajibPenerima && empty($data['status'])) {
            $data['status'] = 'baru';
        }
        if (array_key_exists('instruksi', $data) && $data['instruksi'] !== null) {
            $data['instruksi'] = trim((string) $data['instruksi']);
        }
        if (! array_key_exists('catatan', $data)) {
            unset($data['catatan']);
        } elseif ($data['catatan'] !== null) {
            $data['catatan'] = trim((string) $data['catatan']);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $filter
     */
    protected function queryFilter(array $filter): Builder
    {
        return IncomingLetter::query()
            ->when($filter['tahun'] > 0, fn (Builder $q) => $q->where('tahun', $filter['tahun']))
            ->when($filter['jenis'] !== '', fn (Builder $q) => $q->where('jenis_kode', $filter['jenis']))
            ->when($filter['status'] !== '' && array_key_exists($filter['status'], IncomingLetter::daftarStatus()), fn (Builder $q) => $q->where('status_disposisi', $filter['status']))
            ->when($filter['q'] !== '', function (Builder $q) use ($filter) {
                $pola = '%'.str_replace(['%', '_'], ['\\\\%', '\\\\_'], $filter['q']).'%';
                $q->where(function (Builder $w) use ($pola) {
                    $w->where('nomor_agenda', 'like', $pola)
                        ->orWhere('nomor_surat', 'like', $pola)
                        ->orWhere('pengirim', 'like', $pola)
                        ->orWhere('perihal', 'like', $pola)
                        ->orWhere('ringkasan', 'like', $pola);
                });
            });
    }

    /**
     * @return array<int, int>
     */
    protected function tahunOptions(): array
    {
        return IncomingLetter::query()->distinct()->orderByDesc('tahun')->pluck('tahun')
            ->merge([(int) now()->year, (int) Pengaturan::get('tahun_buku', now()->year)])
            ->map(fn ($t) => (int) $t)->unique()->sortDesc()->values()->all();
    }
}
