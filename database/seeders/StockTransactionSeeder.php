<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class StockTransactionSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', UserRole::Admin)->first();
        $staff = User::where('role', UserRole::Staff)->first();
        $items = Item::take(5)->get();
        $supplier = Supplier::first();

        if (! $admin || ! $staff || $items->isEmpty() || ! $supplier) {
            return;
        }

        StockTransaction::factory()
            ->stockIn()
            ->approved()
            ->create([
                'item_id' => $items[0]->id,
                'supplier_id' => $supplier->id,
                'user_id' => $admin->id,
                'approved_by' => $admin->id,
                'quantity' => 20,
            ]);

        StockTransaction::factory()
            ->stockIn()
            ->pending()
            ->create([
                'item_id' => $items[1]->id,
                'supplier_id' => $supplier->id,
                'user_id' => $staff->id,
                'quantity' => 10,
            ]);

        StockTransaction::factory()
            ->stockOut()
            ->approved()
            ->create([
                'item_id' => $items[2]->id,
                'user_id' => $admin->id,
                'approved_by' => $admin->id,
                'quantity' => 5,
                'notes' => 'Keperluan operasional kantor',
            ]);

        StockTransaction::factory()
            ->stockOut()
            ->pending()
            ->create([
                'item_id' => $items[3]->id,
                'user_id' => $staff->id,
                'quantity' => 3,
                'notes' => 'Permintaan divisi IT',
            ]);

        StockTransaction::factory()
            ->stockOut()
            ->rejected()
            ->create([
                'item_id' => $items[4]->id,
                'user_id' => $staff->id,
                'approved_by' => $admin->id,
                'quantity' => 2,
                'notes' => 'Permintaan tanpa justifikasi',
                'rejection_reason' => 'Dokumen pendukung tidak lengkap',
            ]);
    }
}
