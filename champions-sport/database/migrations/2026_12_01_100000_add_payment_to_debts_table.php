<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('debts', function (Blueprint $table) {
            $table->enum('paid_method', ['tunai', 'qris'])->nullable()->after('status');
            $table->timestamp('paid_at')->nullable()->after('paid_method');
            // order_id Midtrans untuk pelunasan (unik per percobaan, bukan invoice sale)
            $table->string('pay_order_id', 64)->nullable()->unique()->after('paid_at');
            $table->text('pay_qr_url')->nullable()->after('pay_order_id');
            $table->timestamp('pay_expires_at')->nullable()->after('pay_qr_url');
        });
    }

    public function down(): void
    {
        Schema::table('debts', function (Blueprint $table) {
            $table->dropUnique(['pay_order_id']);
            $table->dropColumn(['paid_method', 'paid_at', 'pay_order_id', 'pay_qr_url', 'pay_expires_at']);
        });
    }
};