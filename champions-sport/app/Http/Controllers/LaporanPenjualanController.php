<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LaporanPenjualanController extends Controller
{
    public function index()
    {
        $categories = Category::where('is_active', true)
            ->orderBy('name')
            ->pluck('name');

        return view('admin.laporan-penjualan', [
            'categories' => $categories,
        ]);
    }

    public function data(Request $request)
    {
        $request->validate([
            'dari'   => ['required', 'date_format:Y-m-d'],
            'sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ], [
            'dari.required'         => 'Tanggal dari wajib diisi.',
            'dari.date_format'      => 'Format tanggal dari tidak valid.',
            'sampai.required'       => 'Tanggal sampai wajib diisi.',
            'sampai.date_format'    => 'Format tanggal sampai tidak valid.',
            'sampai.after_or_equal' => 'Tanggal sampai tidak boleh sebelum tanggal dari.',
        ]);

        $from = Carbon::createFromFormat('Y-m-d', $request->query('dari'))->startOfDay();
        $to   = Carbon::createFromFormat('Y-m-d', $request->query('sampai'))->endOfDay();

        if ($from->diffInDays($to) > 366) {
            return response()->json([
                'message' => 'Rentang tanggal maksimal 1 tahun.',
            ], 422);
        }

        // productWithTrashed: produk yang sudah dihapus tetap terbaca di laporan lama.
        // payment_status = paid: QRIS yang masih menunggu, kedaluwarsa, atau dibatalkan tidak dihitung.
        $sales = Sale::with(['items.productVariant.productWithTrashed.category', 'debt'])
            ->where('payment_status', 'paid')
            ->whereBetween('created_at', [$from, $to])
            ->orderBy('created_at')
            ->get();

        $transactions = $sales->map(function ($sale) {
            $items = $sale->items->map(function ($item) {
                $variant = $item->productVariant;
                $product = $variant ? $variant->productWithTrashed : null;

                $nama = $product ? $product->name : 'Produk tidak ditemukan';
                if ($variant && $variant->name && $variant->name !== 'Standar') {
                    $nama .= ' (' . $variant->name . ')';
                }

                $kat = ($product && $product->category)
                    ? $product->category->name
                    : 'Tanpa kategori';

                return [
                    'nama'  => $nama,
                    'kat'   => $kat,
                    'jenis' => $product ? $product->type : 'barang',
                    'qty'   => (int) $item->qty,
                    'harga' => (float) $item->price,
                    'total' => (float) $item->subtotal,
                ];
            })->values();

            if ($sale->payment_method === 'piutang') {
                $status = ($sale->debt && $sale->debt->status === 'lunas') ? 'lunas' : 'belum';
            } else {
                $status = 'lunas';
            }

            return [
                'id'      => $sale->id,
                'invoice' => $sale->invoice_number,
                'tanggal' => $sale->created_at->toIso8601String(),
                'nama'    => $sale->debt ? $sale->debt->customer_name : null,
                'items'   => $items,
                'total'   => (float) $sale->total_amount,
                'metode'  => $sale->payment_method,
                'status'  => $status,
            ];
        })->values();

        return response()->json([
            'transactions' => $transactions,
        ]);
    }
}