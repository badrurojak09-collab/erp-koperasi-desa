<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->string('jenis_bunga', 10)->default('flat')->after('bunga_persen');
            $table->string('tujuan', 255)->nullable()->after('jenis_bunga');
            $table->text('agunan')->nullable()->after('tujuan');
            $table->string('agunan_path', 255)->nullable()->after('agunan');
            $table->date('tanggal_pengajuan')->nullable()->after('tenor_bulan');
            $table->date('tanggal_mulai')->nullable()->after('tanggal_pengajuan');
            $table->decimal('total_bunga', 15, 2)->default(0)->after('sisa_pokok');
            $table->decimal('total_bayar', 15, 2)->default(0)->after('total_bunga');
            $table->unsignedBigInteger('diajukan_oleh')->nullable()->after('created_by');
            $table->unsignedBigInteger('diperiksa_oleh')->nullable();
            $table->timestamp('diperiksa_at')->nullable();
            $table->text('catatan_pemeriksaan')->nullable();
            $table->unsignedBigInteger('disetujui_oleh')->nullable();
            $table->timestamp('disetujui_at')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->unsignedBigInteger('diputuskan_oleh')->nullable();
            $table->timestamp('diputuskan_at')->nullable();

            $table->index('jenis_bunga');
            $table->index('tanggal_pengajuan');
        });

        // Lengkapi data pinjaman lama agar tetap tampil rapi di modul baru.
        $lama = DB::table('loans')->get(['id', 'pokok', 'tanggal_akad']);
        foreach ($lama as $baris) {
            DB::table('loans')->where('id', $baris->id)->update([
                'jenis_bunga' => 'flat',
                'tanggal_pengajuan' => $baris->tanggal_akad,
                'tanggal_mulai' => $baris->tanggal_akad,
                'total_bunga' => 0,
                'total_bayar' => $baris->pokok,
            ]);
        }

        Schema::create('loan_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->unsignedSmallInteger('ke');
            $table->date('tanggal_jatuh_tempo')->index();
            $table->decimal('pokok', 15, 2);
            $table->decimal('bunga', 15, 2)->default(0);
            $table->decimal('total', 15, 2);
            $table->decimal('pokok_dibayar', 15, 2)->default(0);
            $table->decimal('bunga_dibayar', 15, 2)->default(0);
            $table->decimal('denda', 15, 2)->default(0);
            $table->decimal('denda_dibayar', 15, 2)->default(0);
            $table->string('status', 20)->default('belum')->index(); // belum, lunas, terlambat
            $table->timestamps();

            $table->unique(['loan_id', 'ke']);
        });

        Schema::create('loan_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->string('nomor_kwitansi', 30)->unique();
            $table->date('tanggal_bayar')->index();
            $table->string('jenis', 20)->default('angsuran'); // angsuran, pelunasan
            $table->decimal('jumlah', 15, 2);
            $table->decimal('pokok_dibayar', 15, 2)->default(0);
            $table->decimal('bunga_dibayar', 15, 2)->default(0);
            $table->decimal('denda_dibayar', 15, 2)->default(0);
            $table->string('keterangan', 255)->nullable();
            $table->json('rincian')->nullable();
            $table->string('status', 20)->default('sah')->index(); // sah, dibatalkan
            $table->text('alasan_pembatalan')->nullable();
            $table->unsignedBigInteger('dibatalkan_oleh')->nullable();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_payments');
        Schema::dropIfExists('loan_installments');

        Schema::table('loans', function (Blueprint $table) {
            $table->dropIndex(['jenis_bunga']);
            $table->dropIndex(['tanggal_pengajuan']);
            $table->dropColumn([
                'jenis_bunga', 'tujuan', 'agunan', 'agunan_path', 'tanggal_pengajuan', 'tanggal_mulai',
                'total_bunga', 'total_bayar', 'diajukan_oleh', 'diperiksa_oleh', 'diperiksa_at',
                'catatan_pemeriksaan', 'disetujui_oleh', 'disetujui_at', 'alasan_penolakan',
                'diputuskan_oleh', 'diputuskan_at',
            ]);
        });
    }
};
