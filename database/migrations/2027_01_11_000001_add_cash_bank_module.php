<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->unique()->constrained('accounts')->cascadeOnDelete();
            $table->boolean('tampil_di_menu')->default(true);
            $table->string('nomor_rekening', 50)->nullable();
            $table->string('nama_pemilik', 150)->nullable();
            $table->string('bank', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('cash_transfers', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->date('tanggal');
            $table->foreignId('dari_account_id')->constrained('accounts')->restrictOnDelete();
            $table->foreignId('ke_account_id')->constrained('accounts')->restrictOnDelete();
            $table->decimal('jumlah', 18, 2)->default(0);
            $table->string('keterangan', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('tanggal');
        });

        Schema::create('bank_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 50)->unique();
            $table->foreignId('account_id')->constrained('accounts')->restrictOnDelete();
            $table->date('tanggal');
            $table->date('tanggal_rekening_koran')->nullable();
            $table->decimal('saldo_buku', 18, 2)->default(0);
            $table->decimal('saldo_bank', 18, 2)->default(0);
            $table->decimal('selisih', 18, 2)->default(0);
            $table->text('catatan')->nullable();
            $table->string('status', 20)->default('draf');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diselesaikan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diselesaikan_at')->nullable();
            $table->timestamps();

            $table->index(['account_id', 'tanggal']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_reconciliations');
        Schema::dropIfExists('cash_transfers');
        Schema::dropIfExists('cash_bank_accounts');
    }
};
