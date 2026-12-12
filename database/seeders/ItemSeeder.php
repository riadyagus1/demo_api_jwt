<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::pluck('id', 'name');

        $items = [
            ['sku' => 'ITM-00001', 'name' => 'Laptop Dell Latitude', 'category' => 'Elektronik', 'unit' => 'unit', 'current_stock' => 15],
            ['sku' => 'ITM-00002', 'name' => 'Mouse Logitech M100', 'category' => 'Elektronik', 'unit' => 'pcs', 'current_stock' => 50],
            ['sku' => 'ITM-00003', 'name' => 'Keyboard Mechanical', 'category' => 'Elektronik', 'unit' => 'pcs', 'current_stock' => 30],
            ['sku' => 'ITM-00004', 'name' => 'Pulpen Standard Hitam', 'category' => 'Alat Tulis Kantor', 'unit' => 'box', 'current_stock' => 120],
            ['sku' => 'ITM-00005', 'name' => 'Kertas HVS A4 80gr', 'category' => 'Alat Tulis Kantor', 'unit' => 'rim', 'current_stock' => 80],
            ['sku' => 'ITM-00006', 'name' => 'Tabung Reaksi', 'category' => 'Peralatan Lab', 'unit' => 'pcs', 'current_stock' => 200],
            ['sku' => 'ITM-00007', 'name' => 'Alkohol 70% 1L', 'category' => 'Peralatan Lab', 'unit' => 'botol', 'current_stock' => 45],
            ['sku' => 'ITM-00008', 'name' => 'Meja Kerja Setengah Biro', 'category' => 'Furniture', 'unit' => 'unit', 'current_stock' => 12],
            ['sku' => 'ITM-00009', 'name' => 'Kursi Staff Ergonomis', 'category' => 'Furniture', 'unit' => 'unit', 'current_stock' => 25],
            ['sku' => 'ITM-00010', 'name' => 'Air Mineral Galon', 'category' => 'Konsumsi', 'unit' => 'galon', 'current_stock' => 18],
        ];

        foreach ($items as $item) {
            Item::firstOrCreate(
                ['sku' => $item['sku']],
                [
                    'category_id' => $categories[$item['category']] ?? Category::firstOrCreate(['name' => $item['category']])->id,
                    'name' => $item['name'],
                    'unit' => $item['unit'],
                    'current_stock' => $item['current_stock'],
                ]
            );
        }
    }
}
