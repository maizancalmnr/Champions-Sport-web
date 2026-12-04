<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Debt;
use App\Models\ProductVariant;
use App\Models\SupplierBill;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. Data Per Jam (Hari Ini) — hanya transaksi yang sudah dibayar
        $hourlyData = Sale::where('payment_status', 'paid')
            ->whereDate('created_at', today())
            ->selectRaw('HOUR(created_at) as hour, SUM(total_amount) as total, COUNT(*) as trx')
            ->groupBy('hour')
            ->get()
            ->keyBy('hour');

        $hourly = [];
        for ($h = 8; $h <= 20; $h++) {
            $data = $hourlyData->get($h);
            $hourly[] = [
                'label' => str_pad($h, 2, '0', STR_PAD_LEFT),
                'total' => $data ? (float) $data->total : 0,
                'trx' => $data ? (int) $data->trx : 0,
            ];
        }

        // 2. Data Harian (31 Hari Terakhir) — hanya transaksi yang sudah dibayar
        $startDate = Carbon::today()->subDays(30);
        $dailyData = Sale::where('payment_status', 'paid')
            ->where('created_at', '>=', $startDate)
            ->selectRaw('DATE(created_at) as date, SUM(total_amount) as total, COUNT(*) as trx')
            ->groupBy('date')
            ->get()
            ->keyBy('date');

        $daily = [];
        for ($i = 30; $i >= 0; $i--) {
            $dateStr = Carbon::today()->subDays($i)->format('Y-m-d');
            $data = $dailyData->get($dateStr);
            $daily[] = [
                'date' => $dateStr,
                'total' => $data ? (float) $data->total : 0,
                'trx' => $data ? (int) $data->trx : 0,
            ];
        }

        // 3. Barang Terlaris (Hari ini, 7 hari, Bulan ini) — hanya transaksi yang sudah dibayar
        $getTopItems = function($start, $end) {
            return DB::table('sale_items')
                ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
                ->join('product_variants', 'sale_items.product_variant_id', '=', 'product_variants.id')
                ->join('products', 'product_variants.product_id', '=', 'products.id')
                ->where('sales.payment_status', 'paid')
                ->whereBetween('sale_items.created_at', [$start, $end])
                ->select('products.name as nama', DB::raw('SUM(sale_items.qty) as unit'))
                ->groupBy('products.id', 'products.name')
                ->orderByDesc('unit')
                ->limit(5)
                ->get();
        };

        $topHari = $getTopItems(Carbon::today()->startOfDay(), Carbon::now());
        $topMinggu = $getTopItems(Carbon::today()->subDays(6)->startOfDay(), Carbon::now());
        $topBulan = $getTopItems(Carbon::today()->startOfMonth(), Carbon::now());

        // 4. Stok Menipis
        //    Hanya variasi dari produk berjenis "barang" (variasi bantu jasa/paket tidak ikut),
        //    produk yang tampil di katalog, dengan batas min_stock milik masing-masing variasi.
        $skus = ProductVariant::with('product')
            ->whereHas('product', function ($q) {
                $q->where('type', 'barang')->where('is_visible', true);
            })
            ->whereColumn('stock', '<=', 'min_stock')
            ->orderBy('stock')
            ->get()
            ->map(function ($item) {
                $standar = mb_strtolower(trim($item->name)) === 'standar';

                return [
                    'nama' => $standar
                        ? $item->product->name
                        : $item->product->name . ' - ' . $item->name,
                    'stok' => (int) $item->stock,
                    'min'  => (int) $item->min_stock,
                ];
            })
            ->values();

        // 5. Piutang Pelanggan
        $utang = Debt::where('status', 'belum_dibayar')
            ->get()
            ->map(function($item) {
                return [
                    'nama' => $item->customer_name,
                    'total' => (float) $item->amount
                ];
            });

        // 6. Tagihan Supplier (belum lunas, jatuh tempo terdekat dulu)
        $bills = SupplierBill::whereNull('paid_at')
            ->orderBy('due_date')
            ->orderBy('id')
            ->get()
            ->map(function ($b) {
                return [
                    'supplier' => $b->supplier_name,
                    'total'    => (int) round((float) $b->total),
                    'jatuh'    => optional($b->due_date)->toDateString() ?? Carbon::today()->toDateString(),
                ];
            })
            ->values();

        $dashboardData = compact('hourly', 'daily', 'topHari', 'topMinggu', 'topBulan', 'skus', 'utang', 'bills');

        return view('admin.dashboard', compact('dashboardData'));
    }
}