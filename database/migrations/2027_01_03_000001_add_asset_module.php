<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_categories', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 120);
            $table->unsignedSmallInteger('umur_ekonomis')->default(5); // tahun
            $table->string('metode', 20)->default('garis_lurus'); // garis_lurus, saldo_menurun
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_category_id')->constrained('asset_categories')->restrictOnDelete();
            $table->string('kode', 30)->unique();
            $table->string('nama', 150);
            $table->date('tanggal_perolehan')->index();
            $table->decimal('harga_perolehan', 15, 2)->default(0);
            $table->decimal('nilai_sisa', 15, 2)->default(0);
            $table->unsignedSmallInteger('umur_ekonomis')->default(5);
            $table->string('metode', 20)->default('garis_lurus');
            $table->string('lokasi', 150)->nullable();
            $table->string('penanggung_jawab', 120)->nullable();
            $table->string('status', 20)->default('aktif'); // aktif, dijual, dihapus, rusak
            $table->string('keterangan', 255)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('asset_depreciations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->string('periode', 7)->index(); // YYYY-MM
            $table->date('tanggal');
            $table->decimal('beban', 15, 2)->default(0);
            $table->decimal('akumulasi', 15, 2)->default(0);
            $table->decimal('nilai_buku', 15, 2)->default(0);
            $table->unsignedBigInteger('journal_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['asset_id', 'periode']);
        });

        Schema::create('asset_mutations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->date('tanggal')->index();
            $table->string('jenis', 20); // perbaikan, pindah_lokasi, disposal
            $table->string('keterangan', 255)->nullable();
            $table->decimal('biaya', 15, 2)->nullable();
            $table->string('lokasi_baru', 150)->nullable();
            $table->decimal('nilai_jual', 15, 2)->nullable();
            $table->unsignedBigInteger('journal_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_mutations');
        Schema::dropIfExists('asset_depreciations');
        Schema::dropIfExists('assets');
        Schema::dropIfExists('asset_categories');
    }
};
