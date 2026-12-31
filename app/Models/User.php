<?php

namespace App\Models;

use App\Mail\ResetPasswordKoperasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'no_hp',
        'password',
        'must_change_password',
        'role',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    /**
     * Kirim tautan reset kata sandi memakai email berbahasa Indonesia dan desain aplikasi.
     */
    public function sendPasswordResetNotification($token): void
    {
        Mail::to($this->email)
            ->send(new ResetPasswordKoperasi((string) $token, $this->email, $this->name));
    }

    public function hasPeran(string $slug): bool
    {
        if ($this->role === $slug) {
            return true;
        }

        if (! $this->exists) {
            return false;
        }

        return $this->roles()->where('slug', $slug)->exists();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasPeran('super_admin');
    }

    /**
     * Daftar izin gabungan semua peran pengguna.
     * Bila pengguna belum memiliki baris peran di database, dipakai peran dari config/akses.php.
     *
     * @return array<int, string>
     */
    public function izin(): array
    {
        if ($this->isSuperAdmin()) {
            return ['*'];
        }

        $roles = $this->exists ? $this->roles()->with('permissions')->get() : collect();

        if ($roles->isNotEmpty()) {
            $izin = $roles->flatMap(fn (Role $role) => $role->izinList())->unique()->values()->all();
        } else {
            $izin = config('akses.roles.'.$this->role.'.izin', []);
            $izin = is_array($izin) ? $izin : [];
        }

        if (in_array('users.manage', $izin, true)) {
            $izin = array_values(array_unique(array_merge($izin, ['users.view', 'roles.view', 'roles.manage'])));
        }

        return $izin;
    }

    public function hasPermission(string $izin): bool
    {
        $dimiliki = $this->izin();

        return in_array('*', $dimiliki, true) || in_array($izin, $dimiliki, true);
    }

    public function roleLabel(): string
    {
        if ($this->exists) {
            $nama = $this->roles()->pluck('nama')->all();
            if ($nama !== []) {
                return implode(', ', $nama);
            }
        }

        $label = config('akses.roles.'.$this->role.'.label');
        if ($label) {
            return $label;
        }

        if ($this->exists) {
            $namaRole = Role::query()->where('slug', $this->role)->value('nama');
            if ($namaRole) {
                return $namaRole;
            }
        }

        return (string) $this->role;
    }

    public function inisial(): string
    {
        $kata = preg_split('/\s+/', trim($this->name)) ?: [];
        $awal = '';
        foreach (array_slice($kata, 0, 2) as $k) {
            $awal .= mb_strtoupper(mb_substr($k, 0, 1));
        }

        return $awal !== '' ? $awal : 'U';
    }
}
