<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->string('merek_tipe', 100)->nullable()->after('nama');
            $table->string('nomor_polisi', 30)->nullable()->after('merek_tipe');
        });

        Schema::create('asset_trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->string('nomor', 30)->unique();
            $table->date('tanggal_keluar')->index();
            $table->string('jam_keluar', 5);
            $table->date('tanggal_kembali')->nullable();
            $table->string('jam_kembali', 5)->nullable();
            $table->string('tujuan', 150);
            $table->text('keperluan');
            $table->string('driver_nama', 120);
            $table->decimal('km_berangkat', 12, 2)->nullable();
            $table->decimal('km_kembali', 12, 2)->nullable();
            $table->decimal('jarak_tempuh', 12, 2)->nullable();
            $table->decimal('biaya', 15, 2)->nullable();
            $table->text('keterangan')->nullable();
            $table->string('ketua_nama', 120)->nullable();
            $table->string('manager_nama', 120)->nullable();
            $table->string('status', 15)->default('jalan')->index(); // jalan, selesai
            $table->timestamp('selesai_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_trips');

        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn(['merek_tipe', 'nomor_polisi']);
        });
    }
};
