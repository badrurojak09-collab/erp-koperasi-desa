<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('savings_transactions', function (Blueprint $table) {
            $table->string('nomor_transaksi', 30)->nullable()->after('id');
            $table->string('status', 20)->default('sah')->after('keterangan');
            $table->unsignedBigInteger('koreksi_dari_id')->nullable()->after('status');
            $table->index('status');
            $table->index('koreksi_dari_id');
        });

        // Beri nomor transaksi untuk data lama (bila ada) sebelum pasang indeks unik.
        $nomorUrut = [];
        $lama = DB::table('savings_transactions')->orderBy('tanggal')->orderBy('id')->get(['id', 'tanggal']);

        foreach ($lama as $baris) {
            $tahun = (int) substr((string) $baris->tanggal, 0, 4) ?: (int) date('Y');
            $nomorUrut[$tahun] = ($nomorUrut[$tahun] ?? 0) + 1;
            $nomor = 'SIM-'.$tahun.'-'.str_pad((string) $nomorUrut[$tahun], 6, '0', STR_PAD_LEFT);

            DB::table('savings_transactions')->where('id', $baris->id)->update([
                'nomor_transaksi' => $nomor,
                'status' => 'sah',
            ]);
        }

        Schema::table('savings_transactions', function (Blueprint $table) {
            $table->unique('nomor_transaksi');
        });

        Schema::create('savings_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('savings_transaction_id')->constrained('savings_transactions')->cascadeOnDelete();
            $table->string('tipe', 20); // pembatalan, koreksi
            $table->text('alasan');
            $table->json('data_baru')->nullable();
            $table->string('status', 20)->default('menunggu')->index(); // menunggu, disetujui, ditolak
            $table->foreignId('diajukan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diputuskan_at')->nullable();
            $table->text('catatan_keputusan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('savings_corrections');

        Schema::table('savings_transactions', function (Blueprint $table) {
            $table->dropUnique(['nomor_transaksi']);
            $table->dropIndex(['status']);
            $table->dropIndex(['koreksi_dari_id']);
            $table->dropColumn(['nomor_transaksi', 'status', 'koreksi_dari_id']);
        });
    }
};
