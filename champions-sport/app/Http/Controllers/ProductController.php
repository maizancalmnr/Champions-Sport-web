<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;

class ProductController extends Controller
{
    public function index()
    {
        // Mengambil semua produk beserta kategorinya dan variannya
        $products = Product::with(['category', 'variants'])->where('is_active', true)->get();
        
        // Mengambil semua kategori untuk menu filter (jika ada)
        $categories = Category::all();

        // Mengirim data ke view 'katalog'
        return view('katalog', compact('products', 'categories'));
    }
}