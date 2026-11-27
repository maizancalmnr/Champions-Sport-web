<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMutation;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat Kategori
        $raket = Category::create(['name' => 'Raket', 'slug' => 'raket']);
        $senar = Category::create(['name' => 'Senar', 'slug' => 'senar']);
        $grip = Category::create(['name' => 'Grip', 'slug' => 'grip']);

        // 2. Buat Produk (Barang)
        $p1 = Product::create([
            'category_id' => $raket->id,
            'name' => 'Yonex Astrox 88D Pro',
            'slug' => 'yonex-astrox-88d-pro',
            'type' => 'barang',
            'base_price' => 2850000,
            'min_stock' => 2,
            'description' => 'Raket legendaris untuk pemain ganda.'
        ]);

        // 3. Buat Varian Produk
        $v1 = ProductVariant::create([
            'product_id' => $p1->id,
            'name' => '4U - G5',
            'stock' => 5,
            'min_stock' => 2,
        ]);

        // 4. Catat Stok Awal (Mutasi)
        StockMutation::create([
            'product_id' => $p1->id,
            'product_variant_id' => $v1->id,
            'type' => 'initial',
            'quantity' => 5,
            'stock_before' => 0,
            'stock_after' => 5,
            'note' => 'Stok awal sistem'
        ]);

        // Contoh Produk 2 (Senar)
        $p2 = Product::create([
            'category_id' => $senar->id,
            'name' => 'Senar Yonex BG65',
            'slug' => 'senar-yonex-bg65',
            'type' => 'barang',
            'base_price' => 45000,
            'min_stock' => 5,
        ]);

        $v2 = ProductVariant::create([
            'product_id' => $p2->id,
            'name' => 'Warna Putih',
            'stock' => 10,
            'min_stock' => 5,
        ]);

        StockMutation::create([
            'product_id' => $p2->id,
            'product_variant_id' => $v2->id,
            'type' => 'initial',
            'quantity' => 10,
            'stock_before' => 0,
            'stock_after' => 10,
            'note' => 'Stok awal sistem'
        ]);
    }
}