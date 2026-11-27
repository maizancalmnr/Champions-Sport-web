<?php

namespace App\Http\Controllers;

use App\Models\StringOrder;
use Carbon\Carbon;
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

    public function index()
    {
        return view('admin.pesanan-senar', [
            'orders' => $this->payload(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        if ($data instanceof JsonResponse) {
            return $data;
        }

        StringOrder::create([
            'customer_name' => $data['nama'],
            'customer_phone' => $data['hp'],
            'racket_name' => $data['raket'],
            'string_type' => $data['senar'],
            'tension' => $data['tarikan'],
            'received_at' => now(),
            'estimated_at' => $data['estimasi'],
            'status' => 'antre',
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
        if (!$row) {
            return response()->json([
                'message' => 'Pesanan tidak ditemukan. Halaman diperbarui.',
                'orders' => $this->payload(),
            ], 422);
        }

        $data = $this->validated($request);
        if ($data instanceof JsonResponse) {
            return $data;
        }

        $row->update([
            'customer_name' => $data['nama'],
            'customer_phone' => $data['hp'],
            'racket_name' => $data['raket'],
            'string_type' => $data['senar'],
            'tension' => $data['tarikan'],
            'estimated_at' => $data['estimasi'],
            'note' => $data['catatan'],
        ]);

        return response()->json([
            'message' => 'Pesanan diperbarui.',
            'orders' => $this->payload(),
        ]);
    }

    public function advance(Request $request, int $order): JsonResponse
    {
        $result = DB::transaction(function () use ($request, $order) {
            $row = StringOrder::lockForUpdate()->find($order);
            if (!$row) {
                return ['error' => 'Pesanan tidak ditemukan. Halaman diperbarui.'];
            }

            // Cegah klik ganda: status di layar harus sama dengan status di database
            if ($request->input('dari') !== $row->status) {
                return ['error' => 'Status pesanan sudah berubah. Halaman diperbarui.'];
            }

            $next = self::NEXT[$row->status] ?? null;
            if (!$next) {
                return ['error' => 'Pesanan ini sudah di status akhir.'];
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
     * Validasi input form. Mengembalikan array data bersih,
     * atau JsonResponse 422 kalau ada yang salah.
     */
    private function validated(Request $request): array|JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'nama' => ['required', 'string', 'max:255'],
            'hp' => ['required', 'string', 'max:20'],
            'raket' => ['required', 'string', 'max:255'],
            'senar' => ['required', 'string', 'max:255'],
            'tarikan' => ['required', 'integer', 'between:15,35'],
            'estimasi' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [
            'nama.required' => 'Nama pelanggan belum diisi.',
            'hp.required' => 'Nomor WhatsApp belum diisi.',
            'raket.required' => 'Nama raket belum diisi.',
            'senar.required' => 'Jenis senar belum diisi.',
            'tarikan.required' => 'Tarikan belum diisi.',
            'tarikan.integer' => 'Tarikan harus berupa angka.',
            'tarikan.between' => 'Tarikan umumnya antara 15–35 lbs.',
            'estimasi.required' => 'Estimasi selesai belum diisi.',
            'estimasi.date' => 'Format estimasi selesai tidak valid.',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $hp = trim($request->input('hp'));
        $digits = preg_replace('/\D/', '', $hp);
        if (!preg_match('/^(62|0)8[0-9]{7,12}$/', $digits)) {
            return response()->json([
                'message' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            ], 422);
        }

        return [
            'nama' => trim($request->input('nama')),
            'hp' => $hp,
            'raket' => trim($request->input('raket')),
            'senar' => trim($request->input('senar')),
            'tarikan' => (int) $request->input('tarikan'),
            // JS kirim ISO (UTC), ubah ke timezone aplikasi sebelum disimpan
            'estimasi' => Carbon::parse($request->input('estimasi'))
                ->setTimezone(config('app.timezone')),
            'catatan' => trim((string) $request->input('catatan')),
        ];
    }

    /**
     * Bentuk data untuk JS: {id, nama, hp, raket, senar, tarikan,
     * masuk, estimasi, status, catatan, selesai, diambil}
     */
    private function payload(): array
    {
        return StringOrder::orderBy('received_at')
            ->get()
            ->map(fn (StringOrder $o) => [
                'id' => $o->id,
                'nama' => $o->customer_name,
                'hp' => $o->customer_phone,
                'raket' => $o->racket_name,
                'senar' => $o->string_type,
                'tarikan' => $o->tension,
                'masuk' => $o->received_at?->toIso8601String(),
                'estimasi' => $o->estimated_at?->toIso8601String(),
                'status' => $o->status,
                'catatan' => $o->note ?? '',
                'selesai' => $o->finished_at?->toIso8601String(),
                'diambil' => $o->picked_up_at?->toIso8601String(),
            ])
            ->values()
            ->all();
    }
}