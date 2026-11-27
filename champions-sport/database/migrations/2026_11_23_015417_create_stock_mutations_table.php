<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_mutations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()
                  ->constrained()->cascadeOnDelete();

            $table->enum('type', ['initial', 'in', 'opname', 'sale', 'package', 'return'])
                  ->index();

            $table->integer('quantity');
            $table->integer('stock_before');
            $table->integer('stock_after');

            $table->decimal('unit_cost', 14, 2)->nullable();
            $table->string('supplier_name')->nullable();
            $table->decimal('total_bill', 14, 2)->nullable();
            $table->date('due_date')->nullable()->index();

            $table->text('reason')->nullable();

            $table->nullableMorphs('reference');

            $table->foreignId('user_id')->nullable()
                  ->constrained('users')->nullOnDelete();

            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'product_variant_id']);
            $table->index(['type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_mutations');
    }
};