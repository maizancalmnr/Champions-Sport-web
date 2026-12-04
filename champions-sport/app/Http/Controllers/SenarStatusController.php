<?php

namespace App\Http\Controllers;

use App\Models\StringOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SenarStatusController extends Controller
{
    /**
     * Sama dengan aturan halaman admin: pesanan yang sudah diambil hanya
     * tampil 7 hari setelah picked_up_at.
     */
    private const HARI_TAMPIL = 7;

    /**
     * Cek status pesanan senar berdasarkan nomor HP.
     *
     * Hanya membaca database. Respons sengaja tidak memuat nama pelanggan,
     * nomor HP, catatan, user_id, maupun data QRIS.
     */
    public function cek(Request $request): JsonResponse
    {
        // Pengaman tambahan selain middleware 'auth' di route: endpoint ini
        // tidak boleh pernah melayani pengunjung tanpa sesi login.
        if (! $request->user()) {
            return response()->json([
                'message' => 'Silakan login untuk mengecek pesanan.',
            ], 401);
        }

        $validator = Validator::make($request->all(), [
            'hp' => ['required', 'string', 'max:20'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Nomor HP tidak valid. Contoh: 081234567890.',
            ], 422);
        }

        $digits = preg_replace('/\D/', '', (string) $request->input('hp'));

        // Buang awalan 62 atau 0, sisakan bagian inti yang diawali 8.
        if (str_starts_with($digits, '62')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        if (! preg_match('/^8[0-9]{7,12}$/', $digits)) {
            return response()->json([
                'message' => 'Nomor HP tidak valid. Contoh: 081234567890.',
            ], 422);
        }

        $batas = now()->subDays(self::HARI_TAMPIL);

        $rows = StringOrder::query()
            ->with(['sale' => function ($query) {
                // Cukup field yang dipakai untuk menentukan status bayar.
                // Data QRIS tidak perlu dimuat ke memori.
                $query->select('id', 'payment_method', 'payment_status');
            }])
            ->select([
                'id',
                'racket_name',
                'string_type',
                'string_variant_id',
                'string_price',
                'tension',
                'price',
                'received_at',
                'estimated_at',
                'status',
                'payment_status',
                'finished_at',
                'picked_up_at',
                'sale_id',
            ])
            ->where(function ($query) use ($digits) {
                $query->whereRaw(
                    "REGEXP_REPLACE(customer_phone, '[^0-9]', '') = ?",
                    ['0' . $digits]
                )->orWhereRaw(
                    "REGEXP_REPLACE(customer_phone, '[^0-9]', '') = ?",
                    ['62' . $digits]
                );
            })
            ->where(function ($query) use ($batas) {
                $query->where('status', '!=', 'diambil')
                    ->orWhere('picked_up_at', '>=', $batas);
            })
            ->orderByDesc('received_at')
            ->limit(20)
            ->get();

        $orders = $rows->map(function (StringOrder $order) {
            $sale = $order->sale;
            $menungguQris = $sale
                && $sale->payment_method === 'qris'
                && $sale->payment_status === 'pending';

            $metode = match ($sale?->payment_method) {
                'cash' => 'tunai',
                'qris' => 'qris',
                default => null,
            };

            $items = [
                [
                    'nama' => 'Jasa pasang senar',
                    'qty' => 1,
                    'harga' => (int) $order->price,
                ],
            ];

            if ($order->string_variant_id && (int) $order->string_price > 0) {
                $items[] = [
                    'nama' => $order->string_type,
                    'qty' => 1,
                    'harga' => (int) $order->string_price,
                ];
            }

            return [
                'raket' => $order->racket_name,
                'senar' => $order->string_type,
                'tarikan' => (int) $order->tension,
                'status' => $order->status,
                'estimasi' => $order->estimated_at?->toIso8601String(),
                'masuk' => $order->received_at?->toIso8601String(),
                'selesai' => $order->finished_at?->toIso8601String(),
                'diambil' => $order->picked_up_at?->toIso8601String(),
                'bayar' => $menungguQris ? 'menunggu_qris' : $order->payment_status,
                'metode' => $metode,
                'items' => $items,
                'total' => (int) $order->price + (int) $order->string_price,
            ];
        })->values()->all();

        return response()
            ->json(['orders' => $orders])
            // Status pesanan bersifat pribadi; jangan disimpan cache browser
            // atau proxy perantara.
            ->header('Cache-Control', 'no-store, private, max-age=0')
            ->header('Pragma', 'no-cache');
    }
}
