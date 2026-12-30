<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Creator dibuat lebih dulu karena menjadi pemilik media contoh.
        // Password semua akun contoh: "password" (otomatis di-hash oleh cast 'hashed').
        User::firstOrCreate(
            ['email' => 'creator@example.com'],
            ['name' => 'Creator Satu', 'password' => 'password', 'role' => User::ROLE_CREATOR]
        );
        User::firstOrCreate(
            ['email' => 'creator2@example.com'],
            ['name' => 'Creator Dua', 'password' => 'password', 'role' => User::ROLE_CREATOR]
        );

        $this->call(MediaSeeder::class);

        $alif = User::firstOrCreate(
            ['email' => 'alif@example.com'],
            ['name' => 'Alif', 'password' => 'password', 'role' => User::ROLE_USER]
        );
        User::firstOrCreate(
            ['email' => 'nisrina@example.com'],
            ['name' => 'Nisrina', 'password' => 'password', 'role' => User::ROLE_USER]
        );
        User::firstOrCreate(
            ['email' => 'rina@example.com'],
            ['name' => 'Rina', 'password' => 'password', 'role' => User::ROLE_USER]
        );

        // Koleksi awal milik Alif
        $ids = Media::whereIn('title', ['Fullmetal Alchemist: Brotherhood', 'Monster'])->pluck('id');
        $alif->media()->syncWithoutDetaching($ids);
    }
}
