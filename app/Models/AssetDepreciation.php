<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssetDepreciation extends Model
{
    protected $fillable = ['asset_id', 'periode', 'tanggal', 'beban', 'akumulasi', 'nilai_buku', 'journal_id', 'created_by'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'beban' => 'decimal:2', 'akumulasi' => 'decimal:2', 'nilai_buku' => 'decimal:2'];
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class);
    }
}
