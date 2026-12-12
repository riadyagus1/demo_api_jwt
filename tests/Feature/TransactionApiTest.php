<?php

use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\Models\User;

function authHeaders(User $user): array
{
    return ['Authorization' => 'Bearer '.auth('api')->login($user)];
}

function inPayload(Item $item, Supplier $supplier, int $qty = 5): array
{
    return ['item_id' => $item->id, 'supplier_id' => $supplier->id, 'quantity' => $qty, 'transaction_date' => today()->toDateString()];
}

function outPayload(Item $item, int $qty): array
{
    return ['item_id' => $item->id, 'quantity' => $qty, 'transaction_date' => today()->toDateString(), 'notes' => 'perbaikan'];
}

test('staff stock in is pending and does not change stock', function () {
    $item = Item::factory()->create(['current_stock' => 10]);
    $supplier = Supplier::factory()->create();

    $this->postJson('/api/v1/transactions/in', inPayload($item, $supplier), authHeaders(User::factory()->staff()->create()))
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending');

    expect($item->fresh()->current_stock)->toBe(10);
});

test('admin stock in is approved and increases stock immediately', function () {
    $item = Item::factory()->create(['current_stock' => 10]);
    $supplier = Supplier::factory()->create();

    $this->postJson('/api/v1/transactions/in', inPayload($item, $supplier), authHeaders(User::factory()->admin()->create()))
        ->assertCreated()
        ->assertJsonPath('data.status', 'approved');

    expect($item->fresh()->current_stock)->toBe(15);
});

test('stock in requires supplier', function () {
    $item = Item::factory()->create();

    $this->postJson('/api/v1/transactions/in', ['item_id' => $item->id, 'quantity' => 1, 'transaction_date' => today()->toDateString()], authHeaders(User::factory()->staff()->create()))
        ->assertUnprocessable();
});

test('quantity must be greater than zero', function () {
    $item = Item::factory()->create(['current_stock' => 10]);

    $this->postJson('/api/v1/transactions/out', outPayload($item, 0), authHeaders(User::factory()->staff()->create()))
        ->assertUnprocessable();
});

test('stock out exceeding stock is rejected with 422', function () {
    $item = Item::factory()->create(['current_stock' => 10]);

    $this->postJson('/api/v1/transactions/out', outPayload($item, 15), authHeaders(User::factory()->staff()->create()))
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonStructure(['errors' => ['quantity']]);
});

test('admin stock out decreases stock and cannot go negative', function () {
    $item = Item::factory()->create(['current_stock' => 10]);
    $headers = authHeaders(User::factory()->admin()->create());

    $this->postJson('/api/v1/transactions/out', outPayload($item, 4), $headers)->assertCreated();
    expect($item->fresh()->current_stock)->toBe(6);

    $this->postJson('/api/v1/transactions/out', outPayload($item, 7), $headers)->assertUnprocessable();
    expect($item->fresh()->current_stock)->toBe(6);
});

test('admin approves pending stock in and stock increases', function () {
    $item = Item::factory()->create(['current_stock' => 10]);
    $trx = StockTransaction::factory()->stockIn()->pending()->create(['item_id' => $item->id, 'quantity' => 7]);
    $admin = User::factory()->admin()->create();

    $this->patchJson("/api/v1/transactions/{$trx->id}/approve", [], authHeaders($admin))
        ->assertOk()
        ->assertJsonPath('data.status', 'approved');

    expect($item->fresh()->current_stock)->toBe(17);
    expect($trx->fresh()->approved_by)->toBe($admin->id);
});

test('approve re-validates stock for stock out', function () {
    $item = Item::factory()->create(['current_stock' => 10]);
    $first = StockTransaction::factory()->stockOut()->pending()->create(['item_id' => $item->id, 'quantity' => 8]);
    $second = StockTransaction::factory()->stockOut()->pending()->create(['item_id' => $item->id, 'quantity' => 8]);
    $headers = authHeaders(User::factory()->admin()->create());

    $this->patchJson("/api/v1/transactions/{$first->id}/approve", [], $headers)->assertOk();
    $this->patchJson("/api/v1/transactions/{$second->id}/approve", [], $headers)->assertUnprocessable();

    expect($item->fresh()->current_stock)->toBe(2);
    expect($second->fresh()->status->value)->toBe('pending');
});

test('reject requires reason and leaves stock untouched', function () {
    $item = Item::factory()->create(['current_stock' => 10]);
    $trx = StockTransaction::factory()->stockIn()->pending()->create(['item_id' => $item->id, 'quantity' => 5]);
    $headers = authHeaders(User::factory()->admin()->create());

    $this->patchJson("/api/v1/transactions/{$trx->id}/reject", [], $headers)->assertUnprocessable();

    $this->patchJson("/api/v1/transactions/{$trx->id}/reject", ['rejection_reason' => 'Tidak sesuai'], $headers)
        ->assertOk()
        ->assertJsonPath('data.status', 'rejected');

    expect($item->fresh()->current_stock)->toBe(10);
});

test('staff cannot approve reject or delete', function () {
    $trx = StockTransaction::factory()->stockIn()->pending()->create();
    $headers = authHeaders(User::factory()->staff()->create());

    $this->patchJson("/api/v1/transactions/{$trx->id}/approve", [], $headers)->assertForbidden();
    $this->patchJson("/api/v1/transactions/{$trx->id}/reject", ['rejection_reason' => 'x'], $headers)->assertForbidden();
    $this->deleteJson("/api/v1/transactions/{$trx->id}", [], $headers)->assertForbidden();
});

test('already processed transaction cannot be approved again', function () {
    $trx = StockTransaction::factory()->stockIn()->approved()->create();

    $this->patchJson("/api/v1/transactions/{$trx->id}/approve", [], authHeaders(User::factory()->admin()->create()))
        ->assertStatus(422);
});

test('only pending or rejected transactions can be deleted', function () {
    $headers = authHeaders(User::factory()->admin()->create());
    $approved = StockTransaction::factory()->stockIn()->approved()->create();
    $pending = StockTransaction::factory()->stockIn()->pending()->create();

    $this->deleteJson("/api/v1/transactions/{$approved->id}", [], $headers)->assertStatus(422);
    $this->deleteJson("/api/v1/transactions/{$pending->id}", [], $headers)->assertOk();
    $this->assertSoftDeleted('stock_transactions', ['id' => $pending->id]);
});

test('transactions can be filtered by status and type', function () {
    StockTransaction::factory()->stockIn()->pending()->create();
    StockTransaction::factory()->stockOut()->approved()->create();

    $this->getJson('/api/v1/transactions?status=pending&type=in', authHeaders(User::factory()->staff()->create()))
        ->assertOk()
        ->assertJsonCount(1, 'data.items');
});

test('dashboard summary returns cards', function () {
    $this->getJson('/api/v1/dashboard/summary', authHeaders(User::factory()->admin()->create()))
        ->assertOk()
        ->assertJsonStructure(['data' => ['cards' => ['total_item_types', 'total_physical_stock', 'total_in_this_month', 'total_out_this_month']]]);
});
