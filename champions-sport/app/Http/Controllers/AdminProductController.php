<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPackageItem;
use App\Models\ProductVariant;
use App\Models\StockMutation;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminProductController extends Controller
{
    /* ---------------------------------------------------------------
     * Halaman produk
     * ------------------------------------------------------------- */
    public function index()
    {
        $itemsByPaket = ProductPackageItem::all()->groupBy('package_id');

        $products = Product::with(['category', 'variants'])
            ->orderBy('id')
            ->get()
            ->map(fn (Product $p) => $this->shape($p, $itemsByPaket))
            ->values();

        $kategori = Category::orderBy('id')->pluck('name')->values();

        return view('admin.produk', compact('products', 'kategori'));
    }

    /* ---------------------------------------------------------------
     * Tambah produk
     * ------------------------------------------------------------- */
    public function store(Request $request): JsonResponse
    {
        $d = $this->payload($request);
        $product = $this->simpan($request, $d, null);

        return response()->json(['product' => $this->shape($product)], 201);
    }

    /* ---------------------------------------------------------------
     * Ubah produk
     * ------------------------------------------------------------- */
    public function update(Request $request, Product $product): JsonResponse
    {
        $d = $this->payload($request, $product);
        $product = $this->simpan($request, $d, $product);

        return response()->json(['product' => $this->shape($product)]);
    }

    /* ---------------------------------------------------------------
     * Hapus produk = soft delete (kolom deleted_at terisi).
     * Riwayat penjualan tetap aman karena Laporan dan Piutang membaca
     * produk lewat relasi productWithTrashed.
     * Ditolak kalau barang ini (variasinya) masih jadi isi paket
     * yang belum dihapus.
     * ------------------------------------------------------------- */
    public function destroy(Product $product): JsonResponse
    {
        // Produk jasa "Pasang Senar" dipakai halaman Pesanan Senar (lihat
        // PesananSenarController::VARIAN_JASA_SENAR). Kalau dihapus, pembayaran
        // pesanan senar tidak bisa dicatat lagi, jadi hapusnya ditolak.
        if ($product->variants()->whereKey(14)->exists()) {
            $this->tolak(
                'Produk "Pasang Senar" dipakai halaman Pesanan Senar dan tidak bisa dihapus.'
            );
        }

        if ($product->type === 'barang') {
            $variantIds = $product->variants()->pluck('id');

            $paketIds = ProductPackageItem::whereIn('variant_id', $variantIds)
                ->pluck('package_id')
                ->unique();

            // Product::... otomatis mengabaikan paket yang sudah terhapus
            $namaPaket = Product::whereIn('id', $paketIds)
                ->orderBy('name')
                ->pluck('name');

            if ($namaPaket->isNotEmpty()) {
                $this->tolak(
                    'Barang ini masih jadi isi paket: '.$namaPaket->implode(', ')
                    .'. Ubah atau hapus paketnya dulu.'
                );
            }
        }

        $id = $product->id;
        $nama = $product->name;

        DB::transaction(function () use ($product) {
            $product->delete();
        });

        return response()->json([
            'message' => 'Produk "'.$nama.'" dihapus.',
            'id' => $id,
        ]);
    }

    /* ===============================================================
     * Helper
     * ============================================================= */

    /** Ubah model Product jadi bentuk yang dibaca admin-produk.js */
    private function shape(Product $p, ?Collection $itemsByPaket = null): array
    {
        $p->loadMissing(['category', 'variants']);

        $row = [
            'id' => $p->id,
            'jenis' => $p->type,
            'nama' => $p->name,
            'kat' => optional($p->category)->name ?? '',
            'harga' => (int) round((float) $p->base_price),
            'min' => (int) $p->min_stock,
            'tampil' => (bool) $p->is_visible,
            'desc' => $p->description ?? '',
            'foto' => $p->image_path ? asset('storage/'.$p->image_path) : null,
            'varian' => [],
        ];

        if ($p->type === 'barang') {
            $row['varian'] = $p->variants
                ->sortBy('id')
                ->map(fn ($v) => [
                    'id' => $v->id,
                    'nama' => $v->name,
                    'stok' => (int) $v->stock,
                ])
                ->values()
                ->all();
        }

        if ($p->type === 'paket') {
            $items = $itemsByPaket
                ? ($itemsByPaket[$p->id] ?? collect())
                : ProductPackageItem::where('package_id', $p->id)->get();

            // id di sini = id VARIASI barang
            $row['komp'] = $items
                ->map(fn ($i) => [
                    'id' => (int) $i->variant_id,
                    'qty' => (int) $i->quantity,
                ])
                ->values()
                ->all();
        }

        return $row;
    }

    /** Baca dan validasi data JSON dari form. Gagal -> respons 422 berisi 'message'. */
    private function payload(Request $request, ?Product $product = null): array
    {
        $raw = $request->input('data');
        // Nilai array/objek (mis. data[]=x) bukan JSON yang valid; tolak sebelum
        // json_decode supaya tidak memicu "Array to string conversion".
        $d = is_string($raw) ? json_decode($raw, true) : null;
        if (! is_array($d)) {
            $this->tolak('Data produk tidak terbaca.');
        }

        $v = Validator::make($d, [
            'jenis' => ['required', Rule::in(['barang', 'paket', 'jasa'])],
            'nama' => ['required', 'string', 'max:255'],
            // BERUBAH: kategori wajib hanya untuk barang dan paket, jasa tanpa kategori
            'kat' => [
                Rule::requiredIf(fn () => ($d['jenis'] ?? null) !== 'jasa'),
                'nullable',
                'string',
            ],
            'harga' => ['required', 'integer', 'min:1'],
            'min' => ['nullable', 'integer', 'min:0'],
            'tampil' => ['nullable', 'boolean'],
            'desc' => ['nullable', 'string', 'max:2000'],
            'varian' => ['nullable', 'array'],
            'varian.*.id' => ['nullable', 'integer'],
            'varian.*.nama' => ['required', 'string', 'max:255'],
            'varian.*.stok' => ['nullable', 'integer', 'min:0'],
            'komp' => ['nullable', 'array'],
            'komp.*.id' => ['required', 'integer'],
            'komp.*.qty' => ['required', 'integer', 'min:1'],
        ], [
            'nama.required' => 'Nama produk belum diisi.',
            'kat.required' => 'Kategori belum dipilih.',
            'harga.required' => 'Harga label harus lebih dari Rp 0.',
            'harga.min' => 'Harga label harus lebih dari Rp 0.',
            'varian.*.nama.required' => 'Nama variasi belum diisi.',
        ]);

        if ($v->fails()) {
            $this->tolak($v->errors()->first());
        }

        // Jenis produk tidak bisa diubah saat edit (di form juga dikunci)
        if ($product) {
            $d['jenis'] = $product->type;
        }

        // BERUBAH: jasa tidak punya kategori (disimpan NULL)
        if ($d['jenis'] === 'jasa') {
            $d['category_id'] = null;
        } else {
            $category = Category::where('name', $d['kat'] ?? '')->first();
            if (! $category) {
                $this->tolak('Kategori "'.($d['kat'] ?? '').'" tidak ditemukan.');
            }
            $d['category_id'] = $category->id;
        }

        $d['varian'] = $d['varian'] ?? [];
        $d['komp'] = $d['komp'] ?? [];

        if ($d['jenis'] === 'barang') {
            if (! count($d['varian'])) {
                $this->tolak('Barang harus punya minimal satu variasi.');
            }
            $nama = [];
            foreach ($d['varian'] as $var) {
                $key = mb_strtolower(trim($var['nama']));
                if (in_array($key, $nama, true)) {
                    $this->tolak('Nama variasi "'.trim($var['nama']).'" dobel.');
                }
                $nama[] = $key;
            }
        }

        if ($d['jenis'] === 'paket') {
            if (! count($d['komp'])) {
                $this->tolak('Paket harus berisi minimal satu barang.');
            }
            $ids = array_map(fn ($k) => (int) $k['id'], $d['komp']);
            if (count($ids) !== count(array_unique($ids))) {
                $this->tolak('Barang yang sama dipilih dua kali.');
            }
            // Isi paket harus variasi dari produk berjenis "barang"
            $valid = ProductVariant::whereIn('id', $ids)
                ->whereHas('product', fn ($q) => $q->where('type', 'barang'))
                ->count();
            if ($valid !== count($ids)) {
                $this->tolak('Isi paket hanya boleh berupa barang yang sudah terdaftar.');
            }
        }

        if ($request->hasFile('foto')) {
            $fv = Validator::make(
                ['foto' => $request->file('foto')],
                ['foto' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120']],
                [
                    'foto.image' => 'File foto harus berupa gambar.',
                    'foto.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
                    'foto.max' => 'Ukuran foto maksimal 5 MB.',
                ]
            );
            if ($fv->fails()) {
                $this->tolak($fv->errors()->first());
            }
        }

        return $d;
    }

    /** Simpan produk baru atau perubahan produk lama. */
    private function simpan(Request $request, array $d, ?Product $product): Product
    {
        $saved = DB::transaction(function () use ($request, $d, $product) {
            $baru = $product === null;
            $jenis = $d['jenis'];

            if ($baru) {
                $product = new Product;
                $product->type = $jenis;
                $product->is_active = true;
            }

            $nameBerubah = $baru || $product->name !== $d['nama'];

            $product->category_id = $d['category_id']; // NULL untuk jasa
            $product->name = $d['nama'];
            if ($nameBerubah) {
                $product->slug = $this->slugUnik($d['nama'], $baru ? null : $product->id);
            }
            $product->description = $d['desc'] ?? null;
            $product->is_visible = $jenis === 'jasa' ? false : (bool) ($d['tampil'] ?? true);
            $product->base_price = $d['harga'];
            $product->min_stock = $jenis === 'jasa' ? 0 : (int) ($d['min'] ?? 0);

            if ($request->hasFile('foto') && $jenis !== 'jasa') {
                if ($product->image_path) {
                    Storage::disk('public')->delete($product->image_path);
                }
                $product->image_path = $this->simpanFoto($request->file('foto'));
            }

            $product->save();

            // ---- Variasi (hanya barang) ----
            if ($jenis === 'barang') {
                $min = (int) $product->min_stock;

                // Harga dan batas stok mengikuti produk. Nama dan stok variasi lama tidak diubah di sini
                // (stok diubah lewat Stok masuk / Stok opname).
                foreach ($product->variants as $existing) {
                    $existing->update([
                        'price' => $d['harga'],
                        'min_stock' => $min,
                    ]);
                }

                $namaAda = $product->variants
                    ->map(fn ($v) => mb_strtolower($v->name))
                    ->all();

                foreach ($d['varian'] as $in) {
                    if (! empty($in['id'])) {
                        continue; // variasi lama, sudah ditangani di atas
                    }
                    $nm = trim($in['nama']);
                    if (in_array(mb_strtolower($nm), $namaAda, true)) {
                        $this->tolak('Variasi "'.$nm.'" sudah ada di produk ini.');
                    }

                    $stokAwal = (int) ($in['stok'] ?? 0);

                    $variant = $product->variants()->create([
                        'name' => $nm,
                        'price' => $d['harga'],
                        'stock' => $stokAwal,
                        'min_stock' => $min,
                        'is_active' => true,
                    ]);

                    // Catat stok awal ke riwayat stok (hanya kalau stoknya > 0)
                    if ($stokAwal > 0) {
                        StockMutation::create([
                            'product_id' => $product->id,
                            'product_variant_id' => $variant->id,
                            'type' => 'initial',
                            'quantity' => $stokAwal,
                            'stock_before' => 0,
                            'stock_after' => $stokAwal,
                            'reason' => 'Stok awal',
                            'user_id' => $request->user()?->id,
                        ]);
                    }

                    $namaAda[] = mb_strtolower($nm);
                }
            }

            // ---- Isi paket (variasi barang) ----
            if ($jenis === 'paket') {
                ProductPackageItem::where('package_id', $product->id)->delete();
                foreach ($d['komp'] as $k) {
                    ProductPackageItem::create([
                        'package_id' => $product->id,
                        'variant_id' => (int) $k['id'],
                        'quantity' => (int) $k['qty'],
                    ]);
                }
            }

            return $product;
        });

        return $saved->fresh(['category', 'variants']);
    }

    /** Slug unik (termasuk yang sudah dihapus, karena kolom slug unique). */
    private function slugUnik(string $nama, ?int $exceptId): string
    {
        $base = Str::slug($nama) ?: 'produk';
        $slug = $base;
        $i = 2;

        while (
            DB::table('products')
                ->where('slug', $slug)
                ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
                ->exists()
        ) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /** Kecilkan foto (maks. lebar 1200px, JPEG) lalu simpan ke storage/app/public/products. */
    private function simpanFoto($file): string
    {
        // Kalau ekstensi GD tidak aktif, simpan apa adanya.
        if (! function_exists('imagecreatefromstring')) {
            return $file->store('products', 'public');
        }

        $src = @imagecreatefromstring(file_get_contents($file->getRealPath()));
        if (! $src) {
            $this->tolak('Foto tidak bisa diproses. Coba file gambar lain.');
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $maks = 1200;

        if ($w > $maks) {
            $nw = $maks;
            $nh = (int) round($h * $maks / $w);
        } else {
            $nw = $w;
            $nh = $h;
        }

        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // latar putih untuk PNG transparan
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagejpeg($dst, null, 82);
        $bin = ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);

        $path = 'products/'.Str::uuid().'.jpg';
        Storage::disk('public')->put($path, $bin);

        return $path;
    }

    /** Hentikan proses dan kirim pesan error ke form (dibaca JS lewat j.message). */
    private function tolak(string $pesan): never
    {
        throw new HttpResponseException(
            response()->json(['message' => $pesan], 422)
        );
    }
}
