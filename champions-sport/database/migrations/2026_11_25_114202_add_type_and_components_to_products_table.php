<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'type')) {
                $table->enum('type', ['barang','paket','jasa'])->default('barang')->after('name');
            }
            if (!Schema::hasColumn('products', 'min_stock')) {
                $table->integer('min_stock')->default(3)->after('base_price');
            }
            if (!Schema::hasColumn('products', 'is_visible')) {
                $table->boolean('is_visible')->default(true)->after('description');
            }
        });

        // MENGGUNAKAN NAMA TABEL product_package_items
        if (!Schema::hasTable('product_package_items')) {
            Schema::create('product_package_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('package_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('component_id')->constrained('products')->cascadeOnDelete();
                $table->integer('qty')->default(1);
                $table->timestamps();
                $table->unique(['package_id', 'component_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_package_items');
    }
};