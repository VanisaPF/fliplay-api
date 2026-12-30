<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class MediaSeeder extends Seeder
{
    /**
     * Data contoh (dummy) yang sama dengan simulasi Modul 3.
     * updateOrCreate dipakai agar seeder aman dijalankan berulang.
     */
    public function run(): void
    {
        $items = [
            [
                'title' => 'Fullmetal Alchemist: Brotherhood', 'type' => 'anime', 'genre' => 'Action',
                'release_year' => 2009, 'rating' => 9.1, 'creator' => 'Bones', 'episodes' => 64,
            ],
            [
                'title' => "Frieren: Beyond Journey's End", 'type' => 'anime', 'genre' => 'Fantasy',
                'release_year' => 2023, 'rating' => 9.3, 'creator' => 'Madhouse', 'episodes' => 28,
            ],
            [
                'title' => 'Crash Landing on You', 'type' => 'drama', 'genre' => 'Romance',
                'release_year' => 2019, 'rating' => 8.7, 'creator' => 'Studio Dragon', 'episodes' => 16,
            ],
            [
                'title' => 'Monster', 'type' => 'manga', 'genre' => 'Mystery',
                'release_year' => 1994, 'rating' => 9.0, 'creator' => 'Naoki Urasawa', 'chapters' => 162,
            ],
            [
                'title' => 'Vinland Saga', 'type' => 'manga', 'genre' => 'Adventure',
                'release_year' => 2005, 'rating' => 8.9, 'creator' => 'Makoto Yukimura', 'chapters' => 210,
                'is_available' => false, // untuk menguji skenario gagal (media tidak tersedia)
            ],
            [
                'title' => 'Spice and Wolf', 'type' => 'light_novel', 'genre' => 'Fantasy',
                'release_year' => 2006, 'rating' => 8.2, 'creator' => 'Isuna Hasekura',
            ],
        ];

        // Media contoh dimiliki Creator Satu (dibuat oleh DatabaseSeeder). null jika seeder ini dijalankan sendiri.
        $ownerId = User::where('email', 'creator@example.com')->value('id');

        foreach ($items as $item) {
            Media::updateOrCreate(['title' => $item['title']], $item + ['created_by' => $ownerId]);
        }
    }
}
