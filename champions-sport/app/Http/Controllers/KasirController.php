<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\ProductPackageItem;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Debt;
use App\Models\StockMutation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class KasirController extends Controller
{
    public function index()
    {
        // Barang dan paket hanya tampil kalau is_visible = true.
        // Jasa selalu is_visible = false (aturan dari JS asli), jadi jasa tetap tampil.
        $semua = Product::with(['category', 'variants'])
            ->orderBy('id')
            ->get()
            ->filter(fn (Product $p) => $p->type === 'jasa' || $p->is_visible);

        $itemsByPaket = ProductPackageItem::all()->groupBy('package_id');
        $stokVarian   = ProductVariant::pluck('stock', 'id'); // [id varian => stok]

        $products = [];

        foreach ($semua as $p) {
            $kat   = optional($p->category)->name ?? 'Lainnya';
            $harga = (int) round((float) $p->base_price);

            // ---- Barang: satu baris per variasi ----
            if ($p->type === 'barang') {
                foreach ($p->variants->sortBy('id') as $v) {
                    $nama = $p->name;
                    if ($v->name && mb_strtolower($v->name) !== 'standar') {
                        $nama .= ' - ' . $v->name;
                    }
                    $products[] = [
                        'id'    => $v->id, // id varian dipakai untuk transaksi
                        'nama'  => $nama,
                        'kat'   => $kat,
                        'harga' => $v->price !== null ? (int) round((float) $v->price) : $harga,
                        'stok'  => (int) $v->stock,
                    ];
                }
                continue;
            }

            // ---- Jasa dan paket: satu baris lewat variasi bantu ----
            $v = $this->variasiBantu($p);

            $stok = null; // jasa tidak punya stok
            if ($p->type === 'paket') {
                $items = $itemsByPaket[$p->id] ?? collect();
                $stok = $items->isEmpty()
                    ? 0
                    : $items->map(function ($i) use ($stokVarian) {
                        $qty = max(1, (int) $i->quantity);
                        $ada = (int) ($stokVarian[$i->variant_id] ?? 0);
                        return intdiv($ada, $qty);
                    })->min();
            }

            $products[] = [
                'id'    => $v->id,
                'nama'  => $p->name,
                'kat'   => $kat,
                'harga' => $harga,
                'stok'  => $stok,
            ];
        }

        return view('admin.kasir', compact('products'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'cart'        => 'required|array|min:1',
            'cart.*.id'   => 'required|integer',
            'cart.*.qty'  => 'required|integer|min:1',
            'total_akhir' => 'required|numeric|min:1',
            'cara_bayar'  => 'required|in:langsung,nanti',
            'nama'        => 'required_if:cara_bayar,nanti',
            'hp'          => ['nullable', 'regex:/^[0-9]{8,15}$/'],
            'catatan'     => 'nullable|string|max:255',
        ], [
            'hp.regex'    => 'Nomor HP tidak valid. Isi 8-15 angka, atau kosongkan.',
            'catatan.max' => 'Catatan maksimal 255 karakter.',
        ]);

        DB::beginTransaction();
        try {
            // 1. Simpan ke tabel sales (nomor invoice dibuat otomatis dan aman dari kembar)
            $sale = $this->buatSale([
                'user_id'        => auth()->id(),
                'total_amount'   => $request->total_akhir,
                'payment_method' => $request->cara_bayar === 'langsung' ? 'cash' : 'piutang',
            ]);

            // 2. Simpan sale_items, potong stok, dan catat ke stock_mutations
            foreach ($request->cart as $item) {
                $qty = (int) $item['qty'];

                $variant = ProductVariant::with('product')
                    ->lockForUpdate()
                    ->findOrFail($item['id']);
                $product = $variant->product;

                // BARU: produk sudah dihapus (soft delete) saat Kasir masih terbuka
                if (!$product) {
                    throw new \RuntimeException(
                        'Ada produk di keranjang yang sudah dihapus. Refresh halaman Kasir, lalu coba lagi.'
                    );
                }

                if ($product->type !== 'jasa' && !$product->is_visible) {
                    throw new \RuntimeException(
                        $product->name . ' sudah disembunyikan dari katalog. Refresh halaman Kasir.'
                    );
                }

                $harga = $variant->price ?? $product->base_price;

                SaleItem::create([
                    'sale_id'            => $sale->id,
                    'product_variant_id' => $variant->id,
                    'qty'                => $qty,
                    'price'              => $harga,
                    'subtotal'           => $harga * $qty,
                ]);

                if ($product->type === 'barang') {
                    $before = (int) $variant->stock;
                    if ($before < $qty) {
                        throw new \RuntimeException(
                            'Stok ' . $product->name . ' tidak cukup (sisa ' . $before . ').'
                        );
                    }
                    $after = $before - $qty;
                    $variant->update(['stock' => $after]);

                    StockMutation::create([
                        'product_id'         => $product->id,
                        'product_variant_id' => $variant->id,
                        'type'               => 'sale',
                        'quantity'           => -$qty,
                        'stock_before'       => $before,
                        'stock_after'        => $after,
                        'reference_type'     => Sale::class,
                        'reference_id'       => $sale->id,
                        'user_id'            => auth()->id(),
                    ]);
                } elseif ($product->type === 'paket') {
                    $items = ProductPackageItem::where('package_id', $product->id)->get();
                    foreach ($items as $pi) {
                        $this->kurangiStokVarian(
                            (int) $pi->variant_id,
                            $qty * (int) $pi->quantity,
                            $product->name,
                            $sale
                        );
                    }
                }
                // jasa: tidak ada stok yang dipotong
            }

            // 3. Bayar nanti -> catat piutang (lengkap dengan HP dan catatan)
            if ($request->cara_bayar === 'nanti') {
                $debt = new Debt();
                $debt->sale_id        = $sale->id;
                $debt->customer_name  = trim($request->nama);
                $debt->customer_phone = $request->filled('hp') ? $request->hp : null;
                $debt->note           = $request->filled('catatan') ? trim($request->catatan) : null;
                $debt->amount         = $request->total_akhir;
                $debt->status         = 'belum_dibayar';
                $debt->due_date       = now()->addDays(7);
                $debt->save();
            }

            DB::commit();
            return response()->json(['success' => true, 'message' => 'Transaksi berhasil disimpan.']);

        } catch (\RuntimeException $e) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['success' => false, 'message' => 'Gagal: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Buat penjualan baru dengan nomor invoice INV-YYYYMMDD-001 dst.
     * Nomor dihitung dari invoice terakhir hari ini. Kalau bentrok (kolom unique),
     * dicoba lagi dengan nomor berikutnya.
     */
    private function buatSale(array $data): Sale
    {
        $prefix = 'INV-' . date('Ymd') . '-';

        $terakhir = Sale::where('invoice_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('invoice_number');

        $n = $terakhir ? (int) substr($terakhir, strlen($prefix)) : 0;

        for ($i = 0; $i < 5; $i++) {
            $n++;
            try {
                return Sale::create($data + [
                    'invoice_number' => $prefix . str_pad($n, 3, '0', STR_PAD_LEFT),
                ]);
            } catch (QueryException $e) {
                if ((string) $e->getCode() !== '23000') {
                    throw $e; // bukan masalah nomor kembar
                }
            }
        }

        throw new \RuntimeException('Gagal membuat nomor invoice. Coba simpan sekali lagi.');
    }

    /**
     * Jasa/paket tidak punya variasi sungguhan. Kasir butuh satu variasi bantu
     * supaya bisa dicatat di sale_items. Dibuat otomatis kalau belum ada,
     * dan harganya selalu disamakan dengan harga label produk.
     */
    private function variasiBantu(Product $p): ProductVariant
    {
        $v = $p->variants->sortBy('id')->first();

        if (!$v) {
            return $p->variants()->create([
                'name'      => 'Standar',
                'price'     => $p->base_price,
                'stock'     => 0,
                'min_stock' => 0,
                'is_active' => false,
            ]);
        }

        if ((float) $v->price !== (float) $p->base_price) {
            $v->update(['price' => $p->base_price]);
        }

        return $v;
    }

    /** Potong stok satu variasi barang yang menjadi isi paket, lalu catat ke stock_mutations. */
    private function kurangiStokVarian(int $variantId, int $butuh, string $namaPaket, Sale $sale): void
    {
        $v = ProductVariant::lockForUpdate()->find($variantId);

        if (!$v || (int) $v->stock < $butuh) {
            throw new \RuntimeException(
                'Stok barang di dalam paket "' . $namaPaket . '" tidak cukup.'
            );
        }

        $before = (int) $v->stock;
        $after  = $before - $butuh;
        $v->update(['stock' => $after]);

        StockMutation::create([
            'product_id'         => $v->product_id,
            'product_variant_id' => $v->id,
            'type'               => 'package',
            'quantity'           => -$butuh,
            'stock_before'       => $before,
            'stock_after'        => $after,
            'reference_type'     => Sale::class,
            'reference_id'       => $sale->id,
            'user_id'            => auth()->id(),
            'note'               => 'Paket: ' . $namaPaket,
        ]);
    }
}