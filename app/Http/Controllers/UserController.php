<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Pengaturan;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');
        $status = (string) $request->query('status', '');

        $roles = Role::query()
            ->orderByRaw("CASE WHEN slug = 'super_admin' THEN 0 ELSE 1 END")
            ->orderBy('nama')
            ->get();

        $slugValid = $roles->pluck('slug')->contains($role);

        $users = User::query()
            ->with(['roles', 'employee'])
            ->when($q !== '', function ($query) use ($q) {
                $pola = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
                $query->where(fn ($sub) => $sub->where('name', 'like', $pola)
                    ->orWhere('username', 'like', $pola)
                    ->orWhere('email', 'like', $pola)
                    ->orWhere('no_hp', 'like', $pola));
            })
            ->when($slugValid, function ($query) use ($role) {
                $query->where(fn ($sub) => $sub->where('role', $role)
                    ->orWhereHas('roles', fn ($r) => $r->where('slug', $role)));
            })
            ->when($status === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when($status === 'nonaktif', fn ($query) => $query->where('is_active', false))
            ->orderByRaw("CASE WHEN role = 'super_admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'roles' => $roles,
            'q' => $q,
            'role' => $slugValid ? $role : '',
            'status' => in_array($status, ['aktif', 'nonaktif'], true) ? $status : '',
            'passwordMin' => $this->sandiMin(),
        ]);
    }

    public function create(): View
    {
        return view('users.form', [
            'user' => new User(['role' => 'pengurus', 'is_active' => true]),
            'roles' => $this->daftarPeran(),
            'daftarPegawai' => $this->daftarPegawai(),
            'mode' => 'tambah',
            'passwordMin' => $this->sandiMin(),
            'forceUbahSandi' => (string) Pengaturan::get('users_force_password_change', '0') === '1',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $peran = $this->peranDariInput($request);
        $data['is_active'] = $request->boolean('is_active');
        $data['email'] = filled($data['email'] ?? null) ? $data['email'] : null;
        $data['no_hp'] = filled($data['no_hp'] ?? null) ? $data['no_hp'] : null;
        $data['role'] = $peran->contains('slug', 'super_admin') ? 'super_admin' : $peran->first()->slug;

        $employeeId = $data['employee_id'] ?? null;
        unset($data['roles'], $data['role_input'], $data['employee_id'], $data['role_dipakai']);

        $user = User::create($data);
        $user->roles()->sync($peran->pluck('id')->all());
        $this->tautkanPegawai($employeeId, $user);

        if ((string) Pengaturan::get('users_force_password_change', '0') === '1') {
            $user->forceFill(['must_change_password' => true])->save();
        }

        ActivityLogger::catat('tambah_pengguna', 'Menambah pengguna '.$user->name.' ('.$user->roleLabel().')', $user);

        return redirect()->route('users.index')->with('status', 'Pengguna '.$user->name.' berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        $user->load(['roles', 'employee']);

        return view('users.form', [
            'user' => $user,
            'roles' => $this->daftarPeran(),
            'daftarPegawai' => $this->daftarPegawai($user),
            'mode' => 'ubah',
            'passwordMin' => $this->sandiMin(),
            'forceUbahSandi' => (string) Pengaturan::get('users_force_password_change', '0') === '1',
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validasi($request, $user);
        $peran = $this->peranDariInput($request);
        $data['is_active'] = $request->boolean('is_active');

        $lamaSuper = $user->isSuperAdmin();
        $baruSuper = $peran->contains('slug', 'super_admin');

        if ($lamaSuper && ! $baruSuper) {
            throw ValidationException::withMessages([
                'role' => 'Peran super admin tidak dapat dicabut dari pengguna.',
            ]);
        }

        if ($user->id === $request->user()->id && (! $baruSuper || ! $data['is_active'])) {
            throw ValidationException::withMessages([
                'role' => 'Anda tidak dapat menonaktifkan atau menurunkan peran akun Anda sendiri.',
            ]);
        }

        if ($lamaSuper && (! $baruSuper || ! $data['is_active'])) {
            $superAktifLain = User::where('id', '!=', $user->id)
                ->where('is_active', true)
                ->where(function ($q) {
                    $q->where('role', 'super_admin')
                        ->orWhereHas('roles', fn ($r) => $r->where('slug', 'super_admin'));
                })
                ->count();

            if ($superAktifLain === 0) {
                throw ValidationException::withMessages([
                    'role' => 'Harus ada minimal satu super admin yang aktif.',
                ]);
            }
        }

        $slugLama = $user->roles()->pluck('slug')->all() ?: [$user->role];
        $slugBaru = $peran->pluck('slug')->all();

        if (empty($data['password'])) {
            unset($data['password']);
        }
        $data['email'] = filled($data['email'] ?? null) ? $data['email'] : null;
        $data['no_hp'] = filled($data['no_hp'] ?? null) ? $data['no_hp'] : null;
        $data['role'] = $baruSuper ? 'super_admin' : $peran->first()->slug;

        $employeeId = $data['employee_id'] ?? null;
        unset($data['roles'], $data['role_input'], $data['employee_id'], $data['role_dipakai']);

        if (! empty($data['password'])) {
            $data['must_change_password'] = (string) Pengaturan::get('users_force_password_change', '0') === '1';
        }

        $user->update($data);
        $user->roles()->sync($peran->pluck('id')->all());
        $this->tautkanPegawai($employeeId, $user);

        $lamaUrut = $slugLama;
        $baruUrut = $slugBaru;
        sort($lamaUrut);
        sort($baruUrut);
        if ($lamaUrut !== $baruUrut) {
            ActivityLogger::catat(
                'ubah_peran_pengguna',
                'Mengubah peran pengguna '.$user->name.' menjadi '.$user->roleLabel(),
                $user,
            );
        }

        ActivityLogger::catat('ubah_pengguna', 'Mengubah pengguna '.$user->name.' ('.$user->roleLabel().')', $user);

        return redirect()->route('users.index')->with('status', 'Pengguna '.$user->name.' berhasil diperbarui.');
    }

    /**
     * Reset kata sandi manual oleh pengelola pengguna. Bila kolom sandi kosong, sandi acak dibuat.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $min = $this->sandiMin();

        $data = $request->validate([
            'password' => ['nullable', 'string', 'confirmed', Password::min($min)],
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'password.min' => 'Kata sandi minimal '.$min.' karakter.',
        ], ['password' => 'kata sandi']);

        if (filled($data['password'] ?? null)) {
            $sandi = (string) $data['password'];
            $user->forceFill([
                'password' => $sandi,
                'must_change_password' => (string) Pengaturan::get('users_force_password_change', '0') === '1',
            ])->save();
            ActivityLogger::catat('reset_sandi_pengguna', 'Reset kata sandi pengguna '.$user->name, $user);

            return redirect()->route('users.index')->with('status', 'Kata sandi '.$user->name.' berhasil direset.');
        }

        $sandi = Str::password(max(12, $min), true, true, false);
        $user->forceFill([
            'password' => $sandi,
            'must_change_password' => (string) Pengaturan::get('users_force_password_change', '0') === '1',
        ])->save();
        ActivityLogger::catat('reset_sandi_pengguna', 'Reset kata sandi pengguna '.$user->name.' (sandi acak)', $user);

        return redirect()->route('users.index')->with('status', 'Kata sandi '.$user->name.' berhasil direset menjadi: '.$sandi.' — catat dan berikan kepada pengguna.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['umum' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        if ($user->isSuperAdmin()) {
            $jumlahSuperAktif = User::where('is_active', true)
                ->where(function ($q) {
                    $q->where('role', 'super_admin')
                        ->orWhereHas('roles', fn ($r) => $r->where('slug', 'super_admin'));
                })
                ->count();
            if ($jumlahSuperAktif <= 1) {
                return back()->withErrors(['umum' => 'Super admin terakhir tidak dapat dihapus.']);
            }
        }

        $nama = $user->name;
        $user->roles()->detach();
        $user->delete();

        ActivityLogger::catat('hapus_pengguna', 'Menghapus pengguna '.$nama, null, null, 'pengguna');

        return redirect()->route('users.index')->with('status', 'Pengguna '.$nama.' telah dihapus.');
    }

    protected function sandiMin(): int
    {
        return max(6, (int) Pengaturan::get('users_password_min', 8));
    }

    protected function daftarPeran(): EloquentCollection
    {
        Role::pastikanBawaan();

        return Role::query()
            ->orderByRaw("CASE WHEN slug = 'super_admin' THEN 0 ELSE 1 END")
            ->orderBy('nama')
            ->get();
    }

    protected function daftarPegawai(?User $user = null): EloquentCollection
    {
        return Employee::query()
            ->where(function ($q) use ($user) {
                $q->whereNull('user_id');
                if ($user) {
                    $q->orWhere('user_id', $user->id);
                }
            })
            ->orderBy('nama')
            ->get(['id', 'nama', 'nip', 'jabatan', 'user_id']);
    }

    protected function tautkanPegawai(mixed $employeeId, User $user): void
    {
        Employee::query()->where('user_id', $user->id)->update(['user_id' => null]);

        if ($employeeId) {
            Employee::query()->whereKey($employeeId)->update(['user_id' => $user->id]);
        }
    }

    /**
     * Ambil nilai peran mentah dari input role (kompatibilitas lama) dan roles[].
     *
     * @return array<int, string>
     */
    protected function inputPeranMentah(Request $request): array
    {
        $mentah = [];
        $roleInput = $request->input('role');
        if (is_array($roleInput)) {
            $mentah = array_merge($mentah, $roleInput);
        } elseif ($roleInput !== null && $roleInput !== '') {
            $mentah[] = $roleInput;
        }

        foreach ((array) $request->input('roles', []) as $satu) {
            if ($satu !== null && $satu !== '') {
                $mentah[] = $satu;
            }
        }

        return array_values(array_unique(array_map('strval', $mentah)));
    }

    protected function peranDariInput(Request $request): EloquentCollection
    {
        $mentah = $this->inputPeranMentah($request);
        if ($mentah === []) {
            return new EloquentCollection;
        }

        $angka = array_values(array_filter($mentah, fn ($v) => ctype_digit($v)));

        $roles = Role::query()
            ->where(function ($q) use ($mentah, $angka) {
                $q->whereIn('slug', $mentah);
                if ($angka !== []) {
                    $q->orWhereIn('id', $angka);
                }
            })
            ->get();

        $hasil = [];
        foreach ($mentah as $nilai) {
            $role = $roles->first(fn (Role $r) => (string) $r->id === $nilai || $r->slug === $nilai);
            if ($role && ! isset($hasil[$role->id])) {
                $hasil[$role->id] = $role;
            }
        }

        return new EloquentCollection(array_values($hasil));
    }

    /**
     * @return array<string, mixed>
     */
    protected function validasi(Request $request, ?User $user = null): array
    {
        $min = $this->sandiMin();
        $aturanPassword = $user
            ? ['nullable', 'string', 'confirmed', Password::min($min)]
            : ['required', 'string', 'confirmed', Password::min($min)];

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user?->id)],
            'email' => ['nullable', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user?->id)],
            'no_hp' => ['nullable', 'string', 'max:30'],
            'role' => ['nullable'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['nullable'],
            'is_active' => ['nullable', 'boolean'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'password' => $aturanPassword,
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Nama pengguna wajib diisi.',
            'username.alpha_dash' => 'Nama pengguna hanya boleh huruf, angka, garis bawah, dan tanda hubung.',
            'username.unique' => 'Nama pengguna sudah dipakai.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'password.min' => 'Kata sandi minimal '.$min.' karakter.',
            'employee_id.exists' => 'Pegawai yang dipilih tidak ditemukan.',
        ], [
            'name' => 'nama lengkap',
            'username' => 'nama pengguna',
            'email' => 'email',
            'role' => 'peran',
            'roles' => 'peran',
            'password' => 'kata sandi',
            'employee_id' => 'pegawai',
        ]);

        $validator->after(function ($v) use ($request, $user) {
            $mentah = $this->inputPeranMentah($request);
            if ($mentah === []) {
                $v->errors()->add('role', 'Peran wajib dipilih.');

                return;
            }

            $ditemukan = $this->peranDariInput($request);
            if ($ditemukan->count() !== count($mentah)) {
                $v->errors()->add('role', 'Peran tidak dikenal.');
            }

            $employeeId = $request->input('employee_id');
            if ($employeeId) {
                $pegawai = Employee::find($employeeId);
                if ($pegawai && $pegawai->user_id && (int) $pegawai->user_id !== (int) ($user?->id ?? 0)) {
                    $v->errors()->add('employee_id', 'Pegawai tersebut sudah tertaut ke pengguna lain.');
                }
            }
        });

        return $validator->validate();
    }
}
