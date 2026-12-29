<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_anggota', 30)->unique();
            $table->string('nik', 16)->unique();
            $table->string('nama', 120)->index();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->char('jenis_kelamin', 1)->default('L');
            $table->text('alamat')->nullable();
            $table->string('rt', 5)->nullable();
            $table->string('rw', 5)->nullable();
            $table->string('desa', 100)->nullable()->index();
            $table->string('kecamatan', 100)->nullable();
            $table->string('pekerjaan', 100)->nullable();
            $table->string('no_hp', 25)->nullable();
            $table->date('tanggal_masuk')->index();
            $table->string('status', 20)->default('aktif')->index();
            $table->string('foto_path', 2048)->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
