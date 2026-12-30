<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('umkm_partners', function (Blueprint $table) {
            $table->id();
            $table->string('nama_umkm', 150);
            $table->string('nama_pemilik', 120);
            $table->string('alamat', 255)->nullable();
            $table->string('desa', 100)->nullable();
            $table->string('rt', 5)->nullable();
            $table->string('rw', 5)->nullable();
            $table->string('no_hp', 25)->nullable();
            $table->string('jenis_usaha', 100)->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('umkm_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('umkm_id')->nullable()->constrained('umkm_partners')->nullOnDelete();
            $table->string('nama', 150)->index();
            $table->string('kategori', 80)->nullable();
            $table->string('satuan', 20)->default('pcs');
            $table->decimal('stok', 15, 2)->default(0);
            $table->decimal('harga_modal_terakhir', 15, 2)->default(0);
            $table->decimal('harga_modal_rata', 15, 2)->default(0);
            $table->decimal('harga_jual', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('umkm_goods_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 30)->unique();
            $table->date('tanggal')->index();
            $table->foreignId('umkm_id')->constrained('umkm_partners')->restrictOnDelete();
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('bayar_langsung', 15, 2)->default(0);
            $table->string('metode_bayar', 20)->nullable(); // tunai, transfer
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('umkm_goods_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->constrained('umkm_goods_receipts')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('umkm_products')->nullOnDelete();
            $table->string('nama_barang', 150);
            $table->string('kategori', 80)->nullable();
            $table->string('satuan', 20)->default('pcs');
            $table->decimal('qty', 15, 2)->default(0);
            $table->decimal('harga_modal', 15, 2)->default(0);
            $table->decimal('harga_jual', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('umkm_payments', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_kwitansi', 30)->unique();
            $table->foreignId('receipt_id')->constrained('umkm_goods_receipts')->restrictOnDelete();
            $table->foreignId('umkm_id')->constrained('umkm_partners')->restrictOnDelete();
            $table->date('tanggal')->index();
            $table->decimal('jumlah', 15, 2)->default(0);
            $table->string('metode', 20)->default('tunai'); // tunai, transfer
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('umkm_stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('umkm_products')->cascadeOnDelete();
            $table->date('tanggal')->index();
            $table->decimal('stok_sebelum', 15, 2)->default(0);
            $table->decimal('stok_fisik', 15, 2)->default(0);
            $table->decimal('selisih', 15, 2)->default(0);
            $table->string('catatan', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('umkm_stock_opnames');
        Schema::dropIfExists('umkm_payments');
        Schema::dropIfExists('umkm_goods_receipt_items');
        Schema::dropIfExists('umkm_goods_receipts');
        Schema::dropIfExists('umkm_products');
        Schema::dropIfExists('umkm_partners');
    }
};
