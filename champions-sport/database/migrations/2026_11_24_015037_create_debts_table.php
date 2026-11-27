<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('debts', function (Blueprint $table) {
        $table->id();
        $table->foreignId('sale_id')->constrained('sales')->onDelete('cascade');
        $table->string('customer_name');
        $table->string('customer_phone')->nullable();
        $table->decimal('amount', 12, 2);
        $table->enum('status', ['belum_dibayar', 'lunas'])->default('belum_dibayar');
        $table->date('due_date')->nullable();
        $table->timestamps();
    });
}
    public function down(): void
    {
        Schema::dropIfExists('debts');
    }
};
