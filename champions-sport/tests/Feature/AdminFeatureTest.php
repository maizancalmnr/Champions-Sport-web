<?php

namespace Tests\Feature;

use App\Models\Debt;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\StringOrder;
use App\Models\SupplierBill;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminFeatureTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);

        // Tes ini memakai data toko yang sudah ada (bukan database kosong).
        // Kalau dijalankan setelah migrate:fresh --seed, data contoh belum
        // lengkap, jadi tes dilewati supaya tidak gagal palsu.
        $this->admin = User::where('role', 'admin')->first();
        $siap = $this->admin
            && Product::withTrashed()->whereKey(13)->exists()
            && ProductVariant::whereKey(14)->exists()
            && ProductVariant::whereHas('product', fn ($q) => $q->where('type', 'jasa'))->exists()
            && ProductVariant::whereHas('product', fn ($q) => $q->where('type', 'barang')->where('is_visible', true))
                ->where('stock', '>', 0)->exists()
            && Sale::where('payment_method', '!=', 'qris')->exists();

        if (! $siap) {
            $this->markTestSkipped('Butuh data toko lengkap (admin, produk jasa senar, stok, dan penjualan).');
        }
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin);
    }

    public function test_admin_pages_render(): void
    {
        $pages = [
            '/admin/dashboard',
            '/admin/produk',
            '/admin/kasir',
            '/admin/stok',
            '/admin/pesanan-senar',
            '/admin/laporan-penjualan',
            '/admin/piutang',
            '/admin/profil',
        ];

        foreach ($pages as $url) {
            $res = $this->asAdmin()->get($url);
            $this->assertSame(200, $res->status(), "GET {$url} gagal: ".substr($res->getContent(), 0, 500));
        }
    }

    public function test_dashboard_data_is_valid_json(): void
    {
        $res = $this->asAdmin()->get('/admin/dashboard');
        $res->assertOk();
        $res->assertSee('window.dbData', false);
    }

    public function test_laporan_data_endpoint(): void
    {
        $res = $this->asAdmin()->getJson('/admin/laporan-penjualan/data?dari='.now()->subDays(30)->toDateString().'&sampai='.now()->toDateString());
        $res->assertOk()->assertJsonStructure(['transactions']);
    }

    public function test_laporan_data_rejects_bad_range(): void
    {
        $res = $this->asAdmin()->getJson('/admin/laporan-penjualan/data?dari=2026-01-10&sampai=2026-01-01');
        $res->assertStatus(422);
    }

    public function test_piutang_json_and_pesanan_riwayat(): void
    {
        $this->asAdmin()->getJson('/admin/piutang?data=1')->assertOk()->assertJsonStructure(['debts']);
        $this->asAdmin()->getJson('/admin/pesanan-senar?hp=081234567890')->assertOk()->assertJsonStructure(['riwayat']);
    }

    public function test_produk_crud_barang(): void
    {
        $name = 'Produk Uji '.uniqid();
        $payload = [
            'jenis' => 'barang',
            'nama' => $name,
            'kat' => 'Raket',
            'harga' => 125000,
            'min' => 2,
            'tampil' => true,
            'desc' => 'Deskripsi uji',
            'varian' => [
                ['nama' => 'Merah', 'stok' => 5],
                ['nama' => 'Biru', 'stok' => 3],
            ],
        ];

        $res = $this->asAdmin()->post('/admin/produk', ['data' => json_encode($payload)]);
        $res->assertStatus(201)->assertJsonPath('product.nama', $name);
        $id = $res->json('product.id');
        $this->assertDatabaseHas('products', ['id' => $id, 'name' => $name, 'type' => 'barang']);
        $this->assertDatabaseHas('product_variants', ['product_id' => $id, 'name' => 'Merah', 'stock' => 5]);
        $this->assertDatabaseHas('stock_mutations', ['product_id' => $id, 'type' => 'initial', 'quantity' => 5]);

        $payload['nama'] = $name.' Edit';
        $payload['varian'] = $res->json('product.varian');
        $payload['varian'][] = ['nama' => 'Hijau', 'stok' => 1];
        $res = $this->asAdmin()->put('/admin/produk/'.$id, ['data' => json_encode($payload)]);
        $res->assertOk()->assertJsonPath('product.nama', $name.' Edit');
        $this->assertDatabaseHas('product_variants', ['product_id' => $id, 'name' => 'Hijau']);

        $this->asAdmin()->delete('/admin/produk/'.$id)->assertOk();
        $this->assertSoftDeleted('products', ['id' => $id]);
    }

    public function test_produk_validation_errors(): void
    {
        $this->asAdmin()->post('/admin/produk', ['data' => json_encode(['jenis' => 'barang', 'nama' => '', 'harga' => 0])])
            ->assertStatus(422)->assertJsonStructure(['message']);
    }

    public function test_produk_paket_and_jasa(): void
    {
        $variant = ProductVariant::whereHas('product', fn ($q) => $q->where('type', 'barang'))->firstOrFail();

        $res = $this->asAdmin()->post('/admin/produk', ['data' => json_encode([
            'jenis' => 'paket',
            'nama' => 'Paket Uji '.uniqid(),
            'kat' => 'Raket',
            'harga' => 200000,
            'komp' => [['id' => $variant->id, 'qty' => 2]],
        ])]);
        $res->assertStatus(201);
        $paketId = $res->json('product.id');
        $this->assertDatabaseHas('product_package_items', ['package_id' => $paketId, 'variant_id' => $variant->id, 'quantity' => 2]);

        $res = $this->asAdmin()->post('/admin/produk', ['data' => json_encode([
            'jenis' => 'jasa',
            'nama' => 'Jasa Uji '.uniqid(),
            'harga' => 25000,
        ])]);
        $res->assertStatus(201);
        $this->assertDatabaseHas('products', ['id' => $res->json('product.id'), 'type' => 'jasa', 'is_visible' => 0]);
    }

    public function test_stok_masuk_opname_lunas(): void
    {
        $variant = ProductVariant::whereHas('product', fn ($q) => $q->where('type', 'barang'))->firstOrFail();
        $before = (int) $variant->stock;

        $res = $this->asAdmin()->postJson('/admin/stok/masuk', [
            'supplier' => 'Supplier Uji',
            'tanggal' => now()->toDateString(),
            'total' => 500000,
            'bayar' => 'tempo',
            'jatuh' => now()->addDays(7)->toDateString(),
            'catatan' => 'Catatan uji',
            'rows' => [['id' => $variant->id, 'qty' => 4]],
        ]);
        $res->assertStatus(201)->assertJsonStructure(['message', 'skus', 'bills', 'suppliers']);
        $this->assertSame($before + 4, (int) $variant->fresh()->stock);

        $bill = SupplierBill::where('supplier_name', 'Supplier Uji')->latest('id')->firstOrFail();
        $this->asAdmin()->patchJson('/admin/stok/tagihan/'.$bill->id.'/lunas')->assertOk();
        $this->assertNotNull($bill->fresh()->paid_at);

        $res = $this->asAdmin()->postJson('/admin/stok/opname', [
            'alasan' => 'Hitung fisik',
            'items' => [['id' => $variant->id, 'hitung' => $before + 1]],
        ]);
        $res->assertOk();
        $this->assertSame($before + 1, (int) $variant->fresh()->stock);
        $this->assertDatabaseHas('stock_mutations', [
            'product_variant_id' => $variant->id,
            'type' => 'opname',
            'reason' => 'Hitung fisik',
        ]);
    }

    public function test_stok_impor_csv(): void
    {
        $nama = 'Impor Uji '.uniqid();
        $res = $this->asAdmin()->postJson('/admin/stok/impor', [
            'rows' => [[
                'nama' => $nama,
                'varian' => 'Standar',
                'kategori' => 'Raket',
                'harga' => 99000,
                'stok' => 7,
                'min' => 2,
            ]],
        ]);
        $res->assertStatus(201)->assertJsonPath('ditambah', 1);
        $this->assertDatabaseHas('products', ['name' => $nama, 'type' => 'barang']);
    }

    public function test_kasir_tunai_mengurangi_stok(): void
    {
        $variant = ProductVariant::whereHas('product', fn ($q) => $q->where('type', 'barang')->where('is_visible', true))
            ->where('stock', '>', 2)->firstOrFail();
        $before = (int) $variant->stock;

        $res = $this->asAdmin()->postJson('/admin/kasir', [
            'cart' => [['id' => $variant->id, 'qty' => 1]],
            'total_akhir' => (int) $variant->price,
            'cara_bayar' => 'langsung',
            'metode_bayar' => 'tunai',
            'nama' => '',
            'hp' => '',
            'catatan' => '',
        ]);
        $res->assertOk()->assertJsonPath('success', true)->assertJsonPath('metode', 'cash');
        $this->assertSame($before - 1, (int) $variant->fresh()->stock);
        $this->assertDatabaseHas('stock_mutations', ['product_variant_id' => $variant->id, 'type' => 'sale', 'quantity' => -1]);
    }

    public function test_kasir_piutang_dan_pelunasan_tunai(): void
    {
        $variant = ProductVariant::whereHas('product', fn ($q) => $q->where('type', 'barang')->where('is_visible', true))
            ->where('stock', '>', 0)->firstOrFail();

        $res = $this->asAdmin()->postJson('/admin/kasir', [
            'cart' => [['id' => $variant->id, 'qty' => 1]],
            'total_akhir' => 15000,
            'cara_bayar' => 'nanti',
            'nama' => 'Pelanggan Uji',
            'hp' => '081234567890',
            'catatan' => 'Uji piutang',
        ]);
        $res->assertOk()->assertJsonPath('success', true)->assertJsonPath('metode', 'piutang');

        $debt = Debt::where('customer_name', 'Pelanggan Uji')->latest('id')->firstOrFail();
        $this->assertSame('belum_dibayar', $debt->status);

        $res = $this->asAdmin()->postJson('/admin/piutang/'.$debt->id.'/bayar', ['metode' => 'tunai']);
        $res->assertOk()->assertJsonPath('success', true);
        $this->assertSame('lunas', $debt->fresh()->status);
        $this->assertSame('tunai', $debt->fresh()->paid_method);
    }

    public function test_kasir_menolak_stok_kurang(): void
    {
        $variant = ProductVariant::whereHas('product', fn ($q) => $q->where('type', 'barang'))
            ->where('stock', 0)->firstOrFail();

        $res = $this->asAdmin()->postJson('/admin/kasir', [
            'cart' => [['id' => $variant->id, 'qty' => 1]],
            'total_akhir' => 1000,
            'cara_bayar' => 'langsung',
            'metode_bayar' => 'tunai',
        ]);
        $res->assertStatus(422)->assertJsonPath('success', false);
    }

    public function test_pesanan_senar_flow(): void
    {
        $payload = [
            'nama' => 'Pesanan Uji',
            'hp' => '081234567890',
            'raket' => 'Yonex Uji',
            'senar_mode' => 'sendiri',
            'senar' => 'BG65',
            'tarikan' => 26,
            'biaya' => 30000,
            'estimasi' => now()->addDay()->toIso8601String(),
            'catatan' => 'Catatan uji',
        ];

        $res = $this->asAdmin()->postJson('/admin/pesanan-senar', $payload);
        $res->assertOk()->assertJsonStructure(['message', 'orders']);
        $order = StringOrder::where('customer_name', 'Pesanan Uji')->latest('id')->firstOrFail();
        $this->assertSame('antre', $order->status);

        // edit
        $payload['raket'] = 'Yonex Uji Edit';
        $this->asAdmin()->putJson('/admin/pesanan-senar/'.$order->id, $payload)->assertOk();
        $this->assertSame('Yonex Uji Edit', $order->fresh()->racket_name);

        // advance antre -> dikerjakan -> selesai
        $this->asAdmin()->patchJson('/admin/pesanan-senar/'.$order->id.'/status', ['dari' => 'antre'])->assertOk();
        $this->assertSame('dikerjakan', $order->fresh()->status);
        $this->asAdmin()->patchJson('/admin/pesanan-senar/'.$order->id.'/status', ['dari' => 'dikerjakan'])->assertOk();
        $this->assertSame('selesai', $order->fresh()->status);

        // belum lunas tidak boleh diambil
        $this->asAdmin()->patchJson('/admin/pesanan-senar/'.$order->id.'/status', ['dari' => 'selesai'])
            ->assertStatus(422);

        // bayar tunai
        $res = $this->asAdmin()->postJson('/admin/pesanan-senar/'.$order->id.'/bayar', ['metode' => 'tunai']);
        $this->assertSame(200, $res->status(), $res->getContent());
        $this->assertSame('lunas', $order->fresh()->payment_status);

        $this->asAdmin()->patchJson('/admin/pesanan-senar/'.$order->id.'/status', ['dari' => 'selesai'])->assertOk();
        $this->assertSame('diambil', $order->fresh()->status);
    }

    public function test_pesanan_senar_beli_senar_toko(): void
    {
        $senar = ProductVariant::whereHas('product', fn ($q) => $q->where('type', 'barang')->where('category_id', 2))
            ->where('stock', '>', 0)->firstOrFail();
        $before = (int) $senar->stock;

        $payload = [
            'nama' => 'Pesanan Senar Toko',
            'hp' => '081234567891',
            'raket' => 'Lining Uji',
            'senar_mode' => 'toko',
            'string_variant_id' => $senar->id,
            'tarikan' => 27,
            'biaya' => 30000,
            'estimasi' => now()->addDay()->toIso8601String(),
        ];

        $res = $this->asAdmin()->postJson('/admin/pesanan-senar', $payload);
        $res->assertOk();
        $order = StringOrder::where('customer_name', 'Pesanan Senar Toko')->latest('id')->firstOrFail();
        $this->assertSame($senar->id, (int) $order->string_variant_id);
        $this->assertGreaterThan(0, (int) $order->string_price);

        $res = $this->asAdmin()->postJson('/admin/pesanan-senar/'.$order->id.'/bayar', ['metode' => 'tunai']);
        $this->assertSame(200, $res->status(), $res->getContent());
        $this->assertSame($before - 1, (int) $senar->fresh()->stock);
        $this->assertSame('lunas', $order->fresh()->payment_status);
    }

    public function test_profil_update_data_dan_password(): void
    {
        $res = $this->asAdmin()->putJson('/admin/profil/data', [
            'nama' => 'Pemilik Toko Uji',
            'email' => 'admin-uji@example.test',
            'hp' => '081234567899',
            'email_toko' => 'toko@example.test',
        ]);
        $res->assertOk()->assertJsonPath('success', true);
        $this->assertSame('Pemilik Toko Uji', $this->admin->fresh()->name);

        $res = $this->asAdmin()->putJson('/admin/profil/password', [
            'password_lama' => 'password123',
            'password_baru' => 'rahasiaBaru123',
            'password_baru_confirmation' => 'rahasiaBaru123',
        ]);
        $res->assertOk()->assertJsonPath('success', true);
        $this->assertTrue(Hash::check('rahasiaBaru123', $this->admin->fresh()->password));
    }

    public function test_kasir_qris_status_rejects_non_qris_sale(): void
    {
        $sale = Sale::where('payment_method', '!=', 'qris')->firstOrFail();
        $this->asAdmin()->getJson('/admin/kasir/qris/'.$sale->id.'/status')->assertStatus(404);
    }

    public function test_pembeli_tidak_boleh_masuk_admin(): void
    {
        $pembeli = User::where('role', 'pembeli')->firstOrFail();
        $this->actingAs($pembeli)->getJson('/admin/dashboard')->assertStatus(403);
    }

    public function test_produk_jasa_senar_tidak_boleh_dihapus(): void
    {
        $this->asAdmin()->delete('/admin/produk/13')
            ->assertStatus(422)
            ->assertJsonStructure(['message']);
        $this->assertNotSoftDeleted('products', ['id' => 13]);
    }

    /** Fake balasan Midtrans untuk pengujian QRIS tanpa jaringan. */
    private function fakeMidtrans(string $status = 'pending'): void
    {
        Http::fake(function ($request) use ($status) {
            $url = $request->url();

            if (str_contains($url, '/v2/charge')) {
                return Http::response([
                    'status_code' => '200',
                    'transaction_id' => 'trx-uji-'.uniqid(),
                    'actions' => [[
                        'name' => 'generate-qr-code',
                        'url' => 'https://example.test/qris.png',
                    ]],
                ], 200);
            }

            if (str_contains($url, '/status')) {
                return Http::response(['transaction_status' => $status], 200);
            }

            if (str_contains($url, '/cancel')) {
                return Http::response(['transaction_status' => 'cancel'], 200);
            }

            return Http::response([], 200);
        });
    }

    public function test_kasir_qris_dibuat_lalu_dibayar(): void
    {
        $this->fakeMidtrans('settlement');

        $variant = ProductVariant::whereHas('product', fn ($q) => $q->where('type', 'barang')->where('is_visible', true))
            ->where('stock', '>', 0)->firstOrFail();
        $before = (int) $variant->stock;

        $res = $this->asAdmin()->postJson('/admin/kasir', [
            'cart' => [['id' => $variant->id, 'qty' => 1]],
            'total_akhir' => 20000,
            'cara_bayar' => 'langsung',
            'metode_bayar' => 'qris',
        ]);
        $res->assertOk()->assertJsonPath('success', true)->assertJsonPath('metode', 'qris');
        $res->assertJsonPath('qris.qr_url', 'https://example.test/qris.png');
        $saleId = $res->json('qris.sale_id');

        $sale = Sale::findOrFail($saleId);
        $this->assertSame('pending', $sale->payment_status);
        $this->assertSame($before - 1, (int) $variant->fresh()->stock);

        $res = $this->asAdmin()->getJson('/admin/kasir/qris/'.$saleId.'/status');
        $res->assertOk()->assertJsonPath('status', 'paid');
        $this->assertSame('paid', $sale->fresh()->payment_status);
        $this->assertSame($before - 1, (int) $variant->fresh()->stock);
    }

    public function test_kasir_qris_batal_mengembalikan_stok(): void
    {
        $this->fakeMidtrans('pending');

        $variant = ProductVariant::whereHas('product', fn ($q) => $q->where('type', 'barang')->where('is_visible', true))
            ->where('stock', '>', 0)->firstOrFail();
        $before = (int) $variant->stock;

        $res = $this->asAdmin()->postJson('/admin/kasir', [
            'cart' => [['id' => $variant->id, 'qty' => 1]],
            'total_akhir' => 20000,
            'cara_bayar' => 'langsung',
            'metode_bayar' => 'qris',
        ]);
        $res->assertOk();
        $saleId = $res->json('qris.sale_id');

        $res = $this->asAdmin()->postJson('/admin/kasir/qris/'.$saleId.'/batal');
        $res->assertOk()->assertJsonPath('success', true)->assertJsonPath('status', 'cancelled');
        $this->assertSame($before, (int) $variant->fresh()->stock);
        $this->assertDatabaseHas('stock_mutations', [
            'product_variant_id' => $variant->id,
            'reference_id' => $saleId,
            'quantity' => 1,
        ]);
    }

    public function test_pesanan_senar_qris_lalu_lunas(): void
    {
        $this->fakeMidtrans('settlement');

        $payload = [
            'nama' => 'Pesanan QRIS Uji',
            'hp' => '081234567892',
            'raket' => 'Yonex QRIS',
            'senar_mode' => 'sendiri',
            'senar' => 'BG65',
            'tarikan' => 25,
            'biaya' => 30000,
            'estimasi' => now()->addDay()->toIso8601String(),
        ];
        $this->asAdmin()->postJson('/admin/pesanan-senar', $payload)->assertOk();
        $order = StringOrder::where('customer_name', 'Pesanan QRIS Uji')->latest('id')->firstOrFail();

        $res = $this->asAdmin()->postJson('/admin/pesanan-senar/'.$order->id.'/bayar', ['metode' => 'qris']);
        $res->assertOk()->assertJsonPath('message', 'QRIS dibuat.');
        $res->assertJsonPath('qris.qr_url', 'https://example.test/qris.png');

        $order->refresh();
        $this->assertNotNull($order->sale_id);
        $this->assertSame('belum_lunas', $order->payment_status);

        $this->asAdmin()->getJson('/admin/kasir/qris/'.$order->sale_id.'/status')
            ->assertOk()->assertJsonPath('status', 'paid');

        $this->assertSame('lunas', $order->fresh()->payment_status);
    }

    public function test_piutang_qris_lalu_lunas(): void
    {
        $this->fakeMidtrans('settlement');

        $variant = ProductVariant::whereHas('product', fn ($q) => $q->where('type', 'barang')->where('is_visible', true))
            ->where('stock', '>', 0)->firstOrFail();

        $this->asAdmin()->postJson('/admin/kasir', [
            'cart' => [['id' => $variant->id, 'qty' => 1]],
            'total_akhir' => 45000,
            'cara_bayar' => 'nanti',
            'nama' => 'Piutang QRIS Uji',
            'hp' => '081234567893',
        ])->assertOk();

        $debt = Debt::where('customer_name', 'Piutang QRIS Uji')->latest('id')->firstOrFail();

        $res = $this->asAdmin()->postJson('/admin/piutang/'.$debt->id.'/bayar', ['metode' => 'qris']);
        $res->assertOk()->assertJsonPath('success', true);
        $res->assertJsonPath('qris.qr_url', 'https://example.test/qris.png');
        $this->assertSame('belum_dibayar', $debt->fresh()->status);

        $this->asAdmin()->getJson('/admin/piutang/'.$debt->id.'/status')
            ->assertOk()->assertJsonPath('status', 'lunas');

        $debt->refresh();
        $this->assertSame('lunas', $debt->status);
        $this->assertSame('qris', $debt->paid_method);
    }

    public function test_piutang_qris_batal(): void
    {
        $this->fakeMidtrans('pending');

        $variant = ProductVariant::whereHas('product', fn ($q) => $q->where('type', 'barang')->where('is_visible', true))
            ->where('stock', '>', 0)->firstOrFail();

        $this->asAdmin()->postJson('/admin/kasir', [
            'cart' => [['id' => $variant->id, 'qty' => 1]],
            'total_akhir' => 45000,
            'cara_bayar' => 'nanti',
            'nama' => 'Piutang Batal Uji',
        ])->assertOk();

        $debt = Debt::where('customer_name', 'Piutang Batal Uji')->latest('id')->firstOrFail();
        $this->asAdmin()->postJson('/admin/piutang/'.$debt->id.'/bayar', ['metode' => 'qris'])->assertOk();

        $res = $this->asAdmin()->postJson('/admin/piutang/'.$debt->id.'/batal');
        $res->assertOk()->assertJsonPath('success', true);

        $debt->refresh();
        $this->assertSame('belum_dibayar', $debt->status);
        $this->assertNull($debt->pay_order_id);
    }

    public function test_pesanan_senar_data_refresh(): void
    {
        $this->asAdmin()->getJson('/admin/pesanan-senar?data=1')
            ->assertOk()->assertJsonStructure(['orders']);
    }

    public function test_halaman_publik_dan_login(): void
    {
        foreach (['/', '/katalog', '/senar', '/toko-kami', '/login'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/detail-barang?id=1')->assertOk();
        $this->get('/detail-barang?id=999999')->assertNotFound();
    }

    public function test_login_admin_dan_logout(): void
    {
        $res = $this->post('/login', [
            'email' => 'admin@champions.com',
            'password' => 'password123',
        ]);
        $res->assertRedirect('/admin/dashboard');
        $this->assertAuthenticated();

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_login_salah_ditolak(): void
    {
        $this->post('/login', [
            'email' => 'admin@champions.com',
            'password' => 'salah',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guest_diarahkan_ke_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->getJson('/admin/dashboard')->assertStatus(401);
    }

    public function test_admin_diarahkan_dari_halaman_akun_pembeli(): void
    {
        $this->asAdmin()->get('/akun')->assertRedirect('/profil');
        $this->asAdmin()->get('/profil')->assertOk();
        $this->asAdmin()->putJson('/akun/data', ['nama' => 'X'])->assertStatus(403);
    }

    public function test_cek_status_senar_pelanggan(): void
    {
        $res = $this->asAdmin()->postJson('/senar/cek', ['hp' => '081234567890']);
        $res->assertOk()->assertJsonStructure(['orders']);
    }

    public function test_kasir_jasa_tidak_memotong_stok(): void
    {
        $variant = ProductVariant::whereHas('product', fn ($q) => $q->where('type', 'jasa'))
            ->where('id', '!=', 14)
            ->firstOrFail();
        $before = (int) $variant->stock;

        $res = $this->asAdmin()->postJson('/admin/kasir', [
            'cart' => [['id' => $variant->id, 'qty' => 1]],
            'total_akhir' => (int) $variant->price,
            'cara_bayar' => 'langsung',
            'metode_bayar' => 'tunai',
        ]);
        $res->assertOk()->assertJsonPath('success', true);
        $this->assertSame($before, (int) $variant->fresh()->stock);
        $this->assertDatabaseHas('sale_items', [
            'product_variant_id' => $variant->id,
            'qty' => 1,
        ]);
    }

    public function test_kasir_paket_memotong_stok_komponen(): void
    {
        $komponen = ProductVariant::whereHas('product', fn ($q) => $q->where('type', 'barang')->where('is_visible', true))
            ->where('stock', '>', 2)->firstOrFail();
        $before = (int) $komponen->stock;

        $res = $this->asAdmin()->post('/admin/produk', ['data' => json_encode([
            'jenis' => 'paket',
            'nama' => 'Paket Kasir Uji '.uniqid(),
            'kat' => 'Raket',
            'harga' => 150000,
            'komp' => [['id' => $komponen->id, 'qty' => 2]],
        ])]);
        $res->assertStatus(201);
        $paket = Product::findOrFail($res->json('product.id'));

        // Halaman Kasir membuat variasi bantu "Standar" untuk paket.
        $this->asAdmin()->get('/admin/kasir')->assertOk();
        $paketVariant = $paket->variants()->firstOrFail();

        $res = $this->asAdmin()->postJson('/admin/kasir', [
            'cart' => [['id' => $paketVariant->id, 'qty' => 1]],
            'total_akhir' => 150000,
            'cara_bayar' => 'langsung',
            'metode_bayar' => 'tunai',
        ]);
        $res->assertOk()->assertJsonPath('success', true);
        $this->assertSame($before - 2, (int) $komponen->fresh()->stock);
        $this->assertDatabaseHas('stock_mutations', [
            'product_variant_id' => $komponen->id,
            'type' => 'package',
            'quantity' => -2,
        ]);
    }

    public function test_hapus_barang_yang_masih_isi_paket_ditolak(): void
    {
        $barang = ProductVariant::whereHas('product', fn ($q) => $q->where('type', 'barang'))
            ->firstOrFail();

        $res = $this->asAdmin()->post('/admin/produk', ['data' => json_encode([
            'jenis' => 'paket',
            'nama' => 'Paket Penghalang Uji '.uniqid(),
            'kat' => 'Raket',
            'harga' => 100000,
            'komp' => [['id' => $barang->id, 'qty' => 1]],
        ])]);
        $res->assertStatus(201);

        $this->asAdmin()->delete('/admin/produk/'.$barang->product_id)
            ->assertStatus(422)
            ->assertJsonStructure(['message']);
        $this->assertNotSoftDeleted('products', ['id' => $barang->product_id]);
    }

    public function test_bereskan_qris_dan_piutang(): void
    {
        $this->fakeMidtrans('pending');

        $this->asAdmin()->postJson('/admin/kasir/qris/bereskan')
            ->assertOk()->assertJsonStructure(['berubah', 'lanjut']);
        $this->asAdmin()->postJson('/admin/piutang/bereskan')
            ->assertOk()->assertJsonStructure(['berubah']);
    }

    public function test_input_array_tidak_menyebabkan_500(): void
    {
        $this->asAdmin()->putJson('/admin/profil/data', [
            'nama' => 'X',
            'email' => 'x@example.test',
            'hp' => ['081234567890'],
        ])->assertStatus(422);

        $this->asAdmin()->post('/admin/produk', ['data' => ['bukan string']])
            ->assertStatus(422);

        $variant = ProductVariant::whereHas('product', fn ($q) => $q->where('type', 'barang'))->firstOrFail();
        $this->asAdmin()->postJson('/admin/kasir', [
            'cart' => [['id' => $variant->id, 'qty' => 1]],
            'total_akhir' => 1000,
            'cara_bayar' => 'nanti',
            'nama' => ['Bukan String'],
        ])->assertStatus(422);

        $this->asAdmin()->getJson('/admin/pesanan-senar?hp[]=0812&nama[]=X')
            ->assertOk();
    }
}
