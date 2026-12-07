<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\User;

function clientApiCreateShop(mixed $test, User $admin, string $domain): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/shops', [
            'name' => 'Shop '.$domain,
            'type' => 'web',
            'domain' => $domain,
            'languages' => ['uk'],
            'auth_methods' => ['phone_otp'],
        ])
        ->assertStatus(201)
        ->json('result.id');
}

it('creates a back-office client and reads it back with aggregates', function () {
    $admin = User::factory()->admin()->create();
    $shop = clientApiCreateShop($this, $admin, 'clients.example.com');

    $clientId = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/clients', [
            'shop_id' => $shop,
            'name' => 'Іван',
            'phone' => '+380670000100',
            'email' => 'ivan@example.com',
            'birth_date' => '1990-05-01',
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.shop_id', $shop)
        ->assertJsonPath('result.phone', '+380670000100')
        ->assertJsonPath('result.is_active', true)
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/clients/'.$clientId)
        ->assertOk()
        ->assertJsonPath('result.email', 'ivan@example.com')
        ->assertJsonPath('result.addresses', [])
        ->assertJsonPath('result.receivers', [])
        ->assertJsonPath('result.balances', [])
        ->assertJsonPath('result.transactions', []);
});

it('rejects a client with a duplicate phone in the same shop', function () {
    $admin = User::factory()->admin()->create();
    $shop = clientApiCreateShop($this, $admin, 'clients.example.com');

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/clients', ['shop_id' => $shop, 'phone' => '+380670000101'])
        ->assertStatus(201);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/clients', ['shop_id' => $shop, 'phone' => '+380670000101'])
        ->assertStatus(422);
});

it('lists clients filtered by shop, search and active status', function () {
    $admin = User::factory()->admin()->create();
    $shopA = clientApiCreateShop($this, $admin, 'a.clients.example.com');
    $shopB = clientApiCreateShop($this, $admin, 'b.clients.example.com');

    $clientA = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/clients', ['shop_id' => $shopA, 'phone' => '+380670000200'])
        ->json('result.id');
    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/clients', ['shop_id' => $shopB, 'phone' => '+380670000201'])
        ->assertStatus(201);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/clients?shop_id='.$shopA)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1)
        ->assertJsonPath('result.items.0.id', $clientA);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/clients?search=380670000200')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1);
});

it('toggles and deletes a client', function () {
    $admin = User::factory()->admin()->create();
    $shop = clientApiCreateShop($this, $admin, 'clients.example.com');

    $clientId = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/clients', ['shop_id' => $shop, 'phone' => '+380670000300'])
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/clients/'.$clientId.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', false);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/clients/'.$clientId)
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/clients/'.$clientId)
        ->assertNotFound();
});
