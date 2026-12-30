<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UmkmPartner extends Model
{
    protected $table = 'umkm_partners';

    protected $fillable = [
        'nama_umkm', 'nama_pemilik', 'alamat', 'desa', 'rt', 'rw', 'no_hp',
        'jenis_usaha', 'keterangan', 'aktif', 'created_by',
    ];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    public function products(): HasMany
    {
        return $this->hasMany(UmkmProduct::class, 'umkm_id');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(UmkmGoodsReceipt::class, 'umkm_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(UmkmPayment::class, 'umkm_id');
    }

    public function alamatLengkap(): string
    {
        return collect([
            $this->alamat,
            $this->desa ? 'Desa '.$this->desa : '',
            ($this->rt || $this->rw) ? 'RT '.($this->rt ?: '-').' / RW '.($this->rw ?: '-') : '',
        ])->filter()->implode(', ');
    }

    public function totalBelanja(): float
    {
        return round((float) $this->receipts->sum('total'), 2);
    }

    public function totalUtang(): float
    {
        $this->loadMissing('receipts.payments');

        return round((float) $this->receipts->sum(fn (UmkmGoodsReceipt $r) => $r->sisa()), 2);
    }
}
