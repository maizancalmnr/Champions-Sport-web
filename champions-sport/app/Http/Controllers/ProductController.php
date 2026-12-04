<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;

class ProductController extends Controller
{
    public function index()
    {
        // Tampil di katalog = produk AKTIF dan centang "Tampilkan di katalog" aktif.
        // Jasa selalu is_visible = false (di-set AdminProductController), jadi
        // otomatis tidak muncul di sini.
        $products = Product::with(['category', 'variants'])
            ->where('is_active', true)
            ->where('is_visible', true)
            ->orderByDesc('id')
            ->get();

        $katalogData = $products->map(function ($p) {
            $imgUrl = null;
            if ($p->image_path) {
                $publicPath = public_path('storage/' . $p->image_path);
                if (file_exists($publicPath)) {
                    $imgUrl = asset('storage/' . $p->image_path);
                }
            }

            return [
                'id'    => $p->id,
                'nama'  => $p->name,
                'kat'   => $p->category ? $p->category->name : 'Tanpa kategori',
                'desc'  => (string) $p->description,
                'harga' => (float) $p->base_price,
                'stok'  => (int) $p->variants->sum('stock'),
                'img'   => $imgUrl,
            ];
        })->values()->toArray();

        $categories = Category::where('is_active', true)
            ->where('name', '!=', 'Jasa')
            ->orderBy('id')
            ->pluck('name');

        return view('katalog', compact('katalogData', 'categories'));
    }

    public function beranda()
    {
        // Beranda = 4 produk terbaru yang aktif dan tampil di katalog (jasa otomatis tidak ikut).
        $products = Product::with(['category', 'variants'])
            ->where('is_active', true)
            ->where('is_visible', true)
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $berandaData = $products->map(function ($p) {
            $imgUrl = null;
            if ($p->image_path) {
                $publicPath = public_path('storage/' . $p->image_path);
                if (file_exists($publicPath)) {
                    $imgUrl = asset('storage/' . $p->image_path);
                }
            }

            return [
                'id'    => $p->id,
                'nama'  => $p->name,
                'kat'   => $p->category ? $p->category->name : 'Tanpa kategori',
                'desc'  => (string) $p->description,
                'harga' => (float) $p->base_price,
                'stok'  => (int) $p->variants->where('is_active', true)->sum('stock'),
                'img'   => $imgUrl,
            ];
        })->values()->toArray();

        return view('index', compact('berandaData'));
    }

    public function show(Request $request)
    {
        $id = $request->query('id');
        // query string bisa berisi array (?id[]=1); tolak sebelum dipakai.
        if (!is_string($id) || $id === '' || !ctype_digit($id)) {
            abort(404);
        }

        $produk = Product::with(['category', 'variants'])
            ->where('id', $id)
            ->where('is_active', true)
            ->where('is_visible', true)
            ->first();

        if (!$produk) {
            abort(404);
        }

        $varianAktif = $produk->variants
            ->where('is_active', true)
            ->sortBy('id')
            ->values();
        $stokTotal = (int) $varianAktif->sum('stock');

        $gambarUrl = null;
        if ($produk->image_path) {
            $publicPath = public_path('storage/' . $produk->image_path);
            if (file_exists($publicPath)) {
                $gambarUrl = asset('storage/' . $produk->image_path);
            }
        }

        $kategoriNama = $produk->category ? $produk->category->name : 'Tanpa kategori';

        $relatedData = [];
        if ($produk->category_id) {
            $related = Product::with(['category', 'variants'])
                ->where('is_active', true)
                ->where('is_visible', true)
                ->where('category_id', $produk->category_id)
                ->where('id', '!=', $produk->id)
                ->orderByDesc('id')
                ->limit(4)
                ->get();

            $relatedData = $related->map(function ($r) {
                $img = null;
                if ($r->image_path) {
                    $pub = public_path('storage/' . $r->image_path);
                    if (file_exists($pub)) {
                        $img = asset('storage/' . $r->image_path);
                    }
                }
                $aktif = $r->variants->where('is_active', true);
                return [
                    'id'    => $r->id,
                    'nama'  => $r->name,
                    'kat'   => $r->category ? $r->category->name : 'Tanpa kategori',
                    'harga' => (float) $r->base_price,
                    'stok'  => (int) $aktif->sum('stock'),
                    'img'   => $img,
                ];
            })->values()->toArray();
        }

        return view('detail-barang', compact(
            'produk',
            'varianAktif',
            'stokTotal',
            'gambarUrl',
            'kategoriNama',
            'relatedData'
        ));
    }
}