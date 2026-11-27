<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('string_orders', function (Blueprint $table) {
            $table->id();
            $table->string('customer_name');
            $table->string('customer_phone', 20);
            $table->string('racket_name');
            $table->string('string_type');
            $table->unsignedTinyInteger('tension');
            $table->dateTime('received_at');
            $table->dateTime('estimated_at');
            $table->enum('status', ['antre', 'dikerjakan', 'selesai', 'diambil'])->default('antre');
            $table->text('note')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->dateTime('picked_up_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('customer_phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('string_orders');
    }
};