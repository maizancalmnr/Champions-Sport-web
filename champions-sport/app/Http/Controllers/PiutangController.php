<?php

namespace App\Http\Controllers;

use App\Models\Debt;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PiutangController extends Controller
{
    public function index(Request $request)
    {
        $debts = $this->daftar();

        // ?data=1 dipakai JS untuk menyegarkan daftar
        if ($request->boolean('data')) {
            return response()->json(['debts' => $debts]);
        }

        return view('admin.piutang', compact('debts'));
    }

    /**
     * Terima pembayaran piutang (Tunai atau QRIS).
     * Satu-satunya jalan untuk melunasi utang. Transaksi 'sales' aslinya
     * tidak diubah (stok dan Laporan tetap), hanya tabel debts yang dicatat.
     */
    public function bayar(Request $request, Debt $debt, MidtransService $midtrans)
    {
        $request->validate(['metode' => 'required|in:tunai,qris']);
        $metode = $request->input('metode');

        // Bereskan QRIS lama dulu (memanggil Midtrans, jadi di luar transaksi DB)
        $this->cekQrisTertunda($debt->id, $midtrans);

        try {
            $hasil = DB::transaction(function () use ($debt, $metode, $midtrans) {
                $d = Debt::lockForUpdate()->find($debt->id);

                if (!$d) {
                    throw new \RuntimeException('Piutang tidak ditemukan.');
                }
                if ($d->status === 'lunas') {
                    throw new \RuntimeException('Piutang ini sudah lunas sebelumnya.');
                }
                if ((float) $d->amount < 1) {
                    throw new \RuntimeException('Nominal piutang tidak valid.');
                }

                $menunggu = $d->pay_order_id
                    && $d->pay_expires_at
                    && $d->pay_expires_at->isFuture();

                if ($metode === 'tunai') {
                    if ($menunggu) {
                        throw new \RuntimeException(
                            'Ada QRIS yang masih menunggu pembayaran. Batalkan QRIS dulu atau tunggu sampai selesai.'
                        );
                    }

                    $d->update([
                        'status'         => 'lunas',
                        'paid_method'    => 'tunai',
                        'paid_at'        => now(),
                        'pay_order_id'   => null,
                        'pay_qr_url'     => null,
                        'pay_expires_at' => null,
                    ]);

                    return ['qris' => null];
                }

                // QRIS: kalau masih ada QR yang berlaku, pakai lagi (tidak buat dobel)
                if ($menunggu) {
                    return ['qris' => $this->dataQris($d)];
                }

                $orderId = 'PTG-' . $d->id . '-' . now()->format('ymdHis');
                $qr = $midtrans->buatQrisOrder($orderId, (int) round((float) $d->amount));

                $d->update([
                    'pay_order_id'   => $orderId,
                    'pay_qr_url'     => $qr['qr_url'],
                    'pay_expires_at' => $qr['expires_at'],
                ]);

                return ['qris' => $this->dataQris($d->fresh())];
            });
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'debts'   => $this->daftar(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal: ' . $e->getMessage(),
            ], 500);
        }

        return response()->json([
            'success' => true,
            'metode'  => $metode,
            'qris'    => $hasil['qris'],
            'debts'   => $this->daftar(),
        ]);
    }

    /** Polling dari jendela QR. */
    public function status(Debt $debt, MidtransService $midtrans)
    {
        $d = $this->cekQrisTertunda($debt->id, $midtrans);
        abort_unless($d, 404);

        if ($d->status === 'lunas') {
            $status = 'lunas';
        } elseif ($d->pay_order_id) {
            $status = 'menunggu';
        } else {
            $status = 'batal';
        }

        return response()->json(['status' => $status]);
    }

    /** Tombol "Batalkan QRIS". */
    public function batal(Debt $debt, MidtransService $midtrans)
    {
        $d = Debt::find($debt->id);
        abort_unless($d, 404);

        if ($d->status === 'lunas') {
            return response()->json([
                'success' => false,
                'message' => 'Pembayaran ternyata sudah masuk, QRIS tidak bisa dibatalkan.',
                'debts'   => $this->daftar(),
            ], 422);
        }

        if (!$d->pay_order_id) {
            return response()->json(['success' => true, 'debts' => $this->daftar()]);
        }

        try {
            // Cek dulu, jangan sampai membatalkan pembayaran yang baru saja masuk
            $res = $midtrans->status($d->pay_order_id);
            if (in_array($res['transaction_status'] ?? '', ['settlement', 'capture'], true)) {
                $this->terapkan($d->id, 'settlement');
                return response()->json([
                    'success' => false,
                    'message' => 'Pembayaran ternyata sudah masuk, QRIS tidak bisa dibatalkan.',
                    'debts'   => $this->daftar(),
                ], 422);
            }

            $midtrans->batalkan($d->pay_order_id);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghubungi Midtrans. Coba lagi.',
            ], 500);
        }

        $this->terapkan($d->id, 'cancel');

        return response()->json(['success' => true, 'debts' => $this->daftar()]);
    }

    /** Dipanggil sekali tiap halaman Piutang dibuka: bereskan QRIS yang menggantung. */
    public function bereskan(MidtransService $midtrans)
    {
        $ids = Debt::where('status', 'belum_dibayar')
            ->whereNotNull('pay_order_id')
            ->orderBy('id')
            ->limit(20)
            ->pluck('id');

        $berubah = 0;
        foreach ($ids as $id) {
            $d = $this->cekQrisTertunda($id, $midtrans);
            if ($d && ($d->status === 'lunas' || !$d->pay_order_id)) {
                $berubah++;
            }
        }

        return response()->json(['berubah' => $berubah]);
    }

    // ------------------------------------------------------------------

    /**
     * Tanya Midtrans status QRIS milik satu piutang, lalu terapkan kalau sudah
     * berubah (dibayar, kedaluwarsa, dibatalkan). Mengembalikan data terbaru.
     */
    private function cekQrisTertunda(int $id, MidtransService $midtrans): ?Debt
    {
        $d = Debt::find($id);
        if (!$d || $d->status === 'lunas' || !$d->pay_order_id) {
            return $d;
        }

        try {
            $res    = $midtrans->status($d->pay_order_id);
            $status = $res['transaction_status'] ?? null;

            // Sudah lewat masa berlaku dan Midtrans tidak menjawab status apa pun
            $lewat = $d->pay_expires_at && $d->pay_expires_at->lt(now()->subMinute());
            if (!$status && $lewat) {
                $status = 'expire';
            }

            if ($status && $status !== 'pending') {
                $this->terapkan($d->id, $status);
            }
        } catch (\Throwable $e) {
            // Gangguan sesaat: polling berikutnya mencoba lagi
        }

        return Debt::find($id);
    }

    /** Terapkan status Midtrans ke piutang. Aman dipanggil berkali-kali. */
    private function terapkan(int $id, string $statusMidtrans): void
    {
        DB::transaction(function () use ($id, $statusMidtrans) {
            $d = Debt::lockForUpdate()->find($id);

            if (!$d || $d->status === 'lunas' || !$d->pay_order_id) {
                return;
            }

            if (in_array($statusMidtrans, ['settlement', 'capture'], true)) {
                // pay_order_id dibiarkan terisi sebagai jejak pembayaran
                $d->update([
                    'status'         => 'lunas',
                    'paid_method'    => 'qris',
                    'paid_at'        => now(),
                    'pay_qr_url'     => null,
                    'pay_expires_at' => null,
                ]);
            } elseif (in_array($statusMidtrans, ['expire', 'cancel', 'deny', 'failure'], true)) {
                // Lepas QR supaya bisa dibayar ulang. Utang tetap belum lunas.
                $d->update([
                    'pay_order_id'   => null,
                    'pay_qr_url'     => null,
                    'pay_expires_at' => null,
                ]);
            }
        });
    }

    private function dataQris(Debt $d): array
    {
        return [
            'qr_url'     => $d->pay_qr_url,
            'expires_at' => $d->pay_expires_at->toIso8601String(),
            'total'      => (int) round((float) $d->amount),
        ];
    }

    private function daftar()
    {
        // productWithTrashed: produk yang sudah dihapus tetap terbaca di daftar piutang
        return Debt::with('sale.items.productVariant.productWithTrashed')
            ->where('status', 'belum_dibayar')
            ->orderBy('created_at')
            ->get()
            ->map(fn (Debt $d) => $this->bentuk($d))
            ->values();
    }

    private function bentuk(Debt $d): array
    {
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

        $qris = null;
        if ($d->pay_order_id && $d->pay_qr_url && $d->pay_expires_at && $d->pay_expires_at->isFuture()) {
            $qris = $this->dataQris($d);
        }

        return [
            'id'      => $d->id,
            'nama'    => $d->customer_name,
            'hp'      => $d->customer_phone ?? '',
            'tanggal' => $d->created_at->toIso8601String(),
            'items'   => $items,
            'total'   => (int) round((float) $d->amount),
            'catatan' => $d->note ?? '',
            'qris'    => $qris,
        ];
    }
}