<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->date('tanggal_keluar')->nullable()->after('status');
            $table->text('alasan_keluar')->nullable()->after('tanggal_keluar');
        });

        Schema::table('savings_transactions', function (Blueprint $table) {
            $table->json('rincian')->nullable()->after('keterangan');
        });

        Schema::create('member_closures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->string('nomor_penutupan', 30)->unique();
            $table->date('tanggal')->index();
            $table->decimal('total_simpanan', 15, 2)->default(0);
            $table->decimal('total_potongan', 15, 2)->default(0);
            $table->decimal('total_dikembalikan', 15, 2)->default(0);
            $table->json('rincian_simpanan')->nullable();
            $table->string('potongan_keterangan', 255)->nullable();
            $table->string('metode', 20)->default('tunai');
            $table->text('alasan')->nullable();
            $table->foreignId('savings_transaction_id')->nullable()->constrained('savings_transactions')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dibuka_kembali_at')->nullable();
            $table->text('alasan_aktivasi')->nullable();
            $table->foreignId('diaktifkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('loans', function (Blueprint $table) {
            $table->decimal('total_dicairkan', 15, 2)->default(0)->after('sisa_pokok');
        });

        DB::table('loans')->whereIn('status', ['berjalan', 'lunas'])->update(['total_dicairkan' => DB::raw('pokok')]);

        Schema::create('loan_disbursements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->string('nomor', 30)->unique();
            $table->date('tanggal')->index();
            $table->decimal('jumlah', 15, 2);
            $table->string('metode', 20)->default('tunai');
            $table->string('bukti_path', 255)->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('loan_collaterals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->string('nama', 150);
            $table->string('jenis', 50)->nullable();
            $table->decimal('estimasi_nilai', 15, 2)->default(0);
            $table->string('nomor_bukti', 100)->nullable();
            $table->text('keterangan')->nullable();
            $table->string('foto_path', 255)->nullable();
            $table->string('status', 20)->default('terpasang')->index();
            $table->date('tanggal_kembali')->nullable();
            $table->string('diterima_oleh', 150)->nullable();
            $table->text('catatan_pengembalian')->nullable();
            $table->foreignId('dikembalikan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('loan_collateral_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_collateral_id')->constrained('loan_collaterals')->cascadeOnDelete();
            $table->foreignId('dari_loan_id')->nullable()->constrained('loans')->nullOnDelete();
            $table->foreignId('ke_loan_id')->nullable()->constrained('loans')->nullOnDelete();
            $table->string('jenis', 20)->default('pengalihan');
            $table->date('tanggal')->index();
            $table->text('alasan');
            $table->text('catatan')->nullable();
            $table->foreignId('petugas_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('loan_restructurings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->date('tanggal')->index();
            $table->unsignedSmallInteger('tenor_lama');
            $table->unsignedSmallInteger('tenor_baru');
            $table->string('jenis_bunga_lama', 10);
            $table->string('jenis_bunga_baru', 10);
            $table->decimal('bunga_lama', 5, 2)->default(0);
            $table->decimal('bunga_baru', 5, 2)->default(0);
            $table->text('alasan');
            $table->text('catatan')->nullable();
            $table->string('status', 20)->default('menunggu')->index();
            $table->json('snapshot_sebelum')->nullable();
            $table->json('snapshot_sesudah')->nullable();
            $table->foreignId('diajukan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diputuskan_at')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->timestamps();
        });

        Schema::create('wa_messages', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 40)->index();
            $table->date('tanggal')->index();
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->foreignId('loan_id')->nullable()->constrained('loans')->nullOnDelete();
            $table->foreignId('loan_installment_id')->nullable()->constrained('loan_installments')->nullOnDelete();
            $table->string('nomor_tujuan', 20);
            $table->string('nama_penerima', 150)->nullable();
            $table->text('pesan');
            $table->string('referensi', 100)->nullable();
            $table->string('status', 20)->default('antre')->index();
            $table->timestamp('dikirim_at')->nullable();
            $table->foreignId('ditandai_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['jenis', 'referensi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_messages');
        Schema::dropIfExists('loan_restructurings');
        Schema::dropIfExists('loan_collateral_transfers');
        Schema::dropIfExists('loan_collaterals');
        Schema::dropIfExists('loan_disbursements');

        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn('total_dicairkan');
        });

        Schema::dropIfExists('member_closures');

        Schema::table('savings_transactions', function (Blueprint $table) {
            $table->dropColumn('rincian');
        });

        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn(['tanggal_keluar', 'alasan_keluar']);
        });
    }
};
