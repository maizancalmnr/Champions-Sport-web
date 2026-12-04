<?php

namespace App\Http\Controllers;

use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMutation;
use App\Models\StringOrder;
use App\Services\MidtransService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PesananSenarController extends Controller
{
    private const NEXT = [
        'antre' => 'dikerjakan',
        'dikerjakan' => 'selesai',
        'selesai' => 'diambil',
    ];

    // Pesanan yang sudah diambil hanya ditampilkan di halaman selama sekian hari.
    // Datanya tetap tersimpan di database.
    private const HARI_TAMPIL = 7;

    // ID variasi produk jasa "Pasang Senar" (tabel product_variants).
    // Pembayaran senar dicatat ke sale_items lewat variasi ini.
    private const VARIAN_JASA_SENAR = 14;

    // ID kategori "Senar" di tabel categories. Dropdown senar diambil dari
    // produk type = 'barang' yang kategorinya ini.
    private const KATEGORI_SENAR = 2;

    public function index(Request $request)
    {
        // Dipanggil JS form untuk mengambil riwayat pelanggan dari database.
        // Nilai array (mis. ?hp[]=x) diabaikan supaya tidak memicu TypeError.
        $hp = $request->query('hp');
        $nama = $request->query('nama');
        $hp = is_string($hp) ? $hp : '';
        $nama = is_string($nama) ? $nama : '';

        if ($hp !== '' || $nama !== '') {
            return response()->json([
                'riwayat' => $this->riwayat(
                    $hp,
                    $nama,
                    (int) $request->query('kecuali', 0)
                ),
            ]);
        }

        // Dipanggil JS untuk menyegarkan daftar pesanan (mis. setelah QRIS dibayar)
        if ($request->boolean('data')) {
            return response()->json(['orders' => $this->payload()]);
        }

        // Harga default biaya jasa di form, diambil dari harga produk jasa
        $varian = ProductVariant::with('product')->find(self::VARIAN_JASA_SENAR);
        $hargaDefault = $varian && $varian->product
            ? (int) round((float) $varian->product->base_price)
            : 0;

        // Daftar senar yang bisa dijual di toko: produk type = 'barang',
        // kategori Senar, tidak soft-delete. Stok 0 tetap tampil (tapi disabled di JS).
        $senarList = ProductVariant::with('product')
            ->whereHas('product', function ($q) {
                $q->where('type', 'barang')
                    ->where('category_id', self::KATEGORI_SENAR)
                    ->whereNull('deleted_at');
            })
            ->orderBy('product_id')
            ->orderBy('id')
            ->get()
            ->map(fn (ProductVariant $v) => [
                'id' => $v->id,
                'nama' => $this->senarNama($v),
                'harga' => (int) round((float) ($v->price ?? $v->product->base_price)),
                'stok' => (int) $v->stock,
            ])
            ->values()
            ->all();

        return view('admin.pesanan-senar', [
            'orders' => $this->payload(),
            'hargaDefault' => $hargaDefault,
            'senarList' => $senarList,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        if ($data instanceof JsonResponse) {
            return $data;
        }

        if (($data['biaya'] ?? 0) < 1) {
            return response()->json(['message' => 'Biaya jasa belum diisi.'], 422);
        }

        // Kalau beli senar di toko, ambil data varian senarnya
        $senarVariantId = $data['string_variant_id'];
        $senarHarga = 0;
        $senarNama = $data['senar'];

        if ($senarVariantId) {
            $v = $this->senarVarian($senarVariantId);
            if (! $v) {
                return response()->json(['message' => 'Senar yang dipilih tidak ditemukan.'], 422);
            }
            $senarHarga = (int) round((float) ($v->price ?? $v->product->base_price));
            $senarNama = $this->senarNama($v);
        }

        StringOrder::create([
            'customer_name' => $data['nama'],
            'customer_phone' => $data['hp'],
            'racket_name' => $data['raket'],
            'string_type' => $senarNama,
            'string_variant_id' => $senarVariantId,
            'string_price' => $senarHarga,
            'tension' => $data['tarikan'],
            'price' => $data['biaya'],
            'received_at' => now(),
            'estimated_at' => $data['estimasi'],
            'status' => 'antre',
            'payment_status' => 'belum_lunas',
            'note' => $data['catatan'],
            'user_id' => auth()->id(),
        ]);

        return response()->json([
            'message' => 'Pesanan tersimpan.',
            'orders' => $this->payload(),
        ]);
    }

    public function update(Request $request, int $order): JsonResponse
    {
        $row = StringOrder::find($order);
        if (! $row) {
            return response()->json([
                'message' => 'Pesanan tidak ditemukan. Halaman diperbarui.',
                'orders' => $this->payload(),
            ], 422);
        }

        $data = $this->validated($request);
        if ($data instanceof JsonResponse) {
            return $data;
        }

        $ubah = [
            'customer_name' => $data['nama'],
            'customer_phone' => $data['hp'],
            'racket_name' => $data['raket'],
            'tension' => $data['tarikan'],
            'estimated_at' => $data['estimasi'],
            'note' => $data['catatan'],
        ];

        // Biaya, senar, dan harga senar hanya boleh diubah selama belum lunas
        // dan belum ada QRIS yang dibuat. Kalau sudah lunas atau QRIS sedang
        // menunggu, semuanya dikunci supaya cocok dengan transaksi di Laporan.
        $terbuka = $row->payment_status === 'belum_lunas' && ! $row->sale_id;

        if ($terbuka) {
            if (($data['biaya'] ?? 0) < 1) {
                return response()->json(['message' => 'Biaya jasa belum diisi.'], 422);
            }
            $ubah['price'] = $data['biaya'];

            $senarVariantId = $data['string_variant_id'];
            $senarHarga = 0;
            $senarNama = $data['senar'];

            if ($senarVariantId) {
                $v = $this->senarVarian($senarVariantId);
                if (! $v) {
                    return response()->json(['message' => 'Senar yang dipilih tidak ditemukan.'], 422);
                }
                $senarHarga = (int) round((float) ($v->price ?? $v->product->base_price));
                $senarNama = $this->senarNama($v);
            }

            $ubah['string_type'] = $senarNama;
            $ubah['string_variant_id'] = $senarVariantId;
            $ubah['string_price'] = $senarHarga;
        } else {
            // Terkunci: hanya boleh ubah teks senar kalau memang "bawa senar sendiri".
            // Kalau "beli senar di toko", teks senar harus sama dengan nama varian,
            // jadi tidak boleh diubah lewat jalur ini.
            if (! $row->string_variant_id) {
                $ubah['string_type'] = $data['senar'] !== '' ? $data['senar'] : $row->string_type;
            }
        }

        $row->update($ubah);

        return response()->json([
            'message' => 'Pesanan diperbarui.',
            'orders' => $this->payload(),
        ]);
    }

    public function advance(Request $request, int $order): JsonResponse
    {
        $result = DB::transaction(function () use ($request, $order) {
            $row = StringOrder::lockForUpdate()->find($order);
            if (! $row) {
                return ['error' => 'Pesanan tidak ditemukan. Halaman diperbarui.'];
            }

            if ($request->input('dari') !== $row->status) {
                return ['error' => 'Status pesanan sudah berubah. Halaman diperbarui.'];
            }

            $next = self::NEXT[$row->status] ?? null;
            if (! $next) {
                return ['error' => 'Pesanan ini sudah di status akhir.'];
            }

            if ($next === 'diambil' && $row->payment_status !== 'lunas') {
                return ['error' => 'Pesanan belum lunas. Terima pembayaran dulu sebelum ditandai diambil.'];
            }

            $row->status = $next;
            if ($next === 'selesai') {
                $row->finished_at = now();
            }
            if ($next === 'diambil') {
                $row->picked_up_at = now();
            }
            $row->save();

            return ['ok' => true];
        });

        if (isset($result['error'])) {
            return response()->json([
                'message' => $result['error'],
                'orders' => $this->payload(),
            ], 422);
        }

        return response()->json([
            'message' => 'Status diperbarui.',
            'orders' => $this->payload(),
        ]);
    }

    /**
     * Terima pembayaran jasa senar, metode tunai atau QRIS.
     *
     * - Total = biaya jasa + harga senar (kalau beli senar di toko).
     * - Kalau beli senar: buat 2 sale_items, potong stok senar, catat stock_mutations.
     *   Saat QRIS expire/cancel, MidtransService::kembalikanStok() otomatis
     *   mengembalikan stok senar (tidak perlu perubahan di sana).
     * - tunai: sales langsung 'paid', pesanan langsung 'lunas'.
     * - qris : sales 'pending' + QR dari Midtrans. Pesanan tetap 'belum_lunas'
     *          sampai pembayaran masuk (diatur MidtransService::sinkronkan).
     */
    public function bayar(Request $request, int $order, MidtransService $midtrans): JsonResponse
    {
        $metode = $request->input('metode');
        if (! in_array($metode, ['tunai', 'qris'], true)) {
            return response()->json(['message' => 'Metode bayar tidak dikenal.'], 422);
        }

        try {
            $result = DB::transaction(function () use ($order, $metode, $midtrans) {
                $row = StringOrder::lockForUpdate()->find($order);
                if (! $row) {
                    return ['error' => 'Pesanan tidak ditemukan. Halaman diperbarui.'];
                }

                if ($row->payment_status === 'lunas') {
                    return ['error' => 'Pesanan ini sudah lunas. Halaman diperbarui.'];
                }

                if ((int) $row->price < 1) {
                    return ['error' => 'Biaya jasa belum diisi. Ubah pesanan dulu.'];
                }

                if ($row->string_variant_id && (int) $row->string_price < 1) {
                    return ['error' => 'Harga senar belum diisi. Ubah pesanan dulu.'];
                }

                if ($this->qrisMenunggu($row)) {
                    return ['error' => 'Masih ada QRIS yang menunggu pembayaran untuk pesanan ini. Buka "Lihat QR", atau tunggu sampai kedaluwarsa.'];
                }

                $varian = ProductVariant::with('product')->find(self::VARIAN_JASA_SENAR);
                if (! $varian || ! $varian->product || $varian->product->type !== 'jasa') {
                    throw new \RuntimeException(
                        'Produk jasa Pasang Senar tidak ditemukan. Cek halaman Produk.'
                    );
                }

                // Siapkan varian senar kalau pesanan beli senar di toko
                $senarVarian = null;
                if ($row->string_variant_id) {
                    $senarVarian = ProductVariant::with('product')
                        ->lockForUpdate()
                        ->find($row->string_variant_id);
                    if (! $senarVarian) {
                        throw new \RuntimeException('Senar yang dipesan tidak ditemukan di produk. Ubah pesanan dulu.');
                    }
                    if ((int) $senarVarian->stock < 1) {
                        return ['error' => 'Stok senar habis. Isi stok dulu lewat halaman Stok.'];
                    }
                }

                $total = (int) $row->price + (int) $row->string_price;
                $qris = $metode === 'qris';

                $sale = $this->buatSale([
                    'user_id' => auth()->id(),
                    'total_amount' => $total,
                    'payment_method' => $qris ? 'qris' : 'cash',
                    'payment_status' => $qris ? 'pending' : 'paid',
                    'paid_at' => $qris ? null : now(),
                ]);

                // Item 1: jasa pasang senar
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_variant_id' => $varian->id,
                    'qty' => 1,
                    'price' => (int) $row->price,
                    'subtotal' => (int) $row->price,
                ]);

                // Item 2: senar yang dibeli (kalau ada)
                if ($senarVarian) {
                    $hargaSenar = (int) $row->string_price;
                    SaleItem::create([
                        'sale_id' => $sale->id,
                        'product_variant_id' => $senarVarian->id,
                        'qty' => 1,
                        'price' => $hargaSenar,
                        'subtotal' => $hargaSenar,
                    ]);

                    $before = (int) $senarVarian->stock;
                    $after = $before - 1;
                    $senarVarian->update(['stock' => $after]);

                    StockMutation::create([
                        'product_id' => $senarVarian->product_id,
                        'product_variant_id' => $senarVarian->id,
                        'type' => 'sale',
                        'quantity' => -1,
                        'stock_before' => $before,
                        'stock_after' => $after,
                        'reference_type' => Sale::class,
                        'reference_id' => $sale->id,
                        'user_id' => auth()->id(),
                        'note' => 'Senar untuk pesanan senar #'.$row->id,
                    ]);
                }

                if (! $qris) {
                    $row->update([
                        'payment_status' => 'lunas',
                        'sale_id' => $sale->id,
                    ]);

                    return ['ok' => true, 'total' => $total];
                }

                // QRIS: tautkan dulu, lalu minta QR ke Midtrans.
                // Kalau Midtrans gagal, semua di atas ikut dibatalkan (rollback),
                // termasuk potong stok senar.
                $row->update(['sale_id' => $sale->id]);

                $hasil = $midtrans->buatQris($sale);

                $sale->update([
                    'gateway_reference' => $hasil['transaction_id'],
                    'qr_string' => $hasil['qr_url'],
                    'expires_at' => $hasil['expires_at'],
                ]);

                return [
                    'total' => $total,
                    'qris' => [
                        'sale_id' => $sale->id,
                        'invoice' => $sale->invoice_number,
                        'total' => $total,
                        'qr_url' => $hasil['qr_url'],
                        'expires_at' => $hasil['expires_at']->toIso8601String(),
                    ],
                ];
            });
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Gagal menyimpan pembayaran: '.$e->getMessage()], 500);
        }

        if (isset($result['error'])) {
            return response()->json([
                'message' => $result['error'],
                'orders' => $this->payload(),
            ], 422);
        }

        return response()->json([
            'message' => $metode === 'qris' ? 'QRIS dibuat.' : 'Pembayaran diterima.',
            'orders' => $this->payload(),
            'qris' => $result['qris'] ?? null,
        ]);
    }

    /** Apakah pesanan ini punya QRIS yang masih menunggu pembayaran? */
    private function qrisMenunggu(StringOrder $row): bool
    {
        return $row->sale_id
            && Sale::where('id', $row->sale_id)
                ->where('payment_status', 'pending')
                ->exists();
    }

    /** Cari varian senar yang valid: produk type barang, kategori Senar. */
    private function senarVarian(int $id): ?ProductVariant
    {
        return ProductVariant::with('product')
            ->whereHas('product', function ($q) {
                $q->where('type', 'barang')
                    ->where('category_id', self::KATEGORI_SENAR)
                    ->whereNull('deleted_at');
            })
            ->find($id);
    }

    /** Nama tampilan senar: nama produk + nama varian (kalau bukan 'Standar'). */
    private function senarNama(ProductVariant $v): string
    {
        $nama = $v->product ? $v->product->name : 'Senar';
        if ($v->name && mb_strtolower((string) $v->name) !== 'standar') {
            $nama .= ' - '.$v->name;
        }

        return $nama;
    }

    /**
     * Buat penjualan baru dengan nomor invoice INV-YYYYMMDD-001 dst.
     */
    private function buatSale(array $data): Sale
    {
        $prefix = 'INV-'.date('Ymd').'-';

        $terakhir = Sale::where('invoice_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('invoice_number');

        $n = $terakhir ? (int) substr($terakhir, strlen($prefix)) : 0;

        for ($i = 0; $i < 5; $i++) {
            $n++;
            try {
                return Sale::create($data + [
                    'invoice_number' => $prefix.str_pad($n, 3, '0', STR_PAD_LEFT),
                ]);
            } catch (QueryException $e) {
                if ((string) $e->getCode() !== '23000') {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('Gagal membuat nomor invoice. Coba simpan sekali lagi.');
    }

    /**
     * Validasi input form. Mengembalikan array data bersih,
     * atau JsonResponse 422 kalau ada yang salah.
     */
    private function validated(Request $request): array|JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nama' => ['required', 'string', 'max:255'],
            'hp' => ['required', 'string', 'max:20'],
            'raket' => ['required', 'string', 'max:255'],
            'senar_mode' => ['required', 'in:sendiri,toko'],
            'senar' => ['nullable', 'string', 'max:255'],
            'string_variant_id' => ['nullable', 'integer', 'min:1'],
            'tarikan' => ['required', 'integer', 'between:15,35'],
            'biaya' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'estimasi' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [
            'nama.required' => 'Nama pelanggan belum diisi.',
            'hp.required' => 'Nomor WhatsApp belum diisi.',
            'raket.required' => 'Nama raket belum diisi.',
            'senar_mode.required' => 'Pilih sumber senar.',
            'senar_mode.in' => 'Sumber senar tidak valid.',
            'tarikan.required' => 'Tarikan belum diisi.',
            'tarikan.integer' => 'Tarikan harus berupa angka.',
            'tarikan.between' => 'Tarikan umumnya antara 15–35 lbs.',
            'biaya.integer' => 'Biaya jasa harus berupa angka.',
            'biaya.min' => 'Biaya jasa tidak boleh negatif.',
            'biaya.max' => 'Biaya jasa terlalu besar.',
            'estimasi.required' => 'Estimasi selesai belum diisi.',
            'estimasi.date' => 'Format estimasi selesai tidak valid.',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $hp = trim($request->input('hp'));
        $digits = preg_replace('/\D/', '', $hp);
        if (! preg_match('/^(62|0)8[0-9]{7,12}$/', $digits)) {
            return response()->json([
                'message' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            ], 422);
        }

        $senarMode = $request->input('senar_mode');
        $senar = trim((string) $request->input('senar'));
        $stringVariantId = null;

        if ($senarMode === 'sendiri') {
            if ($senar === '') {
                return response()->json(['message' => 'Jenis senar belum diisi.'], 422);
            }
        } else {
            if (! $request->filled('string_variant_id')) {
                return response()->json(['message' => 'Pilih senar yang dibeli.'], 422);
            }
            $stringVariantId = (int) $request->input('string_variant_id');
        }

        return [
            'nama' => trim($request->input('nama')),
            'hp' => $hp,
            'raket' => trim($request->input('raket')),
            'senar' => $senar,
            'senar_mode' => $senarMode,
            'string_variant_id' => $stringVariantId,
            'tarikan' => (int) $request->input('tarikan'),
            'biaya' => $request->filled('biaya') ? (int) $request->input('biaya') : null,
            'estimasi' => Carbon::parse($request->input('estimasi'))
                ->setTimezone(config('app.timezone')),
            'catatan' => trim((string) $request->input('catatan')),
        ];
    }

    private function payload(): array
    {
        $batas = now()->subDays(self::HARI_TAMPIL);

        $rows = StringOrder::with('sale')
            ->where(function ($q) use ($batas) {
                $q->where('status', '!=', 'diambil')
                    ->orWhere('picked_up_at', '>=', $batas);
            })
            ->orderBy('received_at')
            ->get();

        $terakhir = $this->peta_terakhir($rows);

        return $rows
            ->map(fn (StringOrder $o) => $this->shape($o, $terakhir[$o->id] ?? null))
            ->values()
            ->all();
    }

    private function shape(StringOrder $o, ?array $terakhir = null): array
    {
        $qris = null;
        $s = $o->sale_id ? $o->sale : null;
        if ($s && $s->payment_method === 'qris' && $s->payment_status === 'pending') {
            $qris = [
                'sale_id' => $s->id,
                'invoice' => $s->invoice_number,
                'total' => (int) round((float) $s->total_amount),
                'qr_url' => $s->qr_string,
                'expires_at' => $s->expires_at?->toIso8601String(),
            ];
        }

        $biaya = (int) $o->price;
        $stringPrice = (int) $o->string_price;

        return [
            'id' => $o->id,
            'nama' => $o->customer_name,
            'hp' => $o->customer_phone,
            'raket' => $o->racket_name,
            'senar' => $o->string_type,
            'senar_mode' => $o->string_variant_id ? 'toko' : 'sendiri',
            'string_variant_id' => $o->string_variant_id,
            'string_price' => $stringPrice,
            'tarikan' => $o->tension,
            'biaya' => $biaya,
            'total' => $biaya + $stringPrice,
            'bayar' => $o->payment_status,
            'qris' => $qris,
            'masuk' => $o->received_at?->toIso8601String(),
            'estimasi' => $o->estimated_at?->toIso8601String(),
            'status' => $o->status,
            'catatan' => $o->note ?? '',
            'selesai' => $o->finished_at?->toIso8601String(),
            'diambil' => $o->picked_up_at?->toIso8601String(),
            'terakhir' => $terakhir,
        ];
    }

    private function riwayat(?string $hp, ?string $nama, int $kecuali = 0): array
    {
        $digits = preg_replace('/\D/', '', (string) $hp);
        $nama = mb_strtolower(trim((string) $nama));

        if ($digits === '' && $nama === '') {
            return [];
        }

        try {
            $q = StringOrder::query();
            if ($kecuali > 0) {
                $q->where('id', '!=', $kecuali);
            }

            $q->where(function ($w) use ($digits, $nama) {
                if ($digits !== '') {
                    $w->orWhereRaw("REGEXP_REPLACE(customer_phone, '[^0-9]', '') = ?", [$digits]);
                }
                if ($nama !== '') {
                    $w->orWhereRaw('LOWER(customer_name) = ?', [$nama]);
                }
            });

            return $q->orderByDesc('received_at')
                ->limit(5)
                ->get()
                ->map(fn (StringOrder $o) => $this->shape($o))
                ->values()
                ->all();
        } catch (\Throwable $e) {
            report($e);

            return [];
        }
    }

    private function peta_terakhir($rows): array
    {
        if ($rows->isEmpty()) {
            return [];
        }

        $hpDari = fn ($o) => preg_replace('/\D/', '', (string) $o->customer_phone);
        $namaDari = fn ($o) => mb_strtolower(trim((string) $o->customer_name));

        $digits = $rows->map($hpDari)->filter()->unique()->values()->all();
        $names = $rows->map($namaDari)->filter()->unique()->values()->all();

        if (! $digits && ! $names) {
            return [];
        }

        try {
            $hist = StringOrder::whereIn('status', ['selesai', 'diambil'])
                ->where(function ($w) use ($digits, $names) {
                    if ($digits) {
                        $ph = implode(',', array_fill(0, count($digits), '?'));
                        $w->orWhereRaw(
                            "REGEXP_REPLACE(customer_phone, '[^0-9]', '') IN ($ph)",
                            $digits
                        );
                    }
                    if ($names) {
                        $ph = implode(',', array_fill(0, count($names), '?'));
                        $w->orWhereRaw("LOWER(customer_name) IN ($ph)", $names);
                    }
                })
                ->orderByDesc('received_at')
                ->get(['id', 'customer_name', 'customer_phone', 'string_type', 'tension', 'finished_at', 'received_at']);
        } catch (\Throwable $e) {
            report($e);

            return [];
        }

        $peta = [];
        foreach ($rows as $o) {
            $hp = $hpDari($o);
            $nm = $namaDari($o);

            $cocok = $hist->first(function ($h) use ($o, $hp, $nm, $hpDari, $namaDari) {
                if ($h->id === $o->id) {
                    return false;
                }
                if ($hp !== '' && $hpDari($h) === $hp) {
                    return true;
                }

                return $nm !== '' && $namaDari($h) === $nm;
            });

            if ($cocok) {
                $peta[$o->id] = [
                    'tarikan' => $cocok->tension,
                    'senar' => $cocok->string_type,
                    'tanggal' => ($cocok->finished_at ?? $cocok->received_at)?->toIso8601String(),
                ];
            }
        }

        return $peta;
    }
}
