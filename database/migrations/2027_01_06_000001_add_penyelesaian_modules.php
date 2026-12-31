<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('harga_modal', 15, 2)->default(0)->after('harga_beli');
            $table->unsignedBigInteger('umkm_product_id')->nullable()->after('business_unit_id');
            $table->unique('umkm_product_id');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->decimal('harga_modal', 15, 2)->default(0)->after('harga');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->decimal('total_hpp', 15, 2)->default(0)->after('total');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->string('modul', 40)->nullable()->index()->after('aksi');
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex(['modul']);
            $table->dropColumn('modul');
        });
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn('total_hpp');
        });
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn('harga_modal');
        });
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['umkm_product_id']);
            $table->dropColumn(['harga_modal', 'umkm_product_id']);
        });
    }
};
