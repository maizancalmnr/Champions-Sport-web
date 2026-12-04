<?php

namespace Tests\Feature;

use App\Models\StringOrder;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Menguji semua halaman dan endpoint yang dipakai pengguna yang sudah login
 * sebagai pembeli (akun, cek status pesanan senar, logout, dan halaman publik).
 */
class PembeliFeatureTest extends TestCase
{
    use DatabaseTransactions;

    private User $pembeli;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);

        $this->pembeli = User::where('role', 'pembeli')->first();

        if (! $this->pembeli) {
            $this->markTestSkipped('Butuh minimal satu akun pembeli di database.');
        }
    }

    private function asPembeli(): static
    {
        return $this->actingAs($this->pembeli);
    }

    public function test_halaman_publik_tampil_saat_login(): void
    {
        foreach (['/', '/katalog', '/senar', '/toko-kami'] as $url) {
            $this->asPembeli()->get($url)->assertOk();
        }

        $this->asPembeli()->get('/detail-barang?id=1')->assertOk();
    }

    public function test_halaman_senar_menampilkan_form_cek_saat_login(): void
    {
        $this->asPembeli()->get('/senar')
            ->assertOk()
            ->assertSee('formCekSenar')
            ->assertDontSee('Login untuk mengecek');
    }

    public function test_halaman_senar_menampilkan_ajakan_login_saat_guest(): void
    {
        $this->get('/senar')
            ->assertOk()
            ->assertSee('Login untuk mengecek')
            ->assertDontSee('formCekSenar');
    }

    public function test_halaman_akun_tampil(): void
    {
        $this->asPembeli()->get('/akun')
            ->assertOk()
            ->assertSee('Akun saya')
            ->assertSee($this->pembeli->email);
    }

    public function test_halaman_akun_tanpa_nomor_hp(): void
    {
        $tanpaHp = User::where('role', 'pembeli')->whereNull('phone')->first();

        if (! $tanpaHp) {
            $this->markTestSkipped('Tidak ada akun pembeli tanpa nomor HP.');
        }

        $this->actingAs($tanpaHp)->get('/akun')
            ->assertOk()
            ->assertSee('Akun saya')
            ->assertSee($tanpaHp->email);
    }

    public function test_halaman_senar_mengisi_nomor_hp_akun(): void
    {
        $this->pembeli->phone = '081234567890';
        $this->pembeli->save();

        $this->asPembeli()->get('/senar')
            ->assertOk()
            ->assertSee('value="081234567890"', false);
    }

    public function test_simpan_data_akun(): void
    {
        $this->asPembeli()->putJson('/akun/data', [
            'nama' => 'Nama Baru Uji',
            'hp' => '0812 3456-7890',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.nama', 'Nama Baru Uji')
            ->assertJsonPath('user.phone', '081234567890');

        $this->pembeli->refresh();
        $this->assertSame('Nama Baru Uji', $this->pembeli->name);
        $this->assertSame('081234567890', $this->pembeli->phone);
    }

    public function test_format_nomor_hp_yang_diterima(): void
    {
        foreach (['081234567890', '+6281234567890', '6281234567890'] as $nomor) {
            $this->asPembeli()->putJson('/akun/data', [
                'nama' => 'Format Nomor Uji',
                'hp' => $nomor,
            ])->assertOk()->assertJsonPath('user.phone', $nomor);
        }
    }

    public function test_simpan_data_akun_tanpa_nomor_hp(): void
    {
        $this->asPembeli()->putJson('/akun/data', [
            'nama' => 'Tanpa Nomor Uji',
            'hp' => '',
        ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->pembeli->refresh();
        $this->assertNull($this->pembeli->phone);
    }

    public function test_validasi_data_akun(): void
    {
        // Nama kosong.
        $this->asPembeli()->putJson('/akun/data', ['nama' => '', 'hp' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nama');

        // Nomor HP tidak valid.
        $this->asPembeli()->putJson('/akun/data', ['nama' => 'Uji', 'hp' => '12345'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('hp');

        // Input dikirim sebagai array tidak boleh memicu error 500.
        $this->asPembeli()->putJson('/akun/data', ['nama' => ['X'], 'hp' => ['081234567890']])
            ->assertStatus(422);
    }

    public function test_admin_tidak_bisa_memakai_akun_pembeli(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->get('/akun')->assertRedirect('/profil');
        $this->actingAs($admin)->putJson('/akun/data', ['nama' => 'X'])->assertStatus(403);
    }

    public function test_cek_status_senar_milik_sendiri(): void
    {
        $order = StringOrder::whereNotNull('customer_phone')->latest('id')->first();

        if (! $order) {
            $this->markTestSkipped('Butuh contoh pesanan senar.');
        }

        $res = $this->asPembeli()->postJson('/senar/cek', ['hp' => $order->customer_phone]);

        $res->assertOk()
            ->assertJsonStructure(['orders'])
            ->assertHeader('Cache-Control');

        $orders = $res->json('orders');
        $this->assertIsArray($orders);

        foreach ($orders as $item) {
            // Data pribadi tidak boleh bocor lewat endpoint publik.
            $this->assertArrayNotHasKey('nama_pelanggan', $item);
            $this->assertArrayNotHasKey('hp', $item);
            $this->assertArrayNotHasKey('customer_phone', $item);
            $this->assertArrayHasKey('raket', $item);
            $this->assertArrayHasKey('status', $item);
            $this->assertArrayHasKey('bayar', $item);
            $this->assertArrayHasKey('total', $item);
        }
    }

    public function test_cek_status_senar_format_nomor_berbeda(): void
    {
        $order = StringOrder::whereNotNull('customer_phone')->latest('id')->first();

        if (! $order) {
            $this->markTestSkipped('Butuh contoh pesanan senar.');
        }

        $digits = preg_replace('/\D/', '', $order->customer_phone);

        if (str_starts_with($digits, '62')) {
            $digits = '0'.substr($digits, 2);
        }

        foreach (['0'.ltrim($digits, '0'), '+62'.ltrim($digits, '0')] as $format) {
            $this->asPembeli()->postJson('/senar/cek', ['hp' => $format])
                ->assertOk()
                ->assertJsonStructure(['orders']);
        }
    }

    public function test_cek_status_senar_validasi(): void
    {
        $this->asPembeli()->postJson('/senar/cek', ['hp' => ''])
            ->assertStatus(422);

        $this->asPembeli()->postJson('/senar/cek', ['hp' => '123'])
            ->assertStatus(422);

        $this->asPembeli()->postJson('/senar/cek', ['hp' => ['081234567890']])
            ->assertStatus(422);
    }

    public function test_cek_status_senar_menormalkan_nomor_di_database(): void
    {
        StringOrder::create([
            'customer_name' => 'Uji Normalisasi',
            'customer_phone' => '+62 812-9999-0001',
            'racket_name' => 'Raket Normalisasi',
            'string_type' => 'BG65',
            'tension' => 25,
            'price' => 30000,
            'received_at' => now(),
            'estimated_at' => now()->addDay(),
            'status' => 'antre',
            'payment_status' => 'belum_lunas',
        ]);

        $res = $this->asPembeli()->postJson('/senar/cek', ['hp' => '081299990001']);
        $res->assertOk();

        $raket = collect($res->json('orders'))->pluck('raket');
        $this->assertTrue($raket->contains('Raket Normalisasi'));
    }

    public function test_cek_status_senar_menyembunyikan_pesanan_lama(): void
    {
        $dasar = [
            'customer_name' => 'Uji Filter',
            'customer_phone' => '081299990002',
            'string_type' => 'BG65',
            'tension' => 25,
            'price' => 30000,
            'estimated_at' => now()->addDay(),
            'status' => 'diambil',
            'payment_status' => 'lunas',
        ];

        StringOrder::create($dasar + [
            'racket_name' => 'Raket Lama',
            'received_at' => now()->subDays(11),
            'picked_up_at' => now()->subDays(10),
        ]);

        StringOrder::create($dasar + [
            'racket_name' => 'Raket Baru',
            'received_at' => now()->subDays(2),
            'picked_up_at' => now()->subDay(),
        ]);

        $res = $this->asPembeli()->postJson('/senar/cek', ['hp' => '081299990002']);
        $res->assertOk();

        $raket = collect($res->json('orders'))->pluck('raket');
        $this->assertTrue($raket->contains('Raket Baru'));
        $this->assertFalse($raket->contains('Raket Lama'));
    }

    public function test_cek_status_senar_guest_ditolak(): void
    {
        $this->postJson('/senar/cek', ['hp' => '081234567890'])
            ->assertStatus(401);
    }

    public function test_tujuan_setelah_login_disimpan(): void
    {
        $this->get('/senar/masuk')->assertRedirect('/login');
        $this->assertSame('/senar#cek-pesanan', session('url.intended'));
    }

    public function test_guest_akun_diarahkan_ke_login(): void
    {
        $this->get('/akun')->assertRedirect('/login');
        $this->assertSame(url('/akun'), session('url.intended'));
    }

    public function test_login_pembeli_kembali_ke_tujuan_awal(): void
    {
        $pembeli = User::updateOrCreate(
            ['email' => 'uji-tujuan@example.test'],
            [
                'name' => 'Pembeli Tujuan',
                'password' => Hash::make('rahasia123'),
                'role' => 'pembeli',
            ]
        );

        $this->withSession(['url.intended' => '/senar#cek-pesanan'])
            ->post('/login', [
                'email' => $pembeli->email,
                'password' => 'rahasia123',
            ])
            ->assertRedirect('/senar#cek-pesanan');

        $this->assertAuthenticatedAs($pembeli);
    }

    public function test_login_pembeli_tidak_diarahkan_ke_admin(): void
    {
        $pembeli = User::updateOrCreate(
            ['email' => 'uji-admin-tujuan@example.test'],
            [
                'name' => 'Pembeli Admin Tujuan',
                'password' => Hash::make('rahasia123'),
                'role' => 'pembeli',
            ]
        );

        $this->withSession(['url.intended' => '/admin/dashboard'])
            ->post('/login', [
                'email' => $pembeli->email,
                'password' => 'rahasia123',
            ])
            ->assertRedirect('/');
    }

    public function test_cek_senar_dibatasi_per_menit(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->asPembeli()->postJson('/senar/cek', ['hp' => '081234567890'])
                ->assertOk();
        }

        $this->asPembeli()->postJson('/senar/cek', ['hp' => '081234567890'])
            ->assertStatus(429);
    }

    public function test_logout_pembeli(): void
    {
        $this->asPembeli()->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_pembeli_tidak_bisa_masuk_admin(): void
    {
        foreach (['/admin/dashboard', '/admin/produk', '/admin/kasir'] as $url) {
            $this->asPembeli()->getJson($url)->assertStatus(403);
        }
    }

    public function test_pembeli_diarahkan_dari_halaman_admin(): void
    {
        $this->asPembeli()->get('/admin/dashboard')
            ->assertRedirect('/')
            ->assertSessionHas('error');
    }

    public function test_pembeli_tidak_bisa_membuka_profil_admin(): void
    {
        $this->asPembeli()->get('/profil')->assertRedirect('/');
    }

    public function test_login_pembeli_diarahkan_ke_beranda(): void
    {
        // Akun pembeli buatan tes memakai kata sandi yang diketahui.
        $pembeli = User::updateOrCreate(
            ['email' => 'uji-pembeli@example.test'],
            [
                'name' => 'Pembeli Uji',
                'password' => Hash::make('rahasia123'),
                'role' => 'pembeli',
            ]
        );

        $this->post('/login', [
            'email' => $pembeli->email,
            'password' => 'rahasia123',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($pembeli);
    }
}
