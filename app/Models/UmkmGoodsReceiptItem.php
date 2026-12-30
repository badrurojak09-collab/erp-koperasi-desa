<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UmkmGoodsReceiptItem extends Model
{
    protected $table = 'umkm_goods_receipt_items';

    protected $fillable = [
        'receipt_id', 'product_id', 'nama_barang', 'kategori', 'satuan',
        'qty', 'harga_modal', 'harga_jual', 'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:2',
            'harga_modal' => 'decimal:2',
            'harga_jual' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(UmkmGoodsReceipt::class, 'receipt_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(UmkmProduct::class, 'product_id');
    }
}
