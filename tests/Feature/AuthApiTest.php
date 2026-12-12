<?php

use App\Models\User;

function bearer(User $user): array
{
    return ['Authorization' => 'Bearer '.auth('api')->login($user)];
}

test('user can login and receives jwt token', function () {
    $user = User::factory()->admin()->create(['email' => 'a@test.com']);

    $this->postJson('/api/v1/auth/login', ['email' => 'a@test.com', 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['data' => ['access_token', 'token_type', 'expires_in', 'user']]);
});

test('login fails with wrong password', function () {
    User::factory()->create(['email' => 'a@test.com']);

    $this->postJson('/api/v1/auth/login', ['email' => 'a@test.com', 'password' => 'salahsalah'])
        ->assertUnauthorized()
        ->assertJsonPath('success', false);
});

test('inactive user cannot login', function () {
    User::factory()->inactive()->create(['email' => 'a@test.com']);

    $this->postJson('/api/v1/auth/login', ['email' => 'a@test.com', 'password' => 'password'])
        ->assertForbidden();
});

test('me requires authentication', function () {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();
});

test('me returns the authenticated profile', function () {
    $user = User::factory()->staff()->create();

    $this->getJson('/api/v1/auth/me', bearer($user))
        ->assertOk()
        ->assertJsonPath('data.email', $user->email);
});

test('logout blacklists the token', function () {
    config(['jwt.blacklist_grace_period' => 0]);
    $user = User::factory()->create();
    $headers = bearer($user);

    $this->postJson('/api/v1/auth/logout', [], $headers)->assertOk();

    app('auth')->forgetGuards();
    $this->getJson('/api/v1/auth/me', $headers)->assertUnauthorized();
});

test('refresh issues new token and invalidates the old one', function () {
    config(['jwt.blacklist_grace_period' => 0]);
    $user = User::factory()->create();
    $headers = bearer($user);

    $response = $this->postJson('/api/v1/auth/refresh', [], $headers)->assertOk();
    expect($response->json('data.access_token'))->not->toBe(str_replace('Bearer ', '', $headers['Authorization']));

    app('auth')->forgetGuards();
    $this->getJson('/api/v1/auth/me', $headers)->assertUnauthorized();
});
