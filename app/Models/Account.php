<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Account extends Model
{
    protected $fillable = [
        'kode',
        'nama',
        'jenis',
        'saldo_normal',
        'is_kas',
        'is_active',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'is_kas' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public static function daftarJenis(): array
    {
        return [
            'aset' => 'Aset',
            'kewajiban' => 'Kewajiban',
            'ekuitas' => 'Ekuitas',
            'pendapatan' => 'Pendapatan',
            'beban' => 'Beban',
        ];
    }

    public static function daftarSaldoNormal(): array
    {
        return [
            'debit' => 'Debit',
            'kredit' => 'Kredit',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(JournalLine::class);
    }

    public function cashSetting(): HasOne
    {
        return $this->hasOne(CashBankAccount::class, 'account_id');
    }

    public function jenisLabel(): string
    {
        return static::daftarJenis()[$this->jenis] ?? ucfirst((string) $this->jenis);
    }

    public function saldoNormalLabel(): string
    {
        return static::daftarSaldoNormal()[$this->saldo_normal] ?? ucfirst((string) $this->saldo_normal);
    }

    public function adalahNeraca(): bool
    {
        return in_array($this->jenis, ['aset', 'kewajiban', 'ekuitas'], true);
    }

    public function adalahLabaRugi(): bool
    {
        return in_array($this->jenis, ['pendapatan', 'beban'], true);
    }
}
