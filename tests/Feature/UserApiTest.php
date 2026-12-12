<?php

use App\Models\User;

function userHeaders(User $user): array
{
    return ['Authorization' => 'Bearer '.auth('api')->login($user)];
}

test('staff cannot access user management', function () {
    $this->getJson('/api/v1/users', userHeaders(User::factory()->staff()->create()))->assertForbidden();
});

test('admin can create user with hashed password', function () {
    $admin = User::factory()->admin()->create();

    $this->postJson('/api/v1/users', [
        'name' => 'Budi', 'email' => 'budi@test.com', 'password' => 'rahasia123', 'role' => 'staff',
    ], userHeaders($admin))->assertCreated();

    $user = User::where('email', 'budi@test.com')->first();
    expect($user->password)->not->toBe('rahasia123');
    $this->postJson('/api/v1/auth/login', ['email' => 'budi@test.com', 'password' => 'rahasia123'])->assertOk();
});

test('admin can filter users by role', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->staff()->count(2)->create();

    $this->getJson('/api/v1/users?role=staff', userHeaders($admin))
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

test('admin can update and soft delete user', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->staff()->create();

    $this->putJson("/api/v1/users/{$user->id}", ['name' => 'Baru', 'email' => $user->email, 'role' => 'admin'], userHeaders($admin))->assertOk();
    $this->deleteJson("/api/v1/users/{$user->id}", [], userHeaders($admin))->assertOk();

    $this->assertSoftDeleted('users', ['id' => $user->id]);
});
