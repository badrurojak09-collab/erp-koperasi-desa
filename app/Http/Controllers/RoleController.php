<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Akses;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        Role::pastikanBawaan();

        $roles = Role::query()
            ->withCount(['users', 'permissions'])
            ->orderByRaw("CASE WHEN slug = 'super_admin' THEN 0 WHEN is_builtin = 1 THEN 1 ELSE 2 END")
            ->orderBy('nama')
            ->get();

        return view('roles.index', [
            'roles' => $roles,
            'totalIzin' => count(config('akses.izin', [])),
        ]);
    }

    public function create(Request $request): View
    {
        Role::pastikanBawaan();
        $salin = $request->query('salin');
        $sumber = $salin ? $this->cariPeran($salin) : null;
        $izinAwal = $sumber ? $sumber->izinList() : [];

        return view('roles.form', [
            'role' => new Role(['is_builtin' => false]),
            'mode' => 'tambah',
            'grupIzin' => Akses::grupIzin(),
            'izinTerpilih' => array_values(array_filter($izinAwal, fn ($i) => $i !== '*')),
            'daftarPeran' => Role::query()->orderBy('nama')->get(),
            'salinDari' => $sumber?->id,
            'izinTerlindungi' => Akses::izinTerlindungi(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $slug = Str::slug($data['slug'] ?: $data['nama'], '_');

        if ($slug === 'super_admin') {
            throw ValidationException::withMessages(['slug' => 'Slug super_admin sudah dipakai peran bawaan.']);
        }

        $role = Role::create([
            'nama' => $data['nama'],
            'slug' => $slug,
            'keterangan' => $data['keterangan'] ?? null,
            'is_builtin' => false,
        ]);

        $izin = $this->izinDariRequest($request);
        if (! empty($data['salin_dari'])) {
            $sumber = $this->cariPeran($data['salin_dari']);
            if (! $sumber) {
                $role->delete();
                throw ValidationException::withMessages(['salin_dari' => 'Peran sumber tidak ditemukan.']);
            }
            $izin = array_merge($izin, $sumber->izinList());
            ActivityLogger::catat('salin_peran', 'Menyalin izin dari peran '.$sumber->nama.' ke '.$role->nama, $role);
        }

        $role->sinkronIzin($izin);
        ActivityLogger::catat('tambah_peran', 'Menambah peran '.$role->nama, $role);

        return redirect()->route('roles.index')->with('status', 'Peran '.$role->nama.' berhasil ditambahkan.');
    }

    public function edit(Role $role): View
    {
        $salin = request()->query('salin');
        $sumber = $salin ? $this->cariPeran($salin) : null;
        $izinAwal = $sumber ? $sumber->izinList() : $role->izinList();

        return view('roles.form', [
            'role' => $role,
            'mode' => 'ubah',
            'grupIzin' => Akses::grupIzin(),
            'izinTerpilih' => $role->isSuperAdmin() ? array_keys(config('akses.izin', [])) : array_values(array_filter($izinAwal, fn ($i) => $i !== '*')),
            'daftarPeran' => Role::query()->where('id', '!=', $role->id)->orderBy('nama')->get(),
            'salinDari' => $sumber?->id,
            'izinTerlindungi' => Akses::izinTerlindungi(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $data = $this->validasi($request, $role);
        $slug = $role->is_builtin ? $role->slug : Str::slug($data['slug'] ?: $data['nama'], '_');

        if (! $role->is_builtin && $slug === 'super_admin') {
            throw ValidationException::withMessages(['slug' => 'Slug super_admin sudah dipakai peran bawaan.']);
        }

        $perubahan = [
            'nama' => $role->isSuperAdmin() ? $role->nama : $data['nama'],
            'keterangan' => $data['keterangan'] ?? null,
        ];
        if (! $role->is_builtin) {
            $perubahan['slug'] = $slug;
        }
        $role->update($perubahan);

        if (! $role->isSuperAdmin()) {
            $izin = $this->izinDariRequest($request);
            if (! empty($data['salin_dari'])) {
                $sumber = $this->cariPeran($data['salin_dari']);
                if ($sumber) {
                    $izin = array_merge($izin, $sumber->izinList());
                    ActivityLogger::catat('salin_peran', 'Menyalin izin dari peran '.$sumber->nama.' ke '.$role->nama, $role);
                }
            }
            $izin = Akses::jagaIzinTerlindungi($role->izinList(), $izin);
            $role->sinkronIzin($izin);
        }

        ActivityLogger::catat('ubah_peran', 'Mengubah peran '.$role->nama, $role);

        return redirect()->route('roles.index')->with('status', 'Peran '.$role->nama.' berhasil diperbarui.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->is_builtin || $role->isSuperAdmin()) {
            return back()->withErrors(['umum' => 'Peran bawaan tidak dapat dihapus.']);
        }

        $jumlah = User::query()
            ->where('role', $role->slug)
            ->orWhereHas('roles', fn ($q) => $q->whereKey($role->id))
            ->count();
        if ($jumlah > 0) {
            return back()->withErrors(['umum' => 'Peran '.$role->nama.' masih dipakai oleh '.$jumlah.' pengguna dan tidak dapat dihapus.']);
        }

        $nama = $role->nama;
        $role->permissions()->delete();
        $role->delete();

        ActivityLogger::catat('hapus_peran', 'Menghapus peran '.$nama, null, null, 'peran');

        return redirect()->route('roles.index')->with('status', 'Peran '.$nama.' berhasil dihapus.');
    }

    public function matrix(): View
    {
        Role::pastikanBawaan();

        $roles = Role::query()
            ->with('permissions')
            ->orderByRaw("CASE WHEN slug = 'super_admin' THEN 0 WHEN is_builtin = 1 THEN 1 ELSE 2 END")
            ->orderBy('nama')
            ->get();

        $izinPeran = [];
        foreach ($roles as $role) {
            $izinPeran[$role->id] = $role->izinList();
        }

        return view('roles.matrix', [
            'roles' => $roles,
            'grupIzin' => Akses::grupIzin(),
            'izinPeran' => $izinPeran,
            'izinTerlindungi' => Akses::izinTerlindungi(),
        ]);
    }

    public function updateMatrix(Request $request): RedirectResponse
    {
        $input = $request->input('izin', $request->input('kemampuan', $request->input('permissions', $request->input('abilities', []))));
        if (! is_array($input)) {
            $input = [];
        }

        $roles = Role::query()->get();
        $izinTerlindungi = Akses::izinTerlindungi();
        $formLengkap = $request->boolean('semua_peran');

        foreach ($roles as $role) {
            if ($role->isSuperAdmin()) {
                continue;
            }

            $kunciAda = array_key_exists($role->id, $input) || array_key_exists($role->slug, $input);
            if (! $formLengkap && ! $kunciAda) {
                continue;
            }

            $dipilih = $input[$role->id] ?? $input[$role->slug] ?? null;
            if ($dipilih === null) {
                $dipilih = [];
            }
            if (! is_array($dipilih)) {
                $dipilih = [$dipilih];
            }

            $lama = $role->izinList();
            $baru = array_values(array_intersect(array_map('strval', $dipilih), array_keys(config('akses.izin', []))));

            foreach ($izinTerlindungi as $izin) {
                if (in_array($izin, $lama, true) && ! in_array($izin, $baru, true)) {
                    $baru[] = $izin;
                }
            }

            $role->sinkronIzin($baru);
        }

        ActivityLogger::catat('ubah_matriks_izin', 'Menyimpan matriks izin peran', null, null, 'peran');

        return redirect()->route('roles.matrix')->with('status', 'Matriks izin berhasil disimpan.');
    }

    /**
     * @return array<int, string>
     */
    protected function izinDariRequest(Request $request): array
    {
        $izin = $request->input('izin', $request->input('kemampuan', $request->input('ability', [])));

        return is_array($izin) ? array_values(array_map('strval', $izin)) : [];
    }

    protected function cariPeran(mixed $nilai): ?Role
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        return Role::query()
            ->when(ctype_digit((string) $nilai), fn ($q) => $q->whereKey((int) $nilai), fn ($q) => $q->where('slug', (string) $nilai))
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    protected function validasi(Request $request, ?Role $role = null): array
    {
        $slugRule = $role && $role->is_builtin
            ? ['nullable', 'string']
            : ['nullable', 'string', 'max:30', 'alpha_dash', Rule::unique('roles', 'slug')->ignore($role?->id)];

        return $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('roles', 'nama')->ignore($role?->id)],
            'slug' => $slugRule,
            'keterangan' => ['nullable', 'string', 'max:255'],
            'salin_dari' => ['nullable'],
            'izin' => ['nullable', 'array'],
            'izin.*' => ['nullable', 'string', Rule::in(array_keys(config('akses.izin', [])))],
            'kemampuan' => ['nullable', 'array'],
            'kemampuan.*' => ['nullable', 'string', Rule::in(array_keys(config('akses.izin', [])))],
        ], [
            'nama.required' => 'Nama peran wajib diisi.',
            'nama.unique' => 'Nama peran sudah dipakai.',
            'slug.unique' => 'Slug peran sudah dipakai.',
            'slug.alpha_dash' => 'Slug hanya boleh huruf, angka, garis bawah, dan tanda hubung.',
            'izin.*.in' => 'Izin tidak dikenal.',
        ], [
            'nama' => 'nama peran',
            'slug' => 'slug peran',
            'keterangan' => 'keterangan',
            'salin_dari' => 'peran sumber',
            'izin' => 'izin',
        ]);
    }
}
