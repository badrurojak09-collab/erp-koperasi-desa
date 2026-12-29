<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    public static function catat(string $aksi, string $deskripsi, ?Model $subjek = null, ?int $userId = null): ActivityLog
    {
        return ActivityLog::create([
            'user_id' => $userId ?? auth()->id(),
            'aksi' => $aksi,
            'deskripsi' => $deskripsi,
            'subject_type' => $subjek ? $subjek->getMorphClass() : null,
            'subject_id' => $subjek?->getKey(),
        ]);
    }
}
