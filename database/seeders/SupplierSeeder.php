<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = [
            ['name' => 'PT Mitra Elektronik Sejahtera', 'phone' => '021-5550101', 'address' => 'Jakarta Pusat'],
            ['name' => 'CV Berkah ATK', 'phone' => '0778-123456', 'address' => 'Batam'],
            ['name' => 'UD Lab Jaya', 'phone' => '031-9876543', 'address' => 'Surabaya'],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::firstOrCreate(['name' => $supplier['name']], $supplier);
        }
    }
}
