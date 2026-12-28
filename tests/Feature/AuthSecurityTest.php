<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Facade;
use Illuminate\Testing\TestResponse;

/** Kosongkan guard agar setiap permintaan diperlakukan seperti proses HTTP baru. */
function freshRequest(string $method, string $uri, ?string $token = null, array $data = []): TestResponse
{
    foreach (['', '.auth', '.manager', '.payload.factory', '.claim.factory', '.provider.auth', '.blacklist', '.provider.storage'] as $suffix) {
        app()->forgetInstance('tymon.jwt'.$suffix);
    }
    app()->forgetInstance('auth.driver');
    Facade::clearResolvedInstance('tymon.jwt.auth');
    app('auth')->forgetGuards();

    return test()->json($method, '/api/v1'.$uri, $data, $token ? ['Authorization' => 'Bearer '.$token] : []);
}

function tokenFor(User $user): string
{
    return freshRequest('POST', '/auth/login', null, ['email' => $user->email, 'password' => 'password'])
        ->assertOk()
        ->json('data.access_token');
}

test('refresh works without cached guard user', function () {
    $user = User::factory()->staff()->create();
    $old = tokenFor($user);

    $new = freshRequest('POST', '/auth/refresh', $old)
        ->assertOk()
        ->assertJsonPath('data.user.email', $user->email)
        ->json('data.access_token');

    freshRequest('GET', '/items', $old)->assertUnauthorized();
    freshRequest('GET', '/items', $new)->assertOk();
});

test('expired token can be refreshed within refresh window only', function () {
    $user = User::factory()->staff()->create();
    $first = tokenFor($user);
    $second = tokenFor($user);

    $this->travel(61)->minutes();
    freshRequest('GET', '/items', $first)->assertUnauthorized();
    freshRequest('POST', '/auth/refresh', $first)->assertOk();

    $this->travel(15)->days();
    freshRequest('POST', '/auth/refresh', $second)->assertUnauthorized();
});

test('deactivated user is rejected on every protected route', function () {
    $user = User::factory()->staff()->create();
    $token = tokenFor($user);
    $user->update(['is_active' => false]);

    freshRequest('GET', '/items', $token)->assertForbidden();
    freshRequest('POST', '/transactions/out', $token)->assertForbidden();
    freshRequest('POST', '/auth/refresh', $token)->assertForbidden();
});

test('password reset revokes existing tokens', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->staff()->create();
    $token = tokenFor($user);
    $other = tokenFor($user);

    freshRequest('PATCH', "/users/{$user->id}/reset-password", tokenFor($admin), [
        'password' => 'password', 'password_confirmation' => 'password',
    ])->assertOk();

    freshRequest('GET', '/items', $token)->assertUnauthorized();
    freshRequest('POST', '/auth/refresh', $other)->assertUnauthorized();
    freshRequest('GET', '/items', tokenFor($user))->assertOk();
});

test('clearing the cache does not revive a revoked token', function () {
    $token = tokenFor(User::factory()->staff()->create());
    freshRequest('POST', '/auth/logout', $token)->assertOk();

    Artisan::call('cache:clear');

    freshRequest('GET', '/items', $token)->assertUnauthorized();
});
