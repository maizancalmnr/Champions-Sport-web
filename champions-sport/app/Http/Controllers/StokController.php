<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMutation;
use App\Models\SupplierBill;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StokController extends Controller
{
    /* ---------------------------------------------------------------
     * Halaman Stok
     * ------------------------------------------------------------- */
    public function index()
    {
        $skus      = $this->daftarSku();
        $bills     = $this->daftarTagihan();
        $suppliers = $this->daftarSupplier();
        $kategori  = Category::orderBy('id')->pluck('name')->values();

        return view('admin.stok', compact('skus', 'bills', 'suppliers', 'kategori'));
    }

    /* ---------------------------------------------------------------
     * Stok masuk (dari nota supplier)
     * ------------------------------------------------------------- */
    public function masuk(Request $request): JsonResponse
    {
        $v = Validator::make($request->all(), [
            'supplier'  => ['required', 'string', 'max:255'],
            'tanggal'   => ['required', 'date_format:Y-m-d'],
            'total'     => ['required', 'integer', 'min:1'],
            'bayar'     => ['required', Rule::in(['lunas', 'tempo'])],
            'jatuh'     => ['nullable', 'date_format:Y-m-d'],
            'catatan'   => ['nullable', 'string', 'max:255'],
            'rows'      => ['required', 'array', 'min:1'],
            'rows.*.id' => ['required', 'integer'],
            'rows.*.qty' => ['required', 'integer', 'min:1'],
        ], [
            'supplier.required' => 'Nama supplier belum diisi.',
            'tanggal.required'  => 'Tanggal barang masuk belum diisi.',
            'total.required'    => 'Total tagihan harus lebih dari Rp 0.',
            'total.min'         => 'Total tagihan harus lebih dari Rp 0.',
            'rows.required'     => 'Pilih minimal satu barang.',
            'rows.*.qty.min'    => 'Jumlah barang harus lebih dari 0.',
        ]);

        if ($v->fails()) {
            $this->tolak($v->errors()->first());
        }

        $d = $v->validated();

        $ids = array_map(fn ($r) => (int) $r['id'], $d['rows']);
        if (count($ids) !== count(array_unique($ids))) {
            $this->tolak('Barang yang sama dipilih dua kali. Gabungkan jumlahnya jadi satu baris.');
        }

        $valid = ProductVariant::whereIn('id', $ids)
            ->whereHas('product', fn ($q) => $q->where('type', 'barang'))
            ->count();
        if ($valid !== count($ids)) {
            $this->tolak('Ada barang yang tidak dikenali. Muat ulang halaman lalu coba lagi.');
        }

        $jatuh = null;
        if ($d['bayar'] === 'tempo') {
            $jatuh = $d['jatuh'] ?? null;
            if (!$jatuh) {
                $this->tolak('Isi tanggal jatuh tempo.');
            }
            if ($jatuh < $d['tanggal']) {
                $this->tolak('Jatuh tempo tidak boleh sebelum tanggal barang masuk.');
            }
        }

        $userId = $request->user()?->id;

        $totalUnit = DB::transaction(function () use ($d, $jatuh, $userId) {
            $bill = SupplierBill::create([
                'supplier_name' => trim($d['supplier']),
                'total'         => $d['total'],
                'received_date' => $d['tanggal'],
                'due_date'      => $jatuh,
                'paid_at'       => $d['bayar'] === 'lunas' ? now() : null,
                'note'          => $d['catatan'] ?? null,
                'user_id'       => $userId,
            ]);

            $unit = 0;
            foreach ($d['rows'] as $r) {
                $variant = ProductVariant::lockForUpdate()->findOrFail((int) $r['id']);
                $qty     = (int) $r['qty'];
                $before  = (int) $variant->stock;
                $after   = $before + $qty;

                $variant->update(['stock' => $after]);

                StockMutation::create([
                    'product_id'         => $variant->product_id,
                    'product_variant_id' => $variant->id,
                    'type'               => 'in',
                    'quantity'           => $qty,
                    'stock_before'       => $before,
                    'stock_after'        => $after,
                    'supplier_name'      => trim($d['supplier']),
                    'due_date'           => $jatuh,
                    'reference_type'     => SupplierBill::class,
                    'reference_id'       => $bill->id,
                    'user_id'            => $userId,
                    'note'               => $d['catatan'] ?? null,
                ]);

                $unit += $qty;
            }

            return $unit;
        });

        return response()->json([
            'message'    => 'Stok masuk tersimpan.',
            'total_unit' => $totalUnit,
            'jatuh'      => $jatuh,
        ] + $this->dataBaru(), 201);
    }

    /* ---------------------------------------------------------------
     * Tandai tagihan supplier lunas
     * ------------------------------------------------------------- */
    public function lunas(SupplierBill $bill): JsonResponse
    {
        if (!$bill->paid_at) {
            $bill->update(['paid_at' => now()]);
        }

        return response()->json([
            'message'  => 'Tagihan lunas.',
            'supplier' => $bill->supplier_name,
            'total'    => (int) round((float) $bill->total),
        ] + $this->dataBaru());
    }

    /* ---------------------------------------------------------------
     * Stok opname (koreksi stok setelah hitung fisik)
     * ------------------------------------------------------------- */
    public function opname(Request $request): JsonResponse
    {
        $v = Validator::make($request->all(), [
            'alasan'         => ['nullable', 'string', 'max:255'],
            'items'          => ['required', 'array', 'min:1'],
            'items.*.id'     => ['required', 'integer'],
            'items.*.hitung' => ['required', 'integer', 'min:0'],
        ], [
            'items.required'        => 'Isi hasil hitung minimal satu barang.',
            'items.*.hitung.min'    => 'Hasil hitung tidak boleh negatif.',
            'items.*.hitung.integer' => 'Hasil hitung harus berupa angka.',
        ]);

        if ($v->fails()) {
            $this->tolak($v->errors()->first());
        }

        $d      = $v->validated();
        $alasan = trim((string) ($d['alasan'] ?? ''));
        $items  = collect($d['items'])->keyBy(fn ($i) => (int) $i['id']);
        $userId = $request->user()?->id;

        $ubah = DB::transaction(function () use ($items, $alasan, $userId) {
            $n = 0;

            foreach ($items as $id => $item) {
                $variant = ProductVariant::lockForUpdate()->find($id);
                if (!$variant) {
                    continue;
                }

                $before = (int) $variant->stock;
                $after  = (int) $item['hitung'];
                if ($before === $after) {
                    continue;
                }

                if ($alasan === '') {
                    $this->tolak('Pilih alasan penyesuaian karena ada selisih.');
                }

                $variant->update(['stock' => $after]);

                StockMutation::create([
                    'product_id'         => $variant->product_id,
                    'product_variant_id' => $variant->id,
                    'type'               => 'opname',
                    'quantity'           => $after - $before,
                    'stock_before'       => $before,
                    'stock_after'        => $after,
                    'reason'             => $alasan,
                    'user_id'            => $userId,
                ]);

                $n++;
            }

            return $n;
        });

        return response()->json([
            'message' => $ubah ? 'Stok disesuaikan.' : 'Stok sudah sesuai.',
            'diubah'  => $ubah,
        ] + $this->dataBaru());
    }

    /* ---------------------------------------------------------------
     * Impor data awal dari CSV (sudah diparse di browser)
     * ------------------------------------------------------------- */
    public function impor(Request $request): JsonResponse
    {
        $rows = $request->input('rows');
        if (!is_array($rows) || !count($rows)) {
            $this->tolak('Tidak ada baris yang bisa diimpor.');
        }
        if (count($rows) > 1000) {
            $this->tolak('Maksimal 1000 baris per impor.');
        }

        $kategoriMap = Category::all()->mapWithKeys(
            fn ($c) => [mb_strtolower($c->name) => $c->id]
        );

        // Periksa semua baris dulu sebelum menyimpan apa pun
        $bersih = [];
        foreach ($rows as $i => $r) {
            $no = $i + 1;

            $v = Validator::make(is_array($r) ? $r : [], [
                'nama'     => ['required', 'string', 'max:255'],
                'varian'   => ['nullable', 'string', 'max:255'],
                'kategori' => ['required', 'string'],
                'harga'    => ['required', 'integer', 'min:1'],
                'stok'     => ['required', 'integer', 'min:0'],
                'min'      => ['nullable', 'integer', 'min:0'],
            ]);
            if ($v->fails()) {
                $this->tolak('Baris ' . $no . ': ' . $v->errors()->first());
            }

            $x     = $v->validated();
            $catId = $kategoriMap[mb_strtolower(trim($x['kategori']))] ?? null;
            if (!$catId) {
                $this->tolak('Baris ' . $no . ': kategori "' . $x['kategori'] . '" tidak ditemukan.');
            }

            $x['nama']        = trim($x['nama']);
            $x['varian']      = trim((string) ($x['varian'] ?? ''));
            $x['category_id'] = $catId;
            $x['min']         = (int) ($x['min'] ?? 3);
            $bersih[] = $x;
        }

        $userId = $request->user()?->id;

        [$tambah, $lewat] = DB::transaction(function () use ($bersih, $userId) {
            $tambah = 0;
            $lewat  = 0;

            foreach ($bersih as $x) {
                $namaVar = $x['varian'] !== '' ? $x['varian'] : 'Standar';

                $product = Product::where('type', 'barang')
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($x['nama'])])
                    ->first();

                if (!$product) {
                    $product = new Product();
                    $product->type        = 'barang';
                    $product->is_active   = true;
                    $product->is_visible  = true;
                    $product->category_id = $x['category_id'];
                    $product->name        = $x['nama'];
                    $product->slug        = $this->slugUnik($x['nama']);
                    $product->base_price  = $x['harga'];
                    $product->min_stock   = $x['min'];
                    $product->save();
                } elseif (
                    $product->variants()
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($namaVar)])
                        ->exists()
                ) {
                    $lewat++;
                    continue;
                }

                $variant = $product->variants()->create([
                    'name'      => $namaVar,
                    'price'     => $x['harga'],
                    'stock'     => $x['stok'],
                    'min_stock' => $x['min'],
                    'is_active' => true,
                ]);

                if ($x['stok'] > 0) {
                    StockMutation::create([
                        'product_id'         => $product->id,
                        'product_variant_id' => $variant->id,
                        'type'               => 'initial',
                        'quantity'           => $x['stok'],
                        'stock_before'       => 0,
                        'stock_after'        => $x['stok'],
                        'reason'             => 'Impor CSV',
                        'user_id'            => $userId,
                    ]);
                }

                $tambah++;
            }

            return [$tambah, $lewat];
        });

        return response()->json([
            'message'    => 'Impor selesai.',
            'ditambah'   => $tambah,
            'dilewati'   => $lewat,
        ] + $this->dataBaru(), 201);
    }

    /* ===============================================================
     * Helper
     * ============================================================= */

    /** Data segar yang dikirim balik ke JS setelah setiap perubahan. */
    private function dataBaru(): array
    {
        return [
            'skus'      => $this->daftarSku(),
            'bills'     => $this->daftarTagihan(),
            'suppliers' => $this->daftarSupplier(),
        ];
    }

    /** Satu baris per variasi dari produk berjenis barang. */
    private function daftarSku(): array
    {
        return ProductVariant::with('product.category')
            ->whereHas('product', fn ($q) => $q->where('type', 'barang'))
            ->get()
            ->sortBy([['product_id', 'asc'], ['id', 'asc']])
            ->map(function (ProductVariant $v) {
                $standar = mb_strtolower(trim($v->name)) === 'standar';

                return [
                    'id'    => $v->id,
                    'nama'  => $standar ? $v->product->name : $v->product->name . ' - ' . $v->name,
                    'kat'   => optional($v->product->category)->name ?? '',
                    'harga' => (int) round((float) $v->price),
                    'stok'  => (int) $v->stock,
                    'min'   => (int) $v->min_stock,
                ];
            })
            ->values()
            ->all();
    }

    /** Tagihan supplier yang belum dibayar, jatuh tempo terdekat dulu. */
    private function daftarTagihan(): array
    {
        return SupplierBill::whereNull('paid_at')
            ->orderBy('due_date')
            ->orderBy('id')
            ->get()
            ->map(fn (SupplierBill $b) => [
                'id'       => $b->id,
                'supplier' => $b->supplier_name,
                'total'    => (int) round((float) $b->total),
                'jatuh'    => optional($b->due_date)->toDateString(),
            ])
            ->values()
            ->all();
    }

    /** Nama supplier untuk autocomplete. */
    private function daftarSupplier(): array
    {
        return SupplierBill::query()
            ->select('supplier_name')
            ->distinct()
            ->orderBy('supplier_name')
            ->pluck('supplier_name')
            ->values()
            ->all();
    }

    /** Slug unik (termasuk produk yang sudah dihapus, karena kolom slug unique). */
    private function slugUnik(string $nama): string
    {
        $base = Str::slug($nama) ?: 'produk';
        $slug = $base;
        $i = 2;

        while (DB::table('products')->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    /** Hentikan proses dan kirim pesan error ke form (dibaca JS lewat j.message). */
    private function tolak(string $pesan): never
    {
        throw new HttpResponseException(
            response()->json(['message' => $pesan], 422)
        );
    }
}