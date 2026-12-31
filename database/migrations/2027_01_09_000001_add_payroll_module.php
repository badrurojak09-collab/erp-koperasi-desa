<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('nama');
            $table->string('nip', 50)->nullable();
            $table->string('jabatan', 40)->default('karyawan');
            $table->string('unit', 120)->nullable();
            $table->date('tanggal_masuk');
            $table->date('tanggal_keluar')->nullable();
            $table->string('no_hp', 30)->nullable();
            $table->string('status', 15)->default('aktif');
            $table->string('npwp', 30)->nullable();
            $table->string('bank_nama', 100)->nullable();
            $table->string('bank_rekening', 50)->nullable();
            $table->decimal('gaji_pokok', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('salary_components', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->string('nama');
            $table->string('jenis', 30);
            $table->decimal('nominal_default', 15, 2)->default(0);
            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('urutan')->default(0);
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('employee_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('salary_component_id')->nullable()->constrained('salary_components')->nullOnDelete();
            $table->string('nama');
            $table->string('jenis', 30);
            $table->decimal('nominal', 15, 2)->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('salary_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('tanggal');
            $table->decimal('gaji_pokok_lama', 15, 2)->default(0);
            $table->decimal('gaji_pokok_baru', 15, 2)->default(0);
            $table->json('komponen_lama')->nullable();
            $table->json('komponen_baru')->nullable();
            $table->string('keterangan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payroll_periods', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->string('status', 15)->default('draf');
            $table->string('catatan')->nullable();
            $table->foreignId('dihitung_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dihitung_at')->nullable();
            $table->foreignId('difinalisasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('difinalisasi_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['bulan', 'tahun']);
            $table->index(['tahun', 'status']);
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->decimal('gaji_pokok', 15, 2)->default(0);
            $table->decimal('total_tunjangan_tetap', 15, 2)->default(0);
            $table->decimal('total_tunjangan_tidak_tetap', 15, 2)->default(0);
            $table->decimal('total_pendapatan', 15, 2)->default(0);
            $table->decimal('total_potongan', 15, 2)->default(0);
            $table->decimal('gaji_bersih', 15, 2)->default(0);
            $table->json('rincian_pendapatan')->nullable();
            $table->json('rincian_potongan')->nullable();
            $table->string('catatan')->nullable();
            $table->boolean('dibayar')->default(false);
            $table->date('tanggal_bayar')->nullable();
            $table->string('metode_pembayaran', 20)->nullable();
            $table->string('catatan_pembayaran')->nullable();
            $table->foreignId('dibayar_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dibayar_at')->nullable();
            $table->timestamps();
            $table->unique(['payroll_period_id', 'employee_id']);
        });

        Schema::create('payroll_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->foreignId('payroll_item_id')->unique()->constrained('payroll_items')->cascadeOnDelete();
            $table->string('nomor', 60)->unique();
            $table->date('tanggal');
            $table->string('metode', 20);
            $table->decimal('jumlah', 15, 2);
            $table->string('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_payments');
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('payroll_periods');
        Schema::dropIfExists('salary_histories');
        Schema::dropIfExists('employee_components');
        Schema::dropIfExists('salary_components');
        Schema::dropIfExists('employees');
    }
};
