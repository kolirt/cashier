<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\User;

beforeEach(function () {
    // Simulate a first-party SPA request so Sanctum's stateful middleware
    // wires up the session pipeline (localhost is a stateful domain).
    $this->withHeader('Origin', 'http://localhost');
});

it('logs in a crm user with valid credentials', function () {
    User::factory()->create(['email' => 'admin@cashier.test']);

    $this->postJson('/api/crm/auth/login', [
        'email' => 'admin@cashier.test',
        'password' => 'password',
    ])
        ->assertOk()
        ->assertJson(['ok' => true])
        ->assertJsonPath('result.email', 'admin@cashier.test');

    $this->assertAuthenticated('crm');
});

it('rejects invalid credentials with a 422 error response', function () {
    User::factory()->create(['email' => 'admin@cashier.test']);

    $this->postJson('/api/crm/auth/login', [
        'email' => 'admin@cashier.test',
        'password' => 'wrong-password',
    ])
        ->assertStatus(422)
        ->assertJson([
            'ok' => false,
            'error_code' => 422,
        ])
        ->assertJsonPath('errors.email', fn ($messages) => is_array($messages) && $messages !== []);

    $this->assertGuest('crm');
});

it('validates the login payload', function () {
    $this->postJson('/api/crm/auth/login', [])
        ->assertStatus(422)
        ->assertJson([
            'ok' => false,
            'error_code' => 422,
        ]);
});

it('returns the current user for an authenticated crm session', function () {
    $user = User::factory()->create();

    $this->actingAs($user, 'crm');

    $this->getJson('/api/crm/auth/me')
        ->assertOk()
        ->assertJson(['ok' => true])
        ->assertJsonPath('result.email', $user->email)
        ->assertJsonPath('result.name', $user->name);
});

it('returns 401 for a guest requesting me', function () {
    $this->getJson('/api/crm/auth/me')
        ->assertStatus(401)
        ->assertJson([
            'ok' => false,
            'error_code' => 401,
        ]);
});

it('logs out an authenticated crm user', function () {
    User::factory()->create(['email' => 'admin@cashier.test']);

    $this->postJson('/api/crm/auth/login', [
        'email' => 'admin@cashier.test',
        'password' => 'password',
    ])->assertOk();

    $this->postJson('/api/crm/auth/logout')
        ->assertStatus(201)
        ->assertJson(['ok' => true]);

    $this->assertGuest('crm');
});

it('returns 401 for a guest logging out', function () {
    $this->postJson('/api/crm/auth/logout')
        ->assertStatus(401)
        ->assertJson([
            'ok' => false,
            'error_code' => 401,
        ]);
});
