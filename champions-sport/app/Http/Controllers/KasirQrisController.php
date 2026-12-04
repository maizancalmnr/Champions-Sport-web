<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\StringOrder;
use App\Services\MidtransService;
use Illuminate\Http\Request;

class KasirQrisController extends Controller
{
    /** Dipanggil halaman Kasir tiap beberapa detik (polling). */
    public function status(Sale $sale, MidtransService $midtrans)
    {
        abort_unless($sale->payment_method === 'qris', 404);

        if ($sale->payment_status === 'pending') {
            try {
                $res = $midtrans->status($sale->invoice_number);
                if (!empty($res['transaction_status'])) {
                    $sale = $midtrans->sinkronkan($sale->id, $res['transaction_status']);
                }
            } catch (\Throwable $e) {
                // Gagal sesaat (jaringan): abaikan, polling berikutnya mencoba lagi
            }
        }

        return response()->json(['status' => $sale->payment_status]);
    }

    /** Kasir menekan "Batalkan" saat QR sedang tampil. */
    public function batal(Sale $sale, MidtransService $midtrans)
    {
        abort_unless($sale->payment_method === 'qris', 404);

        if ($sale->payment_status !== 'pending') {
            return response()->json(['success' => true, 'status' => $sale->payment_status]);
        }

        try {
            // Cek dulu, jangan sampai membatalkan pembayaran yang baru saja masuk
            $res = $midtrans->status($sale->invoice_number);
            if (in_array($res['transaction_status'] ?? '', ['settlement', 'capture'], true)) {
                $midtrans->sinkronkan($sale->id, 'settlement');
                return response()->json([
                    'success' => false,
                    'message' => 'Pembayaran ternyata sudah masuk, transaksi tidak bisa dibatalkan.',
                ], 422);
            }

            $midtrans->batalkan($sale->invoice_number);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghubungi Midtrans. Coba lagi.',
            ], 500);
        }

        $sale = $midtrans->sinkronkan($sale->id, 'cancel');

        return response()->json(['success' => true, 'status' => $sale->payment_status]);
    }

    /**
     * Dipanggil sekali tiap Kasir (atau halaman Pesanan senar) dibuka.
     * Semua QRIS yang masih 'pending':
     * - sudah dibayar          -> dicatat paid
     * - kedaluwarsa/dibatalkan -> stok dikembalikan
     * - masih berlaku          -> dikirim balik ('lanjut') supaya jendela QR Kasir bisa dibuka lagi
     *   (khusus transaksi Kasir; QR pesanan senar dibuka lewat halaman Pesanan senar)
     */
    public function bereskan(MidtransService $midtrans)
    {
        $menunggu = Sale::where('payment_method', 'qris')
            ->where('payment_status', 'pending')
            ->orderBy('id')
            ->limit(20)
            ->get();

        $berubah = 0;
        $lanjut  = null;

        foreach ($menunggu as $sale) {
            try {
                $res    = $midtrans->status($sale->invoice_number);
                $status = $res['transaction_status'] ?? null;

                // Sudah lewat masa berlaku dan Midtrans tidak menjawab status apa pun
                $lewat = $sale->expires_at && $sale->expires_at->lt(now()->subMinute());
                if (!$status && $lewat) {
                    $status = 'expire';
                }

                if ($status && $status !== 'pending') {
                    $hasil = $midtrans->sinkronkan($sale->id, $status);
                    if ($hasil->payment_status !== 'pending') {
                        $berubah++;
                        continue;
                    }
                }

                // Masih menunggu dan QR masih berlaku: tawarkan untuk dibuka lagi di Kasir
                // (kecuali QR milik pesanan senar)
                if (
                    !$lanjut
                    && $sale->expires_at
                    && $sale->expires_at->isFuture()
                    && !StringOrder::where('sale_id', $sale->id)->exists()
                ) {
                    $lanjut = [
                        'sale_id'    => $sale->id,
                        'invoice'    => $sale->invoice_number,
                        'total'      => (int) round((float) $sale->total_amount),
                        'qr_url'     => $sale->qr_string,
                        'expires_at' => $sale->expires_at->toIso8601String(),
                    ];
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return response()->json(['berubah' => $berubah, 'lanjut' => $lanjut]);
    }

    /** Webhook dari Midtrans (hanya jalan kalau aplikasi bisa diakses dari internet). */
    public function notifikasi(Request $request, MidtransService $midtrans)
    {
        $p = $request->all();

        if (!$midtrans->tandaTanganValid($p)) {
            return response()->json(['message' => 'Tanda tangan tidak valid.'], 403);
        }

        $sale = Sale::where('invoice_number', $p['order_id'])->first();
        if ($sale) {
            $midtrans->sinkronkan($sale->id, (string) ($p['transaction_status'] ?? ''));
        }

        return response()->json(['ok' => true]);
    }
}