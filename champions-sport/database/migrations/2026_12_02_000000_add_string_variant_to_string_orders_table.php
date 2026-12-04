<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('string_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('string_variant_id')->nullable()->after('string_type');
            $table->decimal('string_price', 12, 2)->default(0)->after('string_variant_id');

            $table->foreign('string_variant_id')
                ->references('id')->on('product_variants')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('string_orders', function (Blueprint $table) {
            $table->dropForeign(['string_variant_id']);
            $table->dropColumn(['string_variant_id', 'string_price']);
        });
    }
};