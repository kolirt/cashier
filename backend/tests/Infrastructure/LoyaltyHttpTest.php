<?php

declare(strict_types=1);

use App\Application\Interfaces\Services\TransactionInterface;
use App\Application\Services\LoyaltyLedger;
use App\Domain\Clients\Entities\Client\ValueObjects\ClientId;
use App\Domain\Promo\ValueObjects\Cents;
use App\Domain\ShopManagement\Entities\Region\ValueObjects\RegionId;
use App\Infrastructure\Persistence\Eloquent\Models\User;

function loyaltyShop(mixed $test, User $admin, string $domain): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/shops', [
            'name' => 'Shop '.$domain,
            'type' => 'web',
            'domain' => $domain,
            'languages' => ['uk'],
            'auth_methods' => ['phone_otp'],
        ])->assertStatus(201)->json('result.id');
}

function loyaltyRegion(mixed $test, User $admin, string $shopId): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/regions', ['shop_id' => $shopId, 'name' => ['uk' => 'Центр']])
        ->assertStatus(201)->json('result.id');
}

function loyaltyClient(mixed $test, User $admin, string $shopId, string $phone): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/clients', ['shop_id' => $shopId, 'phone' => $phone])
        ->assertStatus(201)->json('result.id');
}

function loyaltyBalanceType(mixed $test, User $admin, string $regionId, string $code, int $percent = 10): string
{
    return $test->actingAs($admin, 'crm')
        ->postJson('/api/crm/balance-types', [
            'region_id' => $regionId,
            'name' => ['uk' => 'Програма '.$code],
            'code' => $code,
            'order_reward_percent' => $percent,
            'withdraw_rate' => 1,
            'is_active' => true,
        ])->assertStatus(201)->json('result.id');
}

it('runs full CRUD and toggle over a balance type', function () {
    $admin = User::factory()->admin()->create();
    $shop = loyaltyShop($this, $admin, 'loyalty.example.com');
    $region = loyaltyRegion($this, $admin, $shop);

    $id = $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/balance-types', [
            'region_id' => $region,
            'name' => ['uk' => 'Кешбек'],
            'code' => 'CASHBACK',
            'order_reward_percent' => 7,
        ])
        ->assertStatus(201)
        ->assertJsonPath('result.order_reward_percent', 7)
        ->assertJsonPath('result.is_active', false)
        ->json('result.id');

    $this->actingAs($admin, 'crm')
        ->putJson('/api/crm/balance-types/'.$id, ['order_reward_percent' => 12])
        ->assertOk()
        ->assertJsonPath('result.order_reward_percent', 12);

    $this->actingAs($admin, 'crm')
        ->postJson('/api/crm/balance-types/'.$id.'/toggle-active')
        ->assertOk()
        ->assertJsonPath('result.is_active', true);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/balance-types?region_id='.$region)
        ->assertOk()
        ->assertJsonPath('result.meta.total', 1);

    $this->actingAs($admin, 'crm')
        ->deleteJson('/api/crm/balance-types/'.$id)
        ->assertOk();
});

it('keeps separate balances per program for one client', function () {
    $admin = User::factory()->admin()->create();
    $shop = loyaltyShop($this, $admin, 'loyalty.example.com');
    $region = loyaltyRegion($this, $admin, $shop);
    $client = loyaltyClient($this, $admin, $shop, '+380670000400');
    $programA = loyaltyBalanceType($this, $admin, $region, 'AAA');
    $programB = loyaltyBalanceType($this, $admin, $region, 'BBB');

    $this->actingAs($admin, 'crm')
        ->postJson("/api/crm/clients/{$client}/balances/{$programA}/credit", ['amount' => 500])
        ->assertOk()
        ->assertJsonPath('result.balance', 500);

    $this->actingAs($admin, 'crm')
        ->postJson("/api/crm/clients/{$client}/balances/{$programB}/credit", ['amount' => 300])
        ->assertOk()
        ->assertJsonPath('result.balance', 300);

    $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/clients/'.$client)
        ->assertOk()
        ->assertJsonCount(2, 'result.balances');
});

it('credits then debits a balance and records transactions', function () {
    $admin = User::factory()->admin()->create();
    $shop = loyaltyShop($this, $admin, 'loyalty.example.com');
    $region = loyaltyRegion($this, $admin, $shop);
    $client = loyaltyClient($this, $admin, $shop, '+380670000401');
    $program = loyaltyBalanceType($this, $admin, $region, 'CCC');

    $this->actingAs($admin, 'crm')
        ->postJson("/api/crm/clients/{$client}/balances/{$program}/credit", ['amount' => 1000, 'note' => 'welcome'])
        ->assertOk()
        ->assertJsonPath('result.balance', 1000);

    $this->actingAs($admin, 'crm')
        ->postJson("/api/crm/clients/{$client}/balances/{$program}/debit", ['amount' => 400])
        ->assertOk()
        ->assertJsonPath('result.balance', 600);

    $items = $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/clients/'.$client.'/transactions')
        ->assertOk()
        ->assertJsonPath('result.meta.total', 2)
        ->json('result.items');

    $byType = collect($items)->keyBy('type');

    expect($byType['manual_credit']['amount'])->toBe(1000)
        ->and($byType['manual_debit']['amount'])->toBe(-400)
        ->and($byType['manual_debit']['balance_after'])->toBe(600);
});

it('rejects debiting more than the balance', function () {
    $admin = User::factory()->admin()->create();
    $shop = loyaltyShop($this, $admin, 'loyalty.example.com');
    $region = loyaltyRegion($this, $admin, $shop);
    $client = loyaltyClient($this, $admin, $shop, '+380670000402');
    $program = loyaltyBalanceType($this, $admin, $region, 'DDD');

    $this->actingAs($admin, 'crm')
        ->postJson("/api/crm/clients/{$client}/balances/{$program}/credit", ['amount' => 100])
        ->assertOk();

    $this->actingAs($admin, 'crm')
        ->postJson("/api/crm/clients/{$client}/balances/{$program}/debit", ['amount' => 101])
        ->assertStatus(400);
});

it('rewards an order across every active program of the region', function () {
    $admin = User::factory()->admin()->create();
    $shop = loyaltyShop($this, $admin, 'loyalty.example.com');
    $region = loyaltyRegion($this, $admin, $shop);
    $client = loyaltyClient($this, $admin, $shop, '+380670000403');
    loyaltyBalanceType($this, $admin, $region, 'REW10', 10);
    loyaltyBalanceType($this, $admin, $region, 'REW5', 5);

    $ledger = app(LoyaltyLedger::class);

    app(TransactionInterface::class)->execute(fn () => $ledger->rewardForOrder(
        clientId: ClientId::fromString($client),
        regionId: RegionId::fromString($region),
        orderTotal: Cents::fromInt(1000),
    ));

    $balances = $this->actingAs($admin, 'crm')
        ->getJson('/api/crm/clients/'.$client)
        ->assertOk()
        ->json('result.balances');

    $amounts = collect($balances)->pluck('balance')->sort()->values()->all();

    expect($amounts)->toBe([50, 100]);
});
