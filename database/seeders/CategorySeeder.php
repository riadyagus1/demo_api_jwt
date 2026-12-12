<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Elektronik', 'description' => 'Perangkat elektronik dan aksesorinya'],
            ['name' => 'Alat Tulis Kantor', 'description' => 'Kebutuhan tulis-menulis dan administrasi'],
            ['name' => 'Peralatan Lab', 'description' => 'Instrumen dan bahan untuk kegiatan laboratorium'],
            ['name' => 'Furniture', 'description' => 'Meja, kursi, dan perabotan ruang'],
            ['name' => 'Konsumsi', 'description' => 'Makanan, minuman, dan konsumsi lainnya'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(['name' => $category['name']], $category);
        }
    }
}
