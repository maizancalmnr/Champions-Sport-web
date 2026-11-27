<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Memanggil ProductSeeder yang baru kita buat
        $this->call([
            ProductSeeder::class,
            AdminSeeder::class,
        ]);
        
        // (Opsional) Jika kamu ingin membuat akun admin dummy, 
        // kamu bisa menghapus komentar di bawah ini nanti.
        /*
        \App\Models\User::factory()->create([
            'name' => 'Admin Toko',
            'email' => 'admin@champions.com',
            'password' => bcrypt('password123'),
        ]);
        */
    }
}