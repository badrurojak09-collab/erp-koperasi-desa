<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RatPreparation extends Model
{
    protected $fillable = ['tahun', 'judul', 'tanggal_rat', 'tempat', 'status', 'catatan', 'created_by'];

    protected function casts(): array
    {
        return ['tanggal_rat' => 'date', 'tahun' => 'integer'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function statusLabel(): string
    {
        return ['draf' => 'Draf', 'siap' => 'Siap', 'terlaksana' => 'Terlaksana'][$this->status] ?? ucfirst((string) $this->status);
    }
}
