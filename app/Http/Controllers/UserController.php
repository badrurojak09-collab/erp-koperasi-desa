<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $roles = config('akses.roles');

        $users = User::query()
            ->when($q !== '', function ($query) use ($q) {
                $pola = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
                $query->where(fn ($sub) => $sub->where('name', 'like', $pola)
                    ->orWhere('username', 'like', $pola)
                    ->orWhere('email', 'like', $pola));
            })
            ->when(array_key_exists($role, $roles), fn ($query) => $query->where('role', $role))
            ->orderByRaw("CASE WHEN role = 'super_admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'roles' => $roles,
            'q' => $q,
            'role' => array_key_exists($role, $roles) ? $role : '',
        ]);
    }

    public function create(): View
    {
        return view('users.form', [
            'user' => new User(['role' => 'pengurus', 'is_active' => true]),
            'roles' => config('akses.roles'),
            'mode' => 'tambah',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $data['is_active'] = $request->boolean('is_active');

        $user = User::create($data);

        ActivityLogger::catat('tambah_pengguna', 'Menambah pengguna '.$user->name.' ('.$user->roleLabel().')', $user);

        return redirect()->route('users.index')->with('status', 'Pengguna '.$user->name.' berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('users.form', [
            'user' => $user,
            'roles' => config('akses.roles'),
            'mode' => 'ubah',
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validasi($request, $user);
        $data['is_active'] = $request->boolean('is_active');

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $superAktifLain = User::where('role', 'super_admin')->where('is_active', true)->where('id', '!=', $user->id)->count();
        $tetapSuperAktif = $data['role'] === 'super_admin' && $data['is_active'];

        if ($user->id === $request->user()->id && ! $tetapSuperAktif) {
            throw ValidationException::withMessages([
                'role' => 'Anda tidak dapat menonaktifkan atau menurunkan peran akun Anda sendiri.',
            ]);
        }

        if ($user->role === 'super_admin' && $user->is_active && ! $tetapSuperAktif && $superAktifLain === 0) {
            throw ValidationException::withMessages([
                'role' => 'Harus ada minimal satu super admin yang aktif.',
            ]);
        }

        $user->update($data);

        ActivityLogger::catat('ubah_pengguna', 'Mengubah pengguna '.$user->name.' ('.$user->roleLabel().')', $user);

        return redirect()->route('users.index')->with('status', 'Pengguna '.$user->name.' berhasil diperbarui.');
    }

    /**
     * Reset kata sandi manual oleh super admin. Bila kolom sandi kosong, sandi acak dibuat.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['nullable', 'string', 'confirmed', Password::min(8)],
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ], ['password' => 'kata sandi']);

        if (filled($data['password'] ?? null)) {
            $sandi = (string) $data['password'];
            $user->forceFill(['password' => $sandi])->save();
            ActivityLogger::catat('reset_sandi_pengguna', 'Reset kata sandi pengguna '.$user->name, $user);

            return redirect()->route('users.index')->with('status', 'Kata sandi '.$user->name.' berhasil direset.');
        }

        $sandi = Str::password(12, true, true, false);
        $user->forceFill(['password' => $sandi])->save();
        ActivityLogger::catat('reset_sandi_pengguna', 'Reset kata sandi pengguna '.$user->name.' (sandi acak)', $user);

        return redirect()->route('users.index')->with('status', 'Kata sandi '.$user->name.' berhasil direset menjadi: '.$sandi.' — catat dan berikan kepada pengguna.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['umum' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        if ($user->role === 'super_admin') {
            $jumlahSuperAktif = User::where('role', 'super_admin')->where('is_active', true)->count();
            if ($jumlahSuperAktif <= 1) {
                return back()->withErrors(['umum' => 'Super admin terakhir tidak dapat dihapus.']);
            }
        }

        $nama = $user->name;
        $user->delete();

        ActivityLogger::catat('hapus_pengguna', 'Menghapus pengguna '.$nama);

        return redirect()->route('users.index')->with('status', 'Pengguna '.$nama.' telah dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validasi(Request $request, ?User $user = null): array
    {
        $aturanPassword = $user
            ? ['nullable', 'string', 'confirmed', Password::min(8)]
            : ['required', 'string', 'confirmed', Password::min(8)];

        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user?->id)],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in(array_keys(config('akses.roles')))],
            'is_active' => ['nullable', 'boolean'],
            'password' => $aturanPassword,
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Nama pengguna wajib diisi.',
            'username.alpha_dash' => 'Nama pengguna hanya boleh huruf, angka, garis bawah, dan tanda hubung.',
            'username.unique' => 'Nama pengguna sudah dipakai.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'role.required' => 'Peran wajib dipilih.',
            'role.in' => 'Peran tidak dikenal.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ], [
            'name' => 'nama lengkap',
            'username' => 'nama pengguna',
            'role' => 'peran',
            'password' => 'kata sandi',
        ]);
    }
}
