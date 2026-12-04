<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('string_orders', function (Blueprint $table) {
            // Biaya jasa per pesanan (pesanan lama = 0)
            $table->decimal('price', 12, 2)->default(0)->after('tension');

            // Pesanan lama otomatis 'lunas' supaya tidak tiba-tiba merah semua
            $table->enum('payment_status', ['belum_lunas', 'lunas'])
                ->default('lunas')
                ->after('status');

            // Tautan ke transaksi di tabel sales (terisi saat dibayar)
            $table->unsignedBigInteger('sale_id')->nullable()->after('user_id');
            $table->foreign('sale_id')
                ->references('id')->on('sales')
                ->nullOnDelete();
        });

        // Pesanan baru dari sini dianggap belum lunas sampai dibayar
        DB::statement("ALTER TABLE string_orders MODIFY payment_status ENUM('belum_lunas','lunas') NOT NULL DEFAULT 'belum_lunas'");
    }

    public function down(): void
    {
        Schema::table('string_orders', function (Blueprint $table) {
            $table->dropForeign(['sale_id']);
            $table->dropColumn(['price', 'payment_status', 'sale_id']);
        });
    }
};