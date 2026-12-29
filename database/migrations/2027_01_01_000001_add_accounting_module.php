<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 150);
            $table->string('jenis', 20); // aset, kewajiban, ekuitas, pendapatan, beban
            $table->string('saldo_normal', 10)->default('debit'); // debit / kredit
            $table->boolean('is_kas')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->index('jenis');
        });

        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 30)->unique();
            $table->date('tanggal');
            $table->string('sumber', 30)->default('manual');
            $table->string('referensi', 60)->nullable();
            $table->string('referensi_type', 100)->nullable();
            $table->unsignedBigInteger('referensi_id')->nullable();
            $table->foreignId('jurnal_asal_id')->nullable()->constrained('journals')->nullOnDelete();
            $table->text('keterangan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('tanggal');
            $table->index(['referensi_type', 'referensi_id']);
            $table->index('sumber');
        });

        Schema::create('journal_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals')->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->decimal('debit', 18, 2)->default(0);
            $table->decimal('kredit', 18, 2)->default(0);
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->index('account_id');
        });

        Schema::create('period_closings', function (Blueprint $table) {
            $table->id();
            $table->integer('tahun')->unique();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('catatan', 500)->nullable();
            $table->foreignId('jurnal_penutup_id')->nullable()->constrained('journals')->nullOnDelete();
            $table->foreignId('ditutup_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('shu_distributions', function (Blueprint $table) {
            $table->id();
            $table->integer('tahun')->unique();
            $table->string('status', 20)->default('draft'); // draft / final
            $table->decimal('total_pendapatan', 18, 2)->default(0);
            $table->decimal('total_beban', 18, 2)->default(0);
            $table->decimal('total_shu', 18, 2)->default(0);
            $table->json('persen')->nullable();
            $table->json('hasil')->nullable();
            $table->foreignId('dihitung_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('difinalisasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('difinalisasi_at')->nullable();
            $table->string('catatan', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('shu_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shu_distribution_id')->constrained('shu_distributions')->cascadeOnDelete();
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('nama', 150);
            $table->string('nomor_anggota', 30)->nullable();
            $table->decimal('simpanan_pokok', 18, 2)->default(0);
            $table->decimal('simpanan_wajib', 18, 2)->default(0);
            $table->decimal('simpanan_sukarela', 18, 2)->default(0);
            $table->decimal('total_simpanan', 18, 2)->default(0);
            $table->decimal('partisipasi', 18, 2)->default(0);
            $table->decimal('jasa_modal', 18, 2)->default(0);
            $table->decimal('jasa_anggota', 18, 2)->default(0);
            $table->decimal('total', 18, 2)->default(0);
            $table->timestamps();

            $table->index('member_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shu_allocations');
        Schema::dropIfExists('shu_distributions');
        Schema::dropIfExists('period_closings');
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journals');
        Schema::dropIfExists('accounts');
    }
};
