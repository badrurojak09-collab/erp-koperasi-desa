<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel dasar untuk dasbor dan modul Pinjaman (potongan berikutnya).
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->string('nomor_pinjaman', 30)->unique();
            $table->decimal('pokok', 15, 2);
            $table->decimal('bunga_persen', 5, 2)->default(12);
            $table->unsignedSmallInteger('tenor_bulan')->default(12);
            $table->decimal('sisa_pokok', 15, 2)->default(0);
            $table->string('status', 20)->default('berjalan')->index(); // berjalan, lunas, macet
            $table->date('tanggal_akad')->index();
            $table->string('keterangan', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
