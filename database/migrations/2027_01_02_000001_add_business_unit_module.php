<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_units', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 120);
            $table->string('jenis', 30)->default('toko'); // toko, sembako, jasa, lainnya
            $table->string('lokasi', 150)->nullable();
            $table->string('penanggung_jawab', 120)->nullable();
            $table->boolean('aktif')->default(true);
            $table->string('keterangan', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_unit_id')->constrained('business_units')->cascadeOnDelete();
            $table->string('kode', 30)->unique();
            $table->string('nama', 150);
            $table->string('satuan', 20)->default('pcs');
            $table->decimal('harga_beli', 15, 2)->default(0);
            $table->decimal('harga_jual', 15, 2)->default(0);
            $table->decimal('stok', 15, 2)->default(0);
            $table->decimal('stok_minimum', 15, 2)->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['business_unit_id', 'aktif']);
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_unit_id')->constrained('business_units')->cascadeOnDelete();
            $table->string('nomor', 30)->unique();
            $table->date('tanggal')->index();
            $table->string('supplier', 150)->nullable();
            $table->decimal('total', 15, 2)->default(0);
            $table->string('keterangan', 255)->nullable();
            $table->string('status', 20)->default('sah');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained('purchases')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('nama_produk', 150);
            $table->decimal('qty', 15, 2);
            $table->decimal('harga', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_unit_id')->constrained('business_units')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->date('tanggal')->index();
            $table->string('jenis', 10)->default('masuk'); // masuk, keluar
            $table->decimal('qty', 15, 2);
            $table->decimal('stok_sebelum', 15, 2)->default(0);
            $table->decimal('stok_sesudah', 15, 2)->default(0);
            $table->string('alasan', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_unit_id')->constrained('business_units')->cascadeOnDelete();
            $table->string('nomor', 30)->unique();
            $table->date('tanggal')->index();
            $table->string('nama_pembeli', 100)->nullable();
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('bayar', 15, 2)->default(0);
            $table->decimal('kembalian', 15, 2)->default(0);
            $table->string('status', 20)->default('sah'); // sah, void
            $table->string('alasan_void', 255)->nullable();
            $table->unsignedBigInteger('void_by')->nullable();
            $table->timestamp('void_at')->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('nama_produk', 150);
            $table->string('satuan', 20)->nullable();
            $table->decimal('qty', 15, 2);
            $table->decimal('harga', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });

        Schema::create('cash_deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_unit_id')->constrained('business_units')->cascadeOnDelete();
            $table->string('nomor', 30)->unique();
            $table->date('tanggal')->index();
            $table->decimal('jumlah', 15, 2);
            $table->string('keterangan', 255)->nullable();
            $table->string('status', 20)->default('sah');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('rat_preparations', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
            $table->string('judul', 180)->nullable();
            $table->date('tanggal_rat')->nullable();
            $table->string('tempat', 150)->nullable();
            $table->string('status', 20)->default('draf'); // draf, siap, terlaksana
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rat_preparations');
        Schema::dropIfExists('cash_deposits');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('products');
        Schema::dropIfExists('business_units');
    }
};
