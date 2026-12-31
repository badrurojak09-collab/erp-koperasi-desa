<?php

namespace App\Models;

use App\Support\ActivityLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'aksi',
        'modul',
        'deskripsi',
        'subject_type',
        'subject_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function modulLabel(): string
    {
        return ActivityLogger::daftarModul()[$this->modul] ?? ucfirst((string) ($this->modul ?: 'umum'));
    }
}
