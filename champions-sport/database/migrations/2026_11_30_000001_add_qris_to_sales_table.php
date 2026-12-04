<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah 'qris' ke enum payment_method (MySQL)
        DB::statement(
            "ALTER TABLE sales MODIFY payment_method ENUM('cash','transfer','piutang','qris') NOT NULL DEFAULT 'cash'"
        );

        // 2. Kolom untuk alur pembayaran lewat gateway
        Schema::table('sales', function (Blueprint $table) {
            // Transaksi lama otomatis dianggap 'paid'
            $table->enum('payment_status', ['pending', 'paid', 'expired', 'cancelled'])
                ->default('paid')
                ->after('payment_method');
            $table->string('gateway_reference')->nullable()->after('payment_status');
            $table->text('qr_string')->nullable()->after('gateway_reference');
            $table->timestamp('expires_at')->nullable()->after('qr_string');
            $table->timestamp('paid_at')->nullable()->after('expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn([
                'payment_status',
                'gateway_reference',
                'qr_string',
                'expires_at',
                'paid_at',
            ]);
        });

        // Transaksi qris dikembalikan jadi cash supaya enum lama bisa dipasang lagi
        DB::table('sales')->where('payment_method', 'qris')->update(['payment_method' => 'cash']);
        DB::statement(
            "ALTER TABLE sales MODIFY payment_method ENUM('cash','transfer','piutang') NOT NULL DEFAULT 'cash'"
        );
    }
};