<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Jasa boleh tanpa kategori
        DB::statement('ALTER TABLE products MODIFY category_id BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        // Gagal kalau sudah ada produk dengan category_id NULL (jasa tanpa kategori)
        DB::statement('ALTER TABLE products MODIFY category_id BIGINT UNSIGNED NOT NULL');
    }
};