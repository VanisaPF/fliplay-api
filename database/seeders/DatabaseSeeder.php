<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(MediaSeeder::class);

        // Pengguna contoh (password: "password", otomatis di-hash oleh cast 'hashed')
        $alif = User::firstOrCreate(
            ['email' => 'alif@example.com'],
            ['name' => 'Alif', 'password' => 'password']
        );
        User::firstOrCreate(
            ['email' => 'nisrina@example.com'],
            ['name' => 'Nisrina', 'password' => 'password']
        );
        User::firstOrCreate(
            ['email' => 'rina@example.com'],
            ['name' => 'Rina', 'password' => 'password']
        );

        // Koleksi awal milik Alif
        $ids = Media::whereIn('title', ['Fullmetal Alchemist: Brotherhood', 'Monster'])->pluck('id');
        $alif->media()->syncWithoutDetaching($ids);
    }
}
