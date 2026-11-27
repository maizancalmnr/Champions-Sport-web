<?php

namespace App\Http\Controllers;

use App\Models\Debt;
use Illuminate\Support\Facades\DB;

class PiutangController extends Controller
{
    public function index()
    {
        // productWithTrashed: produk yang sudah dihapus tetap terbaca di daftar piutang
        $debts = Debt::with('sale.items.productVariant.productWithTrashed')
            ->where('status', 'belum_dibayar')
            ->orderBy('created_at')
            ->get()
            ->map(function (Debt $d) {
                $items = $d->sale
                    ? $d->sale->items->map(function ($it) {
                        $v = $it->productVariant;
                        $p = $v ? $v->productWithTrashed : null;

                        $nama = $p ? $p->name : 'Produk tidak ditemukan';
                        if ($p && $v->name && mb_strtolower($v->name) !== 'standar') {
                            $nama .= ' (' . $v->name . ')';
                        }

                        return [
                            'nama'  => $nama,
                            'qty'   => (int) $it->qty,
                            'total' => (int) round((float) $it->subtotal),
                        ];
                    })->values()
                    : collect();

                return [
                    'id'      => $d->id,
                    'nama'    => $d->customer_name,
                    'hp'      => $d->customer_phone ?? '',
                    'tanggal' => $d->created_at->toIso8601String(),
                    'items'   => $items,
                    'total'   => (int) round((float) $d->amount),
                    'catatan' => $d->note ?? '',
                ];
            })
            ->values();

        return view('admin.piutang', compact('debts'));
    }

    public function lunas(Debt $debt)
    {
        try {
            $berhasil = DB::transaction(function () use ($debt) {
                // Kunci baris supaya klik ganda / dua tab tidak diproses dua kali
                $d = Debt::lockForUpdate()->find($debt->id);

                if (!$d) {
                    throw new \RuntimeException('Piutang tidak ditemukan.');
                }
                if ($d->status === 'lunas') {
                    return false;
                }

                $d->status = 'lunas';
                $d->save();

                return true;
            });
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal: ' . $e->getMessage()], 500);
        }

        if (!$berhasil) {
            return response()->json([
                'success'     => false,
                'sudah_lunas' => true,
                'message'     => 'Piutang ini sudah lunas sebelumnya.',
            ], 422);
        }

        return response()->json(['success' => true, 'message' => 'Piutang ditandai lunas.']);
    }
}