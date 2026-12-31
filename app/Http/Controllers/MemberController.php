<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Services\MemberImportService;
use App\Services\MemberNumberGenerator;
use App\Services\SavingsService;
use App\Support\ActivityLogger;
use App\Support\MemberRules;
use App\Support\Pengaturan;
use App\Support\SpreadsheetWriter;
use App\Support\UploadGambar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function __construct(protected MemberNumberGenerator $generator) {}

    public function index(Request $request): View
    {
        $filter = $this->filterDari($request);
        $query = $this->queryFilter($filter);
        $anggota = $query->orderByDesc('tanggal_masuk')->orderByDesc('nomor_anggota')->paginate(10)->withQueryString();

        return view('members.index', [
            'anggota' => $anggota,
            'filter' => $filter,
            'daftarDesa' => Member::query()->whereNotNull('desa')->where('desa', '!=', '')->distinct()->orderBy('desa')->pluck('desa'),
            'statusOptions' => Member::daftarStatus(),
            'ringkasan' => [
                'total' => Member::count(),
                'aktif' => Member::where('status', 'aktif')->count(),
                'nonaktif' => Member::where('status', 'nonaktif')->count(),
                'keluar' => Member::where('status', 'keluar')->count(),
            ],
        ]);
    }

    public function create(): View
    {
        $anggota = new Member([
            'tanggal_masuk' => now()->toDateString(),
            'status' => 'aktif',
            'jenis_kelamin' => 'L',
            'desa' => Pengaturan::get('desa'),
            'kecamatan' => Pengaturan::get('kecamatan'),
        ]);

        return view('members.form', [
            'anggota' => $anggota,
            'mode' => 'tambah',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $data['created_by'] = $request->user()->id;

        if ($request->hasFile('foto')) {
            $data['foto_path'] = UploadGambar::simpan($request->file('foto'), 'anggota');
        }
        unset($data['foto'], $data['hapus_foto']);

        $anggota = $this->generator->buat($data);

        ActivityLogger::catat('tambah_anggota', 'Menambah anggota '.$anggota->nama.' ('.$anggota->nomor_anggota.')', $anggota);

        return redirect()->route('members.show', $anggota)->with('status', 'Anggota '.$anggota->nama.' berhasil ditambahkan dengan nomor '.$anggota->nomor_anggota.'.');
    }

    public function show(Member $member, SavingsService $simpanan): View
    {
        $member->load(['creator', 'closures.creator', 'closures.pengaktif']);

        $saldoSimpanan = $simpanan->saldoMember($member);
        $totalSimpanan = $saldoSimpanan['total'];

        $pinjaman = $member->loans()->latest('tanggal_akad')->get();
        $sisaPinjaman = (float) $pinjaman->where('status', 'berjalan')->sum('sisa_pokok');

        return view('members.show', [
            'anggota' => $member,
            'totalSimpanan' => $totalSimpanan,
            'pinjaman' => $pinjaman,
            'sisaPinjaman' => $sisaPinjaman,
            'closures' => $member->closures,
            'closureTerakhir' => $member->closures->first(),
        ]);
    }

    public function edit(Member $member): View
    {
        return view('members.form', [
            'anggota' => $member,
            'mode' => 'ubah',
        ]);
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        $data = $this->validasi($request, $member->id);
        $hapusFoto = $request->boolean('hapus_foto');
        unset($data['foto'], $data['hapus_foto']);

        if ($request->hasFile('foto')) {
            UploadGambar::hapus($member->foto_path);
            $data['foto_path'] = UploadGambar::simpan($request->file('foto'), 'anggota');
        } elseif ($hapusFoto) {
            UploadGambar::hapus($member->foto_path);
            $data['foto_path'] = null;
        }

        $member->update($data);

        ActivityLogger::catat('ubah_anggota', 'Mengubah data anggota '.$member->nama.' ('.$member->nomor_anggota.')', $member);

        return redirect()->route('members.show', $member)->with('status', 'Data anggota berhasil diperbarui.');
    }

    public function destroy(Member $member): RedirectResponse
    {
        UploadGambar::hapus($member->foto_path);

        $nama = $member->nama;
        $nomor = $member->nomor_anggota;
        $member->delete();

        ActivityLogger::catat('hapus_anggota', 'Menghapus anggota '.$nama.' ('.$nomor.')');

        return redirect()->route('members.index')->with('status', 'Anggota '.$nama.' telah dihapus.');
    }

    public function export(Request $request): Response
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        if (! in_array($format, ['xlsx', 'csv'], true)) {
            $format = 'xlsx';
        }

        $filter = $this->filterDari($request);
        $anggota = $this->queryFilter($filter)->orderBy('nomor_anggota')->get();

        $baris = [array_merge(['Nomor Anggota'], MemberImportService::KOLOM_TEMPLATE)];
        foreach ($anggota as $a) {
            $baris[] = [
                $a->nomor_anggota,
                $a->nik,
                $a->nama,
                $a->tempat_lahir,
                $a->tanggal_lahir?->toDateString(),
                $a->jenis_kelamin,
                $a->alamat,
                $a->rt,
                $a->rw,
                $a->desa,
                $a->kecamatan,
                $a->pekerjaan,
                $a->no_hp,
                $a->tanggal_masuk?->toDateString(),
                $a->status,
            ];
        }

        $namaBerkas = 'data-anggota-'.now()->format('Ymd-His').'.'.$format;

        if ($format === 'csv') {
            $isi = SpreadsheetWriter::csv($baris);
            $mime = 'text/csv; charset=UTF-8';
        } else {
            $isi = SpreadsheetWriter::xlsx($baris, 'Data Anggota');
            $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        }

        ActivityLogger::catat('ekspor_anggota', 'Mengekspor '.$anggota->count().' data anggota ('.strtoupper($format).')');

        return response($isi, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="'.$namaBerkas.'"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function importForm(): View
    {
        return view('members.import', [
            'kolom' => MemberImportService::KOLOM_TEMPLATE,
        ]);
    }

    public function import(Request $request, MemberImportService $importer): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:2048'],
        ], [
            'file.required' => 'Pilih berkas XLSX atau CSV terlebih dahulu.',
            'file.file' => 'Berkas tidak valid.',
            'file.max' => 'Ukuran berkas maksimal 2 MB.',
        ], ['file' => 'berkas']);

        $file = $request->file('file');
        $ekstensi = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($ekstensi, ['xlsx', 'csv', 'txt'], true)) {
            throw ValidationException::withMessages([
                'file' => 'Format berkas harus XLSX atau CSV.',
            ]);
        }

        try {
            $hasil = $importer->impor($file->getRealPath(), $file->getClientOriginalName(), $request->user()->id);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        if ($hasil['berhasil'] > 0) {
            ActivityLogger::catat('impor_anggota', 'Mengimpor '.$hasil['berhasil'].' anggota dari berkas '.$file->getClientOriginalName());
        }

        $pesan = $hasil['berhasil'].' anggota berhasil diimpor';
        if ($hasil['dilewati'] > 0) {
            $pesan .= ', '.$hasil['dilewati'].' baris dilewati';
        }
        $pesan .= '.';

        return redirect()->route('members.import.form')
            ->with('status', $pesan)
            ->with('hasil_impor', $hasil);
    }

    public function template(Request $request): Response
    {
        $baris = [
            MemberImportService::KOLOM_TEMPLATE,
            ['3301010101900001', 'Contoh Nama Anggota', 'Cilacap', '1990-01-01', 'L', 'Jl. Contoh No. 1', '01', '02', 'Sukamaju', 'Cilacap Tengah', 'Petani', '081234567890', now()->toDateString(), 'aktif'],
        ];

        $format = strtolower((string) $request->query('format', 'xlsx'));

        if ($format === 'csv') {
            $isi = SpreadsheetWriter::csv($baris);
            $mime = 'text/csv; charset=UTF-8';
            $nama = 'template-impor-anggota.csv';
        } else {
            $isi = SpreadsheetWriter::xlsx($baris, 'Template Anggota');
            $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
            $nama = 'template-impor-anggota.xlsx';
        }

        return response($isi, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="'.$nama.'"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validasi(Request $request, ?int $abaikanId = null): array
    {
        $data = $request->validate(
            MemberRules::rules($abaikanId),
            MemberRules::pesan(),
            MemberRules::atribut(),
        );

        // Normalisasi field opsional kosong menjadi null.
        foreach (['tempat_lahir', 'tanggal_lahir', 'alamat', 'rt', 'rw', 'desa', 'kecamatan', 'pekerjaan', 'no_hp', 'catatan'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] === '') {
                $data[$field] = null;
            }
        }

        return $data;
    }

    /**
     * @return array{q: string, status: string, desa: string, jenis_kelamin: string}
     */
    protected function filterDari(Request $request): array
    {
        $status = (string) $request->query('status', '');
        $jk = strtoupper((string) $request->query('jenis_kelamin', ''));

        return [
            'q' => trim((string) $request->query('q', '')),
            'status' => array_key_exists($status, Member::daftarStatus()) ? $status : '',
            'desa' => trim((string) $request->query('desa', '')),
            'jenis_kelamin' => array_key_exists($jk, Member::daftarJenisKelamin()) ? $jk : '',
        ];
    }

    /**
     * @param  array{q: string, status: string, desa: string, jenis_kelamin: string}  $filter
     */
    protected function queryFilter(array $filter): Builder
    {
        return Member::query()
            ->cari($filter['q'])
            ->when($filter['status'] !== '', fn (Builder $q) => $q->where('status', $filter['status']))
            ->when($filter['desa'] !== '', fn (Builder $q) => $q->where('desa', $filter['desa']))
            ->when($filter['jenis_kelamin'] !== '', fn (Builder $q) => $q->where('jenis_kelamin', $filter['jenis_kelamin']));
    }
}
