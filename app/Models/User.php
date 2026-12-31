<?php

namespace App\Models;

use App\Mail\ResetPasswordKoperasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
        'password',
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

    /**
     * Kirim tautan reset kata sandi memakai email berbahasa Indonesia dan desain aplikasi.
     */
    public function sendPasswordResetNotification($token): void
    {
        Mail::to($this->email)
            ->send(new ResetPasswordKoperasi((string) $token, $this->email, $this->name));
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    /**
     * Daftar izin yang dimiliki pengguna, diambil dari config/akses.php.
     *
     * @return array<int, string>
     */
    public function izin(): array
    {
        $izin = config('akses.roles.'.$this->role.'.izin', []);

        return is_array($izin) ? $izin : [];
    }

    public function hasPermission(string $izin): bool
    {
        $dimiliki = $this->izin();

        return in_array('*', $dimiliki, true) || in_array($izin, $dimiliki, true);
    }

    public function roleLabel(): string
    {
        return config('akses.roles.'.$this->role.'.label', $this->role);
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
