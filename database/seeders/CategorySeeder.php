<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Elektronik', 'description' => 'Perangkat elektronik, komputer, dan gadget'],
            ['name' => 'Makanan & Minuman', 'description' => 'Produk konsumsi harian, snack, dan minuman'],
            ['name' => 'Alat Tulis Kantor', 'description' => 'Perlengkapan tulis, buku catatan, dan kebutuhan kantor'],
            ['name' => 'Aksesoris', 'description' => 'Aksesoris komputer, handphone, dan pelengkap lainnya'],
            ['name' => 'Pakaian & Fashion', 'description' => 'Busana pria, wanita, dan perlengkapan fashion'],
            ['name' => 'Peralatan Rumah Tangga', 'description' => 'Perlengkapan dapur, kebersihan, dan rumah tangga'],
            ['name' => 'Kesehatan & Kecantikan', 'description' => 'Produk perawatan tubuh, kesehatan, dan kosmetik'],
            ['name' => 'Olahraga & Outdoor', 'description' => 'Peralatan olahraga, kebugaran, dan aktivitas luar ruang'],
            ['name' => 'Buku & Majalah', 'description' => 'Bahan bacaan, novel, buku pelajaran, dan majalah'],
            ['name' => 'Lainnya', 'description' => 'Kategori umum untuk produk serbaguna'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['slug' => Str::slug($category['name'])],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                ]
            );
        }
    }
}
