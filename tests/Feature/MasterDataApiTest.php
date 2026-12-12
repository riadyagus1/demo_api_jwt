<?php

use App\Models\Category;
use App\Models\Item;
use App\Models\Supplier;
use App\Models\User;

function asRole(string $role): array
{
    $user = User::factory()->{$role}()->create();

    return ['Authorization' => 'Bearer '.auth('api')->login($user)];
}

test('staff can read but not write categories', function () {
    $category = Category::factory()->create();
    $headers = asRole('staff');

    $this->getJson('/api/v1/categories', $headers)->assertOk();
    $this->postJson('/api/v1/categories', ['name' => 'Baru'], $headers)->assertForbidden();
    $this->putJson("/api/v1/categories/{$category->id}", ['name' => 'X'], $headers)->assertForbidden();
    $this->deleteJson("/api/v1/categories/{$category->id}", [], $headers)->assertForbidden();
});

test('admin can crud categories with soft delete', function () {
    $headers = asRole('admin');

    $id = $this->postJson('/api/v1/categories', ['name' => 'Elektronik'], $headers)
        ->assertCreated()->json('data.id');

    $this->putJson("/api/v1/categories/{$id}", ['name' => 'Elektronik 2'], $headers)->assertOk();
    $this->deleteJson("/api/v1/categories/{$id}", [], $headers)->assertOk();

    $this->assertSoftDeleted('categories', ['id' => $id]);
});

test('category name must be unique', function () {
    Category::factory()->create(['name' => 'Dup']);

    $this->postJson('/api/v1/categories', ['name' => 'Dup'], asRole('admin'))
        ->assertUnprocessable()
        ->assertJsonPath('success', false);
});

test('admin can crud suppliers and staff cannot write', function () {
    $this->postJson('/api/v1/suppliers', ['name' => 'PT A'], asRole('staff'))->assertForbidden();

    $headers = asRole('admin');
    $id = $this->postJson('/api/v1/suppliers', ['name' => 'PT A'], $headers)->assertCreated()->json('data.id');
    $this->getJson("/api/v1/suppliers/{$id}", $headers)->assertOk();
    $this->deleteJson("/api/v1/suppliers/{$id}", [], $headers)->assertOk();
    $this->assertSoftDeleted(Supplier::class, ['id' => $id]);
});

test('admin can create item and staff cannot', function () {
    $category = Category::factory()->create();
    $payload = ['category_id' => $category->id, 'sku' => 'SKU-1', 'name' => 'Barang', 'unit' => 'pcs'];

    $this->postJson('/api/v1/items', $payload, asRole('staff'))->assertForbidden();
    $this->postJson('/api/v1/items', $payload, asRole('admin'))->assertCreated();
    $this->postJson('/api/v1/items', $payload, asRole('admin'))->assertUnprocessable();
});

test('item current_stock cannot be changed via update', function () {
    $item = Item::factory()->create(['current_stock' => 10]);

    $this->putJson("/api/v1/items/{$item->id}", [
        'category_id' => $item->category_id,
        'sku' => $item->sku,
        'name' => 'Rename',
        'unit' => 'pcs',
        'current_stock' => 999,
    ], asRole('admin'))->assertUnprocessable();

    expect($item->fresh()->current_stock)->toBe(10);
});

test('items can be searched by name or sku', function () {
    Item::factory()->create(['name' => 'Kabel HDMI', 'sku' => 'KBL-1']);
    Item::factory()->create(['name' => 'Mouse', 'sku' => 'MSE-1']);

    $this->getJson('/api/v1/items?search=HDMI', asRole('staff'))
        ->assertOk()
        ->assertJsonFragment(['sku' => 'KBL-1'])
        ->assertJsonMissing(['sku' => 'MSE-1']);
});
