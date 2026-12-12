<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@inventory.test'],
            [
                'name' => 'Admin Gudang',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'staff1@inventory.test'],
            [
                'name' => 'Staff Gudang 1',
                'password' => Hash::make('password'),
                'role' => UserRole::Staff,
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'staff2@inventory.test'],
            [
                'name' => 'Staff Gudang 2',
                'password' => Hash::make('password'),
                'role' => UserRole::Staff,
                'is_active' => true,
            ]
        );

        $this->call([
            CategorySeeder::class,
            SupplierSeeder::class,
            ItemSeeder::class,
            StockTransactionSeeder::class,
        ]);
    }
}
