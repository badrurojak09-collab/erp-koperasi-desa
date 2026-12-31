<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_types', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->string('nama', 100);
            $table->string('kode_klasifikasi', 30)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('letter_templates', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->string('nama', 100);
            $table->string('jenis_kode', 50)->nullable()->index();
            $table->string('perihal', 255)->nullable();
            $table->longText('isi')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('outgoing_letters', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 100)->unique();
            $table->unsignedInteger('nomor_urut');
            $table->unsignedSmallInteger('tahun')->index();
            $table->string('jenis', 50)->index();
            $table->string('kode_klasifikasi', 30)->nullable();
            $table->date('tanggal_surat')->index();
            $table->string('perihal', 255);
            $table->string('tujuan_tipe', 20)->default('lainnya');
            $table->string('tujuan', 255);
            $table->longText('isi');
            $table->text('tembusan')->nullable();
            $table->unsignedBigInteger('penandatangan_id')->nullable();
            $table->string('penandatangan_nama', 120);
            $table->string('penandatangan_jabatan', 120);
            $table->string('penandatangan_nip', 50)->nullable();
            $table->string('lampiran_path', 255)->nullable();
            $table->string('lampiran_nama', 255)->nullable();
            $table->string('status', 20)->default('draf')->index();
            $table->date('tanggal_kirim')->nullable();
            $table->timestamp('ditandatangani_at')->nullable();
            $table->unsignedBigInteger('ditandatangani_oleh')->nullable();
            $table->boolean('arsip_permanen')->default(false);
            $table->date('retensi_sampai')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['tahun', 'jenis', 'nomor_urut']);
        });

        Schema::create('incoming_letters', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_agenda', 100)->unique();
            $table->unsignedInteger('nomor_urut');
            $table->unsignedSmallInteger('tahun')->index();
            $table->date('tanggal_terima')->index();
            $table->string('jenis_kode', 50)->nullable()->index();
            $table->string('pengirim', 200);
            $table->string('nomor_surat', 100);
            $table->date('tanggal_surat');
            $table->string('perihal', 255);
            $table->text('ringkasan')->nullable();
            $table->string('berkas_path', 255)->nullable();
            $table->string('berkas_nama', 255)->nullable();
            $table->string('status_disposisi', 20)->default('baru')->index();
            $table->boolean('arsip_permanen')->default(false);
            $table->date('retensi_sampai')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['tahun', 'nomor_urut']);
        });

        Schema::create('letter_dispositions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incoming_letter_id')->constrained('incoming_letters')->cascadeOnDelete();
            $table->foreignId('penerima_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('instruksi');
            $table->string('status', 20)->default('baru')->index();
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('letter_dispositions');
        Schema::dropIfExists('incoming_letters');
        Schema::dropIfExists('outgoing_letters');
        Schema::dropIfExists('letter_templates');
        Schema::dropIfExists('letter_types');
    }
};
