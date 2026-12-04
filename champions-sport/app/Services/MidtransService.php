<?php

namespace App\Services;

use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\StockMutation;
use App\Models\StringOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class MidtransService
{
    private function baseUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    private function client()
    {
        return Http::withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }

    /** Minta QRIS dinamis ke Midtrans untuk satu penjualan. */
    public function buatQris(Sale $sale, int $menit = 10): array
    {
        return $this->buatQrisOrder(
            $sale->invoice_number,
            (int) round((float) $sale->total_amount),
            $menit
        );
    }

    /**
     * Minta QRIS dinamis dengan order_id bebas (dipakai pelunasan piutang,
     * yang order_id-nya harus unik tiap percobaan).
     */
    public function buatQrisOrder(string $orderId, int $nominal, int $menit = 10): array
    {
        if (!config('services.midtrans.server_key')) {
            throw new \RuntimeException('Server Key Midtrans belum diisi di file .env.');
        }

        $res = $this->client()->post($this->baseUrl() . '/v2/charge', [
            'payment_type'        => 'qris',
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => $nominal,
            ],
            'qris'                => ['acquirer' => 'gopay'],
            'custom_expiry'       => ['expiry_duration' => $menit, 'unit' => 'minute'],
        ]);

        $data = $res->json() ?? [];
        $kode = (string) ($data['status_code'] ?? '');

        if (!in_array($kode, ['200', '201'], true)) {
            throw new \RuntimeException(
                'Midtrans menolak permintaan QRIS: ' . ($data['status_message'] ?? 'HTTP ' . $res->status())
            );
        }

        $qrUrl = null;
        foreach (($data['actions'] ?? []) as $aksi) {
            if (($aksi['name'] ?? '') === 'generate-qr-code') {
                $qrUrl = $aksi['url'] ?? null;
            }
        }

        if (!$qrUrl) {
            throw new \RuntimeException('Midtrans tidak mengirim gambar QR. Coba lagi.');
        }

        return [
            'transaction_id' => $data['transaction_id'] ?? null,
            'qr_url'         => $qrUrl,
            'expires_at'     => now()->addMinutes($menit),
        ];
    }

    public function status(string $orderId): array
    {
        $res = $this->client()->get($this->baseUrl() . '/v2/' . urlencode($orderId) . '/status');
        return $res->json() ?? [];
    }

    public function batalkan(string $orderId): array
    {
        $res = $this->client()->post($this->baseUrl() . '/v2/' . urlencode($orderId) . '/cancel');
        return $res->json() ?? [];
    }

    /** Cek tanda tangan notifikasi (webhook) dari Midtrans. */
    public function tandaTanganValid(array $p): bool
    {
        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $k) {
            // Nilai array (mis. order_id[]) akan memicu error saat digabung;
            // webhook hanya boleh menerima nilai skalar.
            if (!isset($p[$k]) || !is_scalar($p[$k])) {
                return false;
            }
        }

        $harapan = hash(
            'sha512',
            $p['order_id'] . $p['status_code'] . $p['gross_amount'] . config('services.midtrans.server_key')
        );

        return hash_equals($harapan, (string) $p['signature_key']);
    }

    /**
     * Terapkan status dari Midtrans ke penjualan. Aman dipanggil berkali-kali
     * (polling dan webhook bisa datang bersamaan): hanya penjualan 'pending' yang diubah.
     *
     * Kalau penjualan ini adalah pembayaran pesanan senar:
     * - dibayar               -> pesanan senar jadi 'lunas'
     * - kedaluwarsa/dibatalkan -> tautan dilepas, pesanan senar kembali bisa dibayar
     */
    public function sinkronkan(int $saleId, string $statusMidtrans): Sale
    {
        return DB::transaction(function () use ($saleId, $statusMidtrans) {
            $sale = Sale::lockForUpdate()->findOrFail($saleId);

            if ($sale->payment_status !== 'pending') {
                return $sale;
            }

            if (in_array($statusMidtrans, ['settlement', 'capture'], true)) {
                $sale->update(['payment_status' => 'paid', 'paid_at' => now()]);

                StringOrder::where('sale_id', $sale->id)
                    ->update(['payment_status' => 'lunas']);
            } elseif (in_array($statusMidtrans, ['expire', 'cancel', 'deny', 'failure'], true)) {
                $sale->update([
                    'payment_status' => $statusMidtrans === 'expire' ? 'expired' : 'cancelled',
                ]);
                $this->kembalikanStok($sale);

                StringOrder::where('sale_id', $sale->id)
                    ->update(['sale_id' => null]);
            }

            return $sale;
        });
    }

    /** Kembalikan stok yang tadi ditahan, dan catat ke stock_mutations. */
    private function kembalikanStok(Sale $sale): void
    {
        $mutasi = StockMutation::where('reference_type', Sale::class)
            ->where('reference_id', $sale->id)
            ->where('quantity', '<', 0)
            ->get();

        foreach ($mutasi as $m) {
            $v = ProductVariant::lockForUpdate()->find($m->product_variant_id);
            if (!$v) {
                continue;
            }

            $before = (int) $v->stock;
            $after  = $before + abs((int) $m->quantity);
            $v->update(['stock' => $after]);

            StockMutation::create([
                'product_id'         => $m->product_id,
                'product_variant_id' => $m->product_variant_id,
                'type'               => $m->type,
                'quantity'           => abs((int) $m->quantity),
                'stock_before'       => $before,
                'stock_after'        => $after,
                'reference_type'     => Sale::class,
                'reference_id'       => $sale->id,
                'user_id'            => $m->user_id,
                'note'               => 'Pembatalan QRIS ' . $sale->invoice_number,
            ]);
        }
    }
}