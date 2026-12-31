<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('office_items', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->string('nama', 150);
            $table->string('kategori', 30)->default('atk');
            $table->string('satuan', 40)->default('buah');
            $table->decimal('stok_minimum', 14, 2)->default(0);
            $table->decimal('stok', 14, 2)->default(0);
            $table->string('lokasi', 150)->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('kategori');
            $table->index('nama');
        });

        Schema::create('office_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->date('tanggal');
            $table->foreignId('item_id')->constrained('office_items')->restrictOnDelete();
            $table->decimal('jumlah', 14, 2);
            $table->decimal('harga_satuan', 18, 2)->nullable();
            $table->string('pemasok', 150)->nullable();
            $table->string('nomor_dokumen', 100)->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('tanggal');
            $table->index('item_id');
        });

        Schema::create('office_requests', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->date('tanggal');
            $table->string('unit', 100);
            $table->foreignId('item_id')->constrained('office_items')->restrictOnDelete();
            $table->decimal('jumlah', 14, 2);
            $table->text('keperluan');
            $table->string('status', 20)->default('diajukan');
            $table->text('alasan_penolakan')->nullable();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disetujui_at')->nullable();
            $table->foreignId('diserahkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diserahkan_at')->nullable();
            $table->string('nama_penerima', 150)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('tanggal');
            $table->index('status');
            $table->index('item_id');
        });

        Schema::create('office_issues', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->date('tanggal');
            $table->foreignId('item_id')->constrained('office_items')->restrictOnDelete();
            $table->decimal('jumlah', 14, 2);
            $table->string('penerima', 150);
            $table->string('keperluan', 500);
            $table->text('keterangan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('tanggal');
            $table->index('item_id');
        });

        Schema::create('office_stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->date('tanggal');
            $table->foreignId('item_id')->constrained('office_items')->restrictOnDelete();
            $table->decimal('stok_sistem', 14, 2)->default(0);
            $table->decimal('stok_fisik', 14, 2)->default(0);
            $table->decimal('selisih', 14, 2)->default(0);
            $table->text('alasan');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('tanggal');
            $table->index('item_id');
        });

        Schema::create('office_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->foreignId('item_id')->constrained('office_items')->restrictOnDelete();
            $table->string('jenis', 20);
            $table->string('nomor', 50)->nullable();
            $table->string('referensi_type', 150)->nullable();
            $table->unsignedBigInteger('referensi_id')->nullable();
            $table->decimal('jumlah_masuk', 14, 2)->default(0);
            $table->decimal('jumlah_keluar', 14, 2)->default(0);
            $table->decimal('stok_sebelum', 14, 2)->default(0);
            $table->decimal('stok_sesudah', 14, 2)->default(0);
            $table->string('keterangan', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('tanggal');
            $table->index(['item_id', 'tanggal']);
            $table->index(['referensi_type', 'referensi_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('office_stock_movements');
        Schema::dropIfExists('office_stock_adjustments');
        Schema::dropIfExists('office_issues');
        Schema::dropIfExists('office_requests');
        Schema::dropIfExists('office_receipts');
        Schema::dropIfExists('office_items');
    }
};
